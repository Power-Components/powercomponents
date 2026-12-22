---
title: Request & Response Envelope
description: The HTTP request contract and typed JSON response DTOs returned by Turbine.
---

# Request & Response Envelope

[[toc]]

Turbine enforces a strict separation between **client state** (coming from HTTP query parameters or request body) and **server configuration** (primary keys, table names, export flags, and security rules).

## The Request Contract

When you call `->fromRequest($request)` (or `->fromRequest($request, 'custom_key')`), Turbine reads client state from the `turbine` input key (or flat top-level query keys for `search`, `sortField`, `sortDirection`, `filters`, `sortArray`, and `filterBuilder`) and ignores any non-client keys.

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
      "per_page": 15,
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
      "name": { "type": "input_text", "value": "ada" }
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
      "sticky": null
    }
  ],
  "filters": [
    {
      "key": "input_text",
      "field": "name",
      "column": "name",
      "title": "",
      "searchKey": null,
      "searchExamples": []
    }
  ],
  "actions": {
    "1": [
      {
        "id": "edit",
        "label": "Edit",
        "icon": "",
        "tag": "a",
        "visible": true,
        "disabled": false,
        "attributes": {
          "event": { "type": "link", "href": "/users/1/edit", "target": "_self" }
        }
      }
    ]
  }
}
```

## DTO Reference

Every response DTO is `final readonly` (or `readonly` for `ActionDescriptor`), implements `JsonSerializable`, and exposes `->all()` for array access.

| Class | Key Properties |
| --- | --- |
| `GridResponse` | `data` (`array`), `meta` (`MetaResponse`), `columns` (`list<ColumnSchema>`), `filters` (`?list<FilterSchema>`), `actions` (`?array<string, list<ActionDescriptor>>`) |
| `MetaResponse` | `pagination` (`PaginationResponse`), `sort` (`SortResponse`), `search` (`?string`), `filters` (`?array`), `filterBuilder` (`?array`), `setup` (`?array`) |
| `PaginationResponse` | `currentPage`, `perPage`, `from`, `to`, `total`, `lastPage`, `nextCursor`, `prevCursor` |
| `SortResponse` | `field`, `direction`, `multiSort`, `sortArray` |
| `ColumnSchema` | `field`, `title`, `sortable`, `searchable`, `hidden`, `sticky` |
| `FilterSchema` | `key`, `field`, `column`, `title`, `searchKey`, `searchExamples` |
| `ActionDescriptor` | `id`, `label`, `icon`, `tag`, `visible`, `disabled`, `attributes` |

```php
$envelope = $grid->envelope($request);

$rows = $envelope->data;
$total = $envelope->meta->pagination->total;
$sortField = $envelope->meta->sort->field;
```
