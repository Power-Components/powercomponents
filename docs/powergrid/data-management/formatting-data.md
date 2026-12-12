---
title: Formatting Data
description: Transform datasource values into formatted text, dates, currencies, badges, links, and Blade components via fields().
---

# Formatting Data

[[toc]]

Use `fields()` to map raw datasource attributes and closures onto display keys before [columns](/powergrid/table-structure/columns#defining-columns) render them.

<DataManagementPreview demo="formatting" />

## Transforming Data & Security {#transforming-data}

`PowerGrid::fields()->add($name, ?Closure $closure)` copies an attribute or computes a formatted value.

- Closures are escaped with `e()` automatically unless [`escape_closure_fields`](/powergrid/configuration-options#escape-closure-fields) is `false`.
- To render intentional HTML (badges, images, links, or `Blade::render()`), return `new Illuminate\Support\HtmlString(...)` and escape any untrusted input with `e()`.

```php [app/Livewire/ProductTable.php]
use Illuminate\Support\{Carbon, HtmlString, Number};

public function fields(): PowerGridFields
{
    return PowerGrid::fields()
        ->add('id')
        ->add('name')
        ->add('name_upper', fn ($p) => strtoupper($p->name))
        ->add('price_eur', fn ($p) => Number::currency($p->price, in: 'EUR', locale: 'pt_PT'))
        ->add('created_fmt', fn ($p) => Carbon::parse($p->created_at)->format('d/m/Y H:i'))
        ->add('status_badge', fn ($p): HtmlString => new HtmlString(
            '<span class="badge">'.e($p->in_stock ? 'Yes' : 'No').'</span>'
        ));
}

public function columns(): array
{
    return [
        Column::make('Name', 'name_upper', 'name'),
        Column::make('Price', 'price_eur', 'price'),
    ];
}
```

## Common Patterns {#formatting-common-data-types}

| Type | Example |
| --- | --- |
| **Date** | `Carbon::parse($p->created_at)->format('d/m/Y H:i')` |
| **Number / Currency** | `Number::format($p->calories, precision: 0)` / `Number::currency($p->price, in: 'EUR')` |
| **Boolean** | `$p->in_stock ? 'Yes' : 'No'` |
| **Word Clipping** | `str($p->description)->words(8)` (or `Column::limit()` for char count) |
| **Enum** | `Diet::from($p->diet)->labels()` |

### Images, Links & Badges {#image}

```php
// Image
->add('avatar', fn ($p) => new HtmlString('<img src="'.e(asset("images/{$p->id}.jpg")).'" alt="">'))

// HTML link
->add('search_link', fn ($p) => new HtmlString(sprintf(
    '<a href="https://www.google.com/search?q=%s">%s</a>',
    urlencode($p->name),
    e($p->name)
)))

// Status badge
->add('status_badge', function ($p) {
    $cls = $p->status === 'in_stock' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800';
    return new HtmlString('<span class="rounded px-2 py-0.5 text-xs '.$cls.'">'.e($p->status).'</span>');
})
```

### Blade Components & Interactive Dropdowns {#dropdown-menu}

Render Blade components inside a cell using `Blade::render()` wrapped in `HtmlString`:

::: code-group

```php [ProductTable.php]
public function fields(): PowerGridFields
{
    $options = collect([1 => 'Category A', 2 => 'Category B']);

    return PowerGrid::fields()
        ->add('rating', fn ($p) => new HtmlString(Blade::render('<x-rate :rate="$rate" />', ['rate' => $p->rating])))
        ->add('category_select', fn ($p) => new HtmlString(Blade::render(
            '<x-select-category :options="$options" :productId="$id" :selected="$selected" />',
            ['options' => $options, 'id' => (int) $p->id, 'selected' => (int) $p->category_id]
        )));
}
```

```blade [resources/views/components/select-category.blade.php]
@props(['options', 'selected', 'productId'])
<select wire:change="categoryChanged($event.target.value, {{ $productId }})">
    @foreach ($options as $id => $name)
        <option value="{{ $id }}" @selected($id == $selected)>{{ $name }}</option>
    @endforeach
</select>
```

:::
