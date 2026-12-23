<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\User;
use App\Support\ActivityLog;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function create(Request $request): View
    {
        return view('login', ['setup' => app()->environment(['local', 'testing']) && in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true) && ! User::query()->exists()]);
    }

    public function setup(UserRequest $request): RedirectResponse
    {
        $user = new User($request->safe()->only(['name', 'email', 'password']));
        $user->role = 'admin';
        $user->active = true;
        $user->initial_admin = true;
        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            abort(403);
        }
        Auth::login($user);
        $request->session()->regenerate();

        return to_route('dashboard');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'string', 'email'], 'password' => ['required', 'string']], ['required' => 'Informe e-mail e senha.', 'email' => 'Confira o e-mail.']);
        if (! Auth::attempt(['email' => strtolower($data['email']), 'password' => $data['password'], 'active' => true])) {
            ActivityLog::write('Acessos', 'Falha ao entrar');

            return back()->withInput($request->only('email'))->withErrors(['email' => 'Não foi possível entrar. Confira seus dados ou procure a administração.']);
        }
        $request->session()->regenerate();

        ActivityLog::write('Acessos', 'Entrou no sistema');

        return redirect()->intended(route('dashboard'));
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('passwordChange', [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:6', 'max:72', 'confirmed'],
        ], ['current_password' => 'A senha atual está incorreta.', 'required' => 'Preencha todos os campos.', 'min' => 'Use pelo menos 6 caracteres.', 'max' => 'Use no máximo 72 caracteres.', 'confirmed' => 'As senhas não coincidem.']);
        $request->user()->update(['password' => $data['password']]);
        $request->session()->regenerate();

        return to_route('dashboard')->with('status', 'Senha alterada.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        ActivityLog::write('Acessos', 'Saiu do sistema');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }
}
