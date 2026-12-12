---
title: Bulk Actions
description: Enable row checkboxes, add header action buttons with live selection counts, and handle bulk operations cleanly.
---

# Bulk Actions

[[toc]]

Select rows with [checkboxes](/powergrid/table-structure/rows#checkboxes) and trigger batch operations from header [`Button`](/powergrid/performance-and-look/buttons) actions.

<TableStructurePreview demo="bulk-actions" />

## Enable Checkboxes & Header Buttons {#enable-checkboxes}

Call `$this->showCheckBox()` in `setUp()` (defaults to `id`) and return header `Button` instances from `header()`. Include [`$this->tableName`](/powergrid/performance-and-look/table-reference-name) in dispatched event names so multiple tables on the same page stay isolated:

```php [app/Livewire/ProductTable.php]
use PowerComponents\LivewirePowerGrid\Button;

public function setUp(): array
{
    $this->showCheckBox();

    return [
        PowerGrid::header()->showSearchInput(),
    ];
}

public function header(): array
{
    return [
        Button::add('bulk-delete')
            ->slot('Delete Selected (<span x-text="window.pgBulkActions.count(\'' . $this->tableName . '\')"></span>)')
            ->class('rounded-md bg-red-600 px-3 py-2 text-white hover:bg-red-700')
            ->dispatch('bulkDelete.' . $this->tableName, []),
    ];
}
```

- "Select all" checks every selectable row on the current page in the browser while preserving selections from other pages; unticking clears the full selection.
- Rows hidden or disabled via `Rule::checkbox()` are skipped by "Select all".
- Header buttons have no default CSS — set `class()`, control position with `order()`, and toggle visibility with [`can()`](/powergrid/performance-and-look/buttons#can).

## Handling the Bulk Event {#handling-the-bulk-event}

Listen with Livewire `#[On]` and process `$this->checkboxValues` (or `$this->checkedValues()`):

```php [app/Livewire/ProductTable.php]
use App\Models\Product;
use Livewire\Attributes\On;

#[On('bulkDelete.{tableName}')]
public function bulkDelete(): void
{
    if ($this->checkboxValues === []) {
        return;
    }

    Product::destroy($this->checkboxValues);

    $this->checkboxValues = [];
    $this->checkboxAll = false;
    $this->js("window.pgBulkActions.clear('{$this->tableName}')");
}
```

- Always read IDs from `$this->checkboxValues` on the server (treat `window.pgBulkActions.get(tableName)` as UI-only state).
- Use `window.pgBulkActions.clear(tableName)` or `clearAll()` in JS to reset the client counter.

## Skip Grid Re-render

When an action does not modify visible rows (for instance, dispatching a queued export job or opening a modal), call `$this->skipGridRender()` to avoid re-querying the datasource:

```php
#[On('bulkExport.{tableName}')]
public function bulkExport(): void
{
    ExportProducts::dispatch($this->checkboxValues);

    $this->skipGridRender();
}
```
