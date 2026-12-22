---
title: Table Builder
description: Build a PowerGrid table visually, preview it, and copy the generated component code.
aside: false
---

# Table Builder

Pick your columns and options. The preview updates as you type, the **code** tab shows the matching `PowerGridComponent` class, and **Use it** lists the steps to drop it into your app.

<TableBuilder />

The generated class follows the same structure as `php artisan powergrid:create` (see [Create a Table](/powergrid/get-started/create-powergrid-table)). Every option maps to a documented method:

| Builder option | Generated code | Docs |
| --- | --- | --- |
| Sort / Search | `->sortable()`, `->searchable()` | [Columns](/powergrid/table-structure/columns#searchable-column) |
| Filter | `Filter::inputText()`, `Filter::number()`, `Filter::boolean()`, `Filter::datepicker()` | [Filters](/powergrid/table-structure/filters) |
| Edit | `->editable()`, `->editableAsNumber()`, `->editableAsToggle()` | [Inline Editing](/powergrid/data-management/inline-editing) |
| Search, Toggle columns | `PowerGrid::header()->showSearchInput()->showToggleColumns()` | [Header & Footer](/powergrid/table-structure/header-and-footer) |
| Per page, Record count | `PowerGrid::footer()->showPerPage()->showRecordCount()` | [Pagination](/powergrid/table-structure/pagination) |
| Checkboxes | `$this->showCheckBox()` | [Rows](/powergrid/table-structure/rows#checkboxes) |
| Export | `PowerGrid::exportable()` | [Exporting Data](/powergrid/data-management/exporting-data) |
| Edit / Delete buttons | `Button::add()->dispatch()`, `->confirm()` | [Buttons](/powergrid/performance-and-look/buttons) |
