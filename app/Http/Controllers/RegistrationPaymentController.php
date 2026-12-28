<?php

namespace App\Http\Controllers;

use App\Http\Requests\FinancialEntryRequest;
use App\Models\Camp;
use App\Models\FinancialEntry;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegistrationPaymentController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        [$camps,$camp] = $this->selectCamp($request);
        if (! $camp) {
            return to_route('finance.index');
        }
        $camp->refresh();
        $fees = $camp->registrations()->select('id', 'name', 'profile', 'fee_cents', 'details')->withSum('payments as paid', 'amount_cents')->orderBy('name')->orderBy('id')->get();
        $tribe = $request->query('tipo') === 'servo' ? '' : $request->string('tribo')->toString();
        $scope = $fees->filter(fn (Registration $row): bool => $row->matchesTribe($tribe));
        $expected = $scope->sum(fn (Registration $row): int => $row->fee($camp) ?? 0);
        $received = $scope->sum('paid');
        $unlinked = $camp->entries()->whereNull('registration_id')->whereNull('cancelled_at')->where('type', 'entrada')->where('category', 'Inscrições')->sum('amount_cents');
        $selected = null;
        if ($request->filled('ficha')) {
            $selected = $fees->find($request->integer('ficha'));
            abort_unless($selected, 404);
            $selected->load('payments');
        }
        $search = $request->string('busca')->trim()->lower()->toString();
        $filtered = $scope->filter(fn (Registration $row): bool => (! $request->filled('tipo') || $request->query('tipo') === $row->profile)
            && (! $request->filled('situacao') || $row->paymentStatus($camp) === $request->query('situacao'))
            && ($search === '' || str_contains(mb_strtolower($row->name), $search) || (string) $row->id === $search));
        $page = max(1, $request->integer('page', 1));
        $rows = (new LengthAwarePaginator($filtered->forPage($page, 20), $filtered->count(), 20, $page, ['path' => $request->url()]))->appends($request->except(['page', 'ficha']));

        return view('registration-payments', compact('camp', 'camps', 'selected', 'expected', 'received', 'unlinked', 'rows', 'tribe'));
    }

    public function update(Request $request, Camp $camp): RedirectResponse
    {
        $rule = ['required', 'string', FinancialEntryRequest::AMOUNT_PATTERN];
        $data = $request->validate(['camper_fee' => $rule, 'worker_fee' => $rule], ['required' => 'Informe os dois valores. Use 0 para isenção.', 'regex' => 'Use valores como 250,00.']);
        $camp->camper_fee = FinancialEntryRequest::cents($data['camper_fee']);
        $camp->worker_fee = FinancialEntryRequest::cents($data['worker_fee']);
        $camp->save();

        return to_route('finance.fees', ['edicao' => $camp->id])->with('status', 'Valores salvos para esta edição.');
    }

    public function store(Request $request, Camp $camp, Registration $registration): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'string', FinancialEntryRequest::AMOUNT_PATTERN, 'regex:/[1-9]/'],
            'method' => ['required', Rule::in(FinancialEntry::METHODS)],
            'account' => ['required', Rule::in(array_keys(FinancialEntry::ACCOUNTS))],
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'operation_id' => ['required', 'uuid'],
            'fee' => ['required', 'integer'],
        ], ['required' => 'Preencha todos os campos.', 'amount.regex' => 'Use um valor positivo, como 50,00.', 'paid_on.before_or_equal' => 'A data não pode estar no futuro.']);
        DB::transaction(function () use ($request, $camp, $registration, $data): void {
            $edition = Camp::lockForUpdate()->findOrFail($camp->id);
            $row = $edition->registrations()->lockForUpdate()->findOrFail($registration->id);
            $fee = $row->fee($edition);
            $amount = FinancialEntryRequest::cents($data['amount']);
            if (FinancialEntry::where('operation_id', $data['operation_id'])->exists()) {
                throw ValidationException::withMessages(['amount' => 'Este recebimento já foi registrado.']);
            }
            if (! $fee || $fee !== (int) $data['fee'] || $amount > $fee - $row->payments()->sum('amount_cents')) {
                throw ValidationException::withMessages(['amount' => 'Confira o valor atualizado e o saldo disponível da ficha.']);
            }
            $this->recordPayment($edition, $row, $fee, $amount, $request->user()->id, $data);
        });

        return to_route('finance.fees', ['edicao' => $camp->id, 'ficha' => $registration->id])->with('status', 'Pagamento registrado na ficha e no financeiro.');
    }

    public function teams(Request $request): View|RedirectResponse
    {
        [$camps,$camp] = $this->selectCamp($request);
        if (! $camp) {
            return to_route('finance.index');
        }
        $camp->refresh();
        $team = $request->string('equipe')->toString();
        $search = Str::lower(Str::ascii($request->string('busca')->trim()->toString()));
        $status = $request->string('situacao')->toString();
        $workers = $camp->registrations()->where('profile', 'servo')->withSum('payments as paid', 'amount_cents')->orderBy('name')->orderBy('id')->get();
        $groups = $workers->groupBy(fn (Registration $row): string => $this->teamName($row))->sortKeys();
        $teams = $groups->keys()->merge(Registration::TEAMS)->unique()->sort()->values();
        $groups = $groups->filter(fn ($members, string $name): bool => $team === '' || $team === $name)
            ->map(fn ($members) => $members->filter(function (Registration $row) use ($search, $status, $camp): bool {
                $state = $row->paymentStatus($camp);

                return ($search === '' || str_contains(Str::lower(Str::ascii($row->name)), $search) || (string) $row->id === ltrim($search, '#'))
                    && ($status === '' || $state === $status || ($status === 'pendente' && in_array($state, ['Sem pagamento vinculado', 'Parcial'], true)));
            }))->filter(fn ($members): bool => $members->isNotEmpty());
        $unlinked = $camp->entries()->whereNull('registration_id')->whereNull('cancelled_at')->where('type', 'entrada')->where('category', 'Inscrições')->sum('amount_cents');

        return view('team-payments', compact('camp', 'camps', 'groups', 'teams', 'team', 'status', 'unlinked'));
    }

    private function teamName(Registration $row): string
    {
        return trim($row->details['team'] ?? '') ?: 'Sem equipe';
    }

    public function batch(Request $request, Camp $camp): RedirectResponse
    {
        $data = $request->validate([
            'team' => 'required|string|max:180',
            'balances' => 'required|array|min:1|max:200',
            'balances.*' => 'required|integer|min:1',
            'method' => ['required', Rule::in(FinancialEntry::METHODS)],
            'account' => ['required', Rule::in(array_keys(FinancialEntry::ACCOUNTS))],
            'paid_on' => 'required|date_format:Y-m-d|before_or_equal:today',
            'operation_id' => 'required|uuid',
        ], ['balances.required' => 'Selecione ao menos uma ficha.', 'required' => 'Preencha os dados do recebimento.', 'paid_on.before_or_equal' => 'A data não pode estar no futuro.']);

        DB::transaction(function () use ($request, $camp, $data): void {
            $edition = Camp::lockForUpdate()->findOrFail($camp->id);
            $ids = array_keys($data['balances']);
            if (collect($ids)->contains(fn ($id): bool => ! is_int($id) || $id < 1) || FinancialEntry::where('operation_id', $data['operation_id'])->exists()) {
                throw ValidationException::withMessages(['balances' => 'Seleção inválida ou recebimento já registrado. Atualize a lista.']);
            }
            $rows = $edition->registrations()->where('profile', 'servo')->whereKey($ids)->orderBy('id')->lockForUpdate()->get();
            if ($rows->count() !== count($ids)) {
                throw ValidationException::withMessages(['balances' => 'Confira as fichas da edição selecionada.']);
            }
            foreach ($rows as $index => $row) {
                $fee = $row->fee($edition);
                $balance = $fee - $row->payments()->lockForUpdate()->get(['amount_cents'])->sum('amount_cents');
                if (! $fee || $this->teamName($row) !== $data['team'] || $balance !== (int) $data['balances'][$row->id]) {
                    throw ValidationException::withMessages(['balances' => 'A equipe ou o saldo mudou. Nenhuma baixa foi feita. Confira a lista.']);
                }
                if ($index > 0) {
                    $data['operation_id'] = (string) Str::uuid();
                }
                $this->recordPayment($edition, $row, $fee, $balance, $request->user()->id, $data);
            }
        });

        return to_route('finance.teams', ['edicao' => $camp->id] + $request->only(['equipe', 'situacao', 'busca']))->with('status', $data['team'].' · '.count($data['balances']).(count($data['balances']) === 1 ? ' ficha quitada.' : ' fichas quitadas.').' Total recebido de R$ '.number_format(array_sum($data['balances']) / 100, 2, ',', '.').'.');
    }

    /** @param array{method:string,account:string,paid_on:string,operation_id:string} $data */
    private function recordPayment(Camp $edition, Registration $row, int $fee, int $amount, int $userId, array $data): void
    {
        if ($row->fee_cents === null) {
            $row->fee_cents = $fee;
            $row->save();
        }
        $entry = $edition->entries()->make(['type' => 'entrada', 'category' => 'Inscrições', 'description' => mb_substr("Ficha #{$row->id} · {$row->name}", 0, 180), 'method' => $data['method'], 'account' => $data['account'], 'paid_on' => $data['paid_on']]);
        $entry->user_id = $userId;
        $entry->operation_id = $data['operation_id'];
        $entry->registration_id = $row->id;
        $entry->amount_cents = $amount;
        $entry->save();
    }
}
