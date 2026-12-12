---
title: Header & Footer
description: Customize PowerGrid's header toolbar, search, column toggle, soft deletes, footer pagination, and custom views.
---

# Table Header & Footer

[[toc]]

The header holds search, column visibility, filter controls, soft deletes, and bulk buttons. The footer holds pagination and record counts.

<TableStructurePreview demo="header-footer" />

## Header Elements

Chain options onto `PowerGrid::header()` inside `setUp()`:

```php [app/Livewire/ProductTable.php]
public function setUp(): array
{
    return [
        PowerGrid::header()
            ->left() // left(), center(), right() (default), or align('left'|'center'|'right')
            ->showSearchInput()
            ->showToggleColumns()
            ->showSoftDeletes(showMessage: true)
            ->withoutLoading(),
    ];
}
```

### Search Input {#search-input}

`showSearchInput()` enables the global search field. Header search does not match Enum labels — see [Searching Data](/powergrid/data-management/searching-data#enum).

### Toggle & Reorder Columns {#toggle-column-visibility}

`showToggleColumns()` adds a **Columns** dropdown where users show, hide, and drag-reorder columns (or use `↑`/`↓` on the focused handle). Changes apply in the browser without re-querying, and persist under `columns` ([Persist State](/powergrid/performance-and-look/persist-state)).

- Hidden columns stay in the query while `showToggleColumns()` is active so toggling them on needs no extra request.
- Style the drag handle with `header.toggle_columns.handle`. See [Columns Visibility](/powergrid/table-structure/columns#hide-column) for `hidden()`.

### Header Element Configuration {#header-element-configuration}

Customize icon, title, label visibility, or Blade view on any header button by passing a closure to `showToggleColumns()`, `showSearchInput()`, `showSoftDeletes()`, `filtersToggle()`, `clearFiltersPill()`, or `searchClearIcon()`:

```php
PowerGrid::header()
    ->showToggleColumns(fn ($el) => $el->icon('columns')->title('Columns')->showLabel())
    ->showSearchInput(fn ($el) => $el->title('Search products...'))
    ->filtersToggle(fn ($el) => $el->icon('funnel')->showLabel())
    ->clearFiltersPill(fn ($el) => $el->hideLabel())
    ->searchClearIcon(fn ($el) => $el->icon('x-mark'));
```

| Method | Description |
| --- | --- |
| `icon(string $icon, array $iconAttributes = [])` | `funnel` → `<x-funnel />`, `icons.funnel` → `<x-icons.funnel />`, or `livewire-powergrid::icons.*` |
| `withoutIcon()` | Hide the icon |
| `title(string $title)` | Text or lang key (`title` / `aria-label`; visible only with `showLabel()`) |
| `showLabel()` / `hideLabel()` | Show or hide the text label beside the icon |
| `view(string $view)` | Replace the element's Blade view |

Style header tokens (`header.toggle_columns.*`, `header.filters.*`, `header.export.*`) in [Custom Theme](/powergrid/extending/custom-theme).

### Loading Icon {#loading-icon}

`withoutLoading()` hides the header loading spinner during Livewire updates.

### Soft Deleted Records

`showSoftDeletes(showMessage: true)` adds a selector for *Without deleted*, *With deleted*, and *Only deleted* records (`showMessage: false` hides the status banner).

For header action buttons, see [Bulk Actions](/powergrid/table-structure/bulk-actions).

## Footer Elements

Chain options onto `PowerGrid::footer()` inside `setUp()`:

| Method | Description |
| --- | --- |
| `showPerPage(int $perPage = 10, array $perPageValues = [10, 25, 50, 100, 0])` | Per-page selector (`0` = show all) |
| `showRecordCount(string $mode = 'full')` | Record count (`full`, `short`, or `min`) |
| `pagination(string $viewPath)` | Custom [pagination view](/powergrid/table-structure/pagination#custom-pagination-component) |
| `pageName(string $pageName = 'page')` | Query-string page key (alphanumeric) |
| `includeViewOnTop(string $viewPath)` / `includeViewOnBottom(string $viewPath)` | Inject Blade views above/below footer |

See [Pagination](/powergrid/table-structure/pagination) for cursor pagination and multi-table page names.

## Include Custom Views

`includeViewOnTop()` and `includeViewOnBottom()` work on both `PowerGrid::header()` and `PowerGrid::footer()`. The included Blade view receives all public properties of your table component:

```php [app/Livewire/ProductTable.php]
public string $bannerText = 'Seasonal catalog';

public function setUp(): array
{
    return [
        PowerGrid::header()
            ->includeViewOnTop('components.datatable.header-top')
            ->includeViewOnBottom('components.datatable.header-bottom'),

        PowerGrid::footer()
            ->includeViewOnBottom('components.datatable.footer-bottom'),
    ];
}
```
