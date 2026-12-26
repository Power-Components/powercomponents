---
title: Datasources & Columns
description: Feed Turbine with Eloquent, Query Builder, Collections, Laravel Scout, or custom API processors, and shape rows with Fields and Columns.
---

# Datasources & Columns

[[toc]]

Turbine processes rows through a unified pipeline regardless of whether your data comes from SQL, full-text search, in-memory arrays, or an external service.

## Supported Datasources

Pass a closure returning any supported datasource to `->datasource()`:

```php
// Eloquent Query Builder (with eager loading, scopes, joins)
Turbine::make()->datasource(fn () => User::query()->with('role'));

// Laravel Query Builder
Turbine::make()->datasource(fn () => DB::table('users')->where('active', true));

// Laravel Scout Builder
Turbine::make()->datasource(fn () => User::search($term));

// Collection or Array
Turbine::make()->datasource(fn () => collect([
    ['id' => 1, 'name' => 'Ada Lovelace'],
    ['id' => 2, 'name' => 'Grace Hopper'],
]));
```

### Query Transformation

Use `->transformQuery()` to apply final constraints (such as `withTrashed()` or extra tenant filters) before Turbine runs search, filter, and sort pipelines:

```php
Turbine::make()
    ->datasource(fn () => Order::query())
    ->transformQuery(fn ($query) => $query->where('tenant_id', auth()->user()->tenant_id));
```

## Mapping Fields

`Fields` defines the shape of every row in `data`. Each key added via `->add()` maps either directly from a model/array attribute or through a custom transformation closure:

```php
use PowerComponents\Turbine\Fields;

$fields = Fields::make()
    ->add('id')
    ->add('name')
    ->add('role_name', fn (User $user) => $user->role?->name ?? 'Guest')
    ->add('created_at_formatted', fn (User $user) => $user->created_at->format('Y-m-d'));
```

## Defining Columns

`Column` controls the schema exported to the front-end (`ColumnSchema`) as well as which fields can be searched and sorted:

```php
use PowerComponents\Turbine\Column;

$columns = [
    Column::make('ID', 'id')
        ->sortable(),

    Column::make('Name', 'name')
        ->searchable()
        ->sortable(),

    // Display 'role_name' from Fields, but sort/filter against 'roles.name' in SQL
    Column::make('Role', 'role_name', 'roles.name')
        ->searchable()
        ->sortable(),

    // Tell the front-end how to draw the cell
    Column::make('Balance', 'balance')
        ->align('right')
        ->type('number'),

    Column::make('Internal Notes', 'notes')
        ->hidden(),

    Column::action('Actions'),
];
```

`type()` takes any name your front-end knows. See what reaches it in [Columns](/turbine/request-and-response#columns).

### Relation & Morph Search

To search across Eloquent relationships without writing manual joins, pass `->relationSearch()`. When filtering polymorphic (`morphTo`) relationships via `FilterInputText`, pass a 3-element tuple `[$table, $relationship, $types]` to `->searchMorphs()`:

```php
Turbine::make()
    ->datasource(fn () => Post::query()->with('author'))
    ->relationSearch([
        'author' => ['name', 'email'],
    ])
    ->searchMorphs([
        'comments',
        'commentable',
        [Post::class, Video::class],
    ]);
```

## Custom Datasources

To integrate a third-party REST API, Elasticsearch, or repository class, implement `PowerComponents\Turbine\Contracts\DataSourceProcessor` (extending `DataSourceBase`):

```php [app/DataSources/ExternalUsersProcessor.php]
use PowerComponents\Turbine\Contracts\DataSourceProcessor;
use PowerComponents\Turbine\DataSource\Processors\DataSourceBase;

class ExternalUsersProcessor extends DataSourceBase implements DataSourceProcessor
{
    public static function match(mixed $datasource): bool
    {
        return $datasource instanceof ExternalApiClient;
    }

    public function process(array $properties = [], mixed $datasource = null): array
    {
        // Query your client using $this->context->state() and return a LengthAwarePaginator
        return [
            'results' => $paginator,
            'actionsByRow' => [],
        ];
    }
}
```

Register your custom processor globally (for example, in `AppServiceProvider::boot()`):

```php [app/Providers/AppServiceProvider.php]
use PowerComponents\Turbine\Turbine;

Turbine::registerDataSource(ExternalUsersProcessor::class);
```
