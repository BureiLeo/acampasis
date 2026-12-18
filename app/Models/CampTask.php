<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CampTask extends Model
{
    public const PHASES = ['antes' => 'Pré-acampamento', 'montagem' => 'Montagem', 'durante' => 'Durante', 'desmontagem' => 'Desmontagem', 'depois' => 'Pós-acampamento'];

    public const PRIORITIES = ['baixa' => 'Baixa', 'normal' => 'Normal', 'alta' => 'Alta', 'urgente' => 'Urgente'];

    public const STATES = ['pendente' => 'A fazer', 'andamento' => 'Em andamento', 'feita' => 'Concluído'];

    protected $fillable = ['title', 'description', 'due_on', 'priority', 'phase', 'assignees', 'team', 'checklist', 'started', 'done'];

    protected function casts(): array
    {
        return ['done' => 'boolean', 'started' => 'boolean', 'assignees' => 'array', 'checklist' => 'array', 'due_on' => 'date'];
    }

    public function state(): string
    {
        return $this->done ? 'feita' : ($this->started ? 'andamento' : 'pendente');
    }

    public function assignedTo(User $user): bool
    {
        return $this->team === $user->role || in_array($user->id, $this->assignees ?? [], true);
    }

    public function overdue(): bool
    {
        return ! $this->done && $this->due_on?->isBefore(today());
    }

    public function record(User $user, string $message, ?string $path = null): void
    {
        DB::table('task_events')->insert(['camp_task_id' => $this->id, 'user_id' => $user->id, 'message' => $message, 'path' => $path, 'created_at' => now()]);
    }
}
