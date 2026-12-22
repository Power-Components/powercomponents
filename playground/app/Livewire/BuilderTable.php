<?php

namespace App\Livewire;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Exportable;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

/**
 * One real PowerGrid table, built from the Table Builder's validated spec.
 * Without row buttons: PowerGrid requires Column::action() whenever actions() exists,
 * so tables with Edit/Delete use BuilderTableWithActions.
 * Data is generated in memory; edits and deletes live only in this component's state.
 */
class BuilderTable extends PowerGridComponent
{
    public string $tableName = 'builder-table';

    /** @var array{columns: list<array<string, mixed>>, opts: array<string, mixed>} */
    #[Locked]
    public array $spec = ['columns' => [], 'opts' => []];

    /** @var array<int, array<string, mixed>> */
    #[Locked]
    public array $edits = [];

    /** @var list<int> */
    #[Locked]
    public array $deleted = [];

    protected const ROWS = 60;

    private const SAMPLE = [
        'name' => ['Moqueca Baiana', 'Feijoada', 'Pastel de Nata', 'Coxinha', 'Brigadeiro', 'Acaraje', 'Quindim', 'Tapioca', 'Cocada', 'Bobo de Camarao', 'Pao de Queijo', 'Empada'],
        'category' => ['Main dish', 'Dessert', 'Snack'],
    ];

    public function setUp(): array
    {
        $o = $this->spec['opts'];

        if ($o['checkbox']) {
            $this->showCheckBox();
        }

        $setUp = [];

        if ($o['export']) {
            $setUp[] = PowerGrid::exportable(fileName: 'builder-table')
                ->type(Exportable::TYPE_XLS, Exportable::TYPE_CSV);
        }

        if ($o['search'] || $o['toggleColumns']) {
            $header = PowerGrid::header();
            if ($o['search']) {
                $header->showSearchInput();
            }
            if ($o['toggleColumns']) {
                $header->showToggleColumns();
            }
            $setUp[] = $header;
        }

        $footer = PowerGrid::footer()->showPerPage(perPage: $o['perPage']);
        if ($o['recordCount']) {
            $footer->showRecordCount();
        }
        $setUp[] = $footer;

        return $setUp;
    }

    public function datasource(): Collection
    {
        return collect(range(1, self::ROWS))
            ->reject(fn (int $id) => in_array($id, $this->deleted, true))
            ->map(fn (int $id) => array_merge($this->row($id), $this->edits[$id] ?? []))
            ->values();
    }

    public function fields(): PowerGridFields
    {
        $fields = PowerGrid::fields()->add('id');

        foreach ($this->spec['columns'] as $c) {
            $fields->add($c['field']);

            if ($c['type'] === 'date') {
                $field = $c['field'];
                $fields->add($field.'_formatted', fn ($row) => Carbon::parse(data_get($row, $field))->format('d/m/Y'));
            }
        }

        return $fields;
    }

    public function columns(): array
    {
        $columns = [];

        foreach ($this->spec['columns'] as $c) {
            // PowerGrid prints column titles unescaped, and this one comes from the browser.
            $title = e($c['title']);

            $column = $c['type'] === 'date'
                ? Column::make($title, $c['field'].'_formatted', $c['field'])
                : Column::make($title, $c['field']);

            if ($c['sortable']) {
                $column->sortable();
            }
            if ($c['searchable']) {
                $column->searchable();
            }
            if ($c['editable']) {
                match ($c['type']) {
                    'number' => $column->editableAsNumber(),
                    'boolean' => $column->editableAsToggle(),
                    default => $column->editable(),
                };
            }

            $columns[] = $column;
        }

        if ($this->hasActions()) {
            $columns[] = Column::action('Action');
        }

        return $columns;
    }

    public function filters(): array
    {
        $filters = [];

        foreach ($this->spec['columns'] as $c) {
            if (! $c['filter']) {
                continue;
            }

            $filters[] = match ($c['type']) {
                'number' => Filter::number($c['field']),
                'boolean' => Filter::boolean($c['field']),
                'date' => Filter::datepicker($c['field'].'_formatted', $c['field']),
                default => Filter::inputText($c['field']),
            };
        }

        return $filters;
    }

    /**
     * Collection datasources save inline edits here instead of on a model.
     *
     * @param  array<string, mixed>  $params
     */
    public function onPluginUpdated(string $plugin, string $event, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $column = collect($this->spec['columns'])->firstWhere('field', $params['field'] ?? null);

        if (! $column || ! $column['editable'] || $id < 1 || $id > self::ROWS) {
            return;
        }

        $value = $params['value'] ?? null;
        $this->edits[$id][$column['field']] = match ($column['type']) {
            'number' => is_numeric($value) ? round((float) $value, 2) : 0,
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOL),
            default => mb_substr((string) $value, 0, 120),
        };
    }

    private function hasActions(): bool
    {
        return $this->spec['opts']['edit'] || $this->spec['opts']['delete'];
    }

    /**
     * Same sample data as the docs' in-browser preview.
     *
     * @return array<string, mixed>
     */
    private function row(int $id): array
    {
        $i = $id - 1;
        $row = ['id' => $id];

        foreach ($this->spec['columns'] as $c) {
            $field = $c['field'];

            $row[$field] = match (true) {
                $field === 'id' => $id,
                isset(self::SAMPLE[$field]) => self::SAMPLE[$field][$i % count(self::SAMPLE[$field])],
                $c['type'] === 'number' => round(fmod($i * 7.3, 40) + 2, 2),
                $c['type'] === 'boolean' => $i % 3 !== 1,
                $c['type'] === 'date' => Carbon::create(2026, ($i % 9) + 1, ($i % 27) + 1)->toDateString(),
                default => 'Value '.$id,
            };
        }

        return $row;
    }
}
