---
title: Filters
description: Text, select, multi-select, date, number, boolean, and dynamic column filters with inline, dropdown, and flyout layouts.
---

# Column Filters

[[toc]]

Register column filters in `filters()` using the `PowerComponents\LivewirePowerGrid\Facades\Filter` facade. The first argument is the column `field`, and the optional second argument is the SQL `dataField` when it differs (for [custom fields](/powergrid/table-structure/columns#working-with-custom-fields) or [relationships](/powergrid/table-structure/columns#defining-relationship-based-columns)).

<TableStructurePreview demo="filters" />

## Filter Position & Draft Mode {#filter-position}

| Value | Behavior |
| --- | --- |
| `inline` | Inputs inside the table header; updates live with debounce |
| `dropdown` | Popover on the Filter button; edits stay in `draftFilters` until **Apply** |
| `flyout` | Left or right slide-over drawer; edits stay in `draftFilters` until **Apply** |
| `null` | Disables the filter UI |

Override the global [config default](/powergrid/configuration-options#filter-position) per table in `boot()`, and customize Livewire wire modifiers with `filterWire()`:

```php [app/Livewire/ProductTable.php]
public bool $showFilters = true; // opens flyout drawer on mount

public function boot(): void
{
    config(['livewire-powergrid.filter' => 'flyout']);
}

public function filterWire(): array
{
    return ['input_text' => ['value' => 'live.debounce.800ms']];
}
```

- In `dropdown` and `flyout`, chain `->order(int $order)` on filters to control panel ordering (ignored in `inline`).
- For `Livewire::test()`, set `draftFilters.{field}.value` (or `.value.formatted` for Flatpickr ranges) and call `applyFilters()`.

## Standard Filters

| Filter | Signature | Key Methods |
| --- | --- | --- |
| **Text** | `Filter::inputText($field, $dataField)` | `operators([...])`, `placeholder($text)` |
| **Number** | `Filter::number($field, $dataField)` | `thousands($sep)`, `decimal($sep)`, `placeholder($min, $max)` |
| **Boolean** | `Filter::boolean($field, $dataField)` | `label($trueLabel, $falseLabel)` |
| **Select** | `Filter::select($field, $dataField)` | `datasource($src)`, `computedDatasource($method)`, `optionValue($k)`, `optionLabel($k)`, `depends([...])` |
| **Multi-Select** | `Filter::multiSelect($field, $dataField)` | `datasource($src)`, `optionValue($k)`, `optionLabel($k)`, `depends([...])` (requires [TomSelect](/powergrid/configuration-options#tomselect) or [SlimSelect](/powergrid/configuration-options#slimselect)) |
| **Multi-Select Async** | `Filter::multiSelectAsync($field, $dataField)` | `url($url)`, `method('POST')`, `parameters([])`, `optionValue()`, `optionLabel()` (requires TomSelect) |
| **Enum Select** | `Filter::enumSelect($field, $dataField)` | `datasource(MyEnum::cases())`, `optionValue()`, `optionLabel()` |
| **Datetime / Date** | `Filter::datetimepicker()` / `Filter::datepicker()` | `params(['timezone' => ..., 'only_future' => true, 'no_weekends' => true])` (requires [Flatpickr](/powergrid/configuration-options#flatpickr)) |

### Quick Examples

```php [app/Livewire/ProductTable.php]
public function filters(): array
{
    return [
        Filter::inputText('name')
            ->operators(['contains', 'is', 'is_not'])
            ->placeholder('Product name'),

        Filter::number('price')
            ->thousands('.')
            ->decimal(',')
            ->placeholder('Min', 'Max'),

        Filter::boolean('in_stock')
            ->label('In Stock', 'Out of Stock'),

        Filter::select('category_name', 'category_id')
            ->datasource(Category::all())
            ->optionLabel('name')
            ->optionValue('id'),

        Filter::enumSelect('diet', 'products.diet')
            ->datasource(Diet::cases()),

        Filter::datepicker('creation_date_formatted', 'creation_date'),
    ];
}
```

### Multi-Select & Multi-Select Async {#multi-select-filter}

Tom Select and Slim Select are **not bundled** — install your preferred library on `window` and set `plugins.select.default` (`tom` or `slim`). Async endpoints receive the typed query as `search` (avoid `search` in `parameters()`):

::: code-group

```php [Table]
Filter::multiSelectAsync('category_name', 'category_id')
    ->url(route('category.index'))
    ->method('POST')
    ->parameters(['active' => 1])
    ->optionValue('id')
    ->optionLabel('name'),
```

```php [Controller]
public function __invoke(Request $request)
{
    return Category::query()
        ->select('id', 'name')
        ->when($request->search, fn ($q) => $q->where('name', 'like', "%{$request->search}%"))
        ->orderBy('name')
        ->get();
}
```

:::

### Enum Select {#enum-select-filter}

Implement `labelTurbineFilter()` on your PHP Enum to display custom labels instead of raw case values:

```php [app/Enums/Diet.php]
enum Diet: int
{
    case ALL = 0;
    case VEGAN = 1;

    public function labelTurbineFilter(): string
    {
        return match ($this) {
            self::ALL => 'All diets',
            self::VEGAN => 'Suitable for Vegans',
        };
    }
}
```

### Date & Datetime Picker {#date-picker-filter}

<a id="datetime-picker-filter"></a>

Requires [Flatpickr](/powergrid/configuration-options#flatpickr). `Filter::datetimepicker()` enables time selection automatically; `params()` merges into Flatpickr's options alongside `only_future`, `no_weekends`, and `timezone`:

```php
Filter::datetimepicker('produced_at_formatted', 'produced_at')
    ->params(['timezone' => 'America/Sao_Paulo']),
```

## Dependent Filters {#dependent-filters}

Pass parent filter keys to `depends()` so child options reload based on the parent's current value:

```php
Filter::select('category_name', 'category_id')
    ->datasource(Category::all())
    ->optionLabel('name')
    ->optionValue('id'),

Filter::select('product_name', 'products.id')
    ->depends(['category_id'])
    ->datasource(fn ($depends) => Product::query()
        ->when(isset($depends['category_id']), fn ($q) => $q->where('category_id', $depends['category_id']))
        ->get())
    ->optionLabel('name')
    ->optionValue('id'),
```

## Custom Queries, Relations & Defaults {#custom-filter-query}

```php
// Custom SQL or Collection logic
Filter::boolean('calories')
    ->label('Caloric', 'Light')
    ->builder(fn (Builder $q, string $val) => $q->where('calories', $val === 'true' ? '>=' : '<', 300))
    ->collection(fn (Collection $c, mixed $val) => $c->where('calories', '>=', 300));

// Filter across an Eloquent relationship
Filter::inputText('category_name')
    ->filterRelation('category', 'name');

// Default values on mount
Filter::inputText('name')->default(['value' => 'Pizza', 'operator' => 'contains']);
Filter::number('price')->default(['start' => 100, 'end' => 500]);
Filter::datepicker('created_at')->default(['start' => '2024-01-01', 'end' => '2024-12-31']);
```

## Dynamic & Custom Components

- **Custom UI on a standard filter:** chain `->component('my-select', ['class' => 'p-2'])` and bind `$attributes->get('wire')['value']` inside your Blade view.
- **External Blade / Livewire component (`Filter::dynamic()`):** binds to `filters.dynamic.*` and leaves querying to your `datasource()`:

```php
// In datasource():
->when(data_get($this->filters, 'dynamic.in_stock'), fn ($q, $v) => $q->where('in_stock', $v))

// In filters():
Filter::dynamic('in_stock', 'in_stock')
    ->component('select')
    ->attributes(['wire:model.live' => 'filters.dynamic.in_stock'])
```
