---
title: Portable Grid Definitions
description: Write a single framework-neutral GridDefinition class and consume it from Inertia, REST APIs, or Livewire PowerGrid.
---

# Portable Grid Definitions

[[toc]]

While `Turbine::make()` is great for quick endpoints, you can describe any grid as a **single framework-neutral class** by extending `PowerComponents\Turbine\GridDefinition`.

The same class drives an Inertia controller, a REST API endpoint, or a [Livewire PowerGrid](/powergrid/) component — write it once and switch front-ends without rewriting your grid logic.

## Defining a Grid Class

Extend `GridDefinition` and implement `datasource()`. All other methods are optional overrides:

```php [app/Grids/UsersGrid.php]
use App\Models\User;
use PowerComponents\Turbine\{Column, Fields, GridDefinition, Turbine};

class UsersGrid extends GridDefinition
{
    public string $tableName = 'users';

    public string $primaryKey = 'id';

    public int $perPage = 10;

    public string $pageName = 'page';

    public function datasource(): mixed
    {
        return User::query();
    }

    public function fields(): Fields
    {
        return Fields::make()
            ->add('id')
            ->add('name')
            ->add('email');
    }

    public function columns(): array
    {
        return [
            Column::make('ID', 'id')->sortable(),
            Column::make('Name', 'name')->searchable()->sortable(),
            Column::make('Email', 'email')->searchable(),
        ];
    }

    public function setUp(): array
    {
        return [
            Turbine::footer()->showPerPage(10, [10, 25, 50]),
        ];
    }
}
```

Use the static factories `Fields::make()` and `Turbine::header()` / `footer()` / `detail()` / `exportable()` / `cache()` / `filterBuilder()` / `responsive()`. These mirror the `PowerGrid::*` facade helpers so definitions read identically across stacks.

### Overridable Members

Every `Turbine` builder option has a matching property or method on `GridDefinition`:

| Member | Default | Purpose |
| --- | --- | --- |
| `datasource()` | *abstract* | Returns Eloquent, Query Builder, Scout, Collection, or array |
| `fields()` | `new Fields()` | Row field mappings |
| `columns()` | `[]` | Column definitions |
| `filters()` | `[]` | Filter components |
| `actions(object $row)` | `[]` | Per-row `Button` list |
| `actionRules(object $row)` | `[]` | Conditional rules per row or action |
| `rowUrl(object $row)` | `null` | The [address a row opens](/turbine/actions-and-rules#row-address) |
| `bulkActions()` | `[]` | `Button` list for the [selected rows](/turbine/bulk-actions) |
| `relationSearch()` | `[]` | Searchable relation columns |
| `searchMorphs()` | `[]` | Polymorphic search configuration |
| `transformQuery(mixed $query)` | `$query` | Custom query adjustments |
| `setUp()` | `[]` | Header, footer, detail, export, and cache setup |
| `$tableName` | `''` | Unique grid name |
| `$primaryKey` | `'id'` | Primary key column |
| `$sortField` | `'id'` | Order until the request names another field |
| `$sortDirection` | `'asc'` | Direction of `$sortField` |
| `$perPage` | `15` | Default page size |
| `$pageName` | `'page'` | Pagination query param |

The field in `$sortField` needs a column, which may be hidden: `Column::make('Created', 'created_at')->hidden()`. `$sortField`, `$sortDirection`, and `rowUrl()` were added in Turbine 0.19.

`GridDefinition` implements `PowerComponents\Turbine\Contracts\GridSchema`, the shared contract understood by both Turbine and Livewire PowerGrid.

## Consuming in Inertia or REST Controllers

`GridDefinition` provides helper methods that read the incoming `Request` and return the formatted output:

```php [app/Http/Controllers/UserGridController.php]
use App\Grids\UsersGrid;
use Illuminate\Http\Request;
use Inertia\Inertia;

class UserGridController
{
    public function __invoke(Request $request)
    {
        $grid = new UsersGrid();

        return Inertia::render('Users/Index', [
            'columns' => fn () => $grid->columns(),
            'grid' => fn () => $grid->envelope($request),
        ]);
    }
}
```

Available execution methods on `GridDefinition`:

- `$grid->toTurbine()` — returns the configured `Turbine` builder instance
- `$grid->envelope($request)` — returns a typed `GridResponse` DTO
- `$grid->toArray($request)` — returns the envelope as a plain PHP `array`
- `$grid->toResponse($request)` — returns a `JsonResponse`
- `$grid->toPaginator($request)` — returns the paginated rows directly
- `$grid->selectedQuery($request)` — returns the [selected rows](/turbine/bulk-actions#run-the-action) as a query
- `$grid->context($request)` — returns the `Context` (for example, to pass into `ExportEngine`)

## Consuming in Livewire PowerGrid

To render the same `GridDefinition` as a full Livewire table, extend `PowerComponents\LivewirePowerGrid\TurbineTable` and return the definition from `definition()`:

```php [app/Livewire/UserTable.php]
use App\Grids\UsersGrid;
use PowerComponents\LivewirePowerGrid\TurbineTable;
use PowerComponents\Turbine\Contracts\GridSchema;

class UserTable extends TurbineTable
{
    public string $tableName = 'users';

    protected function definition(): GridSchema
    {
        return new UsersGrid();
    }
}
```

PowerGrid automatically pulls `datasource`, `fields`, `columns`, `filters`, `setUp`, `relationSearch`, `searchMorphs`, and `transformQuery` from the definition. Since PowerGrid 7.7, it also uses `$sortField`, `$sortDirection`, and `rowUrl()`. See [Portable Grid Definitions in PowerGrid](/powergrid/extending/portable-grid-definitions) for Livewire-specific action forwarding notes.
