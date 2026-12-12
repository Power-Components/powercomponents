---
title: Detail Row
description: Expand table rows inline to render a Blade detail view with record data and custom options.
---

# Detail Row

[[toc]]

Detail Row expands a table row to render a Blade view **inline** inside `<tbody>` (not a nested Livewire component). The view receives `$row`, `$id`, and `$options`.

## Enabling Detail Row

Call `PowerGrid::detail()` inside `setUp()`, passing the Blade view name, optional `params()`, and `showCollapseIcon()`:

<DetailRowPreview />

```php [app/Livewire/ProductTable.php]
public function setUp(): array
{
    return [
        PowerGrid::detail()
            ->view('components.detail')
            ->showCollapseIcon() // optional custom icon view: ->showCollapseIcon('icons.chevron')
            ->params(['currency' => 'USD']),
    ];
}
```

```blade [resources/views/components/detail.blade.php]
<div>
    <div>ID: {{ $id }}</div>
    <div>{{ $row->name }}</div>
    <div>@json($options)</div>
</div>
```

| Method | Description |
| --- | --- |
| `view(string $view)` | Blade view rendered inside the expanded row |
| `showCollapseIcon(?string $viewIcon = null)` | Shows the toggle chevron column (or a custom icon view) |
| `params(array $params)` | Extra data injected into the view as `$options` |
| `singleExpand()` | Allows only one expanded row at a time |

- **Toggle from an Action button:** Omit `showCollapseIcon()` and use [`Button::toggleDetail()`](/powergrid/performance-and-look/buttons#toggledetail) inside `actions()`.
- **Per-row view or visibility:** Use [`Rule::rows()->detailView()`](/powergrid/table-structure/conditional-rules#detailview) or `showToggleDetail()` / `hideToggleDetail()`.

## Single Expanded Row

By default, multiple rows can stay expanded at once. Chain `singleExpand()` so opening a new row automatically collapses the previous one:

<DetailRowPreview single-expand />

```php [app/Livewire/ProductTable.php]
public function setUp(): array
{
    return [
        PowerGrid::detail()
            ->view('components.detail')
            ->showCollapseIcon()
            ->singleExpand(), // [!code ++]
    ];
}
```
