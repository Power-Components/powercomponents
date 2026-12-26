---
title: Filters & Power Search
description: Built-in filter components, custom query builders, and GitHub-style Power Search tokens in Turbine.
---

# Filters & Power Search

[[toc]]

Turbine includes a complete set of server-side filter components under `PowerComponents\Turbine\Components\Filters\*`. Each filter declares its [schema](/turbine/request-and-response#filters) in `GridResponse::$filters`, with its options and operators, and applies itself automatically to Eloquent, Query Builder, Collection, and Scout pipelines.

## Built-In Filters

| Filter Class | Request Key | Description |
| --- | --- | --- |
| `FilterInputText` | `input_text` | Text matching (`contains`, `starts_with`, `ends_with`, `is`, `is_not`, etc.) |
| `FilterSelect` | `select` | Single selection from an array or Collection |
| `FilterEnumSelect` | `select` | Single selection backed by a PHP Enum |
| `FilterMultiSelect` | `multi_select` | Multiple selection from an in-memory datasource |
| `FilterMultiSelectAsync` | `multi_select` | Multiple selection backed by an async endpoint |
| `FilterBoolean` | `boolean` | True / false toggle filter |
| `FilterNumber` | `number` | Numeric range (`start` / `end`) |
| `FilterDatePicker` | `date` | Date or date range filter |
| `FilterDateTimePicker` | `datetime` | Date-time or date-time range filter |
| `FilterDynamic` | `dynamic` | Custom front-end filter component descriptor |

<FilterSqlPreview />

### Usage & Customization

```php
use App\Enums\UserStatus;
use PowerComponents\Turbine\Components\Filters\{
    FilterBoolean,
    FilterDatePicker,
    FilterEnumSelect,
    FilterInputText,
    FilterSelect,
};

Turbine::make()
    ->filters([
        new FilterInputText('name'),

        (new FilterEnumSelect('status'))
            ->dataSource(UserStatus::cases()),

        (new FilterSelect('role_id'))
            ->dataSource(Role::all())
            ->optionLabel('name')
            ->optionValue('id'),

        new FilterBoolean('is_active'),

        new FilterDatePicker('created_at'),
    ]);
```

### Custom Query Logic & Relations

Every filter extending `FilterBase` supports custom `builder()`, `collection()`, and `filterRelation()` hooks:

```php
// Custom SQL query callback ($values['value'] holds the input text)
(new FilterInputText('title'))
    ->builder(fn ($query, array $values) => $query->whereRaw('LOWER(title) LIKE ?', ['%'.strtolower((string) ($values['value'] ?? '')).'%']));

// Custom Collection callback
(new FilterInputText('title'))
    ->collection(fn ($collection, array $values) => $collection->filter(
        fn ($row) => str_contains(strtolower((string) $row['title']), strtolower((string) ($values['value'] ?? '')))
    ));

// Filter across an Eloquent relationship
(new FilterInputText('author_name', 'name'))
    ->filterRelation('author', 'name');
```

## Power Search

Give any filter a `searchKey()` and users can apply that filter directly inside the main search input using `key:value` tokens. Tokens matching a declared key execute through that filter's own builder (including custom `builder()` closures and `filterRelation()`), while unmatched text remains a standard global search.

```php
->filters([
    (new FilterEnumSelect('status'))
        ->dataSource(UserStatus::cases())
        ->searchKey('status'),

    (new FilterNumber('logins'))
        ->searchKey('logins'),

    (new FilterDatePicker('created_at'))
        ->searchKey('created'),

    (new FilterInputText('name'))
        ->searchKey('name', ['name:ana', '-name:"ana maria"']),
])
```

Searching `ana status:active logins:>100 -name:test` finds active users with more than 100 logins whose name does not contain `test`, and then searches `ana` across searchable columns.

### Supported Syntax

| Syntax | Meaning | Supported Filter Types |
| --- | --- | --- |
| `key:value` | Equals (`input_text` uses contains) | All |
| `key:a,b` | Any of (`IN`) | All |
| `key:>n`, `key:>=n`, `key:<n`, `key:<=n` | Comparison | `number`, `date`, `datetime` |
| `key:a..b`, `key:a..`, `key:..b` | Inclusive range (either side may be open) | `number`, `date`, `datetime` |
| `-key:value` | Exclude / negate | All |
| `key:"two words"` | Quoted literal value | All |

### Behavior Rules

- Keys are case-insensitive and allow letters, numbers, dots, and underscores (`searchKey()` throws an exception for invalid characters).
- A date without a time covers its full day (`created:2026-01-10` matches `00:00:00` through `23:59:59`).
- Tokens with an unknown key, or an operator unsupported by the filter type (e.g., `status:>1`), stay in the free-text search term.
- A single search applies at most **20** filter values across all tokens (`key:a,b` counts as two); extra tokens remain in free text.
- `searchExamples` is optional: if omitted, Turbine derives examples automatically (`3` for `input_text`, `2` for other filter types) and exposes `searchKey` + `searchExamples` in `FilterSchema` so your front-end can render a search help popover.
- Supported on Eloquent, Query Builder, and Collection datasources. Scout forwards the full search string directly to the Scout engine.
