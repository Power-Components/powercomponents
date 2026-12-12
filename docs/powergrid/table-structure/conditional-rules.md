---
title: Conditional Rules
description: Apply server-side conditional styles, visibility, disabled states, and overrides per row, button, checkbox, radio, or toggleable cell.
---

# Conditional Action Rules

[[toc]]

Use `actionRules()` to dynamically style, hide, disable, or customize rows, row buttons, checkboxes, radios, toggle switches, and detail toggles based on row or loop state.

<TableStructurePreview demo="conditional-rules" />

## Defining Rules

Each Rule targets one element (`Rule::button($name)`, `Rule::rows()`, `Rule::checkbox()`, `Rule::radio()`, `Rule::toggleable($field)`), takes **one** condition (`when()` — or `loop()`, `firstOnPage()`, `lastOnPage()`, `alternating()` on `Rule::rows()`), and chains one or more modifiers:

```php [app/Livewire/ProductTable.php]
use PowerComponents\LivewirePowerGrid\Facades\Rule;

public function actionRules($row): array
{
    return [
        Rule::button('order-product')
            ->when(fn ($p) => $p->price < 100)
            ->slot('Order NOW!')
            ->setAttribute('class', '!bg-amber-400'),

        Rule::button('order-product')
            ->when(fn ($p) => $p->in_stock === false)
            ->hide(),

        Rule::checkbox()
            ->when(fn ($p) => $p->in_stock === false)
            ->hide(),

        Rule::rows()
            ->when(fn ($p) => $p->in_stock === false)
            ->setAttribute('class', '!bg-red-50'),
    ];
}
```

- Combining two conditions on the same Rule throws `InvalidArgumentException`.
- `actionRules()` only applies to **row** buttons. Hide header buttons with [`Button::can()`](/powergrid/performance-and-look/buttons#can).

## Modifiers {#modifiers}

| Target | Modifier | Effect |
| --- | --- | --- |
| `button`, `checkbox`, `radio` | `hide()` / `disable()` | Hides or disables the element (skipped by "Select all") |
| `toggleable` | `hide()` / `show()` | Hides or shows a single toggleable switch |
| `button` | `slot(string $text)` | Replaces button label |
| `button` | `dispatch(string $event, array $params)` | Sets `wire:click="$dispatch(...)"` |
| `button` | `bladeComponent(string $view, array $params)` | Replaces button with a Blade component |
| `button`, `rows`, `checkbox`, `radio` | `setAttribute(string $attr, string $val)` | Sets HTML attribute (stackable on buttons; use separate `Rule::rows()` for multiple row attributes) |
| `rows` | `hideToggleable()` / `showToggleable()` {#hidetoggleable} | Shows or hides [Toggleable](/powergrid/data-management/editing-data#toggleable) switches on the row |
| `rows` | `disableEditOnClick()` / `enableEditOnClick()` | Enables or disables [Edit On Click](/powergrid/data-management/editing-data#edit-on-click) on the row |
| `rows` | `hideToggleDetail()` / `showToggleDetail()` | Shows or hides the [Detail Row](/powergrid/table-structure/detail-row) icon |
| `rows` | `detailView(string $view, array $options)` {#detailview} | Overrides the Detail Row view and options for matching rows |

<a id="showtoggleable"></a>

### Loop Conditions & Targeted Helpers {#toggleable-column}

```php
// Style alternating rows on the current page
Rule::rows()
    ->alternating() // or firstOnPage(), lastOnPage(), loop(fn ($loop) => $loop->index % 2)
    ->setAttribute('class', '!bg-zinc-50');

// Hide a single toggleable column (use ->show() to reveal)
Rule::toggleable('in_stock')
    ->when(fn ($p) => $p->trashed())
    ->hide();

// Disable radio buttons for unavailable rows
Rule::radio()
    ->when(fn ($p) => ! $p->in_stock)
    ->disable();
```

## Performance & Formatting

- To format cell **values** (currency, labels, HTML), use [Custom Fields](/powergrid/data-management/formatting-data#transforming-data) instead of Action Rules.
- For heavy per-row button markup, prefer [`actionsFromView()`](/powergrid/table-structure/row-buttons#actions-from-blade-view), [`Button::can()`](/powergrid/performance-and-look/buttons#can), or [`Button::view()`](/powergrid/table-structure/row-buttons#custom-button-view).
