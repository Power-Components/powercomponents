---
title: Editing Data
description: Add click-to-edit inputs and boolean toggle switches that report updates to onPluginUpdated().
---

# Editing Data

[[toc]]

`editOnClick()` and `toggleable()` are cell plugins that dispatch updates to `onPluginUpdated()` so you can persist changes to any datasource (Eloquent, API, Collection).

::: tip Zero-boilerplate Eloquent saving
To validate and save automatically to Eloquent models with popovers, pickers, and selects, use [Inline Editing](/powergrid/data-management/inline-editing) (`editable()`).
:::

<DataManagementPreview demo="editing" />

## Edit on Click {#edit-on-click}

Turns the cell into an inline editable field (<kbd>Enter</kbd> submits, <kbd>Esc</kbd> cancels). For custom fields, pass the underlying database column as `$dataField`:

```php [app/Livewire/ProductTable.php]
Column::make('Price (EUR)', 'price_in_eur', 'price')
    ->editOnClick(
        hasPermission: auth()->check(),
        fallback: '€0,00',
        saveOnMouseOut: false,
    ),
```

| Parameter | Description | Default |
| --- | --- | --- |
| `(bool) $hasPermission` | Allows editing when `true` | `true` |
| `(string) $dataField` | Overrides the column `dataField` sent on save | `''` |
| `(?string) $fallback` | Placeholder displayed for empty values | `null` |
| `(bool) $saveOnMouseOut` | Submits when clicking outside the cell | `false` |

## Toggleable {#toggleable}

Renders a boolean switch (or Yes/No text when `hasPermission` is `false`). Not supported on dot-notation relationship fields:

```php [app/Livewire/ProductTable.php]
Column::make('In Stock', 'in_stock')
    ->toggleable(
        hasPermission: auth()->check(),
        trueLabel: 'Yes',
        falseLabel: 'No',
    ),
```

## Handling Updates {#handling-updates}

Both plugins call `onPluginUpdated(string $plugin, string $event, array $params)` with `$plugin` (`'editable'` or `'toggleable'`), `$event` (`'updated'`), and `$params` (`['id', 'field', 'value']`):

```php [app/Livewire/ProductTable.php]
public function onPluginUpdated(string $plugin, string $event, array $params): void
{
    if (! in_array($plugin, ['editable', 'toggleable'])) {
        return;
    }

    Product::query()->find($params['id'])->update([
        $params['field'] => $params['value'],
    ]);

    // Optional: call $this->fetchDatasource() to reload rows, or $this->skipRender() to skip re-render
}
```

- [Validate](/powergrid/data-management/validating-data) user input before saving.
- For custom formatted fields without a `$dataField`, parse the submitted value back before updating the model.
- To refresh a table from another Livewire component, dispatch `pg:eventRefresh-{tableName}`.
