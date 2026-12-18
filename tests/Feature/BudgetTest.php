<?php

namespace Tests\Feature;

use App\Models\Camp;
use App\Models\User;
use App\Services\CampBudget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class BudgetTest extends TestCase
{
    use RefreshDatabase;

    private Camp $camp;

    private array $item = ['description' => 'Refeições', 'category' => 'Alimentação', 'quantity' => 10, 'unit_price' => '20,05'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->actingAs(User::factory()->create(['role' => 'tesouraria', 'active' => true]));
        $this->camp = Camp::create(['name' => 'Serra', 'location' => 'Sítio', 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-05']);
    }

    private function report(): array
    {
        return app(CampBudget::class)->calculate($this->camp->refresh());
    }

    public function test_plan_is_separate_from_cash_and_supports_management(): void
    {
        $camp = $this->camp;
        $this->get('/financeiro/orcamento')->assertOk()->assertSee('Novo custo');
        $this->post(route('finance.budget.store', $camp), ['unit_price' => '0', 'quantity' => -1] + $this->item)->assertSessionHasErrorsIn('budget', ['unit_price', 'quantity']);
        $this->post(route('finance.budget.store', $camp), $this->item)->assertSessionHasNoErrors();
        $item = $camp->budgetItems()->firstOrFail();
        $this->get('/financeiro/orcamento')->assertOk()->assertSee('Falta arrecadar')->assertSee('R$ 200,50')->assertSee('Refeições');
        $this->assertSame(0, $camp->financialSummary()['balance']);
        $this->assertSame(-20050, $this->report()['balance']);
        $this->put(route('finance.budget.update', [$camp, $item]), ['quantity' => 2] + $this->item)->assertSessionHasNoErrors();
        $this->assertSame(4010, $this->report()['planned']);
        $this->delete(route('finance.budget.destroy', [$camp, $item]))->assertSessionHasErrors('confirm');
        $this->delete(route('finance.budget.destroy', [$camp, $item]), ['confirm' => 1])->assertRedirect();
        $this->assertSame(0, $this->report()['forecast']);
    }

    public function test_partial_settlements_and_reversals_do_not_double_count(): void
    {
        $camp = $this->camp;
        $this->post(route('finance.budget.store', $camp), $this->item);
        $bill = ['type' => 'saida', 'amount' => '250', 'description' => 'Compras', 'category' => 'alimentacao', 'due_on' => today()->toDateString()];
        $this->post(route('finance.bills.store', $camp), $bill);
        $this->post(route('finance.bills.store', $camp), ['type' => 'entrada', 'amount' => '100'] + $bill);
        $payment = ['paid_on' => today()->toDateString(), 'amount' => '80', 'account' => 'banco', 'method' => 'Pix'];
        foreach ($camp->bills()->get() as $account) {
            $this->post(route('finance.bills.settle', [$camp, $account]), ['operation_id' => (string) Str::uuid()] + $payment)->assertSessionHasNoErrors();
        }
        $report = $this->report();
        $this->assertSame(25000, $report['forecast']);
        $this->assertSame(17000, $report['due']);
        $this->assertSame(8000, $report['paid']);
        $this->assertSame(2000, $report['receivable']);
        $this->assertSame(-15000, $report['balance']);
        $this->get('/financeiro/orcamento')->assertSee('R$ 49,50 acima do orçamento');
        foreach ($camp->entries()->get() as $entry) {
            $this->patch(route('finance.cancel', [$camp, $entry]), ['reason' => 'Correção']);
        }
        $this->assertSame(-15000, $this->report()['balance']);
        $this->assertSame(0, $this->report()['paid']);
        foreach ($camp->bills()->get() as $account) {
            $this->patch(route('finance.bills.cancel', [$camp, $account]), ['reason' => 'Correção']);
        }
        $this->assertSame(-20050, $this->report()['balance']);
    }

    public function test_unplanned_expenses_and_initial_totals_exclude_transfers(): void
    {
        $camp = $this->camp;
        $this->post(route('finance.budget.store', $camp), $this->item);
        $this->put(route('dashboard.finance', $camp), ['income' => '500', 'expense' => '20', 'cash' => '150']);
        $data = ['amount' => '100', 'paid_on' => today()->toDateString(), 'description' => 'Frete'];
        $this->post(route('finance.transfer', $camp), ['operation_id' => (string) Str::uuid(), 'source' => 'caixa'] + $data)->assertSessionHasNoErrors();
        $this->post(route('finance.store', $camp), ['type' => 'saida', 'category' => 'Transporte', 'account' => 'banco', 'method' => 'Pix'] + $data)->assertSessionHasNoErrors();
        $this->assertSame(32050, $this->report()['forecast']);
        $this->assertSame(17950, $this->report()['balance']);
        $this->get('/financeiro/orcamento')->assertSee('Sem orçamento')->assertSee('R$ 179,50');
    }

    public function test_permissions_and_edition_isolation(): void
    {
        $camp = $this->camp;
        $other = $camp->replicate();
        $other->save();
        $this->post(route('finance.budget.store', $camp), $this->item);
        $item = $camp->budgetItems()->firstOrFail();
        $this->get('/financeiro/orcamento?edicao='.$other->id)->assertDontSee('Refeições');
        $this->put(route('finance.budget.update', [$other, $item]), $this->item)->assertNotFound();
        $this->delete(route('finance.budget.destroy', [$other, $item]), ['confirm' => 1])->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'active' => true]));
        $this->delete(route('camps.destroy', $camp), ['confirm' => 1]);
        $this->assertModelExists($camp);
        foreach (['secretaria', 'coordenacao', 'equipe'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'active' => true]));
            $this->get('/financeiro/orcamento')->assertForbidden();
            $this->post(route('finance.budget.store', $camp), $this->item)->assertForbidden();
            $this->put(route('finance.budget.update', [$camp, $item]), $this->item)->assertForbidden();
            $this->delete(route('finance.budget.destroy', [$camp, $item]), ['confirm' => 1])->assertForbidden();
        }
    }
}
