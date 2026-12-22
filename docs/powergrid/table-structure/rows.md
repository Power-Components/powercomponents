---
title: Table Rows
description: Enhance row interactivity. Add expandable detail rows, checkboxes, radio buttons, and action buttons to create a rich user experience.
---

# Table Rows

[[toc]]

## Checkboxes

Call `showCheckBox()` in `setUp()`. By default it uses the field `id`. Pass another attribute name when needed.

Selected values are in `$this->checkboxValues` (also via `checkedValues()`). For header buttons that act on the selection, see [Bulk Actions](/powergrid/table-structure/bulk-actions).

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

## Collapsible Rows

See [Detail Row](/powergrid/table-structure/detail-row).

## Multi-row Bulk Actions

See [Bulk Actions](/powergrid/table-structure/bulk-actions).
