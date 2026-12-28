<?php

namespace Tests\Feature;

use App\Models\Camp;
use App\Models\FinancialEntry;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RegistrationPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_fees_are_scoped_and_payments_update_the_ledger_once(): void
    {
        $this->withoutVite();
        $camp = Camp::create(['name' => 'Sol', 'location' => 'Sítio', 'starts_on' => '2027-01-20', 'ends_on' => '2027-01-24']);
        $other = $camp->replicate();
        $other->save();
        $camper = Registration::factory()->create(['camp_id' => $camp->id]);
        $worker = Registration::factory()->create(['camp_id' => $camp->id, 'profile' => 'servo', 'coordinator' => true]);
        $page = route('finance.fees', ['edicao' => $camp->id, 'ficha' => $camper->id]);
        $url = route('finance.fees.store', [$camp, $camper]);
        $settings = route('finance.fees.update', $camp);
        $this->actingAs(User::factory()->create(['role' => 'secretaria', 'active' => true]));
        $this->get($page)->assertForbidden();
        $this->put($settings)->assertForbidden();
        $this->post($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'tesouraria', 'active' => true]));
        $this->get($page)->assertOk()->assertSee('Sem valor');
        $this->put($settings, ['camper_fee' => '250,00', 'worker_fee' => '150'])->assertSessionHasNoErrors();
        $this->assertNull($other->refresh()->worker_fee);
        $this->get($page)->assertOk()->assertSee('400,00')->assertSee('Registrar recebimento');
        $data = ['fee' => 25000, 'amount' => '40,50', 'account' => 'banco', 'method' => 'Pix', 'paid_on' => today()->toDateString(), 'operation_id' => (string) Str::uuid()];
        $this->post(route('finance.fees.store', [$other, $camper]), $data)->assertNotFound();
        $this->post($url, $data)->assertSessionHasNoErrors();
        $this->post($url, $data)->assertSessionHasErrors('amount');
        $this->get($page)->assertSee('Parcial')->assertSee('209,50');
        $this->put($settings, ['camper_fee' => '300', 'worker_fee' => '150'])->assertSessionHasNoErrors();
        $this->assertSame(25000, $camper->refresh()->fee($camp->refresh()));
        $data['operation_id'] = (string) Str::uuid();
        $data['amount'] = '210';
        $this->post($url, $data)->assertSessionHasErrors('amount');
        $data['amount'] = '209,50';
        $this->post($url, $data)->assertSessionHasNoErrors();
        $this->get($page)->assertSee('Paga')->assertDontSee('Registrar recebimento');
        $this->post(route('finance.fees.store', [$camp, $worker]), ['operation_id' => (string) Str::uuid(), 'fee' => 15000, 'account' => 'caixa', 'amount' => '150', 'method' => 'Dinheiro'] + $data)->assertSessionHasNoErrors();
        $this->assertSame(40000, $camp->financialSummary()['balance']);
        $this->patch(route('finance.cancel', [$camp, FinancialEntry::first()]), ['reason' => 'Correção'])->assertRedirect();
        $this->get($page)->assertSee('Parcial')->assertSee('40,50');
        $this->assertSame(35950, $camp->financialSummary()['balance']);
    }

    public function test_team_list_and_batch_only_settle_current_balances_together(): void
    {
        $this->withoutVite();
        $camp = Camp::create(['name' => 'Sol', 'location' => 'Sítio', 'starts_on' => '2027-01-20', 'ends_on' => '2027-01-24']);
        $camp->worker_fee = 15000;
        $camp->save();
        $other = $camp->replicate();
        $other->save();
        $base = ['camp_id' => $camp->id, 'profile' => 'servo', 'details' => ['team' => 'Cozinha']];
        $ana = Registration::factory()->create(['name' => 'Ana Silva'] + $base);
        $jose = Registration::factory()->create(['name' => 'José Alves', 'coordinator' => true] + $base);
        $outside = Registration::factory()->create(['name' => 'Outra edição', 'camp_id' => $other->id] + $base);
        $wrong = Registration::factory()->create(['name' => 'Outra equipe', 'details' => ['team' => 'Capela']] + $base);
        $camper = Registration::factory()->create(['name' => 'Campista teste', 'profile' => 'campista'] + $base);
        $page = route('finance.teams', ['edicao' => $camp->id, 'equipe' => 'Cozinha']);
        $url = route('finance.teams.batch', $camp);
        $this->actingAs(User::factory()->create(['role' => 'secretaria', 'active' => true]))->get($page)->assertForbidden();
        $this->post($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'tesouraria', 'active' => true]));
        $this->get($page)->assertOk()->assertSee('Ana Silva')->assertSee('José Alves')->assertSee('300,00')->assertDontSee('Outra edição')->assertDontSee('Outra equipe')->assertDontSee('Campista teste');
        $data = ['account' => 'banco', 'method' => 'Pix', 'paid_on' => today()->toDateString(), 'operation_id' => (string) Str::uuid(), 'team' => 'Cozinha'];
        $this->post(route('finance.fees.store', [$camp, $jose]), ['amount' => '50', 'fee' => 15000, 'operation_id' => (string) Str::uuid()] + $data)->assertSessionHasNoErrors();
        $this->get($page.'&busca=jose&situacao=Parcial')->assertSee('José Alves')->assertDontSee('Ana Silva')->assertSee('100,00');
        foreach ([$outside, $wrong, $camper, $jose] as $invalid) {
            $this->post($url, ['balances' => [$ana->id => 15000, $invalid->id => 15000]] + $data)->assertSessionHasErrors('balances');
            $this->assertDatabaseCount('financial_entries', 1);
        }
        $batch = ['balances' => [$ana->id => 15000, $jose->id => 10000]] + $data;
        $this->post($url, $batch)->assertSessionHasNoErrors();
        $this->post($url, $batch)->assertSessionHasErrors('balances');
        $this->assertDatabaseCount('financial_entries', 3);
        $this->assertSame(30000, $camp->financialSummary()['balance']);
        $this->get($page.'&situacao=pendente')->assertDontSee('Ana Silva')->assertDontSee('José Alves');
        $this->get($page.'&situacao=Paga')->assertSee('Ana Silva')->assertSee('José Alves');
    }
}
