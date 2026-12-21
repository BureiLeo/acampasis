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
}
