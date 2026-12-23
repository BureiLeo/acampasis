<?php

namespace Tests\Feature;

use App\Models\Camp;
use App\Models\Registration;
use App\Models\User;
use App\Support\TribeRules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class TeamInviteTest extends TestCase
{
    use RefreshDatabase;

    public function test_camper_link_records_contacts_for_quadrant_without_exposing_assignments(): void
    {
        $this->withoutVite();
        $camp = Camp::create(['name' => 'Serra', 'location' => 'Sítio', 'starts_on' => '2027-01-20', 'ends_on' => '2027-01-24']);
        $manager = User::factory()->create(['role' => 'secretaria', 'active' => true]);
        $invite = route('registrations.invite', [$camp, 'campista']);
        $this->actingAs($manager)->post($invite, ['action' => 'generate'])->assertRedirect();
        $url = route('invite.show', [$camp, DB::table('team_invites')->where('kind', 'campista')->value('token')]);
        auth()->logout();
        $this->get($url)->assertOk()->assertSee('Inscrição de campista')->assertSee('Comida favorita')->assertSee('Paróquia')->assertSee('has_contacts')->assertDontSee('Tribo')->assertDontSee('name="team"', false);
        $this->post($url, [])->assertSessionHasErrors(['name', 'birth_date', 'cpf', 'address', 'community', 'favorite_food', 'emergency_name', 'emergency_phone', 'shirt', 'has_contacts']);
        $data = ['submission' => (string) Str::uuid(), 'name' => 'Ana Dias', 'birth_date' => '2000-01-01', 'cpf' => '52998224725', 'address' => 'Rua das Flores, 8', 'community' => 'Santa Clara', 'favorite_food' => 'Lasanha', 'emergency_name' => 'Maria Dias', 'emergency_phone' => '42999991234', 'shirt' => 'M', 'has_contacts' => 'sim', 'profile' => 'servo', 'team' => 'Cozinha', 'coordinator' => 1, 'tribe' => 'Verde'];
        $this->post($url, $data)->assertSessionHasErrors('separate_from');
        $data['separate_from'] = 'Joao Costa, Bela Alves';
        $this->post($url, $data)->assertSessionHasNoErrors();
        $this->post($url, ['submission' => (string) Str::uuid()] + $data)->assertRedirect();
        $row = $camp->registrations()->sole();
        $this->assertSame('campista', $row->profile);
        $this->assertFalse((bool) $row->coordinator);
        $this->assertArrayNotHasKey('tribe', $row->details);
        $this->assertArrayNotHasKey('team', $row->details);
        $this->assertSame('Lasanha', $row->details['favorite_food']);
        $this->assertStringNotContainsString('Rua das Flores', $row->getRawOriginal('details'));
        $this->post($url, ['submission' => (string) Str::uuid(), 'has_contacts' => 'nao', 'cpf' => '12345678909', 'name' => 'João Costa'] + $data)->assertSessionHasNoErrors();
        $peer = $camp->registrations()->latest('id')->first();
        $this->assertArrayNotHasKey('separate_from', $peer->details);
        $graph = (new TribeRules)->graph($camp->registrations()->get());
        $this->assertContains($row->id, $graph['edges'][$peer->id]);
        $this->assertStringContainsString('Bela Alves', $graph['errors'][$row->id]);
        $this->actingAs($manager)->get(route('registrations.edit', [$camp, $row]))->assertOk()->assertSee('Lasanha')->assertSee('Rua das Flores');
        $this->post($invite, ['action' => 'disable'])->assertRedirect();
        $this->get($url)->assertNotFound();
    }

    public function test_public_form_is_scoped_revocable_and_does_not_grant_access(): void
    {
        $this->withoutVite();
        $camp = Camp::create(['name' => 'Serra', 'location' => 'Sítio', 'starts_on' => '2027-01-20', 'ends_on' => '2027-01-24']);
        $other = $camp->replicate();
        $other->save();
        $manager = User::factory()->create(['role' => 'secretaria', 'active' => true]);
        $this->actingAs($manager);
        foreach (['servo', 'coordenador'] as $kind) {
            $this->post(route('registrations.invite', [$camp, $kind]), ['action' => 'generate'])->assertRedirect();
        }
        $links = DB::table('team_invites')->pluck('token', 'kind');
        $url = route('invite.show', [$camp, $links['servo']]);
        $coord = route('invite.show', [$camp, $links['coordenador']]);
        $this->get('/inscricoes?edicao='.$camp->id)->assertOk()->assertSee($url)->assertSee($coord);
        auth()->logout();
        $this->get($url)->assertOk()->assertSee('Casa da Mãe')->assertSee('Coordenação Geral')->assertDontSee('Uso da Secretaria');
        $this->get(route('invite.show', [$other, $links['servo']]))->assertNotFound();
        $this->post($url, [])->assertSessionHasErrors(['name', 'phone', 'birth_date', 'cpf', 'sex', 'team', 'shirt', 'external_phone']);
        $data = ['submission' => (string) Str::uuid(), 'name' => 'Teste', 'phone' => '11999999999', 'external_phone' => '11999999998', 'birth_date' => '2000-01-01', 'cpf' => '12345678909', 'shirt' => 'M', 'team' => 'Cozinha', 'sex' => 'Feminino', 'coordinator' => 1, 'camp_id' => $other->id, 'profile' => 'campista', 'checked_by' => 'Não aceitar'];
        $this->get($url)->assertSee('<select name="sex"', false)->assertSee('Masculino')->assertSee('Feminino')->assertSee('data-mask="phone"', false);
        $this->post($url, ['cpf' => '12345678900', 'phone' => '999999999', 'sex' => 'outro'] + $data)->assertSessionHasErrors(['cpf', 'phone', 'sex']);
        $this->post($url, ['team' => 'Inválida'] + $data)->assertSessionHasErrors('team');
        $this->post($url, $data)->assertRedirect($url);
        $this->get($url)->assertSee('Formulário recebido')->assertDontSee($data['cpf']);
        $entry = $camp->registrations()->sole();
        $this->assertFalse((bool) $entry->coordinator);
        $this->assertNull($entry->details['checked_by']);
        $this->post($coord, ['submission' => (string) Str::uuid()] + $data)->assertRedirect($coord);
        $this->assertFalse((bool) $entry->fresh()->coordinator);
        $this->post($coord, ['submission' => (string) Str::uuid(), 'cpf' => '52998224725', 'coordinator' => 0] + $data)->assertRedirect($coord);
        $this->assertSame(2, $camp->registrationCounts()['servo']);
        $this->assertSame('Cozinha', Registration::where('coordinator', true)->sole()->details['team']);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
        $this->actingAs($manager);
        $this->get('/inscricoes?equipe=Cozinha&busca=tes&coordenadores=1')->assertOk()->assertSee('1 inscrição encontrada')->assertSee('Coordenador · Cozinha');
        $this->get('/inscricoes?equipe=Capela&busca=Teste')->assertSee('Nenhum cadastro encontrado');
        $this->get('/inscricoes?equipe=Cozinha&busca=outro')->assertSee('Nenhum cadastro encontrado');
        $this->get('/inscricoes?coordenadores=1')->assertOk()->assertSee('Coordenador · Cozinha');
        $this->post(route('registrations.invite', [$camp, 'servo']), ['action' => 'generate']);
        $this->get($url)->assertNotFound();
        $this->post(route('registrations.invite', [$camp, 'coordenador']), ['action' => 'disable']);
        $this->post($coord, $data)->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => 'equipe', 'active' => true]));
        $this->post(route('registrations.invite', [$camp, 'coordenador']), ['action' => 'generate'])->assertForbidden();

    }
}
