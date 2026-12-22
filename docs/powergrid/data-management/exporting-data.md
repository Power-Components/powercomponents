---
title: Exporting Data
description: Export PowerGrid tables to XLSX and CSV using OpenSpout v5, including queued background batch exports.
---

# Exporting Data

[[toc]]

PowerGrid exports filtered table data to **XLSX** and **CSV** via [OpenSpout v5](https://github.com/openspout/openspout). Install OpenSpout and add `PowerGrid::exportable()` in `setUp()`.

```bash
composer require openspout/openspout:^5.0
```

<DataManagementPreview demo="exporting" />

## Basic Configuration & Appearance {#configuration-methods}

<a id="column-width"></a>
<a id="striped-rows"></a>

```php [app/Livewire/ProductTable.php]
use PowerComponents\LivewirePowerGrid\Components\SetUp\Exportable;

public function setUp(): array
{
    return [
        PowerGrid::exportable(fileName: 'my-export-file')
            ->type(Exportable::TYPE_XLS, Exportable::TYPE_CSV)
            ->columnWidth([2 => 30, 4 => 20]) // XLSX column widths
            ->striped('A6ACCD')                 // XLSX alternating row color (default #d0d3d8)
            ->csvSeparator('|')
            ->csvDelimiter("'")
            ->stripTags(true)                   // strip HTML tags from cells (default false)
            ->deleteFileAfterSend(true),        // default true
    ];
}
```

### Excluding Columns From Export {#excluding-columns-from-export}

Control export visibility per column with [`visibleInExport()`](/powergrid/table-structure/columns#export-data-visibility) and [`hidden()`](/powergrid/table-structure/columns#hide-column) ([Action Columns](/powergrid/table-structure/columns#action-column) are excluded by default unless `visibleInExport(true)` is called):

```php
Column::make('Name', 'name_html_link', 'name')->visibleInExport(false),
Column::make('Name', 'name')->hidden()->visibleInExport(true),
```

## Queue Export & Progress UI

For large datasets, offload full-table exports across Laravel batch workers. Exporting selected rows always runs synchronously, even after [selecting every page](/powergrid/table-structure/bulk-actions#selecting-every-page), so prefer the full export for large tables:

```php [app/Livewire/ProductTable.php]
PowerGrid::exportable('export')
    ->type(Exportable::TYPE_XLS, Exportable::TYPE_CSV)
    ->queues(6)
    ->onQueue('my-products')
    ->onConnection('redis')
    ->disk('local')
    ->directory('exports')
    ->progressView('components.powergrid.export-progress'),
```

| Method | Description |
| --- | --- |
| `queues(int\|string $queues)` | Number of batch jobs (`0` disables queuing) |
| `onQueue($name)` / `onConnection($conn)` | Laravel queue and connection |
| `batchName($name)` / `jobClass($class)` | Custom batch name or `ExportJob` subclass |
| `disk($disk)` / `directory($dir)` | Storage target for generated files (default `local`) |
| `progressView($view)` | Blade view rendered below the header during/after export |

### Batch Callbacks {#batch-callbacks}

Listen to batch events (`batchExecuting`, `batchThen`, `batchCatch`, `batchFinally`) via `onPluginUpdated()` when `$plugin === 'export'` (`$params['batch']`, `$params['exception']`):

```php
public function onPluginUpdated(string $plugin, string $event, array $params): void
{
    if ($plugin === 'export' && $event === 'batchThen') {
        // $params['batch'] completed
    }
}
```

Public component properties are passed into `datasource(array $parameters)` during queued exports.

### Export Progress UI {#export-progress-ui}

The `progressView()` template receives `$tableName` and `$exportState` (`exporting`, `finished`, `progress`, `files`, `errors`, `id`):

```blade [resources/views/components/powergrid/export-progress.blade.php]
<div wire:key="export-progress-{{ $tableName }}">
    @if (data_get($exportState, 'exporting') && ! data_get($exportState, 'finished'))
        <div wire:poll="updateExportProgress" class="my-3 rounded bg-zinc-100 p-3 text-center">
            Exporting… {{ (int) data_get($exportState, 'progress', 0) }}%
        </div>
    @endif

    @if (data_get($exportState, 'finished'))
        @foreach ((array) data_get($exportState, 'files', []) as $file)
            <a wire:click="downloadExport('{{ $file }}')" class="block cursor-pointer underline">{{ $file }}</a>
        @endforeach
    @endif
</div>
```
