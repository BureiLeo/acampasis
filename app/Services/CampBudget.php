<?php

namespace App\Services;

use App\Models\Camp;
use Illuminate\Support\Str;

class CampBudget
{
    public function calculate(Camp $camp): array
    {
        $items = $camp->budgetItems()->orderBy('category')->orderBy('description')->get();
        $rows = [];
        foreach ($items as $item) {
            $this->add($rows, $item->category, 'planned', $item->total());
        }

        $payments = $camp->entries()->whereNull('cancelled_at')->whereIn('type', ['entrada', 'saida'])
            ->selectRaw('category, type, SUM(amount_cents) as total')->groupBy('category', 'type')->get();
        $received = (int) $camp->income_cents;
        foreach ($payments as $payment) {
            if ($payment->type === 'entrada') {
                $received += (int) $payment->total;
            } else {
                $this->add($rows, $payment->category, 'paid', (int) $payment->total);
            }
        }

        $receivable = 0;
        $bills = $camp->bills()->whereNull('cancelled_at')->select(['id', 'amount_cents', 'category', 'type'])
            ->withSum(['entries as settled' => fn ($query) => $query->whereNull('cancelled_at')], 'amount_cents')->get();
        foreach ($bills as $bill) {
            if ($bill->type === 'entrada') {
                $receivable += $bill->remaining();
            } elseif ($bill->remaining() > 0) {
                $this->add($rows, $bill->category, 'due', $bill->remaining());
            }
        }
        $initial = (int) $camp->expense_cents;
        $planned = 0;
        $paid = $initial;
        $due = 0;
        $forecast = $initial;
        foreach ($rows as $key => $row) {
            $committed = $row['paid'] + $row['due'];
            $rows[$key]['committed'] = $committed;
            $rows[$key]['difference'] = $row['planned'] - $committed;
            $planned += $row['planned'];
            $paid += $row['paid'];
            $due += $row['due'];
            // A bill or payment consumes its category's budget before increasing the forecast.
            $forecast += max($row['planned'], $committed);
        }
        $rows = collect($rows)->sortBy('difference')->values();
        $balance = $received + $receivable - $forecast;

        return compact('items', 'rows', 'planned', 'paid', 'due', 'initial', 'forecast', 'received', 'receivable', 'balance');
    }

    private function add(array &$rows, string $category, string $field, int $amount): void
    {
        $key = Str::lower(Str::ascii(Str::squish($category)));
        $rows[$key] ??= ['category' => $category, 'planned' => 0, 'paid' => 0, 'due' => 0];
        $rows[$key][$field] += $amount;
    }
}
