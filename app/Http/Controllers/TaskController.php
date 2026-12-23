<?php

namespace App\Http\Controllers;

use App\Models\Camp;
use App\Models\CampTask;
use App\Models\User;
use App\Support\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class TaskController extends Controller
{
    private const SHIRT_ITEMS = ['Solicitar orçamentos', 'Aprovar a arte', 'Definir fornecedor', 'Confirmar quantidades e tamanhos de campistas e servos', 'Enviar pedido ao fornecedor', 'Confirmar pagamento com a Tesouraria', 'Retirar e conferir camisetas', 'Organizar a entrega'];

    public function index(Request $request): View
    {
        [$camps,$camp] = $this->selectCamp($request);
        if (! $camp) {
            return view('tasks', compact('camp'));
        }
        $user = $request->user();
        $manage = $user->can('manage-tasks');
        $people = User::orderBy('name')->get(['id', 'name', 'active'])->keyBy('id');
        $teams = config('access.roles');
        $phases = CampTask::PHASES;
        $priorities = CampTask::PRIORITIES;
        $states = CampTask::STATES;
        $selected = $request->integer('tarefa');
        if ($selected || $request->has('novo')) {
            $task = $selected ? $camp->tasks()->findOrFail($selected) : new CampTask;
            abort_unless($manage || ($task->exists && $task->assignedTo($user)), 403);
            $events = $selected ? DB::table('task_events')->where('camp_task_id', $selected)->latest('id')->get() : collect();
            if (! $selected && $request->query('novo') === 'camisetas') {
                $task->fill(['title' => 'Providenciar camisetas', 'team' => 'secretaria', 'phase' => 'antes', 'priority' => 'alta', 'checklist' => array_fill_keys(self::SHIRT_ITEMS, false)]);
            }

            return view('task-form', compact('camp', 'task', 'events', 'manage', 'people', 'teams', 'phases', 'priorities', 'states'));
        }
        $all = $camp->tasks()->orderByRaw('due_on IS NULL')->orderBy('due_on')->latest('id')->get()->filter(fn ($task) => $manage || $task->assignedTo($user));
        $mine = $all->filter(fn ($task) => $task->assignedTo($user));
        $tasks = $request->boolean('minhas') ? $mine : $all;
        if ($request->filled('fase')) {
            $tasks = $tasks->where('phase', $request->query('fase'));
        }
        if ($request->filled('responsavel')) {
            $tasks = $tasks->filter(fn ($task) => in_array($request->integer('responsavel'), $task->assignees ?? [], true));
        }
        if ($request->boolean('atrasadas')) {
            $tasks = $tasks->filter(fn ($task) => $task->overdue());
        }
        $columns = $tasks->groupBy(fn ($task) => $task->state());

        return view('tasks', compact('camp', 'camps', 'tasks', 'columns', 'manage', 'people', 'teams', 'phases', 'priorities', 'states'));
    }

    public function save(Request $request, Camp $camp, ?CampTask $task = null): RedirectResponse
    {
        $manage = $request->user()->can('manage-tasks');
        abort_unless($manage || $task?->assignedTo($request->user()), 403);
        $rules = ['state' => ['required', Rule::in(array_keys(CampTask::STATES))], 'checked' => ['array'], 'checked.*' => ['integer', 'min:0'], 'revision' => ['required', 'integer']];
        if ($manage) {
            $rules += ['title' => 'required|string|max:160', 'description' => 'nullable|string|max:4000', 'phase' => ['required', Rule::in(array_keys(CampTask::PHASES))], 'priority' => ['required', Rule::in(array_keys(CampTask::PRIORITIES))], 'team' => ['nullable', Rule::in(array_keys(config('access.roles')))], 'due_on' => 'nullable|date_format:Y-m-d', 'assignees' => 'array|max:100', 'assignees.*' => ['integer', 'distinct', Rule::exists('users', 'id')->where('active', true)], 'items' => 'nullable|string|max:4000'];
        }
        $data = $request->validate($rules, ['required' => 'Preencha os campos obrigatórios.', 'max' => 'O conteúdo excede o limite permitido.', 'exists' => 'Escolha responsáveis ativos.']);
        $task = DB::transaction(function () use ($task, $camp, $data, $manage, $request) {
            $current = $task ? $camp->tasks()->lockForUpdate()->findOrFail($task->id) : $camp->tasks()->make();
            abort_unless($manage || $current->assignedTo($request->user()), 403);
            if ((int) $current->revision !== (int) $data['revision']) {
                throw ValidationException::withMessages(['revision' => 'Esta tarefa foi alterada. Volte ao quadro e abra novamente antes de salvar.']);
            }
            $items = ! $task && $request->input('template') === 'camisetas' ? self::SHIRT_ITEMS : array_keys($current->checklist ?? []);
            $indices = array_flip(array_map('intval', $data['checked'] ?? []));
            $checked = [];
            foreach ($items as $index => $item) {
                $checked[$item] = isset($indices[$index]);
            }
            if ($manage) {
                $current->fill(collect($data)->only(['title', 'description', 'phase', 'priority', 'due_on', 'team'])->all());
                $current->assignees = array_map('intval', $data['assignees'] ?? []);
                $items = collect(preg_split('/\R/u', $data['items'] ?? ''))->map(fn ($item) => trim($item))->reject(fn ($item) => $item === '')->uniqueStrict()->all();
            }
            $list = [];
            foreach ($items as $item) {
                $list[$item] = $checked[$item] ?? false;
            }
            $current->checklist = $list;
            $current->done = $data['state'] === 'feita';
            $current->started = $data['state'] === 'andamento';
            $fields = ['title' => 'título', 'description' => 'descrição', 'phase' => 'etapa', 'priority' => 'prioridade', 'due_on' => 'prazo', 'team' => 'equipe', 'assignees' => 'responsáveis', 'checklist' => 'checklist'];
            $changes = implode(', ', array_intersect_key($fields, $current->getDirty()));
            $current->revision = (int) $current->revision + 1;
            $current->save();
            $current->record($request->user(), ($task ? 'Atualizada' : 'Criada').' · '.CampTask::STATES[$current->state()].($task && $changes ? ' · '.$changes : ''));

            return $current;
        });

        return to_route('tasks.index', ['edicao' => $camp->id])->with('status', 'Tarefa salva. '.$task->title);
    }

    public function comment(Request $request, Camp $camp, CampTask $task): RedirectResponse
    {
        $this->authorizeTask($request, $task);
        $data = $request->validate(['comment' => 'nullable|required_without:file|string|max:2000', 'file' => 'nullable|required_without:comment|file|max:2048|mimes:pdf,jpg,jpeg,png|extensions:pdf,jpg,jpeg,png'], ['required_without' => 'Escreva um comentário ou selecione um arquivo.', 'file.*' => 'Envie PDF, JPG ou PNG de até 2 MB.']);
        $file = $request->file('file');
        $path = $file?->store("tasks/{$task->id}", 'local');
        try {
            if ($path === false) {
                throw ValidationException::withMessages(['file' => 'Falha ao salvar o arquivo.']);
            }
            $task->record($request->user(), 'Comentário · '.($data['comment'] ?? '').($file ? ' · '.$file->getClientOriginalName() : ''), $path);
            ActivityLog::write('Tarefas', $file ? 'Anexo adicionado' : 'Comentário adicionado', $task->id, $camp->id);
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        return to_route('tasks.index', ['edicao' => $camp->id, 'tarefa' => $task->id])->with('status', 'Registro adicionado.');
    }

    private function authorizeTask(Request $request, CampTask $task): void
    {
        abort_unless($request->user()->can('manage-tasks') || $task->assignedTo($request->user()), 403);
    }

    public function download(Request $request, Camp $camp, CampTask $task, int $event): StreamedResponse
    {
        $this->authorizeTask($request, $task);
        $path = DB::table('task_events')->where('camp_task_id', $task->id)->where('id', $event)->value('path');
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, 'tarefa-'.$task->id.'-'.$event.'.'.pathinfo($path, PATHINFO_EXTENSION), ['Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function copy(Request $request, Camp $camp): RedirectResponse
    {
        $source = Camp::findOrFail($request->integer('source'));
        abort_if($source->is($camp), 422);
        $count = DB::transaction(function () use ($camp, $source, $request) {
            Camp::lockForUpdate()->findOrFail($camp->id);
            $count = 0;
            $titles = array_fill_keys($camp->tasks()->pluck('title')->all(), true);
            foreach ($source->tasks()->orderBy('id')->get() as $original) {
                if (isset($titles[$original->title])) {
                    continue;
                }
                $titles[$original->title] = true;
                $copy = $original->replicate(['done', 'started', 'assignees', 'revision']);
                $copy->camp_id = $camp->id;
                $copy->due_on = $original->due_on?->copy()->addDays((int) $source->starts_on->diffInDays($camp->starts_on));
                $copy->checklist = array_fill_keys(array_keys($original->checklist ?? []), false);
                $copy->save();
                $copy->record($request->user(), 'Importada de '.$source->name);
                $count++;
            }

            return $count;
        });

        return to_route('tasks.index', ['edicao' => $camp->id])->with('status', "Tarefas importadas · $count");
    }
}
