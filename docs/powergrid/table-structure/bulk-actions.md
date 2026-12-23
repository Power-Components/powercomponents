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

- The header checkbox ticks every selectable row on the current page and keeps the selection of other pages. Unticking it clears the full selection.
- Rows hidden or disabled via [`Rule::checkbox()`](/powergrid/table-structure/conditional-rules) are never selected.
- Header buttons have no default CSS — set `class()`, control position with `order()`, and toggle visibility with [`can()`](/powergrid/performance-and-look/buttons#can).

## Selecting Every Page {#selecting-every-page}

When the whole page is ticked and there are more pages, a banner offers to select every record: "Select all 1,250 records". It covers what the current search, filters, tab, and soft-delete mode match.

- `window.pgBulkActions.count(tableName)` returns the full total, not only the rows of the visited pages.
- "Clear selection" empties everything. Unticking a row leaves this mode and keeps the other ticked rows.
- Changing the search, a filter, the Filter Builder, the tab, or the soft-delete mode ends this mode, because it was made for other records.
- [Export selected](/powergrid/data-management/exporting-data) exports every selected record.

No setup is needed besides `showCheckBox()`, but your bulk actions must read the selection as shown below.

## Handling the Bulk Event {#handling-the-bulk-event}

Listen with Livewire `#[On]` and act on `$this->selectedRecordsQuery()`:

```php [app/Livewire/ProductTable.php]
use Livewire\Attributes\On;

#[On('bulkDelete.{tableName}')]
public function bulkDelete(): void
{
    $this->selectedRecordsQuery()?->delete();

    $this->clearSelection();
}
```

| Method | Returns |
| ------ | ------- |
| `selectedRecordsQuery()` | A query for the selected records, without sorting or pagination. `null` for collection and array datasources. |
| `selectedKeys()` | The checkbox attribute (`id` by default) of every selected record, for any datasource. |
| `allRecordsSelected()` | `true` while every page is selected. |
| `clearSelection()` | Clears the ticked rows, the "all records" mode, and the counter. |

::: warning
Do not read `$this->checkboxValues` or `checkedValues()` in a bulk action. They only hold the ticked rows of the pages the user visited, so after "Select all" the action would miss the other records. They also keep ticked rows that the current search or filters hide.
:::

- `selectedRecordsQuery()` and `selectedKeys()` return the same records. Neither includes ticked rows that the current search or filters hide. Those rows stay ticked and count again when the search or filter is cleared.
- `delete()` and `update()` on a query do not fire model events. When you need them, load the models, for example with `Product::destroy($this->selectedKeys())`.
- On large tables prefer `selectedRecordsQuery()`: `selectedKeys()` loads every key into memory.
- If the table defines `actionRules()`, "Select all" and each of these reads go through every matching record to find the blocked ones. Expect a few seconds on tables with around 100,000 records.
- Treat `window.pgBulkActions.get(tableName)` as UI-only state.

## Skip Grid Re-render

When an action does not modify visible rows (for instance, dispatching a queued export job or opening a modal), call `$this->skipGridRender()` to avoid re-querying the datasource:

```php
#[On('bulkExport.{tableName}')]
public function bulkExport(): void
{
    ExportProducts::dispatch($this->selectedKeys());

    $this->skipGridRender();
}
```
