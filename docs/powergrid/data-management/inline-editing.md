---
title: Inline Editing
description: Edit cells in a popover with built-in type editors, Laravel validation, automatic Eloquent saving, and single-cell refresh.
---

# Inline Editing

[[toc]]

`editable()` turns any cell into a popover editor that validates with Laravel rules, saves directly to your Eloquent model, and re-renders only that cell (via `refreshRowOnEdit()` for full-row updates). Unlike [`editOnClick()`](/powergrid/data-management/editing-data#edit-on-click), no `onPluginUpdated()` handler is needed for Eloquent datasources.

<DataManagementPreview demo="inline-editing" />

## Editors

| Method | Editor | Saved Value |
| --- | --- | --- |
| `editable()` / `editableAsText()` | Text input | `string` |
| `editableAsTextarea()` | Textarea (saves via button) | `string` |
| `editableAsNumber()` | Number input | numeric |
| `editableAsDate()` / `editableAsDateTime()` / `editableAsTime()` | [Flatpickr](/powergrid/configuration-options#flatpickr) or native picker | `Y-m-d` / `Y-m-d H:i` / `H:i` |
| `editableAsCheckbox()` / `editableAsToggle()` | Checkbox / switch (saves on change) | `bool` |
| `editableAsDropdown($options)` / `editableAsMultiSelect($options)` | Single / multi select | value / list |

Options accept `value => label`, `[['value' => ..., 'label' => ...]]`, or a closure evaluated once per render:

```php [app/Livewire/ProductTable.php]
public function columns(): array
{
    return [
        Column::make('Name', 'name')
            ->editable()
            ->rules(['required', 'string', 'max:255']),

        Column::make('Status', 'status')
            ->editableAsDropdown(['draft' => 'Draft', 'published' => 'Published']),

        Column::make('Tags', 'tags')
            ->editableAsMultiSelect(fn () => Tag::pluck('name', 'id'))
            ->saveUsing(fn (Product $p, array $val) => $p->tags()->sync($val)),
    ];
}
```

## Validation, Saving & Permissions

- **Validation (`rules()`):** accepts an array, `|` string, or `fn ($model) => [...]`. Each editor also checks its built-in type unless you call `withoutEditorRules()`. When `required` is omitted, empty values save as `null` for non-text editors (while `editable()` / `editableAsText()` and `editableAsTextarea()` save empty strings `''`).
- **Saving (`saveUsing()`):** Eloquent loads the record through the table's `datasource()` and calls `save()`. Use `saveUsing(fn ($model, $value) => ...)` for relations or computed columns; Collections fall back to [`onPluginUpdated()`](/powergrid/data-management/editing-data#handling-updates) with `$plugin = 'inlineEdit'`.
- **Hooks (`afterEdit()`):** chain `afterEdit(fn ($model, $value) => ...)` on a column, or override `afterEdit($record, $field, $value)` on the component. Chain `refreshRowOnEdit()` when other columns depend on the edited value.
- **Permissions:** pass a `bool` or `fn ($row) => bool` as the first argument to text/number/date/checkbox/toggle editors, or as the **second** argument (after `$options`) to `editableAsDropdown($options, $when)` and `editableAsMultiSelect($options, $when)`, or disable via `Rule::editOnClick($field)->when(...)->disable()`.
