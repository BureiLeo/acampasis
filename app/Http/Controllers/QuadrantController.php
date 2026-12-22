<?php

namespace App\Http\Controllers;

use App\Models\Camp;
use App\Models\Registration;
use App\Support\TribeRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class QuadrantController extends Controller
{
    public function index(Request $request): View
    {
        [$camps,$camp] = $this->selectCamp($request);
        $tribes = Registration::TRIBES;
        $groups = $camp?->registrations()->where('profile', 'campista')->orderBy('name')->orderBy('id')->get(['id', 'name', 'revision', 'details'])
            ->groupBy(function (Registration $row) use ($tribes): string {
                $tribe = $row->details['tribe'] ?? '';

                return isset($tribes[$tribe]) ? $tribe : '';
            }) ?? collect();

        $graph = (new TribeRules)->graph($groups->flatten(1));

        return view('quadrant', compact('camps', 'camp', 'groups', 'tribes', 'graph'));
    }

    public function update(Request $request, Camp $camp): RedirectResponse
    {
        $data = $request->validate([
            'placements' => ['required', 'array'],
            'placements.*' => ['required', 'array:tribe,revision'],
            'placements.*.tribe' => ['present', 'nullable', 'string', Rule::in(array_keys(Registration::TRIBES))],
            'placements.*.revision' => ['required', 'integer'],
        ], ['placements.*.tribe.in' => 'Selecione uma das oito cores.']);
        $changed = DB::transaction(function () use ($camp, $data): int {
            $edition = Camp::lockForUpdate()->findOrFail($camp->id);
            $rows = $edition->registrations()->where('profile', 'campista')->orderBy('id')->lockForUpdate()->get();
            $placements = $data['placements'];
            $changes = 0;
            if ($rows->count() !== count($placements)) {
                throw ValidationException::withMessages(['placements' => 'A lista mudou. Confira os campistas e tente novamente.']);
            }
            foreach ($rows as $row) {
                $item = $placements[$row->id] ?? null;
                if (! $item || (int) $item['revision'] !== $row->revision) {
                    throw ValidationException::withMessages(['placements' => 'Uma ficha mudou. Revise o quadrante atualizado antes de salvar.']);
                }
                $details = $row->details;
                $old = $details['tribe'] ?? null;
                if ($old === $item['tribe'] || ($item['tribe'] === null && ! isset(Registration::TRIBES[$old]))) {
                    continue;
                }
                $details['tribe'] = $item['tribe'];
                $row->details = $details;
                $row->revision++;
                $row->save();
                $changes++;
            }
            if ($problem = (new TribeRules)->problem($rows)) {
                throw ValidationException::withMessages(['placements' => $problem]);
            }

            return $changes;
        });

        return to_route('quadrant.index', ['edicao' => $camp->id])->with('status', "Quadrante salvo. Fichas atualizadas: $changed.");
    }
}
