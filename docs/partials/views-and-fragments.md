---
title: Views & Fragments
description: Mark DOM fragments with wire:partial and share Blade views between full renders and isolated partial updates using $__partial.
---

# Views & Fragments

[[toc]]

## What Is a Partial

A **partial** is a named DOM fragment explicitly marked for selective updates with `wire:partial="<name>"`. During an interaction that targets that partial, only the HTML for that fragment is rendered on the server and sent over the wire.

## Structuring Your Views

Partials work best when each `wire:partial` region is its own single-root Blade file or anonymous Blade component (for example, wrapping `<tbody>` inside `tbody.blade.php` itself). That lets the exact same template render both on the initial page load and during subsequent partial updates without losing the `wire:partial` root attribute when Livewire morphs the element.

```blade [resources/views/components/table/index.blade.php]
<div>
    <table>
        <x-table.thead :__partial="$this" />
        <x-table.tbody :__partial="$this" />
    </table>
</div>
```

## Understanding `$this` vs `$__partial`

When a Livewire component renders normally (initial page load or a full Livewire update), `$this` refers to the Livewire component instance.

During a **partial update**, however, the fragment view is rendered in isolation outside the main component template, so `$this` inside a Blade component refers to the Blade component class rather than your Livewire component. To bridge this, `power-components/partials` automatically injects the Livewire component instance as `$__partial`.

Follow this convention in every partial sub-view so it works in both contexts:

1. Declare `@props(['__partial'])` at the top of the Blade component.
2. Pass `:__partial="$this"` from the parent Livewire view.
3. Read component properties and computed values from `$__partial` instead of `$this`.

```blade [resources/views/components/table/tbody.blade.php]
@props(['__partial'])

<tbody wire:partial="table-tbody">
    @foreach($__partial->users as $user)
        <tr wire:key="user-{{ $user->id }}">
            <td>{{ $user->id }}</td>
            <td>{{ $user->name }}</td>
        </tr>
    @endforeach
</tbody>
```

If the rendered HTML fragment does not already contain `wire:partial="<name>"`, Partials injects it onto the first root element of the returned HTML — so always give each partial view a single root element that matches the region being replaced.
