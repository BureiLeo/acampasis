<?php

namespace Tests\Feature;

use App\Models\Camp;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShirtTest extends TestCase
{
    use RefreshDatabase;

    public function test_shirt_filters_delivery_and_reversal_are_scoped_and_audited(): void
    {
        $this->withoutVite();
        $camp = Camp::create(['name' => 'Serra', 'location' => 'Paraná', 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-05']);
        $other = Camp::create(['name' => 'Vale', 'location' => 'Paraná', 'starts_on' => '2028-01-01', 'ends_on' => '2028-01-05']);
        $worker = Registration::factory()->create(['camp_id' => $camp->id, 'profile' => 'servo', 'name' => 'José Lima', 'details' => ['shirt' => 'M', 'team' => 'Cozinha', 'allergies' => 'privado']]);
        Registration::factory()->create(['camp_id' => $camp->id, 'name' => 'Ana Lopes', 'details' => ['shirt' => 'Outro', 'shirt_notes' => 'Infantil 10', 'tribe' => 'Azul']]);
        Registration::factory()->create(['camp_id' => $other->id, 'name' => 'Outra pessoa']);
        $url = route('shirts.update', [$camp, $worker]);
        $this->actingAs(User::factory()->create(['role' => 'equipe', 'active' => true]))->get('/camisetas')->assertForbidden();
        $this->put($url, ['delivered' => 1])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'secretaria', 'active' => true]))->get('/camisetas?edicao='.$camp->id)->assertOk()->assertSee('Infantil 10')->assertSee('José Lima')->assertDontSee('privado')->assertDontSee('Outra pessoa');
        $this->get('/camisetas?nome=jose&grupo=Cozinha&tamanho=M')->assertSee('José Lima')->assertDontSee('Ana Lopes');
        $this->put(route('shirts.update', [$other, $worker]), ['delivered' => 1])->assertNotFound();
        $this->put($url, ['delivered' => 1])->assertRedirect();
        $this->assertNotNull($worker->refresh()->shirt_delivered_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'Camiseta entregue', 'record_id' => $worker->id]);
        $this->get('/camisetas?situacao=pendente')->assertSee('Ana Lopes')->assertDontSee('id="ficha-'.$worker->id.'"', false);
        $this->put($url, ['delivered' => 0])->assertRedirect();
        $this->assertNull($worker->refresh()->shirt_delivered_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'Entrega de camiseta desfeita']);
    }
}
