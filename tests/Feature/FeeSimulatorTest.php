<?php

namespace Tests\Feature;

use App\Models\Camp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeeSimulatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->actingAs(User::factory()->create(['role' => 'tesouraria', 'active' => true]));
    }

    public function test_simulation_uses_the_selected_forecast_and_active_donations_only(): void
    {
        $this->get('/financeiro/simulador')->assertRedirect('/financeiro');
        $camp = Camp::create(['name' => 'Serra', 'location' => 'Sítio', 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-05']);
        $other = $camp->replicate();
        $other->save();
        $this->post(route('finance.budget.store', $camp), ['description' => 'Almoço', 'category' => 'Alimentação', 'quantity' => 100, 'unit_price' => '23,50']);
        $treasurer = auth()->user();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'active' => true]))
            ->put(route('dashboard.counts', $camp), ['campers' => 120, 'volunteers' => 55])->assertRedirect();
        $this->actingAs($treasurer);
        $payment = ['amount' => '200', 'paid_on' => today()->toDateString(), 'method' => 'Pix', 'account' => 'banco'];
        $this->post(route('finance.donate', $camp), $payment);
        $this->post(route('finance.donate', $camp), $payment);
        $this->patch(route('finance.cancel', [$camp, $camp->entries()->first()]), ['reason' => 'Duplicado']);
        $this->post(route('finance.store', $camp), ['description' => 'Inscrição', 'type' => 'entrada', 'category' => 'Inscrições'] + $payment);
        $this->get(route('finance.simulator', ['edicao' => $camp->id]))->assertOk()
            ->assertViewHas('forecast', 235000)->assertViewHas('donations', 20000)
            ->assertSee('2.350,00')->assertSee('value="120"', false)->assertSee('value="55"', false);
        $this->get('/financeiro/simulador')->assertViewHas('forecast', 235000);
        $this->get(route('finance.simulator', ['edicao' => $other->id]))->assertOk()
            ->assertViewHas('forecast', 0)->assertViewHas('donations', 0);
        $this->assertSame(40000, $camp->financialSummary()['balance']);
        $this->assertDatabaseCount('budget_items', 1);
        $this->assertDatabaseCount('financial_entries', 3);
    }

    public function test_restricted_profiles_cannot_view_the_simulator(): void
    {
        foreach (['equipe', 'secretaria', 'coordenacao'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'active' => true]));
            $this->get('/financeiro/simulador')->assertForbidden();
        }
    }
}
