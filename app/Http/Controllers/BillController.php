<?php

namespace App\Http\Controllers;

use App\Http\Requests\FinancialEntryRequest;
use App\Models\Bill;
use App\Models\Camp;
use App\Models\FinancialEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BillController extends Controller
{
    private const AMOUNT = ['required', 'string', FinancialEntryRequest::AMOUNT_PATTERN, 'regex:/[1-9]/'];

    public function index(Request $request): View|RedirectResponse
    {
        [$camps,$selected] = $this->selectCamp($request);
        if (! $selected) {
            return to_route('finance.index');
        }
        $camp = Camp::findOrFail($selected->id);
        $campaigns = $camp->campaigns()->orderBy('name')->get();
        $budgetCategories = $camp->budgetItems()->distinct()->pluck('category');
        $accounts = FinancialEntry::ACCOUNTS;
        $methods = FinancialEntry::METHODS;
        $all = $camp->bills()->with('campaign:id,name')->withSum([
            'entries as settled' => fn ($q) => $q->whereNull('cancelled_at'),
        ], 'amount_cents')->orderBy('due_on')->orderBy('id')->get();
        $payable = $all->where('type', 'saida')->sum(fn (Bill $bill) => $bill->remaining());
        $receivable = $all->where('type', 'entrada')->sum(fn (Bill $bill) => $bill->remaining());
        $forecast = $camp->financialSummary()['balance'] + $receivable - $payable;
        $late = $all->filter(fn (Bill $bill) => $bill->status() === 'Vencida')->count();
        $filter = $request->query('situacao', 'abertas');
        $bills = $all->filter(fn (Bill $bill) => match ($filter) {
            'todas' => true,
            'vencidas' => $bill->status() === 'Vencida',
            'quitadas' => $bill->status() === 'Quitada',
            'canceladas' => $bill->cancelled_at !== null,
            default => $bill->remaining() > 0,
        });
        if (in_array($request->query('tipo'), ['entrada', 'saida'], true)) {
            $bills = $bills->where('type', $request->query('tipo'));
        }

        return view('bills', compact('camp', 'camps', 'accounts', 'methods', 'campaigns', 'budgetCategories', 'bills', 'payable', 'receivable', 'forecast', 'late', 'filter'));
    }

    public function store(Request $request, Camp $camp): RedirectResponse
    {
        $data = $request->validateWithBag('bill', [
            'type' => ['required', 'in:entrada,saida'],
            'description' => ['required', 'string', 'max:180'],
            'party' => ['nullable', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:80'],
            'due_on' => ['required', 'date_format:Y-m-d'],
            'amount' => self::AMOUNT,
            'campaign_id' => ['bail', 'nullable', 'integer', Rule::exists('campaigns', 'id')->where('camp_id', $camp->id)],
        ], ['required' => 'Preencha os campos obrigatórios.', 'amount.regex' => 'Use um valor positivo, como 1.200,50.', 'campaign_id.exists' => 'Escolha uma campanha desta edição.', 'due_on.date_format' => 'Informe um vencimento válido.']);
        $amount = FinancialEntryRequest::cents($data['amount']);
        unset($data['amount']);
        $bill = $camp->bills()->make($data);
        $bill->user_id = $request->user()->id;
        $bill->amount_cents = $amount;
        $bill->save();

        return to_route('finance.bills', ['edicao' => $camp->id])->with('status', 'Conta cadastrada.');
    }

    public function settle(Request $request, Camp $camp, Bill $bill): RedirectResponse
    {
        $bag = 'settle'.$bill->id;
        $data = $request->validateWithBag($bag, [
            'amount' => self::AMOUNT,
            'account' => ['required', Rule::in(array_keys(FinancialEntry::ACCOUNTS))],
            'method' => ['required', Rule::in(FinancialEntry::METHODS)],
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'operation_id' => ['required', 'uuid'],
        ], ['required' => 'Preencha os campos obrigatórios.', 'amount.regex' => 'Informe um valor maior que zero.', 'paid_on.before_or_equal' => 'A data não pode estar no futuro.']);
        $amount = FinancialEntryRequest::cents($data['amount']);
        $error = DB::transaction(function () use ($request, $camp, $bill, $data, $amount) {
            $locked = $camp->bills()->lockForUpdate()->findOrFail($bill->id);
            if (FinancialEntry::where('operation_id', $data['operation_id'])->exists()) {
                return 'Esta baixa já foi registrada.';
            }
            $paid = $locked->entries()->whereNull('cancelled_at')->sum('amount_cents');
            if ($locked->cancelled_at || $amount > $locked->amount_cents - $paid) {
                return 'Conta cancelada ou valor acima do saldo em aberto.';
            }
            $entry = $camp->entries()->make([
                'description' => $locked->description, 'type' => $locked->type, 'category' => $locked->category,
                'campaign_id' => $locked->campaign_id, 'method' => $data['method'], 'account' => $data['account'], 'paid_on' => $data['paid_on'],
            ]);
            $entry->amount_cents = $amount;
            $entry->user_id = $request->user()->id;
            $entry->bill_id = $locked->id;
            $entry->operation_id = $data['operation_id'];
            $entry->save();

            return null;
        });
        if ($error) {
            return back()->withErrors(['amount' => $error], $bag)->with('status', $error);
        }

        return to_route('finance.bills', ['edicao' => $camp->id, 'situacao' => 'todas'])->with('status', 'Baixa registrada no financeiro.');
    }

    public function cancel(Request $request, Camp $camp, Bill $bill): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:180']], ['reason.required' => 'Informe o motivo do cancelamento.']);
        $message = DB::transaction(function () use ($request, $camp, $bill, $data) {
            $locked = $camp->bills()->lockForUpdate()->findOrFail($bill->id);
            if ($locked->cancelled_at || $locked->entries()->whereNull('cancelled_at')->exists()) {
                return 'A conta já foi cancelada ou possui baixas ativas.';
            }
            $locked->cancelled_at = now();
            $locked->cancelled_by = $request->user()->id;
            $locked->reason = $data['reason'];
            $locked->save();

            return 'Conta cancelada.';
        });

        return to_route('finance.bills', ['edicao' => $camp->id])->with('status', $message);
    }
}
