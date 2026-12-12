---
title: Summarizing Data
description: Display column aggregates (sum, count, avg, min, max) or custom closures in table headers and footers.
---

# Summarizing Data

[[toc]]

Chain `summarize()` or `withSummary()` on any column to display aggregates in the header, footer, or both. Database datasources compute built-in aggregates in a single query; Collections compute them in memory.

<DataManagementPreview demo="summarizing" />

## Built-In & Custom Summaries

```php [app/Livewire/ProductTable.php]
public function columns(): array
{
    return [
        Column::make('Price', 'price')
            ->summarize('sum', 'Sum', header: true, footer: true)
            ->summarize('avg', 'Average', header: true, footer: false)
            ->summarize('count', 'Count') // footer: true by default
            ->withSummary(
                key: 'expensive',
                label: 'Over $300',
                using: fn ($query) => $query->where('price', '>=', 300)->count(),
                header: true,
                footer: true,
            ),
    ];
}
```

- **Built-in operations:** `sum`, `count`, `avg`, `min`, `max` (unknown operations throw `InvalidArgumentException`).
- **`withSummary($key, $label, $using, header: false, footer: true)`:** `$using` receives a cloned query builder (or cloned `Collection`) reflecting active filters and stays server-side.

## Formatting Summarized Values

Override `summarizeFormat()` using `field.{operations}` keys:

```php [app/Livewire/ProductTable.php]
use Illuminate\Support\Number;

public function summarizeFormat(): array
{
    return [
        'price.{sum,avg,min,max}' => fn ($value) => Number::currency($value, in: 'USD'),
        'price.{count}' => fn ($value) => Number::format($value, locale: 'pt_BR'),
    ];
}
```
