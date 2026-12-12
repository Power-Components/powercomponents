---
title: Row Buttons
description: Render server-side action buttons or custom Blade views in each table row.
---

# Row Buttons

[[toc]]

Define per-row action buttons in `actions($row)` and place them in your table by adding a [`Column::action()`](/powergrid/table-structure/columns#action-column) in `columns()`. All `Button` styling and event helpers live on the [`Button` class](/powergrid/performance-and-look/buttons).

<TableStructurePreview demo="row-buttons" />

## Defining Row Buttons

```php [app/Livewire/ProductTable.php]
use PowerComponents\LivewirePowerGrid\Button;

public function actions($row): array
{
    return [
        Button::add('edit-stock')
            ->slot('Edit <strong>' . e($row->name) . '</strong>')
            ->class('bg-indigo-500 text-white')
            ->dispatch('clickToEdit', ['productId' => $row->id]),

        Button::add('order')
            ->slot('Order')
            ->class('bg-amber-500 text-zinc-900')
            ->can(fn ($row) => $row->in_stock)
            ->dispatch('orderProduct', ['id' => $row->id]),
    ];
}
```

- Use [`can()`](/powergrid/performance-and-look/buttons#can) (`bool` or closure) to hide a button on specific rows, or [Conditional Rules](/powergrid/table-structure/conditional-rules) for dynamic captions, attributes, and disabled states.

## Custom Button & Cell Views

### Custom Button View {#custom-button-view}

Replace **one** button with a Blade view using `view()`. The view receives `$action` and `$row`:

```php
Button::add('edit')->view('components.tables.edit-button'),
```

### Actions From Blade View {#actions-from-blade-view}

Replace (or extend) the entire [Action Column](/powergrid/table-structure/columns#action-column) cell by returning a `View` from `actionsFromView($row)`:

::: code-group

```php [app/Livewire/ProductTable.php]
public function actionsFromView($row): \Illuminate\View\View
{
    return view('actions-view', ['row' => $row]);
}
```

```blade [resources/views/actions-view.blade.php]
<div>
    @if ($row->in_stock)
        <button>Order now</button>
    @else
        <span class="text-zinc-400">Out of stock</span>
    @endif
</div>
```

:::

For header buttons that act on selected checkboxes, see [Bulk Actions](/powergrid/table-structure/bulk-actions).
