<?php

namespace Tests\Feature;

use App\Models\Camp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'active' => true]));
        $this->travelTo(now()->setDate(2027, 3, 10)->startOfDay());
    }

    private function camp(int $day): Camp
    {
        return Camp::create(['name' => "Edição $day", 'location' => 'Sítio', 'starts_on' => today()->addDays($day), 'ends_on' => today()->addDays($day + 2)]);
    }

    public function test_selects_active_edition_and_remembers_choice(): void
    {
        $this->get('/')->assertOk()->assertSee('Nenhuma edição');
        $old = $this->camp(-6);
        $this->get('/')->assertSee('Edição encerrada');
        $next = $this->camp(5);
        $this->get('/')->assertSee('Faltam 5 dias');
        $this->camp(-1);
        $this->get('/')->assertOk()->assertSee('Em andamento · Dia 2 de 3');
        $this->get('/?edicao='.$old->id)->assertSee('Edição encerrada');
        $this->get('/')->assertSee('Edição encerrada');
        $this->get('/?edicao=9999')->assertNotFound();
    }

    public function test_validates_counts_and_keeps_totals_separate(): void
    {
        $camp = $this->camp(1);
        $other = $this->camp(4);
        $this->get('/')->assertSee('Começa amanhã')->assertSee('Sem dados financeiros');
        $this->put(route('dashboard.counts', $camp), ['campers' => -1, 'volunteers' => 1])->assertSessionHasErrorsIn('counts', 'campers');
        $this->put(route('dashboard.counts', $camp), ['campers' => 75, 'volunteers' => 10])->assertRedirect();
        $this->put(route('dashboard.finance', $camp), ['income' => '1.250,50', 'expense' => '300,5'])->assertRedirect();
        $this->get('/')->assertOk()->assertSee('75')->assertDontSee('Vagas livres')->assertSee('R$ 950,00');
        $this->get('/?edicao='.$other->id)->assertSee('Sem dados financeiros')->assertDontSee('R$ 950,00');
        $this->put(route('dashboard.finance', $other), ['income' => '12.35', 'expense' => '0'])->assertSessionHasErrorsIn('finance', 'income');
    }

    public function test_tasks_are_scoped_and_reversible(): void
    {
        $camp = $this->camp(0);
        $other = $this->camp(3);
        $this->post(route('tasks.store', $camp), ['title' => 'Confirmar ônibus'])->assertRedirect();
        $task = $camp->tasks()->firstOrFail();
        $this->get('/')->assertSee('Confirmar ônibus');
        $this->patch(route('tasks.update', [$other, $task]), ['done' => 1])->assertNotFound();
        foreach ([1, 0] as $done) {
            $this->patch(route('tasks.update', [$camp, $task]), ['done' => $done])->assertRedirect();
            $this->assertSame((bool) $done, $task->fresh()->done);
        }
    }

    public function test_roles_cannot_access_unrelated_data(): void
    {
        $camp = $this->camp(0);
        $this->followingRedirects()->put(route('dashboard.finance', $camp), ['income' => '300', 'expense' => '12'])
            ->assertSee('Resumo financeiro atualizado.')->assertSee('R$ 288,00');
        foreach (['equipe', 'secretaria', 'coordenacao', 'tesouraria'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'active' => true]));
            $page = $this->get('/')->assertOk();
            if ($role !== 'tesouraria') {
                $page->assertDontSee('R$ 288,00')->assertDontSee('Resumo financeiro');
                $this->put(route('dashboard.finance', $camp))->assertForbidden();
            } else {
                $page->assertSee('R$ 288,00');
            }
            if (in_array($role, ['equipe', 'tesouraria'])) {
                $this->post(route('tasks.store', $camp))->assertForbidden();
                $this->put(route('dashboard.counts', $camp))->assertForbidden();
            }
        }
    }
}
