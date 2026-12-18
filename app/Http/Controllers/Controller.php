<?php

namespace App\Http\Controllers;

use App\Models\Camp;
use Illuminate\Http\Request;

abstract class Controller
{
    protected function selectCamp(Request $request): array
    {
        $today = today();
        $camps = Camp::query()->orderBy('starts_on')->orderBy('id')->get(['id', 'name', 'starts_on', 'ends_on']);
        $choice = $request->query('edicao');
        if ($choice !== null) {
            $selected = $camps->first(fn (Camp $camp): bool => (string) $camp->id === $choice);
            abort_unless($selected, 404);
            $request->session()->put('dashboard.camp', $selected->id);
        } else {
            $selected = $camps->find($request->session()->get('dashboard.camp'))
                ?? $camps->first(fn (Camp $camp): bool => $camp->ends_on >= $today)
                ?? $camps->sortByDesc('ends_on')->first();
        }

        return [$camps, $selected];
    }
}
