---
title: Filter Builder
description: Let users compose multi-condition AND / OR filter rules from your existing filters() definitions.
---

# Filter Builder

[[toc]]

The Filter Builder (`FilterBuilderPlugin`) adds a header button that opens a modal where users stack **AND** / **OR** conditions from your existing `filters()` definitions. Conditions are validated against that allowlist and work across Eloquent, Query Builder, and Collection datasources.

<TableStructurePreview demo="filter-builder" />

- Supported `filters()` types: `inputText`, `number`, `select`, `enumSelect`, `boolean`, `datepicker`, `datetimepicker` (`multiSelect` and `dynamic` are skipped).
- Disabled automatically if `filters()` is empty.
- Renders on Flux (`<flux:modal>`) or any theme with a `header.filter_builder.view` Blade template.

## Setup & Configuration

Add `PowerGrid::filterBuilder()` inside `setUp()`:

```php [app/Livewire/ProductTable.php]
public function setUp(): array
{
    return [
        PowerGrid::header()->showSearchInput(),
        PowerGrid::filterBuilder()
            ->match('or')
            ->maxConditions(10)
            ->only(['name', 'price', 'created_at'])
            ->hideDefaultFilters()
            ->persist()
            ->title('Filter')
            ->icon('funnel'),
    ];
}
```

| Method | Description | Default |
| --- | --- | --- |
| `match('and' \| 'or')` | Default connector when the modal opens | `and` |
| `maxConditions(int $max)` | Maximum number of stacked conditions | `30` |
| `hideDefaultFilters(bool $hide = true)` | Hide inline/dropdown/flyout UI (pills stay visible) | `false` |
| `only(array $fields)` / `except(array $fields)` | Restrict or exclude `filters()` fields | `[]` |
| `persist(bool $persist = true)` | Save conditions independently across requests | `false` |
| `title(string $title)` / `icon(string $icon)` | Header button label and icon | — |

## Hooks, Validation & Persistence

- **`beforeFilterBuilderApply($query, array $conditions)`:** runs right before conditions apply (`$conditions` holds `match` and `rows` with `column`, `operator`, `value`, `value2`, `boolean`).
- **`validateFilterBuilder(array $conditions)`:** throw an exception to reject invalid submissions and keep the previous state.
- **Persistence:** stored alongside regular filters when `$this->persist(['filters'])` is enabled, or standalone via `PowerGrid::filterBuilder()->persist()`. See [Persist State](/powergrid/performance-and-look/persist-state).

```php [app/Livewire/ProductTable.php]
public function validateFilterBuilder(array $conditions): void
{
    foreach ($conditions['rows'] as $row) {
        if ($row['column'] === 'price' && (float) $row['value'] < 0) {
            throw new \InvalidArgumentException('Price cannot be negative.');
        }
    }
}
```
