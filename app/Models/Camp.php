<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Camp extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'location', 'starts_on', 'ends_on'];

    public function hasHistory(): bool
    {
        return $this->campers !== null || $this->volunteers !== null
            || $this->income_cents !== null || $this->expense_cents !== null
            || ($this->registrations_exists ?? $this->registrations()->exists())
            || ($this->entries_exists ?? $this->entries()->exists())
            || ($this->bills_exists ?? $this->bills()->exists())
            || ($this->budget_items_exists ?? $this->budgetItems()->exists())
            || ($this->campaigns_exists ?? $this->campaigns()->exists())
            || ($this->tasks_exists ?? $this->tasks()->exists());
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /** @return array{campista:int,servo:int} */
    public function registrationCounts(): array
    {
        return $this->registrations()->selectRaw('profile, count(*) as total')->groupBy('profile')->pluck('total', 'profile')->all() + ['campista' => 0, 'servo' => 0];
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(CampTask::class);
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }

    public function budgetItems(): HasMany
    {
        return $this->hasMany(BudgetItem::class);
    }

    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(FinancialEntry::class);
    }

    public function financialSummary(?string $before = null): array
    {
        $totals = $this->entries()->whereNull('cancelled_at')
            ->when($before, fn ($query) => $query->where('paid_on', '<', $before))
            ->selectRaw('type, account, SUM(amount_cents) as total')->groupBy('type', 'account')->get();
        $income = (int) $this->income_cents;
        $expense = (int) $this->expense_cents;
        $opening = $income - $expense;
        $balances = ['caixa' => (int) $this->opening_cash_cents,
            'banco' => $this->opening_cash_cents === null ? 0 : $opening - $this->opening_cash_cents,
            'pendente' => $this->opening_cash_cents === null ? $opening : 0];
        foreach ($totals as $row) {
            $amount = (int) $row->total;
            if ($row->type === 'transfer') {
                $balances[$row->account] -= $amount;
                $balances[FinancialEntry::destination($row->account)] += $amount;

                continue;
            }
            if ($row->type === 'entrada') {
                $income += $amount;
            } else {
                $expense += $amount;
            }
            $balances[$row->account ?? 'pendente'] += $row->type === 'entrada' ? $amount : -$amount;
        }

        return ['accounts' => $balances, 'income' => $income, 'expense' => $expense, 'balance' => $income - $expense,
            'hasData' => $totals->isNotEmpty() || $this->income_cents !== null || $this->expense_cents !== null];
    }

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'capacity' => 'integer'];
    }
}
