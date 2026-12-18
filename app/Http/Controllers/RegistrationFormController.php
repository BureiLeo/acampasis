<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegistrationRequest;
use App\Models\Camp;
use App\Models\Registration;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegistrationFormController extends Controller
{
    public function index(Request $request): View
    {
        [$camps,$camp] = $this->selectCamp($request);
        if (! $camp) {
            return view('registrations', compact('camp'));
        }
        $counts = $camp->registrationCounts();
        $query = $camp->registrations();
        $type = $request->query('tipo');
        if (in_array($type, ['campista', 'servo'], true)) {
            $query->where('profile', $type);
        }
        $search = trim($request->string('busca')->toString());
        if ($search !== '') {
            $query->whereLike('name', '%'.$search.'%');
        }
        $registrations = $query->select('id', 'name', 'profile', 'created_at')->latest('id')->paginate(20)->withQueryString()->appends(['edicao' => $camp->id]);

        return view('registrations', compact('camps', 'camp', 'registrations', 'counts'));
    }

    public function edit(Request $request, Camp $camp, Registration $registration): View
    {
        return $this->form($request, $registration);
    }

    public function form(Request $request, ?Registration $registration = null): View
    {
        [$camps,$camp] = $this->selectCamp($request);
        $draft = $request->session()->pull('registration_draft_'.($registration?->id ?? 'new'));
        $draft = $draft ? decrypt($draft) : [];
        $camp = $camps->find($registration?->camp_id ?? (int) ($draft['camp_id'] ?? 0)) ?? $camp;
        $role = $registration?->profile ?? ($draft['profile'] ?? $request->query('tipo', 'campista'));
        if ($draft && ! in_array($role, ['campista', 'servo'], true)) {
            $role = 'campista';
        }
        abort_unless(in_array($role, ['campista', 'servo'], true), 404);
        $values = $draft + ($registration ? ['name' => $registration->name] + $registration->details : []);
        $sections = [
            'Dados pessoais' => [
                'name' => ['Nome completo', 4], 'badge' => ['Nome para o crachá', 2],
                'birth_date' => ['Data de nascimento', 2], 'phone' => ['Telefone de contato', 2], 'email' => ['E-mail', 2],
                'city' => ['Cidade e estado', 3], 'community' => ['Paróquia ou comunidade', 3],
                'shirt' => ['Tamanho da camiseta', 2], 'shirt_notes' => ['Outro tamanho ou observações sobre a camiseta', 4],
            ],
            'Participação como campista' => [
                'experience' => ['Já participou de um acampamento? Qual?', 3], 'invited_by' => ['Quem convidou você?', 3],
                'expectations' => ['O que espera desta experiência?', 6],
            ],
            'Participação como servo' => [
                'cpf' => ['CPF', 2], 'sex' => ['Sexo', 1], 'external_phone' => ['Telefone para contato externo', 3],
                'team' => ['Equipe em que vai servir', 3], 'preferred_team' => ['Preferência de equipe', 3],
                'previous_camp' => ['Acampamento que fez e ano', 3], 'previous_teams' => ['Equipes em que já serviu', 3],
                'availability' => ['Disponibilidade para montagem e desmontagem', 6],
            ],
            'Contato de emergência' => [
                'emergency_name' => ['Nome do contato', 3], 'relationship' => ['Parentesco ou vínculo', 1], 'emergency_phone' => ['Telefone com DDD', 2],
                'guardian' => ['Responsável legal, se menor de idade', 4], 'guardian_phone' => ['Telefone do responsável', 2],
            ],
            'Cuidados durante o acampamento' => [
                'allergies' => ['Alergias e restrições alimentares', 3], 'medication' => ['Medicamentos de uso contínuo', 3],
                'care' => ['Acessibilidade ou outros cuidados necessários', 6],
            ],
        ];

        return view('registration-form', compact('camps', 'camp', 'role', 'sections', 'registration', 'values'));
    }

    public function save(RegistrationRequest $request, ?Camp $camp = null, ?Registration $registration = null): RedirectResponse
    {
        $data = $request->validated();
        try {
            return DB::transaction(function () use ($request, $registration, $data) {
                $edition = Camp::lockForUpdate()->findOrFail($data['camp_id']);
                $record = $registration ? $edition->registrations()->lockForUpdate()->findOrFail($registration->id) : $edition->registrations()->make();
                if (! $registration) {
                    if ($edition->registrations()->where('submission', $data['submission'])->exists()) {
                        return to_route('registrations.index', ['edicao' => $edition->id])->with('status', 'Esta ficha já foi cadastrada.');
                    }
                    $record->user_id = $request->user()->id;
                    $record->profile = $data['profile'];
                    $record->submission = $data['submission'];
                } else {
                    if ($record->revision !== (int) $data['revision']) {
                        return to_route('registrations.edit', [$edition, $record])->withErrors(['revision' => 'Outra pessoa atualizou esta ficha. Confira a versão atual antes de editar de novo.']);
                    }
                    $record->revision++;
                }
                $record->name = $data['name'];
                $details = collect($data)->except(['name', 'profile', 'camp_id', 'submission', 'revision'])->all();
                if (isset($details['cpf'])) {
                    $cpf = preg_replace('/\D/', '', $details['cpf']);
                    $record->cpf_hash = hash_hmac('sha256', $edition->id.':'.$cpf, config('app.key'));
                    if ($edition->registrations()->where('cpf_hash', $record->cpf_hash)->when($registration, fn ($query) => $query->whereKeyNot($registration->id))->exists()) {
                        return $request->retryWithErrors(['cpf' => 'Já existe um servo com este CPF nesta edição.']);
                    }
                }
                $record->details = $details;
                $record->save();

                return to_route('registrations.index', ['edicao' => $edition->id])->with('status', $registration ? 'Ficha atualizada.' : 'Inscrição salva.');
            });
        } catch (UniqueConstraintViolationException) {
            return $request->retryWithErrors(['duplicate' => 'Inscrição duplicada. Confira a lista desta edição.']);
        }
    }
}
