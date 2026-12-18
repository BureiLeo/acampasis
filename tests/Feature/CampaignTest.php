<?php

namespace Tests\Feature;

use App\Models\Camp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CampaignTest extends TestCase
{
    use RefreshDatabase;

    private Camp $camp;

    private array $payment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->actingAs(User::factory()->create(['role' => 'tesouraria', 'active' => true]));
        $this->camp = Camp::create(['name' => 'Verão', 'location' => 'Sítio', 'starts_on' => '2027-02-01', 'ends_on' => '2027-02-04']);
        $this->payment = ['amount' => '120,10', 'paid_on' => today()->toDateString(), 'method' => 'Pix', 'account' => 'banco'];
    }

    public function test_donation_and_expense_have_one_effect_on_accounts_and_campaign(): void
    {
        $camp = $this->camp;
        $this->post(route('finance.campaign', $camp), ['name' => 'Almoço', 'goal' => '240,20'])->assertSessionHasNoErrors();
        $campaign = $camp->campaigns()->firstOrFail();
        $this->get('/financeiro')->assertOk()->assertSee('Almoço');
        $this->post(route('finance.donate', $camp), ['campaign_id' => $campaign->id, 'donor' => 'Ana', 'type' => 'saida'] + $this->payment)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('financial_entries', 1);
        $donation = $camp->entries()->firstOrFail();
        $this->assertSame('entrada', $donation->type);
        $this->post(route('finance.store', $camp), ['campaign_id' => $campaign->id, 'account' => 'caixa', 'type' => 'saida', 'method' => 'Dinheiro', 'description' => 'Arroz', 'category' => 'Compras', 'amount' => '20,05'] + $this->payment)->assertSessionHasNoErrors();
        $this->get('/financeiro?busca=Ana')->assertOk()->assertSee('50,0%')->assertSee('R$ 100,05')->assertDontSee('Arroz');
        $this->assertEquals(['caixa' => -2005, 'banco' => 12010, 'pendente' => 0], $camp->financialSummary()['accounts']);
        $this->get('/')->assertSee('R$ 100,05');
        $this->patch(route('finance.cancel', [$camp, $donation]), ['reason' => 'Erro']);
        $this->get('/financeiro')->assertOk()->assertSee('0,0%')->assertSee('R$ -20,05');
        $this->assertSame(0, $camp->financialSummary()['accounts']['banco']);
    }

    public function test_access_validation_and_anonymous_donations(): void
    {
        $other = $this->camp->replicate();
        $other->save();
        $foreign = $other->campaigns()->create(['name' => 'Outra']);
        $url = route('finance.donate', $this->camp);
        $this->post($url, ['campaign_id' => $foreign->id] + $this->payment)->assertSessionHasErrorsIn('donation', 'campaign_id');
        $this->post($url, ['account' => 'outra'] + $this->payment)->assertSessionHasErrorsIn('donation', 'account');
        $this->assertDatabaseCount('financial_entries', 0);
        $this->post($url, $this->payment)->assertSessionHasNoErrors();
        $this->get('/financeiro?edicao='.$this->camp->id)->assertSee('Anônimo')->assertDontSee('Outra');
        $this->actingAs(User::factory()->create(['role' => 'secretaria', 'active' => true]));
        $this->post($url, $this->payment)->assertForbidden();
        $this->post(route('finance.campaign', $this->camp), ['name' => 'Campanha'])->assertForbidden();
    }

    public function test_opening_balance_and_legacy_entries(): void
    {
        $camp = $this->camp;
        $this->put(route('dashboard.finance', $camp), ['income' => '200', 'expense' => '50', 'cash' => '30']);
        $this->post(route('finance.donate', $camp), $this->payment);
        $entry = $camp->entries()->firstOrFail();
        $entry->update(['account' => null]);
        $this->assertEquals(['caixa' => 3000, 'banco' => 12000, 'pendente' => 12010], $camp->refresh()->financialSummary()['accounts']);
        $this->patch(route('finance.assign', [$camp, $entry]), ['account' => 'banco']);
        $this->assertEquals(['caixa' => 3000, 'banco' => 24010, 'pendente' => 0], $camp->financialSummary()['accounts']);
    }
}
