<?php

namespace App\Support;

use App\Models\Bill;
use App\Models\BudgetItem;
use App\Models\Camp;
use App\Models\Campaign;
use App\Models\CampTask;
use App\Models\FinancialEntry;
use App\Models\Receipt;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ActivityLog
{
    public const AREAS = [
        User::class => 'Usuários', Camp::class => 'Acampamentos', Registration::class => 'Inscrições',
        CampTask::class => 'Tarefas', FinancialEntry::class => 'Financeiro', Bill::class => 'Contas',
        Campaign::class => 'Campanhas', BudgetItem::class => 'Orçamento', Receipt::class => 'Comprovantes',
    ];

    public static function write(string $area, string $action, ?int $record = null, ?int $camp = null, ?string $summary = null): void
    {
        $public = request()->routeIs('invite.submit');
        $actor = $public || $action === 'Falha ao entrar' ? null : request()->user();
        DB::table('activity_logs')->insert([
            'actor_id' => $actor?->id, 'actor' => $actor?->name ?? ($public ? 'Inscrição pública' : 'Não autenticado'),
            'camp_id' => $camp, 'area' => $area, 'action' => $action, 'record_id' => $record, 'summary' => $summary, 'created_at' => now(),
        ]);
    }

    public function created(Model $model): void
    {
        $this->record($model, 'Cadastro criado');
    }

    public function updated(Model $model): void
    {
        if (array_diff(array_keys($model->getChanges()), ['updated_at', 'revision', 'remember_token']) === []) {
            return;
        }
        $this->record($model, 'Cadastro atualizado');
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'Cadastro excluído');
    }

    private function record(Model $model, string $action): void
    {
        $request = request();
        if (! $request->attributes->get('audit_active') && ! $request->routeIs('invite.submit', 'setup')) {
            return;
        }
        $area = self::AREAS[$model::class];
        $camp = $model instanceof Camp ? $model->id : ($model->camp_id ?? $request->route('camp')?->id);
        $summary = [];
        if ($model instanceof User) {
            $previous = $model->getOriginal('permission_overrides') ?? [];
            foreach (config('access.customizable') as $key => $label) {
                $mode = $model->permission_overrides[$key] ?? null;
                if (($previous[$key] ?? null) !== $mode) {
                    $summary[] = $label.match ($mode) {
                        'allow' => ' — permitido',
                        'deny' => ' — bloqueado',
                        default => ' — padrão do perfil',
                    };
                }
            }
        }
        if ($model instanceof Registration) {
            $summary[] = $model->coordinator ? 'Coordenador' : ucfirst($model->profile);
            $action = match ($request->route()?->getName()) {
                'shirts.update' => $model->shirt_delivered_at ? 'Camiseta entregue' : 'Entrega de camiseta desfeita',
                'quadrant.update' => 'Tribo alterada',
                'finance.fees.store', 'finance.teams.batch' => 'Valor da ficha fixado',
                'invite.submit' => 'Inscrição pelo link',
                default => $action,
            };
            if ($model->wasChanged('details')) {
                $before = $model->getOriginal('details') ?? [];
                $after = $model->details;
                foreach (['team' => 'Equipe', 'tribe' => 'Tribo', 'shirt' => 'Camiseta', 'address' => 'Endereço', 'phone' => 'Telefone', 'birth_date' => 'Nascimento', 'separate_from' => 'Vínculos'] as $key => $label) {
                    if (($before[$key] ?? null) !== ($after[$key] ?? null)) {
                        $summary[] = $label;
                    }
                }
                if ($action === 'Cadastro atualizado') {
                    $summary[] = 'Dados da ficha';
                }
            }
        }
        if ($model instanceof FinancialEntry) {
            $action = match (true) {
                (bool) $model->registration_id => 'Pagamento da ficha #'.$model->registration_id,
                (bool) $model->bill_id => 'Baixa da conta #'.$model->bill_id,
                $model->type === 'transfer' => 'Transferência registrada',
                $model->type === 'entrada' => 'Entrada registrada', default => 'Saída registrada',
            };
        }
        if ($model instanceof Bill && $model->cancelled_at) {
            $action = 'Conta cancelada';
        }
        if ($model instanceof FinancialEntry || $model instanceof Bill) {
            $summary[] = 'R$ '.number_format($model->amount_cents / 100, 2, ',', '.');
        }
        if ($model instanceof Receipt) {
            $action = 'Comprovante anexado ao lançamento #'.$model->financial_entry_id;
        }
        if ($model instanceof Camp) {
            $action = match ($request->route()?->getName()) {
                'camps.archive' => 'Edição arquivada','camps.restore' => 'Edição restaurada',
                'finance.fees.update' => 'Preços das fichas atualizados',
                'dashboard.counts' => 'Totais de participantes atualizados','dashboard.finance' => 'Saldo inicial atualizado',
                default => $action,
            };
        }
        foreach (['role' => 'Perfil', 'active' => 'Acesso', 'password' => 'Senha', 'email' => 'E-mail', 'name' => 'Nome', 'coordinator' => 'Coordenação', 'done' => 'Conclusão', 'checklist' => 'Checklist', 'assignees' => 'Responsáveis', 'due_on' => 'Prazo', 'priority' => 'Prioridade', 'started' => 'Andamento'] as $key => $label) {
            if ($model->wasChanged($key)) {
                $summary[] = match ($key) {
                    'role' => 'Perfil definido como '.config('access.roles.'.$model->role),
                    'active' => $model->active ? 'Acesso ativado' : 'Acesso desativado',
                    default => $label,
                };
            }
        }
        self::write($area, $action, $model->getKey(), $camp, implode(' · ', $summary));
    }
}
