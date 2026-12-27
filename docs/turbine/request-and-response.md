---
title: Request & Response Envelope
description: The HTTP request contract and typed JSON response DTOs returned by Turbine.
---

# Request & Response Envelope

[[toc]]

Turbine enforces a strict separation between **client state** (coming from HTTP query parameters or request body) and **server configuration** (primary keys, table names, export flags, and security rules).

## The Request Contract

When you call `->fromRequest($request)` (or `->fromRequest($request, 'custom_key')`), Turbine reads client state from the `turbine` input key (or flat top-level query keys for `search`, `sortField`, `sortDirection`, `filters`, `sortArray`, `filterBuilder`, and `perPage`) and ignores any non-client keys.

Allowed client keys (`State::CLIENT_KEYS`):

| Key | Type | Example |
| --- | --- | --- |
| `search` | `string` | `turbine[search]=ada` or `?search=ada` |
| `sortField` | `string` | `turbine[sortField]=name` or `?sortField=name` |
| `sortDirection` | `'asc' \| 'desc'` | `turbine[sortDirection]=desc` |
| `multiSort` | `bool` | `turbine[multiSort]=1` |
| `sortArray` | `array<string, string>` | `turbine[sortArray][name]=asc` |
| `filters` | `array<string, mixed>` | `turbine[filters][name][type]=input_text&turbine[filters][name][value]=ada` |
| `filterBuilder` | `array<string, mixed>` | Nested filter builder rules |
| `perPage` | `int` | `turbine[perPage]=25` or `?perPage=25`. Only a size declared in `Turbine::footer()->showPerPage()`: any other is ignored |
| `selected` | `list<int \| string>` | `turbine[selected][]=1`. Read by `selectedQuery()` only, and never as a flat key. See [Bulk Actions](/turbine/bulk-actions#send-the-selection) |

Pagination uses Laravel's standard `page` query parameter (configurable via `->pageName('p')` or `$pageName`).

### Passing Raw State

If your application sends state as a custom JSON payload (for instance from an Inertia form or in unit tests), pass an array directly via `->state($array)`:

```php
$envelope = Turbine::make()
    ->datasource(fn () => User::query())
    ->fields(Fields::make()->add('id')->add('name'))
    ->columns([Column::make('Name', 'name')->sortable()])
    ->state([
        'search' => 'ada',
        'sortField' => 'name',
        'sortDirection' => 'desc',
    ])
    ->envelope();
```

## The Response Envelope

Calling `->envelope()` returns a `PowerComponents\Turbine\Response\GridResponse` DTO. Calling `->toArray()` returns a plain PHP array, and `->toResponse()` returns an `Illuminate\Http\JsonResponse`.

<EnvelopeExplorer />

```json [GridResponse JSON]
{
  "data": [
    { "id": 1, "name": "Ada Lovelace", "email": "ada@example.com" }
  ],
  "meta": {
    "pagination": {
      "current_page": 1,
      "per_page": 10,
      "from": 1,
      "to": 1,
      "total": 1,
      "last_page": 1,
      "next_cursor": null,
      "prev_cursor": null
    },
    "sort": {
      "field": "name",
      "direction": "desc",
      "multiSort": false,
      "sortArray": []
    },
    "search": "ada",
    "filters": {
      "name": { "type": "input_text", "value": "ada", "op": "starts_with" }
    },
    "filterBuilder": [],
    "setup": {
      "footer": {
        "name": "footer",
        "perPage": 10,
        "perPageValues": [10, 25, 50],
        "pageName": "page"
      }
    }
  },
  "columns": [
    {
      "field": "name",
      "title": "Name",
      "sortable": true,
      "searchable": true,
      "hidden": false,
      "sticky": null,
      "align": "left",
      "type": null
    }
  ],
  "filters": [
    {
      "key": "input_text",
      "field": "name",
      "column": "name",
      "title": "Name",
      "searchKey": null,
      "searchExamples": [],
      "options": null,
      "operators": ["contains", "is", "starts_with"],
      "placeholder": "Any name"
    }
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

### Columns

| Key | Content |
| --- | --- |
| `field` | The key of the cell in each row of `data`. Before Turbine 0.18 it was the SQL name (`roles.name`) when a column had one. |
| `align` | The value given to `Column::align()`. `left` by default. |
| `type` | The name given to `Column::type()`, such as `number` or `badge`, or `null`. Turbine only passes it on: your front-end decides how to draw it. |

### Filters

Since Turbine 0.18, each filter carries what a front-end needs to draw it:

| Key | Content |
| --- | --- |
| `title` | The title of the column being filtered. It was always empty before 0.18. |
| `options` | `[{ "value": ..., "label": ... }]` for select, multi-select, and boolean filters. `null` for the others. |
| `operators` | The operators a text filter accepts, in the order given to `operators([...])`. `null` for the other filters. |
| `placeholder` | A string for text filters, `{ "min": ..., "max": ... }` for number filters, or `null`. A text filter without one uses the placeholder of its column. |

What to send back in `filters`, by the `key` of the filter:

| `key` | `value` |
| --- | --- |
| `input_text` | A string, with the operator in `op`: `{ "type": "input_text", "value": "ada", "op": "starts_with" }`. Without a valid `op`, it is `contains`. |
| `select`, `boolean` | The `value` of one option |
| `multi_select` | A list with the `value` of each option |
| `number` | `{ "start": 10, "end": 20 }`. One of them is enough. |
| `date`, `datetime` | `{ "start": "2026-01-01", "end": "2026-01-15 23:59:59" }`. Both are needed, and the end needs the time to include the whole last day. |

- Operators such as `is_empty` and `is_null` need no `value`.
- Only the value and the label of an option leave the server, never the rest of the record. The labels of option groups are not sent.
- A closure given to `dataSource()` runs on every request for the envelope, and all its options go in the JSON. Avoid it for long lists.
- The JSON does not carry the URL of a `FilterMultiSelectAsync`: its `options` are `null`.

## DTO Reference

Every response DTO is `final readonly` (or `readonly` for `ActionDescriptor`), implements `JsonSerializable`, and exposes `->all()` for array access.

| Class | Key Properties |
| --- | --- |
| `GridResponse` | `data` (`array`), `meta` (`MetaResponse`), `columns` (`list<ColumnSchema>`), `filters` (`?list<FilterSchema>`), `actions` (`?array<string, list<ActionDescriptor>>`), `bulkActions` (`?list<ActionDescriptor>`), `unselectable` (`?list<int\|string>`), `rowUrls` (`?array<string, string>`) |
| `MetaResponse` | `pagination` (`PaginationResponse`), `sort` (`SortResponse`), `search` (`?string`), `filters` (`?array`), `filterBuilder` (`?array`), `setup` (`?array`) |
| `PaginationResponse` | `currentPage`, `perPage`, `from`, `to`, `total`, `lastPage`, `nextCursor`, `prevCursor` |
| `SortResponse` | `field`, `direction`, `multiSort`, `sortArray` |
| `ColumnSchema` | `field`, `title`, `sortable`, `searchable`, `hidden`, `sticky`, `align`, `type` |
| `FilterSchema` | `key`, `field`, `column`, `title`, `searchKey`, `searchExamples`, `options`, `operators`, `placeholder` |
| `ActionDescriptor` | `id`, `label`, `icon`, `tag`, `visible`, `disabled`, `attributes`, `confirm` |

```php
$envelope = $grid->envelope($request);

$rows = $envelope->data;
$total = $envelope->meta->pagination->total;
$sortField = $envelope->meta->sort->field;
```
