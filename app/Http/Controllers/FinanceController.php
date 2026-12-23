<?php

namespace App\Http\Controllers;

use App\Http\Requests\FinancialEntryRequest;
use App\Models\Camp;
use App\Models\FinancialEntry;
use App\Support\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function index(Request $request): View
    {
        [$camps,$selected] = $this->selectCamp($request);
        if (! $selected) {
            return view('finance', ['camp' => null]);
        }
        $camp = Camp::findOrFail($selected->id);
        $summary = $camp->financialSummary();
        $methods = FinancialEntry::METHODS;
        $accounts = FinancialEntry::ACCOUNTS;
        $campaigns = $camp->campaigns()->withSum([
            'entries as collected' => fn ($q) => $q->whereNull('cancelled_at')->where('type', 'entrada'),
            'entries as spent' => fn ($q) => $q->whereNull('cancelled_at')->where('type', 'saida'),
        ], 'amount_cents')->latest('id')->get();
        $donations = $camp->entries()->whereNull('cancelled_at')->where('type', 'entrada')->where('category', 'Doações')->sum('amount_cents');
        $categories = $camp->entries()->distinct()->orderBy('category')->pluck('category');
        $budgetCategories = $camp->budgetItems()->distinct()->pluck('category');
        $filter = $request->validate(['tipo' => ['nullable', 'in:entrada,saida,transfer,cancelados'], 'categoria' => ['nullable', 'string', 'max:80'], 'busca' => ['nullable', 'string', 'max:100']]);
        $query = $camp->entries()->with(['author:id,name', 'canceller:id,name', 'campaign:id,name', 'receipts.uploader:id,name']);
        if ($request->input('comprovante') === 'sem') {
            $query->doesntHave('receipts');
        } elseif ($request->input('comprovante') === 'com') {
            $query->has('receipts');
        }
        if ($request->filled('lancamento')) {
            $query->whereKey($request->integer('lancamento'));
        }
        if ($request->filled('campanha')) {
            $query->where('campaign_id', $request->integer('campanha'));
        }
        if ($request->filled('conta')) {
            if ($request->input('conta') === 'pendente') {
                $query->whereNull('account');
            } else {
                $query->where(fn ($q) => $q->where('account', $request->string('conta')->toString())->orWhere('type', 'transfer'));
            }
        }
        $type = $filter['tipo'] ?? null;
        if ($type === 'cancelados') {
            $query->whereNotNull('cancelled_at');
        } elseif ($type) {
            $query->where('type', $type)->whereNull('cancelled_at');
        }
        if (isset($filter['categoria'])) {
            $query->where('category', $filter['categoria']);
        }
        if (isset($filter['busca'])) {
            $query->where(fn ($q) => $q->whereLike('description', '%'.$filter['busca'].'%')->orWhereLike('donor', '%'.$filter['busca'].'%'));
        }
        $entries = $query->orderByDesc('paid_on')->latest('id')->paginate(15)->withQueryString()->appends(['edicao' => $camp->id]);

        return view('finance', compact('camps', 'camp', 'summary', 'entries', 'categories', 'budgetCategories', 'methods', 'accounts', 'campaigns', 'donations'));
    }

    public function transfer(Request $request, Camp $camp): RedirectResponse
    {
        $data = $request->validateWithBag('transfer', [
            'source' => ['required', Rule::in(array_keys(FinancialEntry::ACCOUNTS))],
            'amount' => ['required', 'string', FinancialEntryRequest::AMOUNT_PATTERN, 'regex:/[1-9]/'],
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'description' => ['nullable', 'string', 'max:180'],
            'operation_id' => ['required', 'uuid'],
        ], ['required' => 'Preencha os campos obrigatórios.', 'amount.regex' => 'Informe um valor positivo, como 150,50.', 'source.in' => 'Escolha a origem.', 'paid_on.before_or_equal' => 'A data não pode estar no futuro.']);
        $amount = FinancialEntryRequest::cents($data['amount']);
        $result = DB::transaction(function () use ($request, $camp, $data, $amount) {
            $locked = Camp::query()->lockForUpdate()->findOrFail($camp->id);
            if (FinancialEntry::where('operation_id', $data['operation_id'])->exists()) {
                return 'Esta operação já foi registrada.';
            }
            if ($locked->financialSummary()['accounts'][$data['source']] < $amount) {
                return null;
            }
            $entry = $locked->entries()->make(['type' => 'transfer', 'category' => 'Transferência interna',
                'method' => 'Transferência', 'account' => $data['source'], 'paid_on' => $data['paid_on'],
                'description' => $data['description'] ?? 'Transferência entre caixa e banco']);
            $entry->operation_id = $data['operation_id'];
            $entry->user_id = $request->user()->id;
            $entry->amount_cents = $amount;
            $entry->save();

            return 'Transferência registrada.';
        });
        if (! $result) {
            return back()->withInput()->withErrors(['amount' => 'Saldo insuficiente na origem. Confira os valores a classificar.'], 'transfer');
        }

        return to_route('finance.index', ['edicao' => $camp->id])->with('status', $result);
    }

    public function campaign(Request $request, Camp $camp): RedirectResponse
    {
        $data = $request->validateWithBag('campaign', [
            'name' => ['required', 'string', 'max:100', Rule::unique('campaigns')->where('camp_id', $camp->id)],
            'goal' => ['nullable', 'string', FinancialEntryRequest::AMOUNT_PATTERN, 'regex:/[1-9]/'],
        ], ['name.required' => 'Informe o nome da campanha.', 'name.unique' => 'Já existe uma campanha com esse nome nesta edição.', 'goal.regex' => 'Informe uma meta positiva, como 2.500,00.']);
        $camp->campaigns()->create(['name' => $data['name'], 'goal_cents' => isset($data['goal']) ? FinancialEntryRequest::cents($data['goal']) : null]);

        return to_route('finance.index', ['edicao' => $camp->id])->with('status', 'Campanha criada.');
    }

    public function assignAccount(Request $request, Camp $camp, FinancialEntry $entry): RedirectResponse
    {
        $data = $request->validate(['account' => ['required', Rule::in(array_keys(FinancialEntry::ACCOUNTS))]]);
        $changed = DB::transaction(function () use ($camp, $entry, $data): bool {
            $changed = $camp->entries()->whereKey($entry->id)->whereNull('account')->whereNull('cancelled_at')->update($data);
            if ($changed) {
                ActivityLog::write('Financeiro', 'Conta definida', $entry->id, $camp->id, FinancialEntry::ACCOUNTS[$data['account']]);
            }

            return (bool) $changed;
        });

        return to_route('finance.index', ['edicao' => $camp->id])->with('status', $changed ? 'Conta definida.' : 'Este lançamento não está pendente.');
    }

    public function store(FinancialEntryRequest $request, Camp $camp): RedirectResponse
    {
        $entry = $camp->entries()->make($request->safe()->except('amount'));
        $entry->user_id = $request->user()->id;
        $entry->amount_cents = FinancialEntryRequest::cents($request->validated('amount'));
        $entry->save();

        return to_route('finance.index', ['edicao' => $camp->id])->with('status', 'Lançamento registrado.');
    }

    public function cancel(Request $request, Camp $camp, FinancialEntry $entry): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:180']], ['reason.required' => 'Informe o motivo do cancelamento.', 'reason.max' => 'Use no máximo 180 caracteres.']);
        $changed = DB::transaction(function () use ($camp, $entry, $data, $request): bool {
            $changed = $camp->entries()->whereKey($entry->id)->whereNull('cancelled_at')->update([
                'reason' => $data['reason'], 'cancelled_at' => now(), 'cancelled_by' => $request->user()->id,
            ]);
            if ($changed) {
                ActivityLog::write('Financeiro', 'Lançamento cancelado', $entry->id, $camp->id, 'R$ '.number_format($entry->amount_cents / 100, 2, ',', '.'));
            }

            return (bool) $changed;
        });

        return to_route('finance.index', ['edicao' => $camp->id])->with('status', $changed ? 'Lançamento cancelado.' : 'Este lançamento já estava cancelado.');
    }
}
