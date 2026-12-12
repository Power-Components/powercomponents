---
title: Ignoring Elements
description: Preserve focused inputs, checkboxes, and Alpine.js state inside updated partials using wire:partial.ignore.
---

# Ignoring Elements (Preserving State)

[[toc]]

Use `wire:partial.ignore` to exclude specific elements inside a `wire:partial` region from being replaced during partial updates. This keeps focused text inputs, cursor positions, scroll state, and local Alpine.js state intact.

## Usage & Key Identification

`wire:partial.ignore` **must** be placed inside a `wire:partial` container on an element with a closing tag (such as `<div>` or `<th>`, rather than a self-closing `<input />`), and should have a unique key so the server can swap in a placeholder and the client bridge can preserve its subtree across morphs.

Partials resolves the placeholder key in this order:

1. Explicit attribute value: `wire:partial.ignore="my-key"` (recommended)
2. `wire:key="..."` on the same element
3. `id="..."` on the same element

If none of those is present, the backend skips placeholder replacement (though the client morph hook still skips elements marked `wire:partial.ignore`).

```blade
<thead wire:partial="table-thead">
    <tr>
        <!-- Identified via id -->
        <th id="select-all-column" wire:partial.ignore>
            <input type="checkbox" x-model="selectAll" />
        </th>
        <th>Name</th>
    </tr>
</thead>
```

```blade
<div wire:partial="table-toolbar">
    <!-- Wrap void inputs in a paired tag with an explicit key -->
    <div wire:partial.ignore="table-search">
        <input wire:model.live="search" />
    </div>
</div>
```

Using explicit keys (for example, `wire:partial.ignore="table-search"`) is the most predictable approach, especially inside loops:

```blade
@foreach($__partial->users as $user)
    <div wire:key="user-{{ $user->id }}">
        <div @if($loop->first) wire:partial.ignore="first-user-bio" @endif>
            {{ $user->bio }}
        </div>
    </div>
@endforeach
```

## How It Works

1. **Backend:** When rendering a partial, `PartialsHook` replaces the inner content of any `wire:partial.ignore` element with a lightweight placeholder (`<!--PARTIAL:IGNORE:key-->`), keeping the response payload tiny.
2. **Frontend capture:** Before morphing the fragment, the JavaScript bridge captures the live DOM state of each ignored element.
3. **Morphing:** During DOM morphing, the ignored element is skipped instead of overwritten, and its preserved DOM subtree is restored.
4. **State preserved:** Event listeners, input focus, typed text, and Alpine.js reactive data remain untouched because the DOM node is never destroyed.
