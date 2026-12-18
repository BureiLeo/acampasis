<?php

namespace App\Services;

use App\Models\Camp;
use App\Models\FinancialEntry;

class FinanceReport
{
    public function calculate(Camp $camp, ?string $from, ?string $until): array
    {
        $initial = (int) $camp->income_cents - (int) $camp->expense_cents;
        $opening = $from ? $camp->financialSummary($from)['balance'] : $initial;
        $entries = $camp->entries()->with(['author:id,name', 'campaign:id,name', 'receipts:id,financial_entry_id,filename', 'canceller:id,name'])
            ->when($from, fn ($query) => $query->where('paid_on', '>=', $from))
            ->when($until, fn ($query) => $query->whereDate('paid_on', '<=', $until))
            ->orderBy('paid_on')->orderBy('id')->get();
        $categories = [];
        $months = [];
        $monthlyPeak = 0;
        $ranking = ['entrada' => [], 'saida' => []];
        $income = 0;
        $expense = 0;
        $missing = 0;
        $transfers = 0;
        $cancelled = 0;
        $balance = $opening;
        $lines = [];
        foreach ($entries as $entry) {
            $account = FinancialEntry::ACCOUNTS[$entry->account] ?? 'A classificar';
            $type = match ($entry->type) {
                'entrada' => 'Entrada','saida' => 'Saída','transfer' => 'Transferência'
            };
            if ($entry->type === 'transfer') {
                $account .= ' → '.FinancialEntry::ACCOUNTS[FinancialEntry::destination($entry->account)];
            }
            if ($entry->cancelled_at) {
                $cancelled++;
            } else {
                if ($entry->receipts->isEmpty()) {
                    $missing++;
                }
                if ($entry->type === 'transfer') {
                    $transfers++;
                } else {
                    $categories[$entry->category] ??= ['entrada' => 0, 'saida' => 0];
                    $categories[$entry->category][$entry->type] += $entry->amount_cents;
                    $ranking[$entry->type][$entry->category] = $categories[$entry->category][$entry->type];
                    $month = $entry->paid_on->format('m/Y');
                    $months[$month] ??= ['entrada' => 0, 'saida' => 0];
                    $months[$month][$entry->type] += $entry->amount_cents;
                    $monthlyPeak = max($monthlyPeak, $months[$month][$entry->type]);
                    if ($entry->type === 'entrada') {
                        $income += $entry->amount_cents;
                    } else {
                        $expense += $entry->amount_cents;
                    }
                    $balance = $opening + $income - $expense;
                }
            }
            $lines[] = compact('entry', 'account', 'type', 'balance');
        }
        ksort($categories, SORT_NATURAL | SORT_FLAG_CASE);
        arsort($ranking['entrada'], SORT_NUMERIC);
        arsort($ranking['saida'], SORT_NUMERIC);

        return compact('from', 'until', 'opening', 'income', 'expense', 'balance', 'lines', 'categories', 'missing', 'transfers', 'cancelled', 'initial', 'months', 'monthlyPeak', 'ranking');
    }
}
