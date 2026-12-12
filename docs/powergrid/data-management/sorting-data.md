---
title: Sorting Data
description: Enable column sorting, default sort order, custom callbacks, natural alphanumeric sorting, and multi-column sorting.
---

# Sorting Data

[[toc]]

Chain `sortable()` onto columns to let users sort by clicking column headers.

<DataManagementPreview demo="sorting" />

## Basic & Default Sort

Pass `$dataField` for [custom fields and relationships](/powergrid/table-structure/columns#sortable-column), and set initial `$sortField` / `$sortDirection` (`'id'` and `'asc'` by default):

```php [app/Livewire/ProductTable.php]
public string $sortField = 'name';
public string $sortDirection = 'desc';

public function columns(): array
{
    return [
        Column::make('Product name', 'name')->sortable(),
        Column::make('Category', 'category_name', 'categories.name')->sortable(),
    ];
}
```

## Custom Sort & Natural Sort {#natural-sorting-string-as-number}

- **`sortUsing()`** enables sorting and runs a custom callback (receives `$query` or `Collection`, plus `'asc'|'desc'` — Collections must return the sorted collection).
- **`naturalSort(true)`** enables sorting in natural alphanumeric order (`img1.png, img2.png, img10.png` instead of `img1.png, img10.png, img2.png`). Pass a second argument to qualify the table name.

```php
Column::make('Price', 'price')
    ->sortUsing(fn (Builder $q, string $dir) => $q->orderByRaw("price IS NULL, price {$dir}")),

Column::make('Image', 'image')
    ->naturalSort(true),
```

## Multi-Column Sorting

Set `public bool $multiSort = true;` to initialize multi-column sorting via `$sortArray` (`asc` → `desc` → removed). In the UI, holding <kbd>Shift</kbd> while clicking a sortable header activates multi-sort and adds that column to `$sortArray`; clicking a header without <kbd>Shift</kbd> sets `$multiSort` back to `false` and switches to single-column sorting.
