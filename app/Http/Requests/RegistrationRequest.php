<?php

namespace App\Http\Requests;

use App\Models\Registration;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RegistrationRequest extends FormRequest
{
    public const COMMON = ['name', 'birth_date', 'phone'];

    public const WORKERS = ['cpf', 'sex', 'external_phone', 'team', 'shirt'];

    public function authorize(): bool
    {
        if ($this->routeIs('invite.submit')) {
            return true;
        }

        return $this->user()->can('manage-counts');
    }

    protected function prepareForValidation(): void
    {
        if ($this->routeIs('invite.submit')) {
            $kind = DB::table('team_invites')->where('camp_id', $this->route('camp')->id)->where('token', $this->route('token'))->value('kind');
            abort_unless(isset(Registration::INVITES[$kind]), 404);
            $camper = $kind === 'campista';
            $this->replace($this->only([...self::COMMON, 'cpf', 'shirt', 'shirt_notes', 'submission', ...($camper ? ['address', 'community', 'favorite_food', 'emergency_name', 'emergency_phone', 'has_contacts', 'separate_from'] : self::WORKERS)]));
            $this->merge(['camp_id' => $this->route('camp')->id, 'profile' => $camper ? 'campista' : 'servo', 'registered_on' => today()->toDateString(), 'number' => null, 'checked_by' => null]);
        }
    }

    public function rules(): array
    {
        $registration = $this->route('registration');
        $rules = [
            'camp_id' => ['required', 'integer', Rule::exists('camps', 'id')->whereNull('deleted_at')],
            'profile' => ['required', Rule::in(['servo', 'campista'])],
            'name' => 'required|string|max:180',
            'birth_date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'phone' => ['bail', 'required', 'string', $this->validatePhone(...)],
            'guardian_phone' => ['bail', 'nullable', 'string', $this->validatePhone(...)],
            'emergency_phone' => ['bail', 'nullable', 'string', $this->validatePhone(...)],
            'email' => 'nullable|email|max:180',
            'registered_on' => 'nullable|date_format:Y-m-d',
            'shirt' => ['required_if:profile,servo', 'nullable', Rule::in(Registration::SIZES)],
        ];
        if ($registration) {
            $rules['camp_id'][] = Rule::in([$registration->camp_id]);
            $rules['profile'][] = Rule::in([$registration->profile]);
            $rules['revision'] = 'required|integer|min:1';
        } else {
            $rules['submission'] = 'required|uuid';
        }
        $optional = ['badge', 'city', 'community', 'shirt_notes', 'emergency_name', 'relationship', 'guardian', 'allergies', 'medication', 'care', 'number'];
        if ($this->input('profile') === 'servo') {
            $rules['cpf'] = ['bail', 'required', 'string', $this->validateCpf(...)];
            $rules['external_phone'] = $rules['phone'];
            $rules['sex'] = ['required', Rule::in(['Masculino', 'Feminino'])];
            $teams = Registration::TEAMS;
            if ($registration && isset($registration->details['team'])) {
                $teams[] = $registration->details['team'];
            }
            $rules['team'] = ['required', 'string', Rule::in($teams)];
            if (! $this->routeIs('invite.submit')) {
                $rules['coordinator'] = 'sometimes|boolean';
            }
            array_push($optional, 'preferred_team', 'previous_camp', 'previous_teams', 'availability', 'checked_by');
        } else {
            array_push($optional, 'experience', 'invited_by', 'expectations');
            $rules['separate_from'] = ['nullable', 'string', 'max:2000'];
        }
        foreach ($optional as $key) {
            $rules[$key] = 'nullable|string|max:180';
        }

        if ($this->input('profile') === 'campista') {
            if ($this->routeIs('invite.submit')) {
                $rules['has_contacts'] = ['required', Rule::in(['sim', 'nao'])];
                $rules['separate_from'] = ['exclude_unless:has_contacts,sim', 'required', 'string', 'max:2000', 'regex:/\p{L}/u'];
            }
            $public = $this->routeIs('invite.submit') || $registration?->self_registered;
            $required = $public ? 'required' : 'nullable';
            $rules['cpf'] = ['bail', $public || isset($registration?->details['cpf']) ? 'required' : 'nullable', 'string', $this->validateCpf(...)];
            $rules['phone'] = ['bail', $public ? 'nullable' : 'required', 'string', $this->validatePhone(...)];
            $rules['emergency_phone'] = ['bail', $required, 'string', $this->validatePhone(...)];
            $rules['shirt'] = [$required, Rule::in(Registration::SIZES)];
            foreach (['address', 'community', 'favorite_food', 'emergency_name'] as $field) {
                $rules[$field] = [$required, 'string', 'max:180'];
            }
        }

        return $rules;
    }

    private function validateCpf(string $attribute, string $value, Closure $fail): void
    {
        $cpf = preg_replace('/\D/', '', $value);
        if (! preg_match('/^(?:\d{11}|\d{3}\.\d{3}\.\d{3}-\d{2})$/D', $value) || preg_match('/^(\d)\1{10}$/', $cpf)) {
            $fail('Informe um CPF válido com 11 dígitos.');

            return;
        }

        for ($position = 9; $position <= 10; $position++) {
            $sum = 0;
            for ($index = 0; $index < $position; $index++) {
                $sum += (int) $cpf[$index] * ($position + 1 - $index);
            }
            if (($sum * 10) % 11 % 10 !== (int) $cpf[$position]) {
                $fail('Confira os dígitos do CPF.');

                return;
            }
        }
    }

    private function validatePhone(string $attribute, string $value, Closure $fail): void
    {
        $ddd = '(?:1[1-9]|2[12478]|3[1-578]|4[1-9]|5[1345]|6[1-9]|7[134579]|[89][1-9])';
        if (! preg_match("/^(?:\\+55 ?)?(?:\\($ddd\\)|$ddd) ?(?:9\\d{4}|[2-5]\\d{3})-?\\d{4}$/D", $value)) {
            $fail('Informe um telefone com DDD válido, como (42) 99999-1234 ou (42) 3333-1234.');
        }
    }

    public function messages(): array
    {
        return ['separate_from.regex' => 'Informe o nome do parente ou amigo.', 'required' => 'Preencha o campo :attribute.', 'required_if' => 'Preencha o campo :attribute.', 'email' => 'Confira o e-mail.', 'date_format' => 'Confira a data informada.', 'before_or_equal' => 'A data de nascimento não pode estar no futuro.', 'camp_id.*' => 'Selecione uma edição disponível.', 'in' => 'Confira a opção selecionada.', 'max' => 'O campo :attribute ultrapassou o limite de caracteres.'];
    }

    public function attributes(): array
    {
        return ['name' => 'nome completo', 'birth_date' => 'data de nascimento', 'phone' => 'telefone de contato', 'external_phone' => 'telefone para contato externo', 'team' => 'equipe', 'shirt' => 'tamanho da camiseta', 'sex' => 'sexo', 'cpf' => 'CPF', 'has_contacts' => 'parentes ou amigos', 'separate_from' => 'nome dos parentes ou amigos', 'address' => 'endereço', 'community' => 'paróquia', 'favorite_food' => 'comida favorita', 'emergency_name' => 'nome do contato de emergência', 'emergency_phone' => 'telefone de emergência'];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new ValidationException($validator, $this->retryWithErrors($validator->errors()->toArray()));
    }

    public function retryWithErrors(array $errors): RedirectResponse
    {
        $draft = collect($this->only(array_keys($this->rules())))->filter(fn ($value) => is_scalar($value) || is_null($value))->all();
        $registration = $this->route('registration');
        if ($this->routeIs('invite.submit')) {
            $token = $this->route('token');

            return to_route('invite.show', [$this->route('camp'), $token])->withErrors($errors)->with('invite_'.$token, encrypt($draft));
        }
        $redirect = $registration ? to_route('registrations.edit', [$this->route('camp'), $registration]) : to_route('registrations.form');

        return $redirect->withErrors($errors)->with('registration_draft_'.($registration?->id ?? 'new'), encrypt($draft));
    }
}
