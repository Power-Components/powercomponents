---
title: Exports, Persistence & Low-Level API
description: Export CSV/XLSX files with ExportEngine, persist grid state with StatePersister, and use low-level Context primitives.
---

# Exports, Persistence & Low-Level API

[[toc]]

## Exporting Data

Turbine's `ExportEngine` generates CSV and Excel (`.xlsx`) files directly from any `Context` while respecting active filters, search, sorting, and column visibility.

For `.xlsx` support, install `openspout/openspout`:

```bash
composer require openspout/openspout
```

Pass the grid context, export type (`'csv'` or `'xlsx'`), file name, and an `Exportable` setup instance (or options array) to `ExportEngine::build()`:

```php [app/Http/Controllers/UserExportController.php]
use Illuminate\Http\Request;
use PowerComponents\Turbine\Export\ExportEngine;
use PowerComponents\Turbine\Turbine;

class UserExportController
{
    public function __invoke(Request $request, ExportEngine $exporter)
    {
        $turbine = Turbine::make()
            ->datasource(fn () => User::query())
            ->fields(Fields::make()->add('id')->add('name')->add('email'))
            ->columns([
                Column::make('ID', 'id'),
                Column::make('Name', 'name'),
                Column::make('Email', 'email'),
            ])
            ->fromRequest($request);

        $filePath = $exporter->build(
            context: $turbine->context(),
            exportType: 'xlsx', // 'xlsx', 'xls', or 'csv'
            fileName: 'users_export',
            exportOptions: Turbine::exportable('users_export'),
        );

        return response()->download($filePath)->deleteFileAfterSend(true);
    }
}
```

If you are using a [Portable Grid Definition](/turbine/portable-grid-definitions), call `$grid->context($request)` to obtain the context.

To export only selected primary keys, pass an options array `['selectedKeys' => $ids]` as `$exportOptions` together with `selected: true`.

## State Persistence

`StatePersister` saves and restores user preferences (column visibility, active filters, filter builder rows, and sorting) across requests using Cookies, Session, or Cache.

```php
use PowerComponents\Turbine\Support\State\StatePersister;

$persister = new StatePersister();
$key = $persister->getPersistKeyName(tableName: 'users');

// Serialize the selected state slices into JSON
$json = $persister->serializeState(
    persistItems: ['columns', 'filters', 'sorting'],
    tableItem: 'filters',
    columns: $columns,
    filters: $filters,
    enabledFilters: [],
    filterBuilder: [],
    sortField: 'name',
    sortDirection: 'asc',
    sortArray: [],
    multiSort: false,
);

// Save using 'cookies' (default), 'session', or 'cache'
$persister->save($key, $json, driver: 'session');

// Restore saved state array (?array)
$savedState = $persister->retrieve($key, driver: 'session');
```

Default persistence options can also be configured via `config('turbine.persist_driver')` (`'cookies'`, `'session'`, or `'cache'`) and `config('turbine.persist_driver_store')`.

## Low-Level Context API

When building custom adapters or integrating Turbine into a specialized pipeline, you can bypass the fluent `Turbine` builder and instantiate `ArrayGridContext`, `State`, and `Response` directly:

```php
use PowerComponents\Turbine\{Column, Fields, Response};
use PowerComponents\Turbine\Support\State\{ArrayGridContext, State};

$context = new ArrayGridContext(
    state: State::fromRequest($request),
    datasourceResolver: fn () => User::query(),
    fields: Fields::make()->add('id')->add('name'),
    columns: [
        Column::make('ID', 'id')->sortable(),
        Column::make('Name', 'name')->searchable()->sortable(),
    ],
);

/** @var \PowerComponents\Turbine\Response\GridResponse $envelope */
$envelope = Response::make($context)->envelope();
```
