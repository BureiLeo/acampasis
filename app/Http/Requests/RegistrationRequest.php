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
    public const HEALTH = [
        'allergies' => ['Você tem alguma alergia?', 'Quais alergias?'],
        'dietary_restrictions' => ['Você tem alguma restrição alimentar?', 'Quais restrições alimentares?'],
        'medication' => ['Você toma algum medicamento de uso contínuo?', 'Quais medicamentos?'],
    ];

    public const COMMON = ['name', 'birth_date', 'phone', 'city', 'address', 'house_number', 'neighborhood', 'cpf', 'shirt'];

    public const WORKERS = ['previous_camp', 'sex', 'external_phone', 'team', 'has_previous_teams', 'previous_teams', 'has_returned'];

    public const TEAM_CONTACT = ['community', 'emergency_name', 'emergency_phone'];

    public const CAMPERS = ['community', 'favorite_food', 'emergency_name', 'emergency_phone'];

    public function authorize(): bool
    {
        if ($this->routeIs('invite.submit')) {
            return true;
        }

        return $this->user()->can('manage-counts');
    }

    protected function prepareForValidation(): void
    {
        $birth = $this->input('birth_date');
        if (is_string($birth) && preg_match('~^(\d{2})/?(\d{2})/?(\d{4})$~D', $birth, $parts)) {
            $this->merge(['birth_date' => "$parts[3]-$parts[2]-$parts[1]"]);
        }
        if ($this->routeIs('invite.submit')) {
            $kind = DB::table('team_invites')->where('camp_id', $this->route('camp')->id)->where('token', $this->route('token'))->value('kind');
            abort_unless(isset(Registration::INVITES[$kind]), 404);
            $camper = $kind === 'campista';
            $workerFields = array_diff(self::WORKERS, ['external_phone']);
            $health = [];
            foreach (array_keys(self::HEALTH) as $field) {
                array_push($health, $field, 'has_'.$field);
            }
            $this->replace($this->only([...$health, ...self::COMMON, 'cep', 'complement', 'shirt_notes', 'submission', ...($camper ? [...self::CAMPERS, 'has_contacts', 'separate_from'] : [...$workerFields, ...self::TEAM_CONTACT])]));
            if (! $camper) {
                $this->normalizeWorkerText();
            }
            $this->merge(['camp_id' => $this->route('camp')->id, 'profile' => $camper ? 'campista' : 'servo', 'registered_on' => today()->toDateString(), 'number' => null, 'checked_by' => null]);
        }
    }

    private function normalizeWorkerText(): void
    {
        $text = $this->only(['name', 'emergency_name', 'community', 'previous_camp', 'city', 'address', 'house_number', 'neighborhood', 'complement', 'shirt_notes', ...array_keys(self::HEALTH)]);
        foreach ($text as $field => $value) {
            if (! is_string($value)) {
                continue;
            }
            $value = mb_strtolower($value);
            if (in_array($field, ['name', 'emergency_name'], true)) {
                $value = preg_replace_callback('/\p{L}+/u', static function (array $match): string {
                    return in_array($match[0], ['da', 'de', 'do', 'das', 'dos', 'e'], true)
                        ? $match[0] : mb_convert_case($match[0], MB_CASE_TITLE);
                }, $value);
                $value = mb_strtoupper(mb_substr($value, 0, 1)).mb_substr($value, 1);
            } elseif ($field === 'city') {
                $value = preg_replace_callback('/\b(ac|al|ap|am|ba|ce|df|es|go|ma|mt|ms|mg|pa|pb|pr|pe|pi|rj|rn|rs|ro|rr|sc|sp|se|to)$/u', static fn (array $match): string => strtoupper($match[0]), $value);
            }
            $text[$field] = $value;
        }
        $this->merge($text);
    }

    public function rules(): array
    {
        $registration = $this->route('registration');
        $addressRequirement = $this->routeIs('invite.submit') ? 'required' : 'nullable';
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
            'shirt' => ['required', Rule::in(Registration::SIZES)],
            'shirt_notes' => ['required_if:shirt,Outro', 'nullable', 'string', 'max:180'],
            'cpf' => ['bail', 'required', 'string', $this->validateCpf(...)],
            'cep' => [$addressRequirement, 'string', 'regex:/^[0-9]{5}-?[0-9]{3}$/D'],
            'house_number' => 'required|string|max:30',
            'neighborhood' => 'required|string|max:180',
            'complement' => [$addressRequirement, 'string', 'max:180'],
            'city' => 'required|string|max:180',
            'address' => 'required|string|max:180',
        ];
        if ($registration) {
            $rules['camp_id'][] = Rule::in([$registration->camp_id]);
            $rules['profile'][] = Rule::in([$registration->profile]);
            $rules['revision'] = 'required|integer|min:1';
        } else {
            $rules['submission'] = 'required|uuid';
        }
        $optional = ['badge', 'community', 'emergency_name', 'relationship', 'guardian', 'care', 'number'];
        if ($this->input('profile') === 'servo') {
            $checklist = $this->routeIs('invite.submit') || $registration?->usesTeamChecklist();
            if ($checklist) {
                $rules['emergency_phone'] = $rules['phone'];
                $rules['community'] = $rules['emergency_name'] = 'required|string|max:180';
            } else {
                $rules['external_phone'] = $rules['phone'];
            }
            $rules['sex'] = ['required', Rule::in(['Masculino', 'Feminino'])];
            $teams = Registration::TEAMS;
            if ($registration && isset($registration->details['team'])) {
                $teams[] = $registration->details['team'];
            }
            $rules['team'] = ['required', 'string', Rule::in($teams)];
            if (! $this->routeIs('invite.submit')) {
                $rules['coordinator'] = 'sometimes|boolean';
            }
            $rules['has_previous_teams'] = ['required', Rule::in(['sim', 'nao'])];
            if ($checklist) {
                $rules['previous_teams'] = ['exclude_unless:has_previous_teams,sim', 'required', 'array', 'list', 'min:1', 'max:'.count(Registration::TEAMS)];
                $rules['previous_teams.*'] = ['exclude_unless:has_previous_teams,sim', 'string', 'distinct', Rule::in(Registration::TEAMS)];
            } else {
                $rules['previous_teams'] = ['exclude_unless:has_previous_teams,sim', 'required', 'string', 'max:180', 'regex:/\p{L}/u'];
            }
            $rules['has_returned'] = ['required', Rule::in(['sim', 'nao'])];
            $rules['previous_camp'] = 'required|string|max:180';
            array_push($optional, 'preferred_team', 'availability', 'checked_by');
        } else {
            array_push($optional, 'experience', 'invited_by', 'expectations');
            $rules['separate_from'] = ['nullable', 'string', 'max:2000'];
        }
        foreach ($optional as $key) {
            $rules[$key] ??= 'nullable|string|max:180';
        }

        foreach (array_keys(self::HEALTH) as $field) {
            $rules['has_'.$field] = ['required', Rule::in(['sim', 'nao'])];
            $rules[$field] = ['exclude_unless:has_'.$field.',sim', 'required', 'string', 'max:180'];
        }
        if ($this->input('profile') === 'campista') {
            $rules['has_contacts'] = ['required', Rule::in(['sim', 'nao'])];
            $rules['separate_from'] = ['exclude_unless:has_contacts,sim', 'required', 'string', 'max:2000', $this->routeIs('invite.submit') ? 'regex:/\p{L}/u' : 'regex:/[\p{L}#]/u'];
            $rules['emergency_phone'] = $rules['phone'];
            foreach (['community', 'favorite_food', 'emergency_name'] as $field) {
                $rules[$field] = 'required|string|max:180';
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
        return ['previous_teams.array' => 'Marque as equipes em que você já serviu.', 'previous_teams.*.distinct' => 'Marque cada equipe apenas uma vez.', 'previous_teams.*.in' => 'Escolha as equipes da lista.', 'complement.required' => 'Informe o complemento ou escreva “Sem complemento”.', 'cep.regex' => 'Digite um CEP com oito números.', 'previous_camp.required' => 'Informe qual foi seu acampamento.', 'previous_teams.required' => 'Informe as equipes em que você já serviu.', 'previous_teams.regex' => 'Informe os nomes das equipes em que você já serviu.', 'has_previous_teams.required' => 'Informe se você já serviu em algum acampamento.', 'has_returned.required' => 'Informe se você já fez o Retorno.', 'birth_date.date_format' => 'Informe uma data de nascimento válida no formato DD/MM/AAAA.', 'separate_from.regex' => 'Informe o nome do parente ou amigo.', 'required' => 'Preencha o campo :attribute.', 'required_if' => 'Preencha o campo :attribute.', 'email' => 'Confira o e-mail.', 'date_format' => 'Confira a data informada.', 'before_or_equal' => 'A data de nascimento não pode estar no futuro.', 'camp_id.*' => 'Selecione uma edição disponível.', 'in' => 'Confira a opção selecionada.', 'max' => 'O campo :attribute ultrapassou o limite de caracteres.'];
    }

    public function attributes(): array
    {
        return ['previous_camp' => 'acampamento anterior', 'cep' => 'CEP', 'house_number' => 'número da casa', 'neighborhood' => 'bairro', 'complement' => 'complemento', 'previous_teams' => 'equipes anteriores', 'has_allergies' => 'presença de alergias', 'allergies' => 'descrição das alergias', 'has_dietary_restrictions' => 'presença de restrições alimentares', 'dietary_restrictions' => 'descrição das restrições alimentares', 'has_medication' => 'uso contínuo de medicamentos', 'medication' => 'nome dos medicamentos', 'name' => 'nome completo', 'birth_date' => 'data de nascimento', 'phone' => 'telefone de contato', 'external_phone' => 'telefone para contato externo', 'team' => 'equipe', 'shirt' => 'tamanho da camiseta', 'sex' => 'sexo', 'cpf' => 'CPF', 'has_contacts' => 'parentes ou amigos', 'separate_from' => 'nome dos parentes ou amigos', 'city' => 'cidade e estado', 'shirt_notes' => 'outro tamanho de camiseta', 'address' => 'endereço', 'community' => 'paróquia', 'favorite_food' => 'comida favorita', 'emergency_name' => 'nome do contato de emergência', 'emergency_phone' => 'telefone de emergência'];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new ValidationException($validator, $this->retryWithErrors($validator->errors()->toArray()));
    }

    public function retryWithErrors(array $errors): RedirectResponse
    {
        $draft = collect($this->only(array_keys($this->rules())))->filter(fn ($value) => is_scalar($value) || is_null($value))->all();
        $registration = $this->route('registration');
        if ($this->input('has_previous_teams') === 'sim' && is_array($this->input('previous_teams')) && ($this->routeIs('invite.submit') || $registration?->usesTeamChecklist())) {
            $draft['previous_teams'] = array_values(array_filter(Registration::TEAMS, fn (string $team): bool => in_array($team, $this->input('previous_teams'), true)));
        }
        if ($this->routeIs('invite.submit')) {
            $token = $this->route('token');

            return to_route('invite.show', [$this->route('camp'), $token])->withErrors($errors)->with('invite_'.$token, encrypt($draft));
        }
        $redirect = $registration ? to_route('registrations.edit', [$this->route('camp'), $registration]) : to_route('registrations.form');

        return $redirect->withErrors($errors)->with('registration_draft_'.($registration?->id ?? 'new'), encrypt($draft));
    }
}
