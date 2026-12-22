<?php

namespace App\Http\Controllers;

use App\Http\Requests\FinancialEntryRequest;
use App\Models\Camp;
use App\Models\CampTask;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $today = today();
        [$camps,$selected] = $this->selectCamp($request);
        if (! $selected) {
            return view('dashboard', ['camp' => null]);
        }
        $columns = ['id', 'name', 'location', 'starts_on', 'ends_on', 'campers', 'volunteers'];
        if ($request->user()->can('manage-finance')) {
            array_push($columns, 'income_cents', 'expense_cents', 'opening_cash_cents');
        }
        $camp = Camp::query()->findOrFail($selected->id, $columns);
        $summary = $request->user()->can('manage-finance') ? $camp->financialSummary() : null;
        $tasks = $camp->tasks()->orderBy('done')->orderByRaw('due_on IS NULL')->orderBy('due_on')->latest('id')->get();
        if (! $request->user()->can('manage-tasks')) {
            $tasks = $tasks->filter(fn (CampTask $task) => $task->assignedTo($request->user()));
        }
        $pending = $tasks->where('done', false)->count();
        $duration = (int) $camp->starts_on->diffInDays($camp->ends_on) + 1;
        $days = (int) $today->diffInDays($camp->starts_on);
        $countdown = match (true) {
            $days > 1 => "Faltam {$days} dias",
            $days === 1 => 'Começa amanhã',
            $camp->ends_on < $today => 'Edição encerrada',
            default => 'Em andamento · Dia '.(1 - $days).' de '.$duration,
        };

        $counts = $camp->registrationCounts();
        $tribes = $request->user()->can('manage-counts')
            ? $camp->registrations()->where('profile', 'campista')->select('profile', 'details')->cursor()
                ->countBy(fn (Registration $row): string => $row->tribeColor() ?? 'pendente')->all()
            : [];

        return view('dashboard', compact('camp', 'camps', 'tasks', 'pending', 'countdown', 'summary', 'counts', 'tribes'));
    }

    public function counts(Request $request, Camp $camp): RedirectResponse
    {
        $data = $request->validateWithBag('counts', [
            'campers' => ['required', 'integer', 'min:0', 'max:99999'],
            'volunteers' => ['required', 'integer', 'min:0', 'max:99999'],
        ], ['required' => 'Informe os dois totais.', 'integer' => 'Use números inteiros.', 'min' => 'Os totais não podem ser negativos.', 'campers.max' => 'Informe até 99.999 campistas.', 'volunteers.max' => 'Informe até 99.999 servos.']);
        $camp->campers = $data['campers'];
        $camp->volunteers = $data['volunteers'];
        $camp->save();

        return $this->saved($camp, 'Totais de participantes atualizados.');
    }

    public function finance(Request $request, Camp $camp): RedirectResponse
    {
        $amount = ['required', 'string', FinancialEntryRequest::AMOUNT_PATTERN];
        $data = $request->validateWithBag('finance', ['income' => $amount, 'expense' => $amount, 'cash' => ['nullable', 'string', FinancialEntryRequest::AMOUNT_PATTERN]], ['required' => 'Informe os dois valores.', 'regex' => 'Informe valores positivos ou zero, como 1.250,50.']);
        $camp->income_cents = FinancialEntryRequest::cents($data['income']);
        $camp->expense_cents = FinancialEntryRequest::cents($data['expense']);
        $camp->opening_cash_cents = isset($data['cash']) ? FinancialEntryRequest::cents($data['cash']) : null;
        $camp->save();

        return $this->saved($camp, 'Resumo financeiro atualizado.');
    }

    public function addTask(Request $request, Camp $camp): RedirectResponse
    {
        $data = $request->validateWithBag('task', ['title' => ['required', 'string', 'max:160']], ['title.required' => 'Informe uma pendência.', 'title.max' => 'Use no máximo 160 caracteres.']);
        $camp->tasks()->create($data)->record($request->user(), 'Criada no Dashboard');

        return $this->saved($camp, 'Pendência adicionada.');
    }

    public function updateTask(Request $request, Camp $camp, CampTask $task): RedirectResponse
    {
        $data = $request->validate(['done' => ['required', 'boolean']]);
        $task->update($data + ['started' => false]);
        $task->increment('revision');
        $task->record($request->user(), $task->done ? 'Concluída no Dashboard' : 'Reaberta no Dashboard');

        return $this->saved($camp, $task->done ? 'Tarefa concluída.' : 'Pendência reaberta.');
    }

    private function saved(Camp $camp, string $message): RedirectResponse
    {
        return to_route('dashboard', ['edicao' => $camp->id])->with('status', $message);
    }
}
