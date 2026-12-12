---
title: Searching Data
description: Configure header search across columns, raw SQL, JSON, relationships, Power Search tokens, Laravel Scout, and custom handlers.
---

# Searching Data

[[toc]]

Header search filters rows across columns marked [`searchable()`](/powergrid/table-structure/columns#searchable-column). Enable the input via [`PowerGrid::header()->showSearchInput()`](/powergrid/table-structure/header-and-footer#search-input).

<DataManagementPreview demo="searching" />

## Searchable Columns, Raw SQL & JSON

```php [app/Livewire/ProductTable.php]
public function columns(): array
{
    return [
        Column::make('Name', 'name')->searchable(),

        // Always pass $dataField for custom fields and joined columns
        Column::make('Category', 'category_name', 'categories.name')->searchable(),

        // Raw SQL LIKE (? receives %{search}%)
        Column::make('Produced', 'produced_at_formatted', 'produced_at')
            ->searchableRaw('DATE_FORMAT(products.produced_at, "%d/%m/%Y") like ?'),

        // Case-insensitive LIKE on JSON columns (SQLite / MySQL / PostgreSQL)
        Column::make('Additional', 'additional')->searchableJson('products'),
    ];
}
```

## Before Search Hook {#before-search-hook}

Transform the search term per field before the query runs (useful for phone masks, formatted currency, or boolean words). A StudlyCase `beforeSearch{Field}()` method takes precedence over `beforeSearch($field, $search)`:

```php [app/Livewire/ProductTable.php]
public function beforeSearchPhone(string $search): string
{
    return str($search)->replaceMatches('/[^0-9]+/', '')->toString();
}

public function beforeSearch(?string $field = null, ?string $search = null): ?string
{
    if ($field === 'in_stock') {
        return match (strtolower(trim((string) $search))) {
            'yes' => '1',
            'no' => '0',
            default => $search,
        };
    }

    return $search;
}
```

### Enums {#enum}

Header search does not match Enum labels. Use a [Filter Enum Select](/powergrid/table-structure/filters#enum-select-filter).

## Searching Relationships {#searching-with-relationships}

Return `relation => columns` from `relationSearch()` (nested arrays supported) to search Eloquent relationships without manual joins:

```php
public function relationSearch(): array
{
    return [
        'kitchen' => [
            'name',
            'chef' => ['name'],
        ],
    ];
}
```

## Power Search

Chain `searchKey()` on any filter so users can type tokens like `pizza price:>20 -stock:false` directly in the search input. Matched tokens run through that filter's builder; remaining words run as normal global search.

```php
public function filters(): array
{
    return [
        Filter::select('category_name', 'category_id')->dataSource(Category::all())->optionValue('id')->optionLabel('name')->searchKey('category'),
        Filter::number('price')->searchKey('price'),
        Filter::boolean('in_stock')->searchKey('stock'),
        Filter::datepicker('created_at')->searchKey('created'),
        Filter::inputText('name')->searchKey('name', ['name:pizza', '-name:"two words"']),
    ];
}
```

| Syntax | Meaning | Filter Types |
| --- | --- | --- |
| `key:value` / `key:a,b` | Equals (`contains` for text) / Any of | All |
| `key:>n`, `key:>=n`, `key:<n`, `key:<=n` | Comparison | `number`, `date`, `datetime` |
| `key:a..b`, `key:a..`, `key:..b` | Inclusive range (open sides allowed) | `number`, `date`, `datetime` |
| `-key:value` | Exclude / negate | All |
| `key:"two words"` | Quoted literal | All |

- When any filter defines `searchKey()`, a `?` help panel appears beside the search box with clickable examples (customizable via `header.search_box.help_*` theme tokens).
- Keys allow letters, numbers, dots, and underscores; at most 20 token values apply per search; unsupported operators stay in free text. Works on Eloquent, Query Builder, and Collections.

## Laravel Scout {#laravel-scout}

Return `Product::search()` from `datasource()`. PowerGrid prepends the search term to the Scout query (`"{search},{existingQuery}"`) instead of using column `searchable()`.

## Custom Search Handler

Bind `PowerComponents\Turbine\DataSource\Processors\Database\Handlers\SearchHandlerContract` in `AppServiceProvider::register()` (or extend `SearchHandler`). Use `PowerSearch::for($this->component)->text` to read the free-text search term without Power Search tokens:

```php [app/Providers/AppServiceProvider.php]
$this->app->bind(SearchHandlerContract::class, fn ($app, array $params) => new SearchHandler($params['component']));
```
