---
title: Release Notes
description: Stay up to date with PowerGrid 7. Explore the new theme system, plugins, filter panels, and the changes designed to simplify your tables.
---

# Release Notes

What is new in PowerGrid 7. For every breaking change and migration snippet, use the [Upgrade Guide](/powergrid/release-notes-and-upgrade/upgrade-guide).

[[toc]]

## PowerGrid 7

Themes are built from section methods and inherit from each other. Inline editing, toggles, export, tabs, and truncation are plugins. Sorting, filtering, and paging update only the parts of the table that changed.

## Requirements

| Requirement  | v6       | v7                        |
| ------------ | -------- | ------------------------- |
| PHP          | 8.2+     | **8.3+**                  |
| Laravel      | 10+      | **12+** (13 is supported) |
| Livewire     | 3.5.4+   | **4.0+**                  |
| Tailwind CSS | v3 or v4 | **v4**                    |

`composer require power-components/livewire-powergrid:^7.0` also installs `power-components/turbine` and `power-components/partials`.

## New Features

### Unified Theme Architecture

`struct()` only sets the base view. Tokens live in section methods: `layout()`, `header()`, `table()`, `footer()`, `cols()`, `tabs()`, `filter()`, `editable()`, and `toggleable()`. A child theme sets `$parentTheme` and overrides only the sections it changes.

DaisyUI ships no Blade files — it reuses Tailwind markup and changes tokens. Flux has `<flux:*>` Blade files only where the HTML differs.

Restyle a few tokens with `theme_overrides` in the config, or write a plain-array theme with `ArrayTheme`. See [Custom Theme](/powergrid/extending/custom-theme).

### Theme Registry

`config('livewire-powergrid.theme')` accepts a name from `PowerGridManager::DEFAULT_THEMES` (`tailwind`, `daisyui`, `flux`) or an FQCN:

```php [config/livewire-powergrid.php]
'theme' => 'tailwind',
// 'theme' => 'daisyui',
// 'theme' => 'flux',
// 'theme' => \PowerComponents\LivewirePowerGrid\Themes\Tailwind::class,
```

Register your own name:

```php [app/Providers/AppServiceProvider.php]
use App\PowerGridThemes\BrandTheme;
use PowerComponents\LivewirePowerGrid\PowerGridManager;

public function boot(): void
{
    PowerGridManager::registerTheme('brand', BrandTheme::class);
}
```

### Modular Plugin System

`PowerGridManager::DEFAULT_PLUGINS` is always registered. `PowerGridManager::plugins()` merges extras on top and never drops the defaults:

| Plugin | What it adds |
| ------ | ------------ |
| `EditablePlugin` | `Column::editOnClick()` |
| `ToggleablePlugin` | `Column::toggleable()` |
| `FlatpickrPlugin` | Date and date-time filters |
| `MultiSelectPlugin` | Multi-select filters with TomSelect or SlimSelect |
| `ExportPlugin` | Header export UI when `PowerGrid::exportable()` is set |
| `FilterBuilderPlugin` | AND / OR filter modal |
| `TabsPlugin` | Status tabs above the toolbar |
| `TruncatePlugin` | `Column::limit()` and `Column::tooltip()` |

See [Plugins](/powergrid/extending/plugin-system).

### Filter Panels

- `inline` — inside the table, live and debounced
- `dropdown` — popover on a Filter button, committed on Apply
- `flyout` — side drawer, committed on Apply

See [Filters](/powergrid/table-structure/filters).

### Partials and Hot Zones

`power-components/partials` updates only the fragments that changed. See [Partials and Hot Zones](/powergrid/extending/partials-and-hot-zones).

### Server-Side Action Rendering

Row and header actions render as Blade on the server. `window.pgActions` and `window.pgActionsHeader` are gone.

### PowerGrid Lite

`<x-pg-*>` Blade components use the active theme for simple tables that do not need the full engine. See [PowerGrid Lite](/powergrid/powergrid-lite/blade-components).

### Status Tabs

`PowerGrid::tabs()` adds a themed tab strip above the toolbar. `classes()` restyles it per grid. See [Tabs](/powergrid/table-structure/tabs).

### Filter Builder

`PowerGrid::filterBuilder()` opens a modal where users compose AND / OR conditions from your `filters()` definitions. See [Filter Builder](/powergrid/table-structure/filter-builder).

### Row Grouping

`public string $groupBy = 'category_name'` shows rows under collapsible headers, one per value. See [Row Grouping](/powergrid/table-structure/row-grouping).

### Virtual Scroll

`PowerGrid::virtualScroll()` replaces pages with continuous scrolling and renders only the rows around the visible ones. Added in 7.6. See [Virtual Scroll](/powergrid/performance-and-look/virtual-scroll).

### Clickable Rows

`rowUrl()` returns the URL a row opens on click. See [Clickable Rows](/powergrid/table-structure/rows#clickable-rows).

### Button Groups

`Button::group()` puts row or header actions in a dropdown menu. See [Row Buttons](/powergrid/table-structure/row-buttons#action-groups).

### Select Every Page

Users can select every matching record, not only the current page. Bulk actions that read `$checkboxValues` must change to `selectedRecordsQuery()` or `selectedKeys()`. See [Bulk Actions](/powergrid/table-structure/bulk-actions#selecting-every-page).

### Themed Confirm Dialog

`confirm()` and `confirmPrompt()` open a dialog styled by the theme instead of the browser's. See [Buttons](/powergrid/performance-and-look/buttons#confirm-dialog).

### Configurable Header Buttons

Header buttons resolve icon, title, and label from `setUp()`, then the theme token, then the package default. An icon is a Blade component name; an unknown one renders nothing. See [Header and Footer](/powergrid/table-structure/header-and-footer#header-element-configuration).

### Laravel Boost Skills

Agent Skills for [Laravel Boost](https://laravel.com/docs/boost) ship in `resources/boost/skills`: `powergrid-theme`, `upgrade-theme-v6-to-v7`, and `create-powergrid-plugin`. See [AI Tools and Skills](/powergrid/build-with-ai/tools-and-skills).

### Portable Grid Definitions

If the same grid also feeds Inertia or a REST endpoint, describe it once and swap the adapter. Since 7.7, the table also uses the default order and the `rowUrl()` of the definition. See [Portable Grid Definitions](/powergrid/extending/portable-grid-definitions).

### Other Changes

- Plain string field values are escaped. Return `HtmlString` for markup, or set `escape_closure_fields` to `false` to keep v6 behavior.
- `max_per_page` (default `1000`) caps the rows a page loads, including "All".
- Changing rows per page keeps the selected rows.

## Removed in v7

See the [Upgrade Guide](/powergrid/release-notes-and-upgrade/upgrade-guide) for replacements.

- Bootstrap 5 theme and `Themes\Base`
- `PowerGrid::lazy()` load-more API (Livewire `#[Lazy]` still works)
- Laravel Pulse integration
- `WithExport` trait (`PowerGrid::exportable()` is enough)
- OpenSpout 4 export driver
- Built-in batch-export progress UI — use `->progressView()`
- `withSum()`, `withCount()`, `withAvg()`, `withMin()`, `withMax()` — use `summarize()` / `withSummary()`
- `theme_style()` — use `theme()`. `isBootstrap5()` / `isTailwind()` — use `instanceof`
- `pg-primary-*` — Tailwind uses `accent-*`. `pg-secondary-*` still exists in `tailwind4.css`
- `window.pgActions` / `window.pgActionsHeader`
- Nested Livewire `powergrid-detail`
- View namespace `components.frameworks.*`
- `filter_attributes` (use `filter_wire`)
- Bundled TomSelect
- Tailwind 3 and the pre-built `dist/` bundles

## Unchanged Core API

- `datasource()`, `fields()`, `columns()`, `filters()`, `setUp()`
- `Column::make()` / `Column::add()`
- `Button::add()` fluent API
- Filter types: InputText, Boolean, Select, MultiSelect, Number, DatePicker, DateTimePicker (`$filters` is now keyed by field)
- `actions()` and `actionRules()`
- Sorting, searching, pagination
- Persist drivers (cookies, session, cache). Filters saved by v6 are not applied
- Cache configuration
- Lifecycle hooks `transformQuery`, `transformRows`, `transformActions`
