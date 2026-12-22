<?php

namespace Tests\Feature;

use App\Models\Camp;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuadrantTest extends TestCase
{
    use RefreshDatabase;

    public function test_distribution_respects_surnames_links_balance_and_revisions(): void
    {
        $this->withoutVite();
        $user = User::factory()->create(['role' => 'secretaria', 'active' => true]);
        $this->actingAs($user);
        $camp = Camp::create(['name' => 'Sol', 'location' => 'Sítio', 'starts_on' => '2027-01-20', 'ends_on' => '2027-01-24']);
        $colors = array_keys(Registration::TRIBES);
        $names = ['Ana de Sá', 'Leo Sa Burei', 'Rui Lima', 'Mari Souza', 'José Silva', 'Téo Melo', 'Alice Pires', 'Gabi Costa', 'Tom Dias'];
        $rows = [];
        $placements = [];
        foreach ($names as $i => $name) {
            $row = Registration::factory()->create(['name' => $name, 'camp_id' => $camp->id, 'user_id' => $user->id, 'details' => ['tribe' => 'Judá', 'shirt' => 'M', 'separate_from' => $i === 0 ? 'Rui Lima' : '']]);
            $rows[] = $row;
            $placements[$row->id] = ['tribe' => $colors[$i % 8], 'revision' => 1];
        }
        $servo = Registration::factory()->create(['camp_id' => $camp->id, 'user_id' => $user->id, 'profile' => 'servo', 'name' => 'Servo privado']);
        $this->get('/quadrante')->assertOk()->assertSee('Tribo Marrom')->assertSee('Tribo Azul')->assertDontSee('Servo privado');
        $url = route('quadrant.update', $camp);
        foreach ([1, 2, 3] as $i) {
            $bad = $placements;
            $bad[$rows[$i]->id]['tribe'] = 'Marrom';
            $this->put($url, ['placements' => $bad])->assertSessionHasErrors('placements');
            $this->assertSame('Judá', $rows[0]->refresh()->details['tribe']);
        }
        $bad = $placements;
        $bad[$rows[8]->id]['tribe'] = 'Azul';
        $bad[$rows[1]->id]['tribe'] = 'Marrom';
        $this->put($url, ['placements' => $bad])->assertSessionHasErrors('placements');
        $bad = $placements;
        $bad[$rows[8]->id]['tribe'] = 'Laranja';
        $bad[$rows[2]->id]['tribe'] = 'Marrom';
        $this->put($url, ['placements' => $bad])->assertSessionHasErrors('placements');
        $this->put($url, ['placements' => $placements])->assertSessionHasNoErrors();
        $this->assertSame('Marrom', $rows[0]->refresh()->details['tribe']);
        $this->assertSame('M', $rows[0]->details['shirt']);
        $this->put($url, ['placements' => $placements])->assertSessionHasErrors('placements');
        $this->assertSame(1, $servo->refresh()->revision);
        $this->actingAs(User::factory()->create(['role' => 'equipe', 'active' => true]));
        $this->get('/quadrante')->assertForbidden();
        $this->put($url, ['placements' => $placements])->assertForbidden();
    }
}
