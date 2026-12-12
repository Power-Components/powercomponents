---
title: Tabs
description: Add a themed status-tab strip above the toolbar with query scoping, badges, and icons.
---

# Tabs

[[toc]]

`PowerGrid::tabs()` renders a status-tab strip above the toolbar (`TabsPlugin`). Each tab can scope the dataset and show an automatic row-count badge.

<TableStructurePreview demo="tabs" />

## Setup & Scopes

Register `PowerGrid::tabs()` in `setUp()`. `$activeTab` is a locked Livewire property (switch tabs via `selectTab()`):

```php [app/Livewire/ProductTable.php]
public function setUp(): array
{
    return [
        PowerGrid::header()->showSearchInput(),

        PowerGrid::tabs()
            ->left() // left(), center() (default), right(), or align(...)
            ->add('all', label: 'All', icon: 'squares-2x2')
            ->add('in_stock', label: 'In stock', scope: ['in_stock', true], badge: true)
            ->add('out', label: 'Out of stock', scope: ['in_stock', false])
            ->add('featured', label: 'Featured', badge: 3)
            ->default('all'),
    ];
}
```

### Scope Syntax

`scope` accepts `[column, value]` or `[column, operator, value]` matching a declared column's `dataField` (or `field`):

- `['status', 'new']` → `where('status', '=', 'new')`
- `['status', 'in', ['shipped', 'delivered']]` → `whereIn('status', ...)`
- Allowed operators: `=`, `!=`, `<>`, `<`, `>`, `<=`, `>=`, `like`, `not like`, `in` (runs on Eloquent, Query Builder, and Relation datasources).

## Parameters, Custom Queries & Badges

| `add()` Parameter | Type | Default | Description |
| --- | --- | --- | --- |
| `$key` | `string` | — | Identifier stored in `$activeTab` |
| `$label` | `string` | headline of `$key` | Tab label |
| `$scope` | `?array` | `null` | Built-in query constraint |
| `$badge` | `bool\|int` | `true` | `true` auto-counts rows; `false` hides; `int` sets fixed count |
| `$icon` | `string` | `''` | Icon name (resolved like `Button::icon()`) |
| `$classes` | `string` | `''` | Extra CSS classes on that tab |

Override `tabBadge(string $tab)` for custom counts (or Collection datasources), and `tabQuery(string $tab, mixed $query)` for custom query logic:

```php [app/Livewire/ProductTable.php]
public function tabQuery(string $tab, mixed $query): mixed
{
    return match ($tab) {
        'low_stock' => $query->where('stock', '<', 5),
        default => $query,
    };
}
```

Customize styling per grid via `->classes(['list' => '...', 'tab_active' => '...'])` (slots: `container`, `list`, `tab`, `tab_active`, `tab_inactive`, `badge`, `badge_active`, `badge_inactive`) or via theme tokens (`tabs.*`). Updates stream through the `pg-tabs-{tableName}` [Hot Zone](/powergrid/extending/partials-and-hot-zones).
