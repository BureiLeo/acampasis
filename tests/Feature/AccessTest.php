<?php

namespace Tests\Feature;

use App\Models\Camp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function account(): array
    {
        return ['name' => 'Ana', 'email' => 'Ana@example.org', 'password' => 'senha-de-teste', 'password_confirmation' => 'senha-de-teste', 'role' => 'equipe', 'active' => 1];
    }

    public function test_first_admin_can_be_created_only_once_from_terminal(): void
    {
        $this->artisan('acampasis:admin')
            ->expectsQuestion('Nome do administrador', 'Ana')
            ->expectsQuestion('E-mail', 'Ana@example.org')
            ->expectsQuestion('Senha', 'senha-de-teste')
            ->expectsQuestion('Confirme a senha', 'senha-de-teste')
            ->assertSuccessful();
        $this->assertDatabaseHas('users', ['email' => 'ana@example.org', 'role' => 'admin', 'active' => true]);
        $this->artisan('acampasis:admin')->assertFailed();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_six_character_password_minimum(): void
    {
        $this->get('/entrar')->assertSee('minlength="6"', false);
        $short = ['password' => 'abcde', 'password_confirmation' => 'abcde'];
        $valid = ['password' => 'abcdef', 'password_confirmation' => 'abcdef'];
        $this->post('/primeiro-acesso', $short + $this->account())->assertSessionHasErrors('password');
        $this->post('/primeiro-acesso', $valid + $this->account())->assertRedirect('/');
        $this->put('/senha', $short + ['current_password' => 'abcdef'])->assertSessionHasErrorsIn('passwordChange', 'password');
        $this->put('/senha', ['current_password' => 'abcdef', 'password' => 'fedcba', 'password_confirmation' => 'fedcba'])->assertRedirect('/');
    }

    public function test_setup_is_local_and_single_use(): void
    {
        $this->get('/')->assertRedirect('/entrar');
        $this->get('/entrar')->assertOk()->assertSee('Primeiro acesso');
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.1'])->post('/primeiro-acesso', $this->account())->assertForbidden();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->post('/primeiro-acesso', $this->account())->assertRedirect('/');
        $this->assertDatabaseHas('users', ['email' => 'ana@example.org', 'role' => 'admin']);
        $this->get('/usuarios')->assertOk()->assertSee('Ana');
        $this->post('/sair')->assertRedirect('/entrar');
        $this->assertGuest();
        $this->post('/primeiro-acesso', $this->account())->assertForbidden();
        $this->get('/entrar')->assertOk()->assertDontSee('Primeiro acesso');
        $this->post('/entrar', $this->account())->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_only_admin_manages_accounts_and_cannot_disable_self(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'active' => true]);
        $this->actingAs($admin)->get('/usuarios/novo')->assertOk();
        $this->post('/usuarios', $this->account())->assertRedirect('/usuarios');
        $user = User::where('email', 'ana@example.org')->firstOrFail();
        $this->get("/usuarios/$user->id/editar")->assertOk();
        $this->put("/usuarios/$admin->id", $this->account())->assertForbidden();
        $this->put("/usuarios/$user->id", array_replace($this->account(), ['active' => 0, 'password' => null]))->assertRedirect('/usuarios');
        $this->assertFalse($user->refresh()->active);
        $this->actingAs($user)->get('/edicoes')->assertRedirect('/entrar');
        $this->post('/entrar', $this->account())->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_profile_permissions_apply_to_direct_requests(): void
    {
        foreach (['secretaria', 'tesouraria', 'equipe', 'coordenacao'] as $role) {
            $user = User::factory()->create(['role' => $role, 'active' => true]);
            $page = $this->actingAs($user)->get('/edicoes')->assertOk()->assertDontSee('href="'.route('users.index').'"', false);
            $this->get('/usuarios')->assertForbidden();
            $this->post('/usuarios', $this->account())->assertForbidden();
            if ($role === 'coordenacao') {
                $page->assertSee('Nova edição');
                $this->post('/edicoes', [])->assertSessionHasErrors('name');
            } else {
                $page->assertDontSee('Nova edição');
                $this->post('/edicoes', [])->assertForbidden();
            }
        }
    }

    public function test_changing_password_requires_current_password(): void
    {
        $user = User::factory()->create(['role' => 'equipe', 'active' => true]);
        $this->actingAs($user)->put('/senha', $this->account())->assertSessionHasErrorsIn('passwordChange', 'current_password');
        $this->put('/senha', $this->account() + ['current_password' => 'password'])->assertRedirect('/');
        $this->assertTrue(password_verify('senha-de-teste', $user->fresh()->password));
    }

    public function test_admin_can_customize_and_restore_permissions(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'active' => true]);
        $user = User::factory()->create(['role' => 'secretaria', 'active' => true]);
        $data = ['name' => $user->name, 'email' => $user->email, 'role' => 'secretaria', 'active' => 1];
        $this->actingAs($admin)->get(route('users.edit', $user))->assertOk()->assertSee('Permissões personalizadas');
        $this->put(route('users.update', $user), $data + ['permissions' => ['manage-tasks' => 'deny', 'manage-finance' => 'allow']])->assertSessionHasNoErrors();
        $this->assertTrue($user->refresh()->can('manage-finance'));
        $this->assertFalse($user->can('manage-tasks'));
        $this->assertDatabaseHas('activity_logs', ['actor_id' => $admin->id, 'record_id' => $user->id, 'summary' => 'Gerenciar todas as tarefas — bloqueado · Consultar e alterar o financeiro — permitido']);
        $this->put(route('users.update', $user), $data + ['permissions' => ['manage-users' => 'allow']])->assertSessionHasErrors('permissions');
        $this->put(route('users.update', $user), $data + ['permissions' => ['manage-finance' => 'inherit', 'manage-tasks' => 'inherit']])->assertSessionHasNoErrors();
        $this->assertNull($user->refresh()->permission_overrides);
        $this->assertTrue($user->can('manage-tasks'));
        $this->actingAs($user)->get('/financeiro')->assertForbidden();
    }

    public function test_list_only_access_does_not_grant_other_actions(): void
    {
        Camp::create(['name' => 'Serra', 'location' => 'Paraná', 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-05']);
        $user = User::factory()->create(['role' => 'equipe', 'active' => true, 'permission_overrides' => ['manage-counts' => 'allow']]);
        $this->actingAs($user)->get('/inscricoes')->assertOk()->assertDontSee('Novo campista')->assertDontSee('Imprimir lista');
        $this->get('/inscricoes?imprimir=1')->assertForbidden();
        $this->get('/inscricoes/ficha')->assertForbidden();
        $this->post('/inscricoes')->assertForbidden();
        $this->get('/quadrante')->assertForbidden();
        $this->get('/usuarios')->assertForbidden();
        $user->active = false;
        $this->assertFalse($user->can('manage-counts'));
    }
}
