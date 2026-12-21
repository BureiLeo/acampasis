<?php

namespace App\Http\Requests;

use App\Models\Registration;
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
            abort_unless(DB::table('team_invites')->where('camp_id', $this->route('camp')->id)->where('token', $this->route('token'))->exists(), 404);

            return true;
        }

        return $this->user()->can('manage-counts');
    }

    protected function prepareForValidation(): void
    {
        if ($this->routeIs('invite.submit')) {
            $this->merge(['camp_id' => $this->route('camp')->id, 'profile' => 'servo', 'registered_on' => today()->toDateString(), 'number' => null, 'checked_by' => null]);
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
            'phone' => 'required|string|max:30|regex:/^(?=(?:\D*\d){8,15}\D*$)[0-9()+ .-]+$/',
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
        $optional = ['badge', 'city', 'community', 'shirt_notes', 'emergency_name', 'relationship', 'emergency_phone', 'guardian', 'guardian_phone', 'allergies', 'medication', 'care', 'number'];
        if ($this->input('profile') === 'servo') {
            $rules['cpf'] = ['required', 'string', 'regex:/^(?:[0-9]{11}|[0-9]{3}\.[0-9]{3}\.[0-9]{3}-[0-9]{2})$/D'];
            $rules['external_phone'] = $rules['phone'];
            $rules['sex'] = 'required|string|max:180';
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
            array_push($optional, 'experience', 'invited_by', 'expectations', 'tribe');
        }
        foreach ($optional as $key) {
            $rules[$key] = 'nullable|string|max:180';
        }

        return $rules;
    }

    public function messages(): array
    {
        return ['required' => 'Preencha o campo :attribute.', 'required_if' => 'Preencha o campo :attribute.', 'cpf.regex' => 'Informe os 11 números do CPF, com ou sem pontuação.', 'regex' => 'Confira o telefone informado.', 'email' => 'Confira o e-mail.', 'date_format' => 'Confira a data informada.', 'before_or_equal' => 'A data de nascimento não pode estar no futuro.', 'camp_id.*' => 'Selecione uma edição disponível.', 'in' => 'Confira a opção selecionada.', 'max' => 'O campo :attribute ultrapassou o limite de caracteres.'];
    }

    public function attributes(): array
    {
        return ['name' => 'nome completo', 'birth_date' => 'data de nascimento', 'phone' => 'telefone de contato', 'external_phone' => 'telefone para contato externo', 'team' => 'equipe', 'shirt' => 'tamanho da camiseta', 'sex' => 'sexo', 'cpf' => 'CPF'];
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
