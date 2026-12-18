<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('acampasis:admin', function (): int {
    if (User::query()->exists()) {
        $this->error('Já há usuários cadastrados.');

        return 1;
    }
    $data = [
        'name' => trim((string) $this->ask('Nome do administrador')),
        'email' => strtolower(trim((string) $this->ask('E-mail'))),
        'password' => $this->secret('Senha'),
        'password_confirmation' => $this->secret('Confirme a senha'),
    ];
    $validator = Validator::make($data, ['name' => 'required|string|max:120', 'email' => 'required|email|max:254', 'password' => 'required|string|min:6|max:72|confirmed']);
    if ($validator->fails()) {
        $this->error('Confira nome, e-mail, senha de 6 a 72 caracteres e confirmação.');

        return 1;
    }
    $user = new User($validator->safe()->only(['name', 'email', 'password']));
    $user->role = 'admin';
    $user->active = true;
    $user->initial_admin = true;
    $user->save();
    $this->info('Administrador cadastrado.');

    return 0;
})->purpose('Criar o primeiro administrador pelo terminal');
