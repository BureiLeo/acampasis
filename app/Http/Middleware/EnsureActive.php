<?php

namespace App\Http\Middleware;

use App\Support\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()->active || ! isset(config('access.roles')[$request->user()->role])) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('login')->withErrors(['email' => 'Acesso desativado. Procure a administração.']);
        }

        $request->attributes->set('audit_active', true);
        try {
            $response = $next($request);
        } finally {
            $request->attributes->remove('audit_active');
        }
        if ($response->isSuccessful() && $request->isMethod('GET')) {
            $camp = $request->route('camp')?->id ?? $request->session()->get('dashboard.camp');
            match ($request->route()?->getName()) {
                'registrations.edit' => ActivityLog::write('Inscrições', 'Ficha consultada', $request->route('registration')->id, $camp),
                'registrations.index' => $request->boolean('imprimir') ? ActivityLog::write('Inscrições', 'Lista para impressão aberta', null, $camp) : null,
                'finance.report.csv' => ActivityLog::write('Financeiro', 'Relatório exportado', null, $camp),
                'finance.receipts.download' => ActivityLog::write('Comprovantes', 'Download solicitado', $request->route('receipt')->id, $camp),
                'tasks.download' => ActivityLog::write('Tarefas', 'Download de anexo solicitado', $request->route('task')->id, $camp),
                'quadrant.index' => ActivityLog::write('Inscrições', 'Quadrante consultado', null, $camp),
                default => null,
            };
        }
        if ($response->getStatusCode() === 403) {
            ActivityLog::write('Acessos', 'Acesso negado', null, null, $request->route()?->getName());
        }
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
