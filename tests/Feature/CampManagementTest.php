<?php

namespace Tests\Feature;

use App\Models\Camp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CampManagementTest extends TestCase
{
    use RefreshDatabase;

    private Camp $camp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->camp = Camp::create(['name' => 'Serra', 'location' => 'Paraná', 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-05']);
        $this->loginAsRole('admin');
    }

    private function loginAsRole(string $role): void
    {
        $this->actingAs(User::factory()->create(['role' => $role, 'active' => true]));
    }

    public function test_coordinator_can_edit_without_capacity_and_preserves_old_capacity(): void
    {
        $this->loginAsRole('coordenacao');
        $camp = $this->camp;
        $camp->capacity = 10;
        $camp->save();
        $this->get('/edicoes')->assertOk()->assertDontSee('name="capacity"', false)->assertDontSee('Excluir definitivamente');
        $this->get(route('camps.edit', $camp))->assertOk()->assertSee('Serra')->assertDontSee('name="capacity"', false);
        $data = ['name' => 'Outra serra', 'location' => 'São Paulo', 'starts_on' => '2027-01-02', 'ends_on' => '2027-01-04', 'capacity' => 55];
        $this->put(route('camps.update', $camp), ['ends_on' => '2026-01-01'] + $data)->assertSessionHasErrors('ends_on');
        $this->put(route('camps.update', $camp), $data)->assertRedirect('/edicoes');
        $this->assertDatabaseHas('camps', ['id' => $camp->id, 'name' => 'Outra serra', 'capacity' => 10]);
        $this->put(route('dashboard.counts', $camp), ['campers' => 40, 'volunteers' => 1])->assertRedirect();
        $this->assertSame(40, $camp->refresh()->campers);
    }

    public function test_archive_and_restore_preserve_tasks_and_hide_edition(): void
    {
        $this->loginAsRole('coordenacao');
        $camp = $this->camp;
        $camp->tasks()->create(['title' => 'Ônibus']);
        $this->get('/?edicao='.$camp->id)->assertOk();
        $this->patch(route('camps.archive', $camp))->assertRedirect('/edicoes');
        $this->assertSoftDeleted($camp);
        $this->get('/')->assertOk()->assertDontSee('Serra');
        $this->get('/edicoes')->assertDontSee('Serra');
        $this->get('/edicoes/arquivadas')->assertOk()->assertSee('Serra');
        $this->post(route('tasks.store', $camp), ['title' => 'Outra'])->assertNotFound();
        $this->patch(route('camps.restore', $camp))->assertRedirect('/edicoes');
        $this->get('/')->assertSee('Ônibus');
    }

    public function test_admin_must_confirm_and_only_empty_editions_can_be_deleted(): void
    {
        $camp = $this->camp;
        $url = route('camps.destroy', $camp);
        $this->get('/edicoes')->assertSee('Excluir definitivamente');
        $this->delete($url)->assertSessionHasErrorsIn('deletion', 'confirm');
        $this->assertModelExists($camp);
        foreach (['campers', 'volunteers', 'income_cents', 'expense_cents'] as $column) {
            $camp->$column = 1;
            $camp->save();
            $this->delete($url, ['confirm' => 1])->assertRedirect();
            $this->assertModelExists($camp);
            $camp->$column = null;
            $camp->save();
        }
        $this->delete($url, ['confirm' => 1])->assertRedirect();
        $this->assertDatabaseMissing('camps', ['id' => $camp->id]);
    }

    public function test_tasks_protect_history_and_other_roles_are_restricted(): void
    {
        $camp = $this->camp;
        $camp->tasks()->create(['title' => 'Reunião', 'done' => true]);
        $this->delete(route('camps.destroy', $camp), ['confirm' => 1])->assertRedirect();
        $this->assertModelExists($camp);
        $this->loginAsRole('coordenacao');
        $this->delete(route('camps.destroy', $camp), ['confirm' => 1])->assertForbidden();
        foreach (['secretaria', 'tesouraria', 'equipe'] as $role) {
            $this->loginAsRole($role);
            $this->get(route('camps.edit', $camp))->assertForbidden();
            $this->put(route('camps.update', $camp))->assertForbidden();
            $this->patch(route('camps.archive', $camp))->assertForbidden();
            $this->get(route('camps.archived'))->assertForbidden();
            $this->patch(route('camps.restore', $camp))->assertForbidden();
            $this->delete(route('camps.destroy', $camp), ['confirm' => 1])->assertForbidden();
        }
    }
}
