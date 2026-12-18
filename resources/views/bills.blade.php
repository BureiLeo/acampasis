<x-admin>
    <a class="dash-link" href="{{ route('finance.index',['edicao'=>$camp->id]) }}">← Voltar ao financeiro</a>
    <div class="my-5 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-3xl font-semibold tracking-tight">Contas a pagar e receber</h1>
        <form class="min-w-0 max-w-full">
            <select class="finance-select max-w-96! truncate" name="edicao" aria-label="Edição" onchange="this.form.requestSubmit()">
                @foreach($camps as $option)
                    <option value="{{ $option->id }}" @selected($option->is($camp))>{{ $option->name }} · {{ $option->starts_on->format('d/m/Y') }}</option>
                @endforeach
            </select>
            <noscript><button class="primary">Ver</button></noscript>
        </form>
    </div>
    @if(session('status'))<p class="mb-4 rounded-xl bg-emerald-100 p-4" role="status">{{ session('status') }}</p>@endif
    @foreach($errors->all() as $error)<p class="mb-3 text-red-800" role="alert">{{ $error }}</p>@endforeach
    <dl class="grid gap-3 sm:grid-cols-3">
        @foreach(['A pagar'=>$payable,'A receber'=>$receivable,'Saldo projetado'=>$forecast] as $label=>$value)
            <div class="min-w-0 rounded-2xl border border-black/10 p-5 {{ $loop->last ? 'bg-forest text-white' : 'bg-white' }}">
                <dt class="mb-2 text-sm">{{ $label }}</dt>
                <dd class="text-xl font-semibold wrap-anywhere xl:text-2xl">R$ {{ number_format($value/100,2,',','.') }}</dd>
            </div>
        @endforeach
    </dl>
    <p class="my-4 text-sm text-muted">Projeção da edição inteira considerando o saldo atual, mais o que falta receber, menos o que falta pagar.</p>
    <section class="dash-panel">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2>Vencimentos</h2>
            @if($late)
                <a class="mr-auto rounded-full bg-red-50 px-3 py-1 text-sm font-semibold text-red-800" href="{{ route('finance.bills',['edicao'=>$camp->id,'situacao'=>'vencidas']) }}">{{ $late }} {{ $late===1?'vencida':'vencidas' }}</a>
            @endif
            <button class="primary" data-open="bill"><x-icon name="plus"/> Nova conta</button>
        </div>
        <form class="my-5 flex flex-wrap items-end gap-3 text-sm">
            <input type="hidden" name="edicao" value="{{ $camp->id }}">
            <label>Tipo<select name="tipo" class="finance-select">
                <option value="">Todos</option>
                <option value="saida" @selected(request('tipo')==='saida')>A pagar</option>
                <option value="entrada" @selected(request('tipo')==='entrada')>A receber</option>
            </select></label>
            <label>Situação<select name="situacao" class="finance-select">
                @foreach(['abertas'=>'Em aberto','vencidas'=>'Vencidas','quitadas'=>'Quitadas','canceladas'=>'Canceladas','todas'=>'Todas'] as $key=>$label)
                    <option value="{{ $key }}" @selected($key===$filter)>{{ $label }}</option>
                @endforeach
            </select></label>
            <button class="rounded-lg bg-forest px-4 py-2.5 text-white">Filtrar</button>
        </form>
        @forelse($bills as $bill)
            @php($out = $bill->type==='saida')
            @php($bag = 'settle'.$bill->id)
            <article class="flex flex-wrap items-center justify-between gap-4 border-t border-black/10 py-5 text-sm">
                <div class="min-w-0 flex-1 basis-52 wrap-anywhere">
                    <p class="text-muted">#{{ $bill->id }} · {{ $out?'A pagar':'A receber' }} · Vencimento {{ $bill->due_on->format('d/m/Y') }}</p>
                    <h3 class="my-1 text-base font-semibold">{{ $bill->description }}</h3>
                    <p>{{ $bill->category }} @if($bill->party) · {{ $bill->party }} @endif @if($bill->campaign) · {{ $bill->campaign->name }} @endif</p>
                    <p class="mt-2 font-semibold {{ $bill->status()==='Vencida'?'text-red-800':'text-muted' }}">{{ $bill->status() }} @if($bill->reason) · {{ $bill->reason }} @endif</p>
                </div>
                <div>
                    <p class="font-semibold">Total R$ {{ number_format($bill->amount_cents/100,2,',','.') }}</p>
                    @unless($bill->cancelled_at)
                        <p>{{ $out?'Pago':'Recebido' }} R$ {{ number_format($bill->settled/100,2,',','.') }}</p>
                        <p>Em aberto R$ {{ number_format($bill->remaining()/100,2,',','.') }}</p>
                    @endunless
                </div>
                @if($bill->remaining()>0)
                    <div class="grid gap-2">
                        <button class="dash-link" data-open="{{ $bag }}">{{ $out?'Registrar pagamento':'Registrar recebimento' }}</button>
                        @if(!$bill->settled)
                            <button class="text-xs text-red-800 underline" data-open="void{{ $bill->id }}">Cancelar conta</button>
                        @endif
                    </div>
                    <dialog id="{{ $bag }}" aria-label="Registrar baixa" @if($errors->getBag($bag)->any()) data-invalid @endif>
                        <form method="post" action="{{ route('finance.bills.settle',[$camp,$bill]) }}" class="grid gap-4">
                            @csrf
                            <input type="hidden" name="operation_id" value="{{ Str::uuid() }}">
                            <div class="flex justify-between"><h2>{{ $out?'Pagamento':'Recebimento' }}</h2><button type="button" data-close aria-label="Fechar"><x-icon name="close"/></button></div>
                            <p class="wrap-anywhere">{{ $bill->description }} · Em aberto R$ {{ number_format($bill->remaining()/100,2,',','.') }}</p>
                            <p class="text-muted">Registre apenas o valor já {{ $out?'pago':'recebido' }}. A baixa cria um lançamento automaticamente.</p>
                            @foreach($errors->getBag($bag)->all() as $message)<p role="alert" class="text-red-800">{{ $message }}</p>@endforeach
                            <label>Valor integral ou parcial (R$)<input name="amount" inputmode="decimal" value="{{ number_format($bill->remaining()/100,2,',','.') }}" required></label>
                            <label>Data<input name="paid_on" type="date" max="{{ today()->toDateString() }}" value="{{ today()->toDateString() }}" required></label>
                            <label>Conta<select class="finance-select" name="account" required>
                                <option value="">Selecione</option>
                                @foreach($accounts as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                            </select></label>
                            <label>Forma de pagamento<select class="finance-select" name="method" required>
                                <option value="">Selecione</option>
                                @foreach($methods as $method)<option>{{ $method }}</option>@endforeach
                            </select></label>
                            <button class="primary justify-center">Confirmar baixa</button>
                        </form>
                    </dialog>
                    @if(!$bill->settled)
                        <dialog id="void{{ $bill->id }}" aria-label="Cancelar conta">
                            <form method="post" action="{{ route('finance.bills.cancel',[$camp,$bill]) }}" class="grid gap-4">
                                @csrf
                                @method('PATCH')
                                <h2>Cancelar conta?</h2>
                                <p>{{ $bill->description }} · R$ {{ number_format($bill->amount_cents/100,2,',','.') }}</p>
                                <label>Motivo<input name="reason" required maxlength="180"></label>
                                <div class="flex justify-between"><button type="button" data-close>Voltar</button><button class="rounded-xl bg-red-800 p-3 text-white">Confirmar cancelamento</button></div>
                            </form>
                        </dialog>
                    @endif
                @endif
            </article>
        @empty
            <p class="rounded-xl border border-dashed border-black/15 px-4 py-10 text-center text-muted">Nenhuma conta nesta seleção.</p>
        @endforelse
    </section>
    <dialog id="bill" aria-label="Nova conta" @if($errors->bill->any()) data-invalid @endif>
        <form method="post" action="{{ route('finance.bills.store',$camp) }}" class="grid gap-4">
            @csrf
            <div class="flex justify-between"><h2>Nova conta</h2><button type="button" data-close aria-label="Fechar"><x-icon name="close"/></button></div>
            <p class="text-sm text-muted">{{ $camp->name }} · O saldo só muda quando você registrar uma baixa.</p>
            @foreach($errors->bill->all() as $message)<p role="alert" class="text-red-800">{{ $message }}</p>@endforeach
            <label>Tipo<select name="type" class="finance-select" required>
                <option value="">Selecione</option>
                <option value="saida" @selected(old('type')==='saida')>A pagar</option>
                <option value="entrada" @selected(old('type')==='entrada')>A receber</option>
            </select></label>
            <label>Descrição<input name="description" maxlength="180" value="{{ old('description') }}" required></label>
            <div class="grid gap-3 sm:grid-cols-2">
                <label>Valor (R$)<input name="amount" inputmode="decimal" value="{{ old('amount') }}" placeholder="0,00" required></label>
                <label>Vencimento<input name="due_on" type="date" value="{{ old('due_on') }}" required></label>
            </div>
            <label>Fornecedor ou pagador (opcional)<input name="party" maxlength="120" value="{{ old('party') }}"></label>
            <label>Categoria<input list="budget-categories" name="category" maxlength="80" value="{{ old('category') }}" placeholder="Ex. Alimentação" required></label>
            <datalist id="budget-categories">
                @foreach($budgetCategories as $category)<option value="{{ $category }}"></option>@endforeach
            </datalist>
            @if($campaigns->isNotEmpty())
                <label>Campanha (opcional)<select name="campaign_id" class="finance-select">
                    <option value="">Sem campanha</option>
                    @foreach($campaigns as $item)<option value="{{ $item->id }}" @selected(old('campaign_id')==$item->id)>{{ $item->name }}</option>@endforeach
                </select></label>
            @endif
            <button class="primary justify-center">Salvar conta</button>
        </form>
    </dialog>
</x-admin>
