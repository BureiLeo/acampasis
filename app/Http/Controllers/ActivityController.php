<?php

namespace App\Http\Controllers;

use App\Models\Camp;
use App\Models\User;
use App\Support\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $areas = ['Acessos', ...array_values(ActivityLog::AREAS)];
        $users = User::orderBy('name')->get(['id', 'name']);
        $camps = Camp::withTrashed()->orderByDesc('starts_on')->get(['id', 'name']);
        $data = $request->validate(['inicio' => 'nullable|date_format:Y-m-d', 'fim' => 'nullable|date_format:Y-m-d', 'usuario' => 'nullable|integer|min:0', 'edicao' => 'nullable|integer|min:1', 'registro' => 'nullable|integer|min:1', 'area' => 'nullable|string|max:40']);
        $query = DB::table('activity_logs');
        foreach (['edicao' => 'camp_id', 'registro' => 'record_id', 'area' => 'area'] as $key => $column) {
            if (isset($data[$key])) {
                $query->where($column, $data[$key]);
            }
        }
        if (isset($data['usuario'])) {
            $query->where('actor_id', (int) $data['usuario'] ?: null);
        }
        if (isset($data['inicio'])) {
            $query->where('created_at', '>=', $data['inicio'].' 00:00:00');
        }
        if (isset($data['fim'])) {
            $query->where('created_at', '<=', $data['fim'].' 23:59:59');
        }
        $logs = $query->latest('id')->paginate(30)->withQueryString();

        return view('activity', compact('logs', 'camps', 'users', 'areas'));
    }
}
