<?php

namespace Tests\Feature;

use App\Livewire\BuilderTable;
use App\Livewire\BuilderTableWithActions;
use Livewire\Livewire;
use Tests\TestCase;

class EmbedTest extends TestCase
{
    private function spec(array $overrides = []): array
    {
        return array_replace_recursive([
            'columns' => [
                ['title' => 'ID', 'field' => 'id', 'type' => 'number', 'sortable' => true, 'searchable' => false, 'filter' => false, 'editable' => false],
                ['title' => 'Name', 'field' => 'name', 'type' => 'string', 'sortable' => true, 'searchable' => true, 'filter' => true, 'editable' => true],
                ['title' => 'In stock', 'field' => 'in_stock', 'type' => 'boolean', 'sortable' => false, 'searchable' => false, 'filter' => true, 'editable' => true],
                ['title' => 'Created at', 'field' => 'created_at', 'type' => 'date', 'sortable' => true, 'searchable' => false, 'filter' => false, 'editable' => false],
            ],
            'opts' => ['search' => true, 'toggleColumns' => true, 'recordCount' => true, 'checkbox' => true, 'export' => false, 'edit' => true, 'delete' => true, 'perPage' => 10],
        ], $overrides);
    }

    private function encode(array $spec): string
    {
        return rtrim(strtr(base64_encode(json_encode($spec)), '+/', '-_'), '=');
    }

    public function test_it_renders_a_real_powergrid_table_from_the_spec(): void
    {
        $this->get('/embed?spec='.$this->encode($this->spec()))
            ->assertOk()
            ->assertSee('Moqueca Baiana')
            ->assertSee('Showing')
            ->assertHeader('Content-Security-Policy', 'frame-ancestors http://localhost:5199')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_it_rejects_invalid_specs(): void
    {
        $this->get('/embed?spec='.$this->encode($this->spec(['columns' => [['field' => 'Bad Field!']]])))->assertStatus(422);
        $this->get('/embed?spec=not-base64-json')->assertStatus(422);
        $this->get('/embed')->assertStatus(422);
        $this->get('/embed?spec='.str_repeat('a', 5000))->assertStatus(422);
    }

    public function test_column_titles_are_escaped(): void
    {
        $spec = $this->spec();
        $spec['columns'][1]['title'] = '<img src=x onerror=alert(1)>';

        $html = $this->get('/embed?spec='.$this->encode($spec))->assertOk()->getContent();

        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringContainsString('&lt;img src=x', $html);
    }

    public function test_there_is_no_other_page(): void
    {
        $this->get('/')->assertNotFound();
    }

    public function test_spec_cannot_be_changed_from_the_browser(): void
    {
        $component = Livewire::test(BuilderTable::class, ['spec' => \App\Support\PlaygroundSpec::decode($this->encode($this->spec()))]);

        $this->expectException(\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class);
        $component->set('spec', ['columns' => [], 'opts' => []]);
    }

    public function test_it_renders_without_row_buttons(): void
    {
        $this->get('/embed?spec='.$this->encode($this->spec(['opts' => ['edit' => false, 'delete' => false]])))
            ->assertOk()
            ->assertSee('Moqueca Baiana')
            ->assertDontSee('>Delete<', false);
    }

    public function test_inline_edits_and_deletes_stay_in_component_state(): void
    {
        $component = Livewire::test(BuilderTableWithActions::class, ['spec' => \App\Support\PlaygroundSpec::decode($this->encode($this->spec()))]);

        // The browser cannot call onPluginUpdated; PowerGrid's inline-edit plugin does, server side.
        $table = $component->instance();
        $table->onPluginUpdated('inlineEdit', 'updated', ['id' => 1, 'field' => 'name', 'value' => 'Changed']);
        $table->onPluginUpdated('inlineEdit', 'updated', ['id' => 1, 'field' => 'created_at', 'value' => 'x']);
        $table->onPluginUpdated('inlineEdit', 'updated', ['id' => 999, 'field' => 'name', 'value' => 'x']);
        $this->assertSame([1 => ['name' => 'Changed']], $table->edits);

        $component->call('delete', 2)
            ->assertSet('deleted', [2])
            ->call('delete', 999)
            ->assertSet('deleted', [2]);
    }
}
