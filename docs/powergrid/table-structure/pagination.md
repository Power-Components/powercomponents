---
title: Pagination
description: Configure per-page limits, record counts, cursor pagination, URL page keys, and custom pagination views.
---

# Pagination

[[toc]]

Chain pagination controls onto `PowerGrid::footer()` inside `setUp()`.

<TableStructurePreview demo="pagination" />

## Per-Page Controls & Disabling

```php [app/Livewire/ProductTable.php]
public function setUp(): array
{
    return [
        PowerGrid::footer()
            ->showPerPage(perPage: 10, perPageValues: [10, 25, 50, 100, 0])
            ->showRecordCount(mode: 'full'),
    ];
}
```

- `$perPage` defaults to `10` (`$perPageValues` defaults to `[10, 25, 50, 100, 0]`, where `0` = *Show all*; missing `$perPage` is auto-added).
- Without `showPerPage()`, rows are still paginated at 10 per page. To disable pagination and render all rows on one page, pass `showPerPage(perPage: 0, perPageValues: [0])`.
- `config('livewire-powergrid.max_per_page')` (default `1000`, `0` = unlimited) caps maximum rows per request. See [Max Per Page](/powergrid/configuration-options#max-per-page).

## Record Count {#record-count}

| Mode | Output |
| --- | --- |
| `full` | *Showing 1 to 10 of 100 Results* |
| `short` | *1 - 10 \| 100* |
| `min` | *1 - 10* |

## Cursor Pagination

Chain `cursorPagination()` on `PowerGrid::footer()` to page with Laravel's [cursor paginator](https://laravel.com/docs/pagination#cursor-pagination) — deep pages stay fast without running a `COUNT(*)` query.

```php [app/Livewire/ProductTable.php]
PowerGrid::footer()
    ->showPerPage(perPage: 25, perPageValues: [25, 50, 100])
    ->cursorPagination(),
```

- Displays **Previous** and **Next** only (no page numbers or record count).
- Appends the primary key as a deterministic tie-breaker sort; changing sort resets to page 1.
- Applies to Eloquent and Query Builder datasources (Collection, [Scout](/powergrid/data-management/searching-data#laravel-scout), and `0` / "All" fall back to offset pagination).
- Sort columns must not contain `null` values, and expression sorts must be aliased in `select`.

## URL Page Parameter {#url-page-parameter}

Use `pageName()` when multiple tables share a page (`?productPage=2&userPage=5`). Non-alphanumeric characters are stripped:

::: code-group

```php [ProductTable.php]
PowerGrid::footer()->pageName('productPage'),
```

```php [UserTable.php]
PowerGrid::footer()->pageName('userPage'),
```

:::

## Custom Pagination Component {#custom-pagination-component}

Pass a custom Blade view to `pagination()`. The view receives `$perPage`, `$perPageValues`, and `$paginator` (for cursor mode, link buttons with `$paginator->nextCursor()?->encode()` and `$paginator->getCursorName()`):

```php
PowerGrid::footer()
    ->showPerPage(25)
    ->showRecordCount()
    ->pagination(viewPath: 'components.pagination'),
```
