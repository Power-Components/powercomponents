<?php

namespace App\Livewire;

use Livewire\Attributes\On;
use PowerComponents\LivewirePowerGrid\Button;

/** The Table Builder's table with Edit and/or Delete row buttons. */
final class BuilderTableWithActions extends BuilderTable
{
    public function actions(mixed $row): array
    {
        $class = 'pg-btn-white dark:ring-zinc-600 dark:border-zinc-600 dark:hover:bg-zinc-700 dark:ring-offset-zinc-800 dark:text-zinc-300 dark:bg-zinc-700';
        $id = (int) data_get($row, 'id');
        $buttons = [];

        if ($this->spec['opts']['edit']) {
            $buttons[] = Button::add('edit')->slot('Edit')->class($class)->dispatch('edit', ['rowId' => $id]);
        }
        if ($this->spec['opts']['delete']) {
            $buttons[] = Button::add('delete')->slot('Delete')->class($class)->confirm()->dispatch('delete', ['rowId' => $id]);
        }

        return $buttons;
    }

    #[On('edit')]
    public function edit(int $rowId): void
    {
        $this->dispatch('playground-toast', message: "edit dispatched for row {$rowId}");
    }

    #[On('delete')]
    public function delete(int $rowId): void
    {
        if (! $this->spec['opts']['delete'] || $rowId < 1 || $rowId > self::ROWS) {
            return;
        }

        $this->deleted[] = $rowId;
        $this->dispatch('playground-toast', message: "row {$rowId} deleted (only in this preview)");
    }
}
