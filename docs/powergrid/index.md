---
title: PowerGrid Documentation
description: Batteries-included Livewire 4 data tables powered by Turbine and Partials.
---

# PowerGrid

Livewire PowerGrid generates dynamic, interactive data tables for Laravel Livewire 4 with tabs, filters, inline editing, bulk actions, summaries, exports, and built-in Tailwind 4, DaisyUI, and Flux themes.

Under the hood, PowerGrid 7.x runs on [Turbine](/turbine/) for data processing and [Partials](/partials/) for Hot Zone DOM updates. Composer installs both for you.

## Requirements

- PHP 8.3+
- Laravel 12 or 13
- Livewire 4+
- Tailwind CSS 4+, DaisyUI, or Flux

## Installation

Install the package and publish its config file:

```bash
composer require power-components/livewire-powergrid
php artisan vendor:publish --tag=livewire-powergrid-config
```

The config lives at `config/livewire-powergrid.php`.

## Configuration

### 1. Import the JavaScript

::: code-group

```javascript [Tailwind / DaisyUI]
// resources/js/app.js
import './../../vendor/power-components/livewire-powergrid/resources/js/powergrid.js'
```

```javascript [Flux]
// resources/js/app.js
import './../../vendor/power-components/livewire-powergrid/resources/js/powergrid-flux.js'
```

:::

### 2. Choose a theme

```php [config/livewire-powergrid.php]
'theme' => 'tailwind', // or 'daisyui', 'flux'
```

### 3. Import the theme styles

Example for Tailwind 4:

```css [resources/css/app.css]
@import "tailwindcss";
@import '../../vendor/power-components/livewire-powergrid/resources/css/tailwind4.css';

@custom-variant dark (&:where(.dark, .dark *));

@source '../../app/Livewire/*Table.php';
@source '../../app/Livewire/**/*Table.php';
@source '../../vendor/power-components/livewire-powergrid/src/Themes/Tailwind.php';
@source '../../vendor/power-components/livewire-powergrid/resources/views/**/*.php';
```

For DaisyUI or Flux, swap the `@source` theme file for `Themes/DaisyUI.php` or `Themes/Flux.php` and drop the `tailwind4.css` import.

## Create your first table

Run the interactive generator. It asks for a component name, a datasource (Eloquent, Query Builder, or Collection) and a model, and can build columns from the model's `fillable` property.

```bash
php artisan powergrid:create
```

Then render the component in any Blade view:

```blade
<livewire:product-table />
```

## Explore the Guide

- **Get Started:** [Introduction](/powergrid/get-started/introduction), [Install](/powergrid/get-started/install), [Configure](/powergrid/get-started/configure-powergrid), [Create a Table](/powergrid/get-started/create-powergrid-table), [Render a Table](/powergrid/get-started/rendering-a-powergrid-table)
- **Table Structure:** [DataSource](/powergrid/table-structure/datasource), [Columns](/powergrid/table-structure/columns), [Filters](/powergrid/table-structure/filters), [Row Buttons](/powergrid/table-structure/row-buttons), [Bulk Actions](/powergrid/table-structure/bulk-actions)
- **Data Management:** [Formatting](/powergrid/data-management/formatting-data), [Searching](/powergrid/data-management/searching-data), [Sorting](/powergrid/data-management/sorting-data), [Inline Editing](/powergrid/data-management/inline-editing), [Exporting](/powergrid/data-management/exporting-data)
- **Architecture:** [Partials & Hot Zones](/powergrid/extending/partials-and-hot-zones), [Portable Grid Definitions](/powergrid/extending/portable-grid-definitions), [Custom Themes](/powergrid/extending/custom-theme), [Plugins](/powergrid/extending/plugin-system)
