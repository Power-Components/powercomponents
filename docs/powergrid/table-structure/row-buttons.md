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

## Grouping Buttons in a Menu {#action-groups}

When a row has many actions, put the less used ones in a dropdown menu with `Button::group()`:

```php [app/Livewire/ProductTable.php]
use PowerComponents\LivewirePowerGrid\Button;

public function actions($row): array
{
    return [
        Button::add('edit')
            ->slot('Edit')
            ->route('products.edit', ['product' => $row->id]),

        Button::group([
            Button::add('duplicate')
                ->slot('Duplicate')
                ->dispatch('duplicate', ['id' => $row->id]),

            Button::add('delete')
                ->slot('Delete')
                ->class('text-red-600')
                ->confirm('Delete this product?', danger: true)
                ->dispatch('delete', ['id' => $row->id]),
        ]),
    ];
}
```

<TableStructurePreview demo="action-group" />

The menu opens from a "⋮" button. Add a text or change the icon:

```php
Button::group([/* ... */])
    ->label('More')
    ->icon('icons.dots', ['class' => 'w-4 h-4']),
```

- Each button keeps its own `can()` and [Conditional Rules](/powergrid/table-structure/conditional-rules). Target the buttons by name; the group itself takes no rules.
- When every button of a group is hidden, the row does not show the menu.
- Groups work in `actions()` and in [`header()`](/powergrid/table-structure/bulk-actions).
- The menu works from the keyboard. <kbd>Enter</kbd>, <kbd>Space</kbd> or <kbd>↓</kbd> opens it on the first item, and <kbd>↑</kbd> on the last. <kbd>↑</kbd>, <kbd>↓</kbd>, <kbd>Home</kbd> and <kbd>End</kbd> move between items. <kbd>Esc</kbd> closes it and goes back to the "⋮" button. <kbd>Tab</kbd> closes it.

To restyle the menu, see [Row feature tokens](/powergrid/extending/custom-theme#row-feature-tokens).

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
