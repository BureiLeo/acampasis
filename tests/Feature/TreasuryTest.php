<?php

namespace Tests\Feature;

use App\Models\Camp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TreasuryTest extends TestCase
{
    use RefreshDatabase;

    private Camp $camp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->actingAs(User::factory()->create(['role' => 'tesouraria', 'active' => true]));
        $this->camp = Camp::create(['name' => 'Verão', 'location' => 'Sítio', 'starts_on' => '2027-02-01', 'ends_on' => '2027-02-04']);
        $this->camp->income_cents = 10000;
        $this->camp->opening_cash_cents = 3000;
        $this->camp->save();
    }

    private function payment(): array
    {
        return ['paid_on' => today()->toDateString(), 'amount' => '20,01', 'operation_id' => (string) Str::uuid(), 'method' => 'Pix', 'account' => 'banco'];
    }

    private function bill(string $type = 'saida'): array
    {
        return ['description' => 'Transporte', 'category' => 'Viagem', 'type' => $type, 'amount' => '60,10', 'due_on' => today()->subDay()->toDateString()];
    }

    public function test_transfers_balance_and_reversal(): void
    {
        $camp = $this->camp;
        $url = route('finance.transfer', $camp);
        $data = ['source' => 'caixa'] + $this->payment();
        $this->post($url, $data)->assertSessionHasNoErrors();
        $this->post($url, $data);
        $this->assertDatabaseCount('financial_entries', 1);
        $summary = $camp->financialSummary();
        $this->assertSame(999, $summary['accounts']['caixa']);
        $this->assertSame(9001, $summary['accounts']['banco']);
        $this->assertSame(10000, $summary['balance']);
        $this->assertSame(10000, $summary['income']);
        $this->assertSame(0, $summary['expense']);
        $this->get('/financeiro?tipo=transfer&conta=banco')->assertOk()->assertSee('Transferência interna');
        $this->post($url, ['source' => 'caixa'] + $this->payment())->assertSessionHasErrorsIn('transfer', 'amount');
        $this->post($url, ['source' => 'banco'] + $this->payment())->assertSessionHasNoErrors();
        $this->assertSame(3000, $camp->financialSummary()['accounts']['caixa']);
        $this->patch(route('finance.cancel', [$camp, $camp->entries()->latest('id')->first()]), ['reason' => 'Erro']);
        $this->assertSame(999, $camp->financialSummary()['accounts']['caixa']);
    }

    public function test_partial_and_complete_settlement_then_cancellation(): void
    {
        $camp = $this->camp;
        $this->post(route('finance.bills.store', $camp), $this->bill())->assertSessionHasNoErrors();
        $bill = $camp->bills()->firstOrFail();
        $this->assertSame(10000, $camp->financialSummary()['balance']);
        $this->get('/financeiro/contas')->assertOk()->assertSee('Vencida')->assertSee('R$ 39,90');
        $url = route('finance.bills.settle', [$camp, $bill]);
        $data = $this->payment();
        $this->post($url, $data)->assertSessionHasNoErrors();
        $this->post($url, $data);
        $this->assertDatabaseCount('financial_entries', 1);
        $this->get('/financeiro/contas')->assertSee('R$ 40,09');
        $this->patch(route('finance.bills.cancel', [$camp, $bill]), ['reason' => 'Erro']);
        $this->assertNull($bill->refresh()->cancelled_at);
        $this->post($url, ['amount' => '40,10'] + $this->payment())->assertSessionHasErrorsIn('settle'.$bill->id, 'amount');
        $this->post($url, ['amount' => '40,09'] + $this->payment())->assertSessionHasNoErrors();
        $this->get('/financeiro/contas?situacao=quitadas')->assertSee('Transporte');
        $this->assertSame(3990, $camp->financialSummary()['balance']);
        $this->patch(route('finance.cancel', [$camp, $bill->entries()->first()]), ['reason' => 'Erro']);
        $this->get('/financeiro/contas?situacao=vencidas')->assertSee('Transporte')->assertSee('R$ 20,01');
    }

    public function test_receivables_cancellation_and_permissions(): void
    {
        $camp = $this->camp;
        $this->post(route('finance.bills.store', $camp), $this->bill('entrada'));
        $bill = $camp->bills()->firstOrFail();
        $other = $camp->replicate();
        $other->save();
        $this->post(route('finance.bills.settle', [$other, $bill]), $this->payment())->assertNotFound();
        $this->post(route('finance.bills.settle', [$camp, $bill]), $this->payment())->assertSessionHasNoErrors();
        $this->assertSame(12001, $camp->financialSummary()['balance']);
        $this->post(route('finance.bills.store', $camp), $this->bill());
        $cancel = $camp->bills()->latest('id')->first();
        $this->patch(route('finance.bills.cancel', [$camp, $cancel]), ['reason' => 'Duplicada']);
        $this->get('/financeiro/contas?situacao=canceladas')->assertSee('Duplicada');
        $this->post(route('finance.bills.settle', [$camp, $cancel]), $this->payment())->assertSessionHasErrorsIn('settle'.$cancel->id, 'amount');
        $this->actingAs(User::factory()->create(['role' => 'secretaria', 'active' => true]));
        $this->get('/financeiro/contas')->assertForbidden();
        $this->post(route('finance.transfer', $camp))->assertForbidden();
        $this->post(route('finance.bills.store', $camp))->assertForbidden();
        $this->post(route('finance.bills.settle', [$camp, $bill]))->assertForbidden();
    }
}
