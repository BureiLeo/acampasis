<?php

namespace App\Http\Controllers;

use App\Models\Camp;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ShirtController extends Controller
{
    public function index(Request $request): View
    {
        [$camps,$camp] = $this->selectCamp($request);
        $sizes = [...Registration::SIZES, 'Sem tamanho'];
        $groups = ['Campistas' => ['Sem tribo', ...array_keys(Registration::TRIBES)], 'Servos' => ['Sem equipe', ...Registration::TEAMS]];
        $filters = collect(['nome', 'tipo', 'grupo', 'tamanho', 'situacao'])->mapWithKeys(fn (string $key): array => [$key => trim($request->string($key)->toString())]);
        $rows = $camp?->registrations()->orderBy('name')->orderBy('id')->get()->map(function (Registration $registration) use ($sizes): array {
            $details = $registration->details;
            $size = $details['shirt'] ?? '';
            $worker = $registration->profile === 'servo';

            return [
                'id' => $registration->id, 'name' => $registration->name, 'type' => $registration->profile,
                'group' => $worker ? (($details['team'] ?? '') ?: 'Sem equipe') : ($registration->tribeColor() ?? 'Sem tribo'),
                'size' => in_array($size, $sizes, true) ? $size : 'Sem tamanho',
                'note' => $details['shirt_notes'] ?? '', 'date' => $registration->shirt_delivered_at,
            ];
        }) ?? collect();
        $total = $rows->count();
        $rows = $rows->filter(fn (array $row): bool => (! strlen($filters['nome']) || Str::contains(Str::ascii($row['name']), Str::ascii($filters['nome']), true))
            && (! $filters['tipo'] || $row['type'] === $filters['tipo'])
            && (! $filters['grupo'] || $row['group'] === $filters['grupo'])
            && (! $filters['tamanho'] || $row['size'] === $filters['tamanho'])
            && (! $filters['situacao'] || ($row['date'] ? 'entregue' : 'pendente') === $filters['situacao'])
        );
        $delivered = $rows->whereNotNull('date')->count();
        $bySize = $rows->groupBy('size');

        return view('shirts', compact('camps', 'camp', 'sizes', 'groups', 'rows', 'total', 'filters', 'delivered', 'bySize'));
    }

    public function update(Request $request, Camp $camp, Registration $registration): RedirectResponse
    {
        $request->validate(['delivered' => ['required', 'boolean']]);
        $deliver = $request->boolean('delivered');
        DB::transaction(function () use ($camp, $registration, $deliver): void {
            $row = $camp->registrations()->lockForUpdate()->findOrFail($registration->id);
            if ((bool) $row->shirt_delivered_at !== $deliver) {
                $row->shirt_delivered_at = $deliver ? now() : null;
                $row->save();
            }
        });

        return back()->with('status', $registration->name.($deliver ? ' · Camiseta entregue.' : ' · Entrega desfeita.'));
    }
}
