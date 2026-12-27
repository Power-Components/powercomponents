---
title: Portable Grid Definitions
description: Describe a grid once and drive it from a Livewire PowerGrid Table or from an Inertia / REST endpoint.
---

# Portable Grid Definitions

[[toc]]

If the table only lives in Livewire, skip this page. Keep using `PowerGridComponent` as shown in [Create a PowerGrid Table](/powergrid/get-started/create-powergrid-table).

Use a portable definition when the same grid must also feed Inertia (React / Vue) or a REST endpoint. You write columns, fields, filters, and `setUp()` once. Livewire and Inertia only change the adapter.

This lives in the Turbine engine (`PowerComponents\Turbine\GridDefinition`). PowerGrid's `TurbineTable` is the Livewire adapter.

## Describe the Grid Once

Extend `GridDefinition`. `datasource()` is required. You may also override `fields()`, `columns()`, `filters()`, `setUp()`, `actions()`, `actionRules()`, `rowUrl()`, `relationSearch()`, `searchMorphs()`, and `transformQuery()`.

```php [app/Grids/ProductsGrid.php]
use PowerComponents\Turbine\GridDefinition;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

class ProductsGrid extends GridDefinition
{
    public string $tableName = 'products';

    public int $perPage = 10;

    public function datasource(): mixed
    {
        return \App\Models\Product::query();
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('name')
            ->add('price');
    }

    public function columns(): array
    {
        return [
            Column::make('ID', 'id')->sortable(),
            Column::make('Name', 'name')->searchable()->sortable(),
            Column::make('Price', 'price')->sortable(),
        ];
    }

    public function setUp(): array
    {
        return [
            PowerGrid::footer()->showPerPage(10, [10, 25, 50]),
        ];
    }
}
```

## Livewire Adapter

Extend `TurbineTable` and return the definition. PowerGrid reads `datasource`, `columns`, `fields`, `filters`, `setUp`, `relationSearch`, `searchMorphs`, and `transformQuery` from it.

```php [app/Livewire/ProductTable.php]
use PowerComponents\LivewirePowerGrid\TurbineTable;
use PowerComponents\Turbine\GridDefinition;
use App\Grids\ProductsGrid;

class ProductTable extends TurbineTable
{
    public string $tableName = 'products';

    protected function definition(): GridDefinition
    {
        return new ProductsGrid();
    }
}
```

Existing `PowerGridComponent` classes are unchanged. `definition()` returns `null` by default. `TurbineTable` throws if `definition()` is missing.

### Default Order and Row Link

Since PowerGrid 7.7, the table also starts with the order of the definition, and opens the address it gives to each row:

```php [app/Grids/ProductsGrid.php]
public string $sortField = 'created_at';

public string $sortDirection = 'desc';

public function rowUrl(object $row): ?string
{
    return $row->is_archived ? null : route('products.edit', $row->id);
}
```

- The sort field needs a column, which may be hidden: `Column::make('Created', 'created_at')->hidden()`.
- The component comes first: its own `$sortField` or `rowUrl()` replaces the one of the definition.
- When the user sorts by another column, [the saved state](/powergrid/performance-and-look/persist-state) brings that order back on the next visit.
- With Eloquent, `rowUrl()` can read the whole model. With `DB::table()` or a collection, it reads only what `fields()` lists.

[Clickable Rows](/powergrid/table-structure/rows#clickable-rows) describes how the link behaves.

### Row and Bulk Actions

Row actions are not pulled from the definition automatically. If the grid has them, add `Column::action()` in the definition's `columns()` and forward `actions()` / `actionRules()` on the Livewire component. PowerGrid requires an action column whenever `actions()` exists.

`bulkActions()` only feeds the [JSON envelope](/turbine/bulk-actions). In a Livewire table, declare the bulk buttons in `header()`, as in [Bulk Actions](/powergrid/table-structure/bulk-actions).

## Inertia or REST Adapter

```php [app/Http/Controllers/ProductGridController.php]
use App\Grids\ProductsGrid;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProductGridController
{
    public function __invoke(Request $request)
    {
        $grid = new ProductsGrid();

        return Inertia::render('products/index', [
            'columns' => fn () => $grid->columns(),
            'grid' => fn () => $grid->envelope($request),
        ]);
    }
}
```

`envelope()`, `toArray()`, `toResponse()`, and `toPaginator()` feed the request in. The JSON shape and standalone builder are documented in [Turbine Documentation](/turbine/) and [Request & Response Envelope](/turbine/request-and-response).
