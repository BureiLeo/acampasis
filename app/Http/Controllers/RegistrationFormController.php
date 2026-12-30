<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegistrationRequest;
use App\Models\Camp;
use App\Models\Registration;
use App\Support\ActivityLog;
use App\Support\TribeRules;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RegistrationFormController extends Controller
{
    public function manageInvite(Request $request, Camp $camp, string $kind): RedirectResponse
    {
        $action = $request->validate(['action' => 'required|in:generate,disable'])['action'];
        DB::transaction(function () use ($request, $camp, $kind, $action): void {
            Camp::lockForUpdate()->findOrFail($camp->id);
            $key = ['camp_id' => $camp->id, 'kind' => $kind];
            $deleted = DB::table('team_invites')->where($key)->delete();
            if ($action === 'generate') {
                DB::table('team_invites')->insert($key + ['token' => bin2hex(random_bytes(24)), 'user_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
            }
            if ($deleted || $action === 'generate') {
                ActivityLog::write('Inscrições', $action === 'disable' ? 'Link desativado' : ($deleted ? 'Link renovado' : 'Link gerado'), null, $camp->id, Registration::INVITES[$kind]);
            }
        });

        return to_route('registrations.index', ['edicao' => $camp->id])->with('status', $action === 'generate' ? 'Link gerado.' : 'Link desativado.');
    }

    public function invite(Request $request, Camp $camp, string $token): Response
    {
        $kind = DB::table('team_invites')->where('camp_id', $camp->id)->where('token', $token)->value('kind');
        abort_unless($kind, 404);
        $draft = $request->session()->pull('invite_'.$token);
        $values = $draft ? decrypt($draft) : [];
        $values = $this->displayValues($values);
        $sent = $request->session()->pull('sent_'.$token, false);

        return response()->view('team-invite', compact('kind', 'camp', 'token', 'values', 'sent'))->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function submit(RegistrationRequest $request, Camp $camp, string $token): RedirectResponse
    {
        return $this->save($request, $camp);
    }

    private function received(RegistrationRequest $request): RedirectResponse
    {
        $token = $request->route('token');

        return to_route('invite.show', [$request->route('camp'), $token])->with('sent_'.$token, true);
    }

    public function index(Request $request): View
    {
        [$camps,$camp] = $this->selectCamp($request);
        if (! $camp) {
            return view('registrations', compact('camp'));
        }
        $query = $camp->registrations();
        $type = $request->query('tipo');
        if (! in_array($type, ['todos', 'campista', 'servo'], true)) {
            $type = match (true) {
                $request->filled('tribo') => 'campista',
                $request->filled('equipe') || $request->boolean('coordenadores') => 'servo',
                default => 'todos',
            };
        }
        if ($type !== 'todos') {
            $query->where('profile', $type);
        }
        $search = trim($request->string('busca')->toString());
        if ($search !== '') {
            if (preg_match('/^#?(\d+)$/D', $search, $matches)) {
                $query->whereKey((int) $matches[1]);
            } else {
                $terms = explode(' ', Str::of($search)->ascii()->lower()->squish()->toString());
                $matches = (clone $query)->select('id', 'name')->cursor()
                    ->filter(fn (Registration $row): bool => Str::containsAll(strtolower(Str::ascii($row->name)), $terms))
                    ->pluck('id')->all();
                $query->whereIn('id', $matches);
            }
        }
        if ($type === 'servo' && $request->boolean('coordenadores')) {
            $query->where('coordinator', true);
        }
        $team = $request->query('equipe');
        if ($type === 'servo' && in_array($team, Registration::TEAMS, true)) {
            $query->where('profile', 'servo');
            $ids = (clone $query)->select('id', 'details')->cursor()
                ->filter(fn (Registration $entry): bool => ($entry->details['team'] ?? null) === $team)
                ->pluck('id')->all();
            $query->whereIn('id', $ids);
        }
        $tribe = $request->string('tribo')->toString();
        if ($tribe !== '' && $type === 'campista') {
            $query->where('profile', 'campista');
            $ids = (clone $query)->select('id', 'profile', 'details')->cursor()
                ->filter(fn (Registration $entry): bool => $entry->matchesTribe($tribe))
                ->pluck('id')->all();
            $query->whereIn('id', $ids)->orderBy('name');
        }
        if ($request->boolean('imprimir')) {
            abort_unless($request->user()->can('print-list'), 403);
            $registrations = $query->select('id', 'name', 'profile', 'coordinator', 'details')->reorder('name')->orderBy('id')->get();
            $title = match ($type) {
                'campista' => $tribe === 'pendente' ? 'Campistas sem cor' : (isset(Registration::TRIBES[$tribe]) ? 'Tribo '.$tribe : 'Campistas'),
                'servo' => in_array($team, Registration::TEAMS, true) ? 'Equipe · '.$team : 'Equipe de serviço',
                default => 'Todos os inscritos',
            };

            return view('registrations-print', compact('camp', 'registrations', 'title', 'type', 'search'));
        }

        $counts = $camp->registrationCounts();
        $links = $request->user()->can('manage-invites') ? DB::table('team_invites')->where('camp_id', $camp->id)->pluck('token', 'kind') : collect();
        $registrations = $query->select('id', 'name', 'profile', 'created_at', 'details', 'coordinator', 'self_registered')->latest('id')->paginate(20)->withQueryString()->appends(['edicao' => $camp->id]);

        return view('registrations', compact('camps', 'camp', 'registrations', 'counts', 'links', 'type'));
    }

    public function edit(Request $request, Camp $camp, Registration $registration): View
    {
        return $this->form($request, $registration);
    }

    private function displayValues(array $values): array
    {
        if (isset($values['birth_date'])) {
            $values['birth_date'] = preg_replace('/^(\d{4})-(\d{2})-(\d{2})$/D', '$3/$2/$1', (string) $values['birth_date']);
        }
        if (! empty($values['separate_from'])) {
            $values['has_contacts'] ??= 'sim';
        }

        return $values;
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
        $values = $this->displayValues($values);
        $sections = [
            'Dados pessoais' => [
                'name' => ['Nome completo', 4], 'badge' => ['Nome para o crachá', 2],
                'birth_date' => ['Data de nascimento', 2], 'phone' => ['Telefone de contato', 2], 'email' => ['E-mail', 2],
                'cpf' => ['CPF', 2], 'community' => ['Paróquia ou comunidade', 2],
                'address' => ['Endereço', 6],
                'shirt' => ['Tamanho da camiseta', 2], 'shirt_notes' => ['Outro tamanho ou observações sobre a camiseta', 4],
            ],
            'Participação como campista' => [
                'favorite_food' => ['Comida favorita', 6],
                'experience' => ['Já participou de um acampamento? Qual?', 3], 'invited_by' => ['Quem convidou você?', 3],
                'separate_from' => ['Tem algum parente ou amigo próximo que vai fazer o acampamento?', 6],
                'expectations' => ['O que espera desta experiência?', 6],
            ],
            'Participação como servo' => [
                'sex' => ['Sexo', 3], 'external_phone' => ['Telefone para contato externo', 3],
                'team' => ['Equipe em que vai servir', 3], 'preferred_team' => ['Preferência de equipe', 3],
                'previous_camp' => ['Qual foi seu acampamento?', 6], 'previous_teams' => ['Equipes em que já serviu', 3],
                'availability' => ['Disponibilidade para montagem e desmontagem', 6],
            ],
            'Contato de emergência' => [
                'emergency_name' => ['Nome do contato', 3], 'relationship' => ['Parentesco ou vínculo', 1], 'emergency_phone' => ['Telefone com DDD', 2],
                'guardian' => ['Responsável legal, se menor de idade', 4], 'guardian_phone' => ['Telefone do responsável', 2],
            ],
            'Cuidados durante o acampamento' => [
                'allergies' => ['Alergias', 6], 'dietary_restrictions' => ['Restrições alimentares', 6], 'medication' => ['Medicamentos de uso contínuo', 6],
                'care' => ['Acessibilidade ou outros cuidados necessários', 6],
            ],
        ];

        $checklist = $registration?->usesTeamChecklist() ?? false;
        if ($checklist) {
            unset($sections['Participação como servo']['external_phone'], $sections['Participação como servo']['preferred_team'],
                $sections['Contato de emergência']['guardian'], $sections['Contato de emergência']['guardian_phone']);
        }

        return view('registration-form', compact('camps', 'camp', 'role', 'sections', 'registration', 'values', 'checklist'));
    }

    public function save(RegistrationRequest $request, ?Camp $camp = null, ?Registration $registration = null): RedirectResponse
    {
        $data = $request->validated();
        try {
            return DB::transaction(function () use ($request, $registration, $data) {
                $edition = Camp::lockForUpdate()->findOrFail($data['camp_id']);
                $invite = null;
                if ($request->routeIs('invite.submit')) {
                    $invite = DB::table('team_invites')->where('camp_id', $edition->id)->where('token', $request->route('token'))->first();
                    abort_unless($invite, 404);
                }
                $record = $registration ? $edition->registrations()->lockForUpdate()->findOrFail($registration->id) : $edition->registrations()->make();
                if (! $registration) {
                    if ($edition->registrations()->where('submission', $data['submission'])->exists()) {
                        if ($invite) {
                            return $this->received($request);
                        }

                        return to_route('registrations.index', ['edicao' => $edition->id])->with('status', 'Esta ficha já foi cadastrada.');
                    }
                    $record->user_id = $invite?->user_id ?? $request->user()->id;
                    $record->self_registered = (bool) $invite;
                    $record->profile = $data['profile'];
                    $record->submission = $data['submission'];
                } else {
                    if ($record->revision !== (int) $data['revision']) {
                        return to_route('registrations.edit', [$edition, $record])->withErrors(['revision' => 'Outra pessoa atualizou esta ficha. Confira a versão atual antes de editar de novo.']);
                    }
                    $record->revision++;
                }
                $record->name = $data['name'];
                $record->coordinator = $invite ? $invite->kind === 'coordenador' : ($data['coordinator'] ?? $record->coordinator ?? false);
                $details = collect($data)->except(['name', 'profile', 'camp_id', 'submission', 'revision', 'coordinator'])->all();
                if (isset($details['cpf'])) {
                    $cpf = preg_replace('/\D/', '', $details['cpf']);
                    $record->cpf_hash = hash_hmac('sha256', $edition->id.':'.$cpf, config('app.key'));
                    if ($edition->registrations()->where('cpf_hash', $record->cpf_hash)->when($registration, fn ($query) => $query->whereKeyNot($registration->id))->exists()) {
                        if ($invite) {
                            return $this->received($request);
                        }

                        return $request->retryWithErrors(['cpf' => 'Já existe uma inscrição com este CPF nesta edição.']);
                    }
                }
                if ($record->profile === 'campista' && isset($record->details['tribe'])) {
                    $details['tribe'] = $record->details['tribe'];
                }
                $record->details = $details;
                if ($record->profile === 'campista' && isset(Registration::TRIBES[$details['tribe'] ?? ''])) {
                    $others = $edition->registrations()->where('profile', 'campista')->when($registration, fn ($query) => $query->whereKeyNot($registration->id))->get();
                    if ((new TribeRules)->problem($others->push($record), $record->id ?? 0)) {
                        return $request->retryWithErrors(['separate_from' => 'Os dados informados entram em conflito com a organização atual. Peça à Secretaria para revisar a distribuição antes de salvar.']);
                    }
                }
                $record->save();
                if ($invite) {
                    return $this->received($request);
                }

                return to_route('registrations.index', ['edicao' => $edition->id])->with('status', $registration ? 'Ficha atualizada.' : 'Inscrição salva.');
            });
        } catch (UniqueConstraintViolationException) {
            if ($request->routeIs('invite.submit')) {
                return $this->received($request);
            }

            return $request->retryWithErrors(['duplicate' => 'Inscrição duplicada. Confira a lista desta edição.']);
        }
    }
}
