---
title: Actions & Conditional Rules
description: Define per-row buttons with the Button DSL and evaluate server-side conditional rules per row, action, or cell.
---

# Actions & Conditional Rules

[[toc]]

Turbine resolves row actions and conditional UI modifiers on the server so authorization and business rules never leak or duplicate onto the client.

## Row Actions (`Button` DSL)

Return an array of `PowerComponents\Turbine\Button` instances from `->actions()`:

```php
use PowerComponents\Turbine\Button;

Turbine::make()
    ->actions(fn (User $user) => [
        Button::add('edit')
            ->slot('Edit')
            ->route('users.edit', ['user' => $user->id]),

        Button::add('delete')
            ->slot('Delete')
            ->dispatch('deleteUser', ['id' => $user->id])
            ->confirm('Are you sure you want to delete this user?'),
    ]);
```

### Resolved `ActionDescriptor`

In `GridResponse::$actions` (keyed by row primary key), each `Button` resolves into an `ActionDescriptor`:

```php
$descriptor = $envelope->actions['1'][0];

$descriptor->id;         // 'edit'
$descriptor->label;      // 'Edit'
$descriptor->icon;       // null or icon name
$descriptor->tag;        // 'a' (for route/link) or 'button'
$descriptor->visible;    // true
$descriptor->disabled;   // false
$descriptor->attributes; // ['event' => ['type' => 'link', 'href' => '/users/1/edit', 'target' => '_self']]
$descriptor->confirm;    // null, or ['message' => '...', 'prompt' => null]
```

For dispatch actions, `attributes['event']` contains the structured intent (`['type' => 'dispatch', 'event' => 'deleteUser', 'params' => ['id' => 1]]`), and `ActionsResolver` strips any `wire:*` keys from `attributes` so the envelope stays framework-agnostic.

Supported event types: `link`, `dispatch`, `dispatchTo`, `dispatchSelf`, `parent`, `modal`, `toggleDetail`, and `call`.

`disable()` on the button, or a rule that sets the `disabled` attribute, arrives as `disabled: true`. Before Turbine 0.19 it was always `false`.

## Row Address

`rowUrl()` gives the address a row opens when the user clicks it, or `null` for a row without one. Added in Turbine 0.19.

```php
Turbine::make()
    ->rowUrl(fn (User $user) => $user->is_archived ? null : route('users.show', $user));
```

The addresses arrive in `rowUrls`, keyed by row primary key like `actions`. The key is left out when no row of the page has one:

```json
"rowUrls": { "1": "/users/1", "3": "/users/3" }
```

Only `http`, `https`, and relative addresses are sent, because an address may hold what a user typed and `javascript:` would run it. The address only says where the click goes: authorize the access in that route too.

## Conditional Rules

Apply server-side rules per row, button, checkbox, radio button, or inline-editable cell using `->actionRules()`:

```php
use PowerComponents\Turbine\Components\Rules\{
    RuleActions,
    RuleCheckbox,
    RuleRows,
};

Turbine::make()
    ->actionRules(fn (User $user) => [
        // Hide the delete button for admin users
        (new RuleActions('delete'))
            ->when(fn (User $u) => $u->is_admin)
            ->hide(),

        // Customize label and attributes for archived users
        (new RuleActions('edit'))
            ->when(fn (User $u) => $u->archived_at !== null)
            ->slot('Archived')
            ->setAttribute('class', 'opacity-50'),

        // Highlight admin rows
        (new RuleRows())
            ->when(fn (User $u) => $u->is_admin)
            ->setAttribute('class', 'bg-amber-50'),

        // Disable bulk-selection checkboxes for system accounts
        (new RuleCheckbox())
            ->when(fn (User $u) => $u->is_system)
            ->disable(),
    ]);
```

### Supported Rule Targets

| Rule Class | Target | Common Modifiers |
| --- | --- | --- |
| `RuleActions` | Named button (`new RuleActions('delete')`) | `hide()`, `slot()`, `setAttribute()`, `bladeComponent()` |
| `RuleRows` | Entire table row | `setAttribute()`, `detailView()`, `showToggleable()`, `hideToggleable()`, `enableEditOnClick()`, `disableEditOnClick()`, `showToggleDetail()`, `hideToggleDetail()`, `firstOnPage()`, `lastOnPage()`, `alternating()` |
| `RuleCheckbox` | [Bulk selection](/turbine/bulk-actions) checkbox | `hide()`, `disable()`, `setAttribute()` |
| `RuleRadio` | Row radio input | `hide()`, `disable()`, `setAttribute()` |
| `RuleToggleable` | Toggleable column (`new RuleToggleable('in_stock')`) | `hide()`, `show()` |
| `RuleEditOnClick` | Inline editable column (`new RuleEditOnClick('name')`) | `disable()`, `enable()` |
