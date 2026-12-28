<?php

namespace Tests\Feature;

use App\Models\Camp;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RegistrationFormTest extends TestCase
{
    use RefreshDatabase;

    private function edition(string $name): Camp
    {
        return Camp::create(['name' => $name, 'location' => 'Sítio', 'starts_on' => '2027-01-20', 'ends_on' => '2027-01-24']);
    }

    private function participant(Camp $camp): array
    {
        return ['submission' => (string) Str::uuid(), 'camp_id' => $camp->id, 'profile' => 'campista', 'name' => 'Teste Campista', 'phone' => '(11) 99999-0000', 'birth_date' => '01012002', 'house_number' => 'S/N', 'neighborhood' => 'Centro', 'city' => 'Candói', 'address' => 'Rua B', 'cpf' => '52998224725', 'shirt' => 'G', 'community' => 'Santa Clara', 'favorite_food' => 'Arroz', 'emergency_name' => 'João', 'emergency_phone' => '42999887766', 'has_contacts' => 'nao', 'has_allergies' => 'sim', 'has_dietary_restrictions' => 'nao', 'has_medication' => 'nao', 'allergies' => 'Restrição privada'];
    }

    public function test_print_uses_all_filtered_rows_without_exposing_private_fields(): void
    {
        $this->withoutVite();
        $user = User::factory()->create(['role' => 'secretaria', 'active' => true]);
        $this->actingAs($user);
        $camp = $this->edition('Serra');
        $base = ['camp_id' => $camp->id, 'user_id' => $user->id];
        Registration::factory()->count(22)->create($base + ['details' => ['tribe' => 'Azul', 'phone' => '41987654321']]);
        Registration::factory()->create($base + ['name' => 'Outra cor', 'details' => ['tribe' => 'Rosa']]);
        Registration::factory()->create($base + ['profile' => 'servo', 'name' => 'João Silva', 'coordinator' => true, 'details' => ['team' => 'Cozinha', 'cpf' => '12345678909']]);
        Registration::factory()->create($base + ['profile' => 'servo', 'name' => 'João Junior', 'details' => ['team' => 'Cozinha']]);
        $url = '/inscricoes?edicao='.$camp->id.'&imprimir=1';
        $this->get($url.'&tipo=campista&tribo=Azul&page=2')->assertOk()->assertSee('Tribo Azul')->assertSee('22 pessoas')->assertDontSee('Outra cor')->assertDontSee('João Silva')->assertDontSee('41987654321')->assertViewHas('registrations', fn ($rows) => $rows->count() === 22);
        $this->get($url.'&tipo=servo&equipe=Cozinha&coordenadores=1&busca=joao')->assertOk()->assertSee('Equipe · Cozinha')->assertSee('João Silva')->assertDontSee('João Junior')->assertDontSee('12345678909');
        $this->get($url.'&tipo=servo&equipe=Capela')->assertSee('Nenhum cadastro')->assertDontSee('window.print', false);
        $this->actingAs(User::factory()->create(['role' => 'equipe', 'active' => true]));
        $this->get($url)->assertForbidden();
    }

    public function test_search_keeps_profiles_separate_even_with_previous_filters(): void
    {
        $this->withoutVite();
        $user = User::factory()->create(['role' => 'secretaria', 'active' => true]);
        $this->actingAs($user);
        $camp = $this->edition('Busca');
        $camper = Registration::factory()->create(['camp_id' => $camp->id, 'user_id' => $user->id, 'name' => 'José Pedro Silva', 'details' => ['tribe' => 'Azul']]);
        Registration::factory()->create(['camp_id' => $camp->id, 'user_id' => $user->id, 'profile' => 'servo', 'name' => 'José Carlos Silva', 'details' => ['team' => 'Cozinha']]);
        $this->get('/inscricoes?tipo=campista&busca=jose+silva&coordenadores=1&equipe=Cozinha')
            ->assertOk()->assertSee('José Pedro Silva')->assertDontSee('José Carlos Silva')->assertSee('name="tribo"', false)->assertDontSee('name="equipe"', false);
        $this->get('/inscricoes?tipo=servo&busca=silva+jose&tribo=Azul')
            ->assertOk()->assertSee('José Carlos Silva')->assertDontSee('José Pedro Silva')->assertSee('name="equipe"', false)->assertDontSee('name="tribo"', false);
        $this->get('/inscricoes?tipo=todos&busca=jose&coordenadores=1')->assertSee('José Pedro Silva')->assertSee('José Carlos Silva');
        $this->get('/inscricoes?busca=%23'.$camper->id)->assertSee('José Pedro Silva')->assertDontSee('José Carlos Silva');
    }

    public function test_camper_is_saved_once_edited_and_counted_without_overwriting_manual_totals(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'active' => true]));
        $camp = $this->edition('Sol');
        $camp->campers = 42;
        $camp->volunteers = 12;
        $camp->save();
        $data = $this->participant($camp) + ['tribe' => 'Azul', 'allergies' => 'Restrição privada', 'team' => 'Excluir'];
        $this->post(route('registrations.store'), $data)->assertSessionHasNoErrors()->assertRedirect(route('registrations.index', ['edicao' => $camp->id]));
        $this->post(route('registrations.store'), $data)->assertRedirect();
        $entry = $camp->registrations()->sole();
        $this->assertArrayNotHasKey('team', $entry->details);
        $this->assertStringNotContainsString('Restrição privada', $entry->getRawOriginal('details'));
        $this->get('/inscricoes?edicao='.$camp->id)->assertOk()->assertSee('Teste Campista')->assertDontSee('Restrição privada');
        $this->get(route('registrations.edit', [$camp, $entry]))->assertOk()->assertDontSee('Azul')->assertDontSee('name="tribe"', false)->assertSee('Restrição privada');
        $this->assertArrayNotHasKey('tribe', $entry->details);
        $this->put(route('quadrant.update', $camp), ['placements' => [$entry->id => ['revision' => 1, 'tribe' => 'Verde']]])->assertSessionHasNoErrors();
        $this->get(route('registrations.edit', [$camp, $entry]))->assertSee('Tribo Verde')->assertDontSee('name="tribe"', false);
        $this->get('/inscricoes?tribo=Verde')->assertSee('Teste Campista');
        $this->get('/inscricoes?tribo=Azul')->assertDontSee('Teste Campista');
        $this->get('/financeiro/fichas?tribo=Verde')->assertSee('Teste Campista');
        $this->get('/financeiro/fichas?tribo=Azul')->assertDontSee('Teste Campista');
        $update = route('registrations.update', [$camp, $entry]);
        $this->put($update, ['revision' => 2, 'name' => 'Nome corrigido'] + $data)->assertSessionHasNoErrors();
        $this->put($update, ['revision' => 1] + $data)->assertSessionHasErrors('revision');
        $this->assertSame('Nome corrigido', $entry->refresh()->name);
        $this->assertSame('Verde', $entry->details['tribe']);
        $this->get('/')->assertOk()->assertSee('Tribo Verde')->assertSee('42 campistas')->assertViewHas('counts', ['campista' => 1, 'servo' => 0]);
        $this->get('/inscricoes?tipo=servo')->assertDontSee('Nome corrigido');
        $this->get('/inscricoes?busca=corrigido')->assertSee('Nome corrigido');
    }

    public function test_worker_requirements_and_duplicate_cpf_are_scoped_to_edition(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create(['role' => 'secretaria', 'active' => true]));
        $camp = $this->edition('Sul');
        $other = $this->edition('Norte');
        $url = route('registrations.store');
        $this->post($url, ['profile' => 'servo'])->assertSessionHasErrors(['name', 'birth_date', 'phone', 'cpf', 'sex', 'external_phone', 'team', 'shirt', 'has_previous_teams', 'has_returned']);
        $worker = ['profile' => 'servo', 'previous_camp' => '26º Acampamento', 'has_previous_teams' => 'sim', 'previous_teams' => 'Música, Cozinha', 'has_returned' => 'sim', 'cpf' => '123.456.789-09', 'sex' => 'Masculino', 'external_phone' => '(42) 3333-4567', 'team' => 'Cozinha', 'shirt' => 'G'] + $this->participant($camp);
        $this->post($url, ['cpf' => '111.111.111-11', 'phone' => '(20) 99999-1234', 'external_phone' => '1191234567', 'sex' => 'texto', 'guardian_phone' => '123', 'emergency_phone' => '(42) 81234-5678'] + $worker)
            ->assertSessionHasErrors(['cpf', 'phone', 'external_phone', 'sex', 'guardian_phone', 'emergency_phone']);
        $this->post($url, $worker)->assertSessionHasNoErrors();
        $entry = $camp->registrations()->sole();
        $this->assertSame('Cozinha', $entry->details['team']);
        $this->get(route('registrations.edit', [$camp, $entry]))->assertOk()->assertSee('26º Acampamento')->assertSee('Música, Cozinha')->assertSee('Você já fez o Retorno?');
        $this->put(route('registrations.update', [$camp, $entry]), ['revision' => 1, 'previous_teams' => '', 'has_returned' => ''] + $worker)->assertSessionHasErrors(['previous_teams', 'has_returned']);
        $this->assertStringNotContainsString($worker['cpf'], $entry->getRawOriginal('details'));
        $this->put(route('registrations.update', [$camp, $entry]), ['revision' => 1] + $worker)->assertSessionHasNoErrors();
        $second = ['submission' => (string) Str::uuid(), 'cpf' => '12345678909'] + $worker;
        $this->post($url, $second)->assertSessionHasErrors('cpf');
        $this->get(route('registrations.form'))->assertOk()->assertSee('Cozinha')->assertViewHas('role', 'servo');
        $this->post($url, ['camp_id' => $other->id] + $second)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('registrations', 2);
        $this->get(route('registrations.edit', [$other, $entry]))->assertNotFound();
        $this->put(route('registrations.update', [$other, $entry]), $worker)->assertNotFound();
    }

    public function test_permissions_and_camp_history_protect_registrations(): void
    {
        $this->withoutVite();
        $camp = $this->edition('Sol');
        $entry = Registration::factory()->create(['camp_id' => $camp->id]);
        foreach (['equipe', 'tesouraria'] as $role) {
            $this->actingAs(User::factory()->create(['active' => true, 'role' => $role]));
            $this->get('/inscricoes')->assertForbidden();
            $this->post('/inscricoes', $this->participant($camp))->assertForbidden();
            $this->get(route('registrations.edit', [$camp, $entry]))->assertForbidden();
            $this->put(route('registrations.update', [$camp, $entry]))->assertForbidden();
        }
        $this->actingAs(User::factory()->create(['active' => true, 'role' => 'admin']));
        $this->delete(route('camps.destroy', $camp), ['confirm' => 1])->assertRedirect();
        $this->assertModelExists($camp);
        $this->assertModelExists($entry);
    }

    public function test_form_is_private_and_available_before_the_first_edition(): void
    {
        $this->withoutVite();
        $url = route('registrations.form');
        $this->get($url)->assertRedirect(route('login'));
        foreach (['equipe', 'tesouraria'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'active' => true]))->get($url)->assertForbidden();
        }
        foreach (['admin', 'coordenacao', 'secretaria'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'active' => true]))->get($url)->assertOk()
                ->assertSee('Acampamento e data')->assertViewHas('role', 'campista');
        }
    }

    public function test_profile_forms_show_required_identity_and_address_fields(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create(['role' => 'secretaria', 'active' => true]));
        $url = route('registrations.form');
        $worker = $this->get($url.'?tipo=servo')->assertOk();
        $worker->assertSee('DD/MM/AAAA')->assertSee('Cidade e estado')->assertSee('Número da casa')->assertSee('CEP (opcional)')->assertSee('Qual foi seu acampamento?')->assertSee('has_medication');
        foreach (['Nome completo', 'Data de nascimento', 'CPF', 'Sexo', 'Equipe em que vai servir', 'Telefone de contato', 'Telefone para contato externo', 'Tamanho da camiseta'] as $label) {
            $worker->assertSee($label.' <span data-profile="servo"', false);
        }
        $this->get($url.'?tipo=campista')->assertOk()->assertDontSee('data-servo-required required', false);
    }

    public function test_secretary_can_preview_both_profiles_without_changing_counts(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create(['role' => 'secretaria', 'active' => true]));
        $camp = Camp::create(['name' => 'Serra', 'location' => 'Sítio', 'starts_on' => '2027-01-20', 'ends_on' => '2027-01-24']);
        $url = route('registrations.form', ['edicao' => $camp->id, 'tipo' => 'servo']);
        $this->get($url)->assertOk()->assertViewHas('role', 'servo')->assertSee('Serra · 20/01/2027 a 24/01/2027')
            ->assertSee('Preferência de equipe')->assertSee('Quem convidou você?')->assertSee('Tamanho da camiseta')
            ->assertSee('Contato de emergência')->assertSee('Imprimir / Salvar PDF');
        $this->post($url)->assertStatus(405);
        $this->get('/inscricoes/ficha?tipo=invalido')->assertNotFound();
        $this->assertNull($camp->refresh()->campers);
        $this->assertNull($camp->volunteers);
    }
}
