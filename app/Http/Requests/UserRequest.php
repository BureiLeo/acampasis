<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->routeIs('setup')) {
            return in_array($this->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true) && ! User::query()->exists();
        }

        return $this->user()->can('manage-users') && ! $this->user()->is($this->route('user'));
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => strtolower($this->email)]);
        }
    }

    public function rules(): array
    {
        $target = $this->route('user');
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:254', Rule::unique('users')->ignore($target)],
            'password' => [$target ? 'nullable' : 'required', 'string', 'min:6', 'max:72', 'confirmed'],
        ];
        if (! $this->routeIs('setup')) {
            $rules['permissions'] = ['sometimes', 'array:'.implode(',', array_keys(config('access.customizable')))];
            $rules['permissions.*'] = ['required', 'string', Rule::in(['inherit', 'allow', 'deny'])];
            $rules['role'] = ['required', 'string', Rule::in(array_keys(config('access.roles')))];
            $rules['active'] = ['required', 'boolean'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return ['required' => 'Preencha os campos obrigatórios.', 'email.email' => 'Informe um e-mail válido.', 'email.unique' => 'Este e-mail já está cadastrado.', 'password.min' => 'Use pelo menos 6 caracteres na senha.', 'password.confirmed' => 'As senhas não coincidem.', 'max' => 'Use no máximo :max caracteres.', 'role.in' => 'Selecione um perfil válido.', 'active.boolean' => 'Selecione uma situação válida.'];
    }
}
