---
title: Turbine Documentation
description: Headless, UI-agnostic data table engine for Laravel returning a typed JSON envelope.
---

# Turbine

[[toc]]

**Turbine** is the headless, UI-agnostic data engine for Laravel. Describe your datasource, fields, columns, filters, actions, and rules in PHP. Turbine runs search, filters, sorting, pagination, summaries, and exports, and returns a typed `GridResponse` JSON envelope.

- Works with **Eloquent**, **Query Builder**, **Collections**, and **Laravel Scout**
- Zero Blade and zero JavaScript in the box: feed **Inertia (React / Vue)**, **REST APIs**, plain AJAX, or **Livewire** via [PowerGrid](/powergrid/)

<TurbineFlow />

The front-end owns **rendering and interaction**; Turbine owns **data and rules**.

## Requirements

- PHP 8.3+
- Laravel 12 or 13 (`illuminate/*` components)

## Installation

```bash
composer require power-components/turbine
```

## Quickstart

Describe the grid with the `Turbine` fluent builder and return the envelope from a controller:

```php [app/Http/Controllers/UserGridController.php]
use Illuminate\Http\Request;
use PowerComponents\Turbine\{Button, Column, Fields, Turbine};
use PowerComponents\Turbine\Components\Filters\FilterInputText;

class UserGridController
{
    public function __invoke(Request $request)
    {
        return Turbine::make()
            ->datasource(fn () => User::query())
            ->fields(
                Fields::make()
                    ->add('id')
                    ->add('name')
                    ->add('email')
            )
            ->columns([
                Column::make('ID', 'id')->sortable(),
                Column::make('Name', 'name')->searchable()->sortable(),
                Column::make('Email', 'email')->searchable()->sortable(),
            ])
            ->filters([
                (new FilterInputText('name'))->operators(['contains', 'is']),
            ])
            ->actions(fn (User $user) => [
                Button::add('edit')->slot('Edit')->route('users.edit', ['user' => $user->id]),
            ])
            ->fromRequest($request)
            ->toResponse(); // or ->envelope() for GridResponse DTO, ->toArray() for an array
    }
}
```

```php [routes/api.php]
Route::get('/users/grid', UserGridController::class);
```

The front-end sends grid state (`search`, `sortField`, `sortDirection`, `filters`, `perPage`, `page`) as query parameters and renders the returned JSON envelope:

```json [GridResponse]
{
  "data": [{ "id": 1, "name": "Ada Lovelace", "email": "ada@example.com" }],
  "meta": {
    "pagination": {
      "current_page": 1,
      "per_page": 15,
      "from": 1,
      "to": 1,
      "total": 42,
      "last_page": 3,
      "next_cursor": null,
      "prev_cursor": null
    },
    "sort": { "field": "name", "direction": "asc", "multiSort": false, "sortArray": [] },
    "search": "ada",
    "filters": {},
    "filterBuilder": [],
    "setup": { "footer": { "perPage": 15, "pageName": "page" } }
  },
  "columns": [
    { "field": "id", "title": "ID", "sortable": true, "searchable": false, "hidden": false, "sticky": null, "align": "left", "type": null },
    { "field": "name", "title": "Name", "sortable": true, "searchable": true, "hidden": false, "sticky": null, "align": "left", "type": null },
    { "field": "email", "title": "Email", "sortable": true, "searchable": true, "hidden": false, "sticky": null, "align": "left", "type": null }
  ],
  "filters": [
    { "key": "input_text", "field": "name", "column": "name", "title": "Name", "searchKey": null, "searchExamples": [], "options": null, "operators": ["contains", "is"], "placeholder": null }
  ],
  "actions": {
    "1": [
      {
        "id": "edit",
        "label": "Edit",
        "icon": null,
        "tag": "a",
        "visible": true,
        "disabled": false,
        "attributes": {
          "event": { "type": "link", "href": "/users/1/edit", "target": "_self" }
        },
        "confirm": null
      }
    ]
  }
}
```

## Builder Reference

| Method | Description |
| --- | --- |
| `datasource(Closure)` | Returns an Eloquent Builder, Query Builder, Scout Builder, Collection, or array. **Required.** |
| `fields(Fields)` | Maps row shape and computed output keys. |
| `columns(array\|Closure)` | List of `Column` definitions for schema, sorting, and search. |
| `filters(array)` | List of `Filter*` components. |
| `actions(Closure)` | `fn (object $row) => Button[]` — per-row action descriptors. |
| `actionRules(Closure)` | `fn (object $row) => BaseRule[]` — conditional rules per row, action, or cell. |
| `rowUrl(Closure)` | `fn (object $row) => ?string` — the [address a row opens](/turbine/actions-and-rules#row-address). |
| `bulkActions(array)` | `Button[]` that act on the selected rows. See [Bulk Actions](/turbine/bulk-actions). |
| `relationSearch(array)` | Search across model relationships, e.g. `['category' => ['name']]`. |
| `searchMorphs(array)` | Search across polymorphic (`morphTo`) relationships. |
| `transformQuery(Closure)` | Mutate the query before Turbine pipelines run. |
| `setUp(array)` | SetUp components (`Header`, `Footer`, `Detail`, `Exportable`, `Cache`, `FilterBuilder`, `Responsive`) serialized under `meta.setup`. |
| `tableName(string)` | Unique table identifier used by state persistence and setup. |
| `primaryKey(string)` | Row primary key field (defaults to `'id'`). |
| `defaultSort(string $field, string $direction = 'asc')` | The order until the request names another field (defaults to `'id'`). |
| `perPage(int)` | Rows per page (defaults to `15`). |
| `pageName(string)` | Query parameter name for pagination (defaults to `'page'`). |
| `fromRequest(Request, string $key = 'turbine')` | Reads client state from the request. |
| `state(array)` | Sets client state from a raw array (Inertia body, tests, etc.). |
| `envelope()` | Executes the grid and returns a typed `GridResponse` DTO. |
| `toArray()` | Returns `$this->envelope()->all()`. |
| `toResponse()` | Returns an `Illuminate\Http\JsonResponse`. |
| `toPaginator()` | Returns Laravel's `AbstractPaginator` or `AbstractCursorPaginator`. |
| `selectedQuery()` | Returns the rows the user selected as a query, for a [bulk action](/turbine/bulk-actions#run-the-action). |
| `context()` | Builds the underlying `ArrayGridContext` for exports or low-level use. |

## Next Steps

- Share one grid class across Livewire and Inertia in [Portable Grid Definitions](/turbine/portable-grid-definitions)
- Learn the HTTP input and JSON DTOs in [Request & Response Envelope](/turbine/request-and-response)
- Configure [Datasources & Columns](/turbine/datasources), [Filters & Power Search](/turbine/filters-and-power-search), [Actions & Rules](/turbine/actions-and-rules), and [Bulk Actions](/turbine/bulk-actions)
