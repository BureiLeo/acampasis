<?php

namespace Tests\Feature;

use App\Models\Camp;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_access_and_changes_are_private_filterable_and_exclude_sensitive_values(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role' => 'admin', 'active' => true, 'password' => 'example-password']);
        $staff = User::factory()->create(['role' => 'secretaria', 'active' => true]);
        $camp = Camp::create(['name' => 'Serra', 'location' => 'Local', 'starts_on' => '2027-01-20', 'ends_on' => '2027-01-24']);
        $row = Registration::factory()->create(['camp_id' => $camp->id, 'details' => ['allergies' => 'Dado confidencial']]);
        $this->get('/historico')->assertRedirect(route('login'));
        $this->post('/entrar', ['email' => $admin->email, 'password' => 'invalid-password'])->assertSessionHasErrors();
        $this->assertDatabaseHas('activity_logs', ['action' => 'Falha ao entrar', 'actor_id' => null]);
        $this->post('/entrar', ['email' => $admin->email, 'password' => 'example-password'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('activity_logs', ['action' => 'Entrou no sistema', 'actor_id' => $admin->id]);
        $this->post('/sair')->assertRedirect();
        $this->actingAs($staff)->get('/historico')->assertForbidden();
        $this->get(route('registrations.edit', [$camp, $row]))->assertOk();
        $this->post(route('registrations.invite', [$camp, 'servo']), ['action' => 'generate'])->assertRedirect();
        $this->assertDatabaseHas('activity_logs', ['action' => 'Ficha consultada', 'actor_id' => $staff->id, 'camp_id' => $camp->id, 'record_id' => $row->id]);
        $this->post('/sair')->assertRedirect();
        $this->actingAs($admin)->put(route('finance.fees.update', $camp), ['worker_fee' => '150', 'camper_fee' => '250'])->assertSessionHasNoErrors();
        $this->get('/historico')->assertOk()->assertSee('Link gerado')->assertSee('Preços das fichas atualizados')->assertSee('Acesso negado');
        $this->get('/historico?usuario='.$staff->id.'&area=Inscri%C3%A7%C3%B5es&registro='.$row->id)->assertOk()->assertSee('Ficha consultada')->assertDontSee('Link gerado')->assertDontSee('Preços das fichas atualizados');
        $this->post('/sair')->assertRedirect();
        $this->assertDatabaseHas('activity_logs', ['action' => 'Saiu do sistema', 'actor_id' => $admin->id]);
        $logs = DB::table('activity_logs')->get()->toJson();
        foreach (['invalid-password', 'example-password', 'Dado confidencial', $admin->email, DB::table('team_invites')->value('token')] as $value) {
            $this->assertStringNotContainsString($value, $logs);
        }
    }
}
