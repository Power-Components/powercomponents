---
title: Table Rows
description: Enhance row interactivity. Add expandable detail rows, checkboxes, radio buttons, and action buttons to create a rich user experience.
---

# Table Rows

[[toc]]

## Checkboxes

Call `showCheckBox()` in `setUp()`. By default it uses the field `id`. Pass another attribute name when needed.

The ticked rows of the visited pages are in `$this->checkboxValues`. To act on the selection, which can also cover every page, read `selectedKeys()` or `selectedRecordsQuery()`. See [Bulk Actions](/powergrid/table-structure/bulk-actions#handling-the-bulk-event).

```php [app/Livewire/ProductTable.php]
use PowerComponents\LivewirePowerGrid\PowerGridComponent;

class ProductTable extends PowerGridComponent
{
    public function setUp(): array
    {
        $this->showCheckBox();// [!code ++]

        return [];
    }
}
```

```php [app/Livewire/ProductTable.php]
$this->showCheckBox('uuid');
```

## Radio Buttons

Call `showRadioButton()` in `setUp()`. By default it uses the field `id`. The selected value is `$this->selectedRow`.

```php [app/Livewire/ProductTable.php]
use PowerComponents\LivewirePowerGrid\PowerGridComponent;

class ProductTable extends PowerGridComponent
{
    public function setUp(): array
    {
        $this->showRadioButton();// [!code ++]

        return [];
    }
}
```

```php [app/Livewire/ProductTable.php]
$this->showRadioButton('uuid');
```

<TableStructurePreview demo="selection" />

## Clickable Rows

Return a URL from `rowUrl()` to open it when the user clicks the row. Return `null` to leave a row without a link:

```php [app/Livewire/ProductTable.php]
public function rowUrl(object $row): ?string
{
    return $row->is_archived ? null : route('products.edit', $row->id);
}
```

<TableStructurePreview demo="row-url" />

- Links, buttons, inputs, labels, and elements with `wire:click` or `x-on:click` keep their own click. Add `data-pg-row-link-ignore` to any other element that must not open the row.
- Selecting text in the row does not open it.
- <kbd>Ctrl</kbd>/<kbd>Cmd</kbd> + click and middle click open a new tab.
- Rows can be focused with <kbd>Tab</kbd>, and <kbd>Enter</kbd> opens the focused row.
- Only `http` and `https` URLs are opened. The page loads in full, without `wire:navigate`.

::: tip
`rowUrl()` only decides where the click goes. Authorize the access in the destination route as well.
:::

The cursor and the focus outline come from the `table.layout.tr_clickable` token.

## Image in Cell

See [Formatting Data - Image](/powergrid/data-management/formatting-data#image).

## Cell Data Formatting

See [Custom Fields](/powergrid/data-management/formatting-data#transforming-data) and [Formatting Data Examples](/powergrid/data-management/formatting-data#formatting-common-data-types).

## Summary row

See [Summarizing Data](/powergrid/data-management/summarizing-data).

## Toggle Switch

See [Toggleable](/powergrid/data-management/editing-data#toggleable).

## Inline Editing

See [Edit On Click](/powergrid/data-management/editing-data#edit-on-click).

## Dropdown Menu

See [Dropdown Menu](/powergrid/data-management/formatting-data#dropdown-menu).

## Buttons

See [Row Buttons](/powergrid/table-structure/row-buttons).

## Conditionally Show/Hide Controls

See [Conditional Rules](/powergrid/table-structure/conditional-rules).

## Grouped Rows

See [Row Grouping](/powergrid/table-structure/row-grouping).

## Collapsible Rows

See [Detail Row](/powergrid/table-structure/detail-row).

## Multi-row Bulk Actions

See [Bulk Actions](/powergrid/table-structure/bulk-actions).
