<?php

namespace Tests\Feature;

use App\Models\Camp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use RefreshDatabase;

    private Camp $camp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->actingAs(User::factory()->create(['role' => 'tesouraria', 'active' => true]));
        $this->camp = Camp::create(['name' => 'Verão', 'location' => 'Sítio', 'starts_on' => '2027-02-01', 'ends_on' => '2027-02-04']);
    }

    private function entry(): array
    {
        return ['account' => 'banco', 'amount' => '1.234,56', 'type' => 'entrada', 'paid_on' => today()->toDateString(), 'description' => 'Oferta local', 'category' => 'Doações', 'method' => 'Pix'];
    }

    public function test_cash_totals_and_filters(): void
    {
        $this->get('/financeiro')->assertOk()->assertSee('Nenhum lançamento');
        $this->put(route('dashboard.finance', $this->camp), ['income' => '100', 'expense' => '50']);
        $this->post(route('finance.store', $this->camp), $this->entry())->assertRedirect();
        $this->post(route('finance.store', $this->camp), ['amount' => '34,5', 'type' => 'saida', 'category' => 'Viagem', 'description' => 'Ônibus'] + $this->entry())->assertRedirect();
        $this->get('/financeiro')->assertOk()->assertSee('R$ 1.250,06')->assertSee('Ônibus')->assertSee('Oferta local');
        $this->get('/')->assertSee('R$ 1.250,06');
        $this->get('/financeiro?tipo=saida&categoria=Viagem&busca=nibus')->assertSee('Ônibus')->assertDontSee('Oferta local')->assertSee('R$ 1.250,06');
    }

    public function test_cancellation_is_scoped_audited_and_excluded_once(): void
    {
        $other = $this->camp->replicate();
        $other->save();
        $this->post(route('finance.store', $this->camp), $this->entry());
        $entry = $this->camp->entries()->firstOrFail();
        $this->get('/financeiro?edicao='.$other->id)->assertDontSee('Oferta local');
        $this->patch(route('finance.cancel', [$other, $entry]), ['reason' => 'erro'])->assertNotFound();
        $url = route('finance.cancel', [$this->camp, $entry]);
        $this->patch($url)->assertSessionHasErrors('reason');
        $this->patch($url, ['reason' => 'Duplicado'])->assertRedirect();
        $this->patch($url, ['reason' => 'Outro'])->assertRedirect();
        $this->assertDatabaseHas('activity_logs', ['area' => 'Financeiro', 'action' => 'Entrada registrada', 'actor_id' => auth()->id(), 'record_id' => $entry->id, 'camp_id' => $this->camp->id]);
        $this->assertSame(1, DB::table('activity_logs')->where('action', 'Lançamento cancelado')->where('record_id', $entry->id)->count());
        $this->assertSame('Duplicado', $entry->refresh()->reason);
        $this->get('/financeiro?edicao='.$this->camp->id.'&tipo=cancelados')->assertSee('Duplicado')->assertSee('R$ 0,00');
        $this->assertSame(0, $this->camp->financialSummary()['balance']);
        $this->actingAs(User::factory()->create(['role' => 'admin', 'active' => true]));
        $this->delete(route('camps.destroy', $this->camp), ['confirm' => 1]);
        $this->assertModelExists($this->camp);
    }

    public function test_invalid_entries_and_restricted_profiles(): void
    {
        $url = route('finance.store', $this->camp);
        foreach (['0', '-20', '3.56', '0,00', '1,999'] as $amount) {
            $this->post($url, ['amount' => $amount] + $this->entry())->assertSessionHasErrorsIn('entry', 'amount');
        }
        $this->post($url, ['paid_on' => today()->addDay()->toDateString()] + $this->entry())->assertSessionHasErrorsIn('entry', 'paid_on');
        $this->assertDatabaseCount('financial_entries', 0);
        foreach (['coordenacao', 'secretaria', 'equipe'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'active' => true]));
            $this->get('/financeiro')->assertForbidden();
            $this->post($url, $this->entry())->assertForbidden();
        }
    }
}
