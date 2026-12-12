---
title: Empty Data State
description: Customize the message or Blade view shown when a PowerGrid table returns no rows.
---

# Empty Data State

[[toc]]

When no rows match, PowerGrid renders `livewire-powergrid::datatable.labels.no_data` (*"No records found"*). Override `renderEmptyState()` to return a custom string or Blade `View` (`$emptyState` and `$data` are passed to views).

<DataManagementPreview demo="empty-state" />

```php [app/Livewire/ProductTable.php]
use Illuminate\View\View;

// String
public function renderEmptyState(): string|View
{
    return 'No items found. Create your first product.';
}

// Or Blade View
public function renderEmptyState(): string|View
{
    return view('products.empty-data');
}
```

> `noDataLabel()` is deprecated; override `renderEmptyState()` instead.
