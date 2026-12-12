---
title: Table Columns
description: Define, style, search, sort, pin, and resize PowerGrid columns with clean, scannable configuration.
---

# Table Columns

[[toc]]

## Defining Columns

Return an array of `PowerComponents\LivewirePowerGrid\Column` definitions from `columns()`. Use `Column::make($title, $field, $dataField = '')` for concise definitions, or `Column::add()` for fluent chaining:

::: code-group

```php [Column::make()]
public function columns(): array
{
    return [
        Column::make('ID', 'id'),
        Column::make('Product name', 'name'),
        Column::make('Price', 'price'),
    ];
}
```

```php [Column::add()]
public function columns(): array
{
    return [
        Column::add()->title('ID')->field('id'),
        Column::add()->title('Product name')->field('name'),
        Column::add()->title('Price')->field('price'),
    ];
}
```

:::

- `title()` sets the header label (HTML is allowed, e.g. icons).
- `field($field, $dataField = '')` maps the column to a [DataSource field](/powergrid/table-structure/datasource#defining-datasource-fields).

### Relationships & Custom Fields {#working-with-custom-fields}

<a id="defining-relationship-based-columns"></a>

When a field is computed in `fields()` or comes from a [relationship](/powergrid/table-structure/datasource#loading-relationships), pass `$dataField` (dot notation, e.g. `kitchens.name` or `products.name`) so search, filters, and sorting query the real SQL column.

```php [app/Livewire/ProductTable.php]
public function fields(): PowerGridFields
{
    return PowerGrid::fields()
        ->add('id')
        ->add('name_upper', fn (Product $p) => strtoupper(e($p->name)))
        ->add('kitchen_name', fn (Product $p) => e($p->kitchen->name));
}

public function columns(): array
{
    return [
        Column::make('Product', 'name_upper', 'products.name')
            ->searchable()
            ->sortable(),

        Column::make('Kitchen', 'kitchen_name', 'kitchens.name')
            ->searchable()
            ->sortable(),
    ];
}
```

See [Formatting Data](/powergrid/data-management/formatting-data) for more ways to transform cell values.

## Configuring Columns

| Category | Methods |
| --- | --- |
| **Search & Sort** | `searchable()`, `searchableRaw($sql)`, `searchableJson($table)`, `sortable()`, `sortUsing($fn)`, `naturalSort(true)` |
| **Layout & Text** | `align($dir)`, `index()`, `limit($chars, $end)`, `tooltip($enabled, $pos)`, `placeholder($text)` |
| **Visibility & Export** | `hidden($isHidden, $isForceHidden)`, `visibleInExport($bool)` |
| **Styling & Templates** | `headerAttribute($class, $style)`, `bodyAttribute($class, $style)`, `contentClasses($map)`, `contentClassField($field)`, `template()` |
| **Editing** | `editOnClick()`, `toggleable()` — see [Editing Data](/powergrid/data-management/editing-data) |

### Search & Sort {#searchable-column}

<a id="sortable-column"></a>

Enable global search and header sorting directly on each column:

```php
Column::make('Name', 'name')
    ->searchable()
    ->sortable()
    ->placeholder('Filter by name'),

// Custom SQL expression (? receives %term%)
Column::make('Produced', 'produced_at_formatted', 'produced_at')
    ->searchableRaw('DATE_FORMAT(products.produced_at, "%d/%m/%Y") like ?'),

// Case-insensitive LIKE on JSON text columns
Column::make('Metadata', 'additional')
    ->searchableJson('products'),

// Natural alphanumeric sorting (img2 before img10)
Column::make('Image', 'image')
    ->naturalSort(true),

// Custom query / collection sort callback
Column::make('Price', 'price')
    ->sortUsing(fn ($query, string $direction) => $query->orderByRaw("price IS NULL, price {$direction}")),
```

See [Searching Data](/powergrid/data-management/searching-data) and [Sorting Data](/powergrid/data-management/sorting-data) for full details.

### Layout, Truncation & Styling

Combine `index()`, `limit()`, `tooltip()`, `align()`, and `contentClasses()` to keep dense tables readable:

<ColumnPreview demo="layout" />

```php
Column::make('#', 'id')
    ->index(), // 1-based row position on the current page

Column::make('Name', 'name')
    ->searchable()
    ->sortable(),

Column::make('Description', 'description')
    ->limit(24)    // TruncatePlugin: limits text length
    ->tooltip(),   // Shows full text on hover (<flux:tooltip> on Flux, Alpine on Tailwind/DaisyUI)

Column::make('Price', 'price')
    ->align('end') // start | left | center | right | end
    ->sortable(),

Column::make('Status', 'status')
    ->contentClasses([
        'In stock' => 'bg-emerald-500/15 text-emerald-700',
        'Sold out' => 'bg-red-500/15 text-red-700',
    ]),
```

Additional styling helpers:

- `headerAttribute($class, $style)` and `bodyAttribute($class, $style)` apply HTML classes or inline styles to `<th>` / `<td>` cells.
- `contentClassField('status_class')` reads the `<span>` class dynamically from a DataSource field.
- `template()` + `rowTemplates()` interpolates fast server-side HTML snippets (`{{ key }}`) without rendering a Blade view per cell:

```php
public function fields(): PowerGridFields
{
    return PowerGrid::fields()
        ->add('name', fn ($row) => ['badge' => ['name' => $row->name]]);
}

public function columns(): array
{
    return [Column::make('Name', 'name')->template()];
}

public function rowTemplates(): array
{
    return ['badge' => '<span class="rounded bg-amber-100 px-2 py-0.5">{{ name }}</span>'];
}
```

### Visibility & Export {#hide-column}

<a id="export-data-visibility"></a>

Use `hidden()` to hide columns from the table and `visibleInExport()` to control whether they appear in [CSV/XLSX exports](/powergrid/data-management/exporting-data). Both arguments on `hidden()` default to `true`:

<ColumnPreview demo="visibility" />

```php
// Hidden by default, but users can reveal it from the header Columns toggle
Column::make('Unit Cost', 'cost')
    ->hidden(isHidden: true, isForceHidden: false),

// Hidden everywhere and omitted from the Columns toggle (and exports by default)
Column::make('Internal ID', 'internal_id')
    ->hidden(),

// Hidden in the UI, but still included in exported files
Column::make('Price', 'price')
    ->hidden()
    ->visibleInExport(true),
```

See [Toggle Column Visibility](/powergrid/table-structure/header-and-footer#toggle-column-visibility) for the header menu.

## Sticky Columns

`sticky()` pins key columns while wide tables scroll horizontally:

<ColumnPreview demo="sticky" />

```php
public function columns(): array
{
    return [
        Column::make('ID', 'id')->sticky(),
        Column::make('Name', 'name')->sticky(),
        Column::make('Category', 'category'),
        Column::make('Kitchen', 'kitchen'),
        Column::make('Price', 'price')->align('end'),
        Column::action('Action')->sticky(),
    ];
}
```

| Call | Side |
| --- | --- |
| `sticky()` | Left (`right` for an [Action Column](#action-column)) |
| `sticky('left')` / `sticky('right')` | Explicit side |
| `sticky(false)` | Disabled |

- Left columns stack in header order (with the [bulk checkbox](/powergrid/table-structure/bulk-actions#enable-checkboxes) pinned first when present). Pin at most one column on the right.
- Pinned cells inherit row hover/striped backgrounds via the `--pg-sticky-bg` variable (`table.layout.sticky` theme token), which can be customized via [Theme Overrides](/powergrid/configuration-options#theme-overrides).

## Resize Columns

Call `resizableColumns()` in `setUp()` to let users drag column header edges to resize widths:

<ColumnPreview demo="resize" />

```php [app/Livewire/ProductTable.php]
public function setUp(): array
{
    $this->resizableColumns(); // [!code ++]

    return [
        PowerGrid::header()->showSearchInput(),
        PowerGrid::footer()->showPerPage(),
    ];
}
```

- Widths stay between `48px` and `2000px`, truncate overflow with an ellipsis, and persist alongside column order/visibility via [Persist State](/powergrid/performance-and-look/persist-state) (disable with `withoutPersist(['columns'])`; clear with `resetColumns()`).
- Clicking a resize handle does not trigger sorting, and [Sticky Columns](#sticky-columns) automatically follow resized widths.

| Input | Action |
| --- | --- |
| Drag handle / double-click | Resize / reset to natural width |
| <kbd>←</kbd> / <kbd>→</kbd> (or with <kbd>Shift</kbd>) | Resize by `10px` (`50px` with Shift) |
| <kbd>Enter</kbd> / <kbd>Esc</kbd> while dragging | Reset width / cancel drag |

Customize handle and guide line classes via `cols.resize_handle` and `cols.resize_line` in [Theme Overrides](/powergrid/configuration-options#theme-overrides).

## Action, Responsive & Summary Columns

### Action Column {#action-column}

Add one or more `Column::action()` columns to place [Row Buttons](/powergrid/table-structure/row-buttons). Action columns are omitted from exports unless you chain `visibleInExport(true)`.

```php
Column::action('Action'),
```

### Responsive Fixed Columns {#fixed-on-responsive-mode}

Keep critical columns visible in [Responsive Layout](/powergrid/performance-and-look/responsive-layout) with `->fixedOnResponsive()`, or declare them in `setUp()` via `PowerGrid::responsive()->fixedColumns('id', 'name', 'actions')`.

### Aggregating Data

Chain `summarize('sum'|'count'|'avg'|'min'|'max', $label, header:, footer:)` or `withSummary()` on numeric columns. See [Summarizing Data](/powergrid/data-management/summarizing-data).

## Custom Macros

Register reusable query macros on `Column` in `AppServiceProvider::boot()`:

```php [app/Providers/AppServiceProvider.php]
Column::macro('searchableDateFormat', function () {
    $this->rawQueries[] = [
        'method'   => 'orWhereRaw',
        'sql'      => 'DATE_FORMAT('.$this->dataField.', "%d/%m/%Y") like ?',
        'bindings' => ['%{search}%'],
        'enabled'  => fn (PowerGridComponent $component) => filled($component->search),
    ];

    return $this;
});
```

Then chain `->searchableDateFormat()` on any column. Available raw-query keys: `method`, `sql` (replaces `{sortDirection}`), `bindings` (strings with component `{placeholders}` like `{search}`, or closures), and `enabled` (`bool` or closure).
