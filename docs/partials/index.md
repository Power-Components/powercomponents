---
title: Livewire Partials Documentation
description: Surgical DOM fragment updates for Livewire 4 components.
---

# Livewire Partials

[[toc]]

**Partials** gives Livewire 4 a structured and explicit way to update only the DOM fragments that actually changed instead of morphing an entire component tree. It works standalone in any Livewire 4 component, or automatically inside [PowerGrid](/powergrid/).

## Performance Impact

<PartialsDiffPreview />

Reference benchmark measured on a 100-row table, per interaction:

| Metric | Standard Livewire | With Partials | Improvement |
| --- | --- | --- | --- |
| **Payload Size** | ~18.5 KB | ~4.2 KB | **77% smaller** |
| **Network Transfer** | Full component HTML | Only updated fragment | **60–80% less data** |
| **Response Time** | ~45–65 ms | ~25–35 ms | **~40% faster** |
| **DOM Updates** | Entire component morphed | Targeted elements only | **Minimal reflow** |
| **User Experience** | Input focus lost, scroll jumps | Focus preserved, smooth updates | **Better UX** |

> For a 1,000-row table, payload savings reach **~95%** (~180 KB down to ~8 KB).

## Requirements

- PHP 8.2+
- Livewire `^4.0`

## Installation

```bash
composer require power-components/partials
```

### JavaScript Setup

Import the package JavaScript once in your application entrypoint:

```javascript [resources/js/app.js]
import '../../../vendor/power-components/partials/resources/js/index.js'
```

### Configuration

Optionally publish the config file (`config/powergrid-partials.php`):

```bash
php artisan vendor:publish --tag=powergrid-partials-config
```

To disable partial rendering globally (for example, during debugging or full-render tests), set `POWERGRID_PARTIALS_ENABLED=false` in `.env`:

```env [.env]
POWERGRID_PARTIALS_ENABLED=false
```

When disabled, Livewire behaves as usual and no partial payloads are generated.

## Quick Example

Mark DOM regions with `wire:partial` and extract each fragment into a Blade component accepting `$__partial`:

```blade [resources/views/components/table/index.blade.php]
<div>
    <table>
        <x-table.thead :__partial="$this" />
        <x-table.tbody :__partial="$this" />
    </table>
</div>
```

Then re-render only the fragment that changed using `#[PartialRender]` or `partials()`:

```php
use PowerComponents\Partials\Attribute\PartialRender;

#[PartialRender('components.table.tbody', 'table-tbody')]
public function sortBy(string $field): void
{
    $this->sortField = $field;
}
```

## Next Steps

- Understand `$this` vs `$__partial` in [Views & Fragments](/partials/views-and-fragments)
- Learn both `partials()` and `#[PartialRender]` in [Rendering Partials](/partials/rendering-partials)
- Preserve input focus and Alpine state in [Ignoring Elements](/partials/ignoring-elements)
