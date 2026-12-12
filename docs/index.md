---
layout: page
title: Power Components — Laravel Data UI Stack
description: Headless data grids with Turbine, full-featured Livewire tables with PowerGrid, and surgical DOM updates with Partials.
---

<LandingPage>
<template #code-powergrid>

```php [app/Livewire/DishTable.php]
public function setUp(): array
{
    return [
        PowerGrid::tabs()
            ->add('all', label: 'All')
            ->add('in_stock',
                label: 'In stock',
                scope: ['in_stock', true],
            )
            ->add('sold_out',
                label: 'Sold out',
                scope: ['in_stock', false],
            ),
        PowerGrid::header()->showSearchInput(),
        PowerGrid::footer()->showPerPage(),
    ];
}

public function columns(): array
{
    return [
        Column::make('Name', 'name')
            ->searchable()
            ->sortable(),
        Column::make('Category', 'category'),
        Column::make('Price', 'price')->sortable(),
        Column::make('Stock', 'in_stock')->toggleable(),
    ];
}
```

</template>
<template #code-turbine>

```php [app/Http/Controllers/UserGridController.php]
$envelope = Turbine::make()
    ->datasource(fn () => User::query())
    ->fields(
        Fields::make()
            ->add('id')
            ->add('name')
            ->add('email')
    )
    ->columns([
        Column::make('ID', 'id')->sortable(),
        Column::make('Name', 'name')
            ->searchable()
            ->sortable(),
        Column::make('Email', 'email')->searchable(),
    ])
    ->filters([
        new FilterInputText('name'),
    ])
    ->fromRequest($request)
    ->envelope(); // or ->toResponse()
```

</template>
<template #code-turbine-json>

```json [GridResponse]
{
  "data": [
    {
      "id": 1,
      "name": "Ada Lovelace",
      "email": "ada@example.com"
    }
  ],
  "meta": {
    "pagination": {
      "current_page": 1,
      "per_page": 10,
      "total": 42
    },
    "sort": { "field": "name", "direction": "asc" },
    "search": "ada"
  },
  "columns": [
    {
      "field": "name",
      "title": "Name",
      "sortable": true
    }
  ],
  "filters": [
    { "field": "name", "key": "input_text" }
  ],
  "actions": {}
}
```

</template>
<template #code-partials>

```html [resources/views/components/table/index.blade.php]
<!-- Preserve focused inputs while updating -->
<input
  wire:model.live="search"
  wire:partial.ignore="table-search"
/>

<table>
  <thead wire:partial="table-thead">
    <x-table.tr :__partial="$this" />
  </thead>

  <tbody wire:partial="table-tbody">
    <x-table.tbody :__partial="$this" />
  </tbody>
</table>
```

</template>
<template #code-portable>

```php [app/Grids/ProductsGrid.php]
use PowerComponents\Turbine\GridDefinition;
use PowerComponents\LivewirePowerGrid\{
    Column,
    PowerGridFields,
};
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;

class ProductsGrid extends GridDefinition
{
    public string $tableName = 'products';

    public function datasource(): mixed
    {
        return \App\Models\Product::query();
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('name')
            ->add('price');
    }

    public function columns(): array
    {
        return [
            Column::make('ID', 'id')->sortable(),
            Column::make('Name', 'name')
                ->searchable()
                ->sortable(),
            Column::make('Price', 'price')->sortable(),
        ];
    }
}
```

</template>
</LandingPage>