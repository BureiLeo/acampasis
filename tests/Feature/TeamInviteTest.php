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
        $preview = $this->get($url.'?origem=teste')->assertOk();
        $preview->assertSee('Complemento (opcional)')->assertDontSee('Sem complemento')->assertSee('CEP *')->assertSee('<link rel="canonical" href="'.$url.'">', false)
            ->assertSee('property="og:url" content="'.$url.'"', false)
            ->assertSee('property="og:title" content="Inscrição · Serra"', false)
            ->assertSee('property="og:image" content="'.asset('inscricoes.png').'"', false)
            ->assertSee('name="twitter:card" content="summary_large_image"', false)
            ->assertSee('ficha de inscrição de campista para o Serra');
        [$width, $height, $type] = getimagesize(public_path('inscricoes.png'));
        $this->assertSame([1200, 630, IMAGETYPE_PNG], [$width, $height, $type]);
        $this->get($url)->assertOk()->assertSee('Inscrição de campista')->assertDontSee('Qual foi seu acampamento?')->assertSee('Número da casa')->assertSee('Comida favorita')->assertSee('Paróquia')->assertSee('has_contacts')->assertDontSee('has_returned')->assertDontSee('has_previous_teams')->assertDontSee('Tribo')->assertDontSee('name="team"', false);
        $this->post($url, [])->assertSessionHasErrors(['cep', 'name', 'birth_date', 'cpf', 'address', 'community', 'favorite_food', 'emergency_name', 'emergency_phone', 'shirt', 'has_contacts', 'city', 'phone', 'has_allergies', 'has_dietary_restrictions', 'has_medication']);
        $data = ['submission' => (string) Str::uuid(), 'name' => 'Ana Dias', 'birth_date' => '29/02/2000', 'phone' => '42911223344', 'city' => 'Candói', 'cep' => '85140-000', 'has_allergies' => 'sim', 'has_dietary_restrictions' => 'sim', 'has_medication' => 'sim', 'cpf' => '52998224725', 'address' => 'Rua das Flores', 'house_number' => '8', 'neighborhood' => 'Centro', 'community' => 'Santa Clara', 'favorite_food' => 'Lasanha', 'emergency_name' => 'Maria Dias', 'emergency_phone' => '42999991234', 'shirt' => 'M', 'has_contacts' => 'sim', 'profile' => 'servo', 'team' => 'Cozinha', 'coordinator' => 1, 'tribe' => 'Verde'];
        $this->post($url, $data)->assertSessionHasErrors(['separate_from', 'allergies', 'dietary_restrictions', 'medication']);
        $data += ['allergies' => 'Amendoim', 'dietary_restrictions' => 'Sem lactose', 'medication' => 'Medicamento de teste'];
        $data['separate_from'] = 'Joao Costa, Bela Alves';
        $this->post($url, $data)->assertSessionHasNoErrors();
        $this->post($url, ['submission' => (string) Str::uuid()] + $data)->assertRedirect();
        $row = $camp->registrations()->sole();
        $this->assertDatabaseHas('activity_logs', ['actor' => 'Inscrição pública', 'actor_id' => null, 'action' => 'Inscrição pelo link', 'record_id' => $row->id, 'camp_id' => $camp->id]);
        $this->assertSame(1, DB::table('activity_logs')->where('action', 'Inscrição pelo link')->count());
        $this->assertSame('campista', $row->profile);
        $this->assertFalse((bool) $row->coordinator);
        $this->assertArrayNotHasKey('tribe', $row->details);
        $this->assertArrayNotHasKey('team', $row->details);
        $this->assertSame('2000-02-29', $row->details['birth_date']);
        $this->assertSame('Sem lactose', $row->details['dietary_restrictions']);
        $this->assertStringNotContainsString('Amendoim', $row->getRawOriginal('details'));
        $this->assertSame('Lasanha', $row->details['favorite_food']);
        $this->assertStringNotContainsString('Rua das Flores', $row->getRawOriginal('details'));
        $this->post($url, ['submission' => (string) Str::uuid(), 'has_contacts' => 'nao', 'has_allergies' => 'nao', 'cpf' => '12345678909', 'name' => 'João Costa'] + $data)->assertSessionHasNoErrors();
        $peer = $camp->registrations()->latest('id')->first();
        $this->assertArrayNotHasKey('allergies', $peer->details);
        $this->assertArrayNotHasKey('separate_from', $peer->details);
        $graph = (new TribeRules)->graph($camp->registrations()->get());
        $this->assertContains($row->id, $graph['edges'][$peer->id]);
        $this->assertStringContainsString('Bela Alves', $graph['errors'][$row->id]);
        $this->actingAs($manager)->get(route('registrations.edit', [$camp, $row]))->assertOk()->assertSee('Lasanha')->assertSee('Rua das Flores')->assertSee('Amendoim')->assertSee('29/02/2000');
        $this->get('/inscricoes?imprimir=1')->assertDontSee('Amendoim')->assertDontSee('Sem lactose');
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
        $this->get($url)->assertOk()->assertSee('ficha de inscrição de servo')->assertSee('Paróquia ou comunidade *')->assertSee('Telefone de emergência *')->assertSee('name="previous_teams[]"', false)->assertDontSee('name="external_phone"', false)->assertDontSee('Preferência de equipe')->assertDontSee('Responsável legal')->assertSee('Casa da Mãe')->assertSee('Coordenação Geral')->assertDontSee('Uso da Secretaria');
        $this->get(route('invite.show', [$other, $links['servo']]))->assertNotFound();
        $this->post($url, [])->assertSessionHasErrors(['cep', 'name', 'phone', 'birth_date', 'cpf', 'sex', 'team', 'shirt', 'community', 'emergency_name', 'emergency_phone', 'has_previous_teams', 'has_returned', 'has_allergies', 'has_dietary_restrictions', 'has_medication']);
        $data = ['submission' => (string) Str::uuid(), 'name' => 'TESTE DA SILVA', 'has_previous_teams' => 'sim', 'previous_teams' => ['Cozinha', 'Capela'], 'has_returned' => 'nao', 'address' => 'Rua A', 'house_number' => '32', 'neighborhood' => 'Centro', 'cep' => '80000-000', 'complement' => '', 'previous_camp' => '25º Acampamento', 'city' => 'CURITIBA - pr', 'has_allergies' => 'nao', 'has_medication' => 'nao', 'has_dietary_restrictions' => 'nao', 'phone' => '11999999999', 'community' => 'Santa Clara', 'emergency_name' => 'JOÃO DOS SANTOS', 'emergency_phone' => '11999999998', 'birth_date' => '2000-01-01', 'cpf' => '12345678909', 'shirt' => 'M', 'team' => 'Cozinha', 'sex' => 'Feminino', 'coordinator' => 1, 'camp_id' => $other->id, 'profile' => 'campista', 'checked_by' => 'Não aceitar'];
        $this->post($url, ['previous_teams' => ['Inválida']] + $data)->assertSessionHasErrors('previous_teams.0');
        $this->post($url, ['previous_teams' => ['Cozinha', 'Cozinha']] + $data)->assertSessionHasErrors('previous_teams.1');
        $this->post($url, ['previous_teams' => []] + $data)->assertSessionHasErrors('previous_teams');
        $this->post($coord, ['community' => '', 'emergency_phone' => '123'] + $data)->assertSessionHasErrors(['community', 'emergency_phone']);
        $this->post($coord, ['previous_camp' => '', 'cep' => '', 'complement' => '   ', 'house_number' => ''] + $data)->assertSessionHasErrors(['previous_camp', 'cep', 'house_number']);
        $this->get($coord)->assertOk()->assertSee('value="Cozinha" checked', false)->assertSee('value="Capela" checked', false)->assertSee('ficha de inscrição de coordenador de equipe')->assertSee('<h2>Campista</h2>', false)->assertSee('Qual foi seu acampamento?')->assertSee('Você já fez o Retorno?')->assertSee('Você já serviu')->assertSee('has_medication');
        $this->post($url, ['previous_teams' => '', 'has_returned' => 'talvez', 'has_medication' => 'sim', 'has_allergies' => 'sim', 'has_dietary_restrictions' => 'sim'] + $data)->assertSessionHasErrors(['previous_teams', 'has_returned', 'medication', 'allergies', 'dietary_restrictions']);
        $this->get($url)->assertSee('<select name="sex"', false)->assertSee('Masculino')->assertSee('Feminino')->assertSee('data-mask="phone"', false);
        $this->post($url, ['cpf' => '12345678900', 'phone' => '999999999', 'sex' => 'outro'] + $data)->assertSessionHasErrors(['cpf', 'phone', 'sex']);
        $this->post($url, ['cep' => '123', 'city' => '', 'address' => '', 'birth_date' => '31/02/2000', 'shirt' => 'Outro'] + $data)->assertSessionHasErrors(['cep', 'city', 'address', 'birth_date', 'shirt_notes']);
        $this->post($url, ['team' => 'Inválida'] + $data)->assertSessionHasErrors('team');
        $this->post($url, $data)->assertRedirect($url);
        $this->get($url)->assertSee('Formulário recebido')->assertDontSee($data['cpf']);
        $entry = $camp->registrations()->sole();
        $this->assertFalse((bool) $entry->coordinator);
        $this->assertNull($entry->details['checked_by']);
        $this->assertSame('25º acampamento', $entry->details['previous_camp']);
        $this->assertSame('80000-000', $entry->details['cep']);
        $this->assertSame('32', $entry->details['house_number']);
        $this->assertSame(['Cozinha', 'Capela'], $entry->details['previous_teams']);
        $this->assertSame('santa clara', $entry->details['community']);
        $this->assertSame('Teste da Silva', $entry->name);
        $this->assertSame('João dos Santos', $entry->details['emergency_name']);
        $this->assertSame('curitiba - PR', $entry->details['city']);
        $this->assertSame('11999999998', $entry->details['emergency_phone']);
        $this->assertArrayNotHasKey('external_phone', $entry->details);
        $this->assertSame('nao', $entry->details['has_returned']);
        $this->post($coord, ['submission' => (string) Str::uuid()] + $data)->assertRedirect($coord);
        $this->assertFalse((bool) $entry->fresh()->coordinator);
        $this->post($coord, ['submission' => (string) Str::uuid(), 'cpf' => '52998224725', 'has_previous_teams' => 'nao', 'has_returned' => 'sim', 'coordinator' => 0, 'complement' => 'Apto 3'] + $data)->assertRedirect($coord);
        $this->assertSame('apto 3', Registration::where('coordinator', true)->sole()->details['complement']);
        $this->assertSame(2, $camp->registrationCounts()['servo']);
        $this->assertSame('Cozinha', Registration::where('coordinator', true)->sole()->details['team']);
        $this->assertArrayNotHasKey('previous_teams', Registration::where('coordinator', true)->sole()->details);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
        $this->actingAs($manager);
        $this->get(route('registrations.edit', [$camp, $entry]))->assertOk()->assertSee('value="Capela" checked', false)->assertDontSee('name="external_phone"', false);
        $this->put(route('registrations.update', [$camp, $entry]), ['revision' => $entry->revision, 'profile' => 'servo', 'camp_id' => $camp->id, 'coordinator' => 0] + $data)->assertSessionHasNoErrors();
        $this->assertSame(['Cozinha', 'Capela'], $entry->refresh()->details['previous_teams']);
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
