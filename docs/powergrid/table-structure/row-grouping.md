---
title: Row Grouping
description: Group table rows under collapsible headers, one per value of a column.
---

# Row Grouping

[[toc]]

Set `$groupBy` to show the rows under one header per value of a column. Users click a header to collapse or expand its rows.

<TableStructurePreview demo="row-grouping" />

## Grouping by a Column

`$groupBy` takes the `field` or the `$dataField` of a column declared in `columns()`:

```php [app/Livewire/ProductTable.php]
use PowerComponents\LivewirePowerGrid\Column;

public string $groupBy = 'category_name';// [!code ++]

public function columns(): array
{
    return [
        Column::make('Name', 'name')->sortable(),
        Column::make('Category', 'category_name', 'categories.name')->sortable(),
    ];
}
```

The header shows the column title and the value, such as "Category: Dessert". Set `$groupDirection` to order the groups from last to first:

```php [app/Livewire/ProductTable.php]
public string $groupDirection = 'desc';
```

- Rows are sorted by the group first, then by the [sort](/powergrid/data-management/sorting-data) the user picks. The column's `$dataField` and `sortUsing()` callback apply to the group too.
- Sorting by the grouped column, from its header, reverses the order of the groups. Its arrow follows `$groupDirection`.
- Grouping happens after pagination. A group that does not fit on one page continues on the next, under its own header. On Eloquent datasources, rows with the same sort value are ordered by the model key, so no row repeats or goes missing between pages.
- Values that differ only in letter case, such as "Dessert" and "dessert", share a group when they are next to each other.
- A `$groupBy` that is not a declared column is ignored.
- Collapsing happens in the browser, without a request. It also hides the open [detail rows](/powergrid/table-structure/detail-row) of the group.

## Header Text

Override `groupLabel()` to change what the header shows. By default it is the value of the field, or `—` when it is empty. A backed enum shows its value, any other enum its name, and HTML or `Stringable` values their text:

```php [app/Livewire/ProductTable.php]
public function groupLabel(object $row): string
{
    return $row->category_name ?: 'No category';
}
```

::: warning
Rows are sorted by the column, not by the label. If two values that are not next to each other return the same label, that header appears more than once.
:::

## Styling

The header reads the `table.group` tokens. See [Row feature tokens](/powergrid/extending/custom-theme#row-feature-tokens).
