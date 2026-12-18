<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCampRequest;
use App\Models\Camp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CampController extends Controller
{
    public function index(): View
    {
        return view('welcome', ['camps' => Camp::query()->withExists(['registrations', 'tasks', 'entries', 'campaigns', 'bills', 'budgetItems'])->orderByDesc('starts_on')->latest('id')->get()]);
    }

    public function store(StoreCampRequest $request): RedirectResponse
    {
        $camp = Camp::create($request->validated());

        return to_route('camps.index')->with('status', "Edição “{$camp->name}” criada com sucesso.");
    }

    public function edit(Camp $camp): View
    {
        return view('edit-camp', compact('camp'));
    }

    public function update(StoreCampRequest $request, Camp $camp): RedirectResponse
    {
        $camp->update($request->validated());

        return to_route('camps.index')->with('status', 'Edição atualizada.');
    }

    public function archived(): View
    {
        return view('archived', ['camps' => Camp::onlyTrashed()->latest('deleted_at')->get()]);
    }

    public function archive(Camp $camp): RedirectResponse
    {
        $camp->delete();

        return to_route('camps.index')->with('status', 'Edição arquivada. Você pode restaurá-la em Arquivadas.');
    }

    public function restore(Camp $camp): RedirectResponse
    {
        abort_unless($camp->trashed(), 404);
        $camp->restore();

        return to_route('camps.index')->with('status', 'Edição restaurada.');
    }

    public function destroy(Request $request, Camp $camp): RedirectResponse
    {
        $request->validateWithBag('deletion', ['confirm' => ['accepted']]);
        $deleted = DB::transaction(function () use ($camp): bool {
            $current = Camp::query()->lockForUpdate()->findOrFail($camp->id);
            $current->loadExists(['registrations', 'tasks', 'entries', 'campaigns', 'bills', 'budgetItems']);

            return ! $current->hasHistory() && $current->forceDelete();
        });

        return to_route('camps.index')->with('status', $deleted
            ? 'Edição excluída definitivamente.'
            : 'Esta edição tem registros vinculados. Use Arquivar para preservar o histórico.');
    }
}
