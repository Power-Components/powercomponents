---
title: Rendering Partials
description: Trigger selective partial updates using the partials() helper or the #[PartialRender] PHP attribute.
---

# Rendering Partials

[[toc]]

You can tell Partials which fragments to re-render either imperatively with the `partials()` helper or declaratively with the `#[PartialRender]` attribute.

When one or more partials are registered during a Livewire request, the main component render is skipped automatically (`shouldSkipRender()`) unless a full render is forced.

## Registering Partials Manually

Use the global `partials()` helper inside any Livewire action or lifecycle hook to queue one or more fragments:

```php
public function sortBy(string $field): void
{
    $this->sortField = $field;

    partials($this)
        ->partial(
            'table-thead',
            'components.table.thead',
            ['tableName' => $this->tableName],
        )
        ->partial(
            'table-tbody',
            'components.table.tbody',
            ['tableName' => $this->tableName],
        );
}
```

### Method Signature

```php
partials(?Component $component = null)
    ->partial(string $name, string|View $view, array $data = [], ?Component $component = null);
```

- `$name`: must match the `wire:partial="<name>"` attribute in the DOM.
- `$view`: a Blade view name, an `Illuminate\View\View` instance, or a pre-rendered HTML string.
- `$data`: extra variables passed to the view (`$__partial` is injected automatically).

## Attribute-Based Partial Rendering

For straightforward actions that always update a single fragment, attach the `#[PartialRender]` attribute directly to the Livewire method:

```php
use PowerComponents\Partials\Attribute\PartialRender;

#[PartialRender('components.table.tbody', 'table-tbody')]
public function sortBy(string $field): void
{
    $this->sortField = $field;
}
```

For actions that update multiple fragments in a single request, use `partials($this)->partial(...)->partial(...)` instead of stacking `#[PartialRender]` (`PartialRender` is not repeatable on a single method).

::: tip Non-public helper methods
If `#[PartialRender]` is placed on a non-public method invoked through the hook, Partials returns early after queuing the fragment render.
:::
