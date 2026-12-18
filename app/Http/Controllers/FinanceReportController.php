<?php

namespace App\Http\Controllers;

use App\Models\Camp;
use App\Services\FinanceReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceReportController extends Controller
{
    public function index(Request $request, FinanceReport $report): View|RedirectResponse
    {
        [$camps,$selected] = $this->selectCamp($request);
        if (! $selected) {
            return to_route('finance.index');
        }
        $camp = Camp::findOrFail($selected->id);

        return view('finance-report', compact('camps', 'camp') + $this->data($camp, $request, $report));
    }

    private function data(Camp $camp, Request $request, FinanceReport $report): array
    {
        $dates = $request->validate([
            'inicio' => ['nullable', 'date_format:Y-m-d'],
            'fim' => ['nullable', 'date_format:Y-m-d', ...($request->filled('inicio') ? ['after_or_equal:inicio'] : [])],
        ], ['date_format' => 'Confira as datas informadas.', 'after_or_equal' => 'A data final deve ser igual ou posterior à inicial.']);

        return $report->calculate($camp, $dates['inicio'] ?? null, $dates['fim'] ?? null);
    }

    public function export(Request $request, FinanceReport $report): StreamedResponse
    {
        $camp = Camp::findOrFail($request->integer('edicao'));
        $data = $this->data($camp, $request, $report);

        return response()->streamDownload(function () use ($data, $camp) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            $write = static fn (array $row) => fputcsv($file, $row, ';', '"', '', "\r\n");
            $text = static fn (?string $value) => preg_match('/^[\s\p{C}]*[=+\-@]/u', $value ?? '') ? "'".$value : $value;
            $money = static fn (int $value) => number_format($value / 100, 2, ',', '');
            $write(['Edição', $text($camp->name)]);
            $write(['Início', $data['from'] ?? 'Desde o início', 'Fim', $data['until'] ?? 'Até o último lançamento']);
            $write(['Saldo anterior', 'Entradas', 'Saídas', 'Saldo final']);
            $write([$money($data['opening']), $money($data['income']), $money($data['expense']), $money($data['balance'])]);
            $write([]);
            $write(['Categoria', 'Entradas', 'Saídas']);
            foreach ($data['categories'] as $category => $amounts) {
                $write([$text((string) $category), $money($amounts['entrada']), $money($amounts['saida'])]);
            }
            $write([]);
            $write(['ID', 'Data', 'Tipo', 'Categoria', 'Descrição', 'Conta', 'Forma', 'Campanha', 'Responsável', 'Situação', 'Valor original', 'Saldo após lançamento', 'Comprovantes', 'Motivo do cancelamento']);
            foreach ($data['lines'] as $line) {
                $entry = $line['entry'];
                $write([$entry->id, $entry->paid_on->format('d/m/Y'), $line['type'], $text($entry->category), $text($entry->description), $line['account'], $entry->method, $text($entry->campaign?->name), $text($entry->author->name), $entry->cancelled_at ? 'Cancelado' : 'Válido', $money($entry->amount_cents), $money($line['balance']), $entry->receipts->count(), $text($entry->reason)]);
            }
            fclose($file);
        }, "prestacao-edicao-{$camp->id}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
