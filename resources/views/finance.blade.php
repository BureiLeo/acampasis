<x-admin>
    @if(!$camp)
        <section class="banner">
            <h1 class="text-3xl font-semibold">Financeiro</h1>
            <p class="mt-3">Nenhuma edição disponível.</p>
            <a class="primary mt-4" href="{{ route('camps.index') }}">Ver acampamentos</a>
        </section>
    @else
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <h1 class="text-3xl font-semibold tracking-tight">Financeiro</h1>
            @if(auth()->user()->can('manage-finance'))
                <a class="dash-link print:hidden" href="{{ route('finance.fees',['edicao'=>$camp->id]) }}">Pagamentos das fichas</a>
                <a class="dash-link print:hidden" href="{{ route('finance.teams',['edicao'=>$camp->id]) }}">Pagamentos por equipe</a>
            @endif
            <a class="dash-link inline-flex items-center gap-2" href="{{ route('finance.report',['edicao'=>$camp->id]) }}#graficos">
                <svg class="size-5" viewBox="0 0 20 20" aria-hidden="true" fill="currentColor"><path d="M2 10h4v8H2zM8 2h4v16H8zM14 6h4v12h-4z"/></svg>
                Gráficos
            </a>
            <a class="dash-link mr-auto" href="{{ route('finance.report',['edicao'=>$camp->id]) }}">Prestação de contas →</a>
            <form class="flex min-w-0 max-w-full gap-2" action="{{ route('finance.index') }}">
                <select class="min-w-0 max-w-96 truncate rounded-xl border border-black/10 bg-white p-3 text-sm" name="edicao" aria-label="Edição" onchange="this.form.requestSubmit()">
                    @foreach($camps as $option)
                        <option value="{{ $option->id }}" @selected($option->is($camp))>{{ $option->name }} · {{ $option->starts_on->format('d/m/Y') }}</option>
                    @endforeach
                </select>
                <noscript><button class="primary">Ver</button></noscript>
            </form>
        </div>
        @if(session('status'))<p class="mb-4 rounded-xl bg-emerald-100 p-4" role="status">{{ session('status') }}</p>@endif
        @foreach($errors->all() as $error)<p class="mb-4 text-red-800" role="alert">{{ $error }}</p>@endforeach
        <dl class="grid gap-3 sm:grid-cols-3">
            @foreach(['balance'=>'Saldo da edição','income'=>'Entradas','expense'=>'Saídas'] as $key=>$label)
                <div class="min-w-0 rounded-2xl border border-black/10 p-5 {{ $key==='balance' ? 'bg-forest text-white' : 'bg-white' }}">
                    <dt class="mb-3 flex items-center gap-2 text-sm font-medium">
                        @if($key==='balance')<x-icon name="wallet" class="text-orange-300"/>
                        @else<span class="grid size-6 place-items-center rounded-full {{ $key==='income' ? 'bg-emerald-100 text-emerald-900' : 'bg-orange-100 text-orange-900' }}">{{ $key==='income' ? '↙' : '↗' }}</span>@endif
                        {{ $label }}
                    </dt>
                    <dd class="text-xl font-semibold tracking-tight wrap-anywhere xl:text-2xl">R$ {{ number_format($summary[$key]/100,2,',','.') }}</dd>
                </div>
            @endforeach
        </dl>
        <div class="mt-3 flex flex-wrap gap-x-6 gap-y-2 rounded-xl border border-black/10 bg-white p-4 text-sm">
            @foreach($accounts+['pendente'=>'A classificar'] as $key=>$label)
                <span>{{ $label }} <strong class="ml-1">R$ {{ number_format($summary['accounts'][$key]/100,2,',','.') }}</strong></span>
            @endforeach
            <button class="dash-link ml-auto" data-open="transfer">⇄ Registrar transferência</button>
        </div>
        <dialog id="transfer" aria-label="Registrar transferência" @if($errors->transfer->any()) data-invalid @endif>
            <form method="post" action="{{ route('finance.transfer',$camp) }}" class="grid gap-4">
                @csrf
                <input type="hidden" name="operation_id" value="{{ Str::uuid() }}">
                <div class="flex justify-between"><h2>Registrar transferência</h2><button type="button" data-close aria-label="Fechar"><x-icon name="close"/></button></div>
                <p class="text-sm text-muted">{{ $camp->name }} · Registre uma movimentação já realizada. O AcampaSis não envia dinheiro.</p>
                @foreach($errors->transfer->all() as $message)<p role="alert" class="text-red-800">{{ $message }}</p>@endforeach
                <label>Origem e destino
                    <select class="finance-select" name="source" required>
                        <option value="">Selecione</option>
                        @foreach($accounts as $key=>$label)
                            <option value="{{ $key }}" @selected(old('source')===$key)>{{ $label }} → {{ $accounts[\App\Models\FinancialEntry::destination($key)] }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Valor (R$)<input name="amount" inputmode="decimal" placeholder="0,00" value="{{ old('amount') }}" required></label>
                <label>Data da transferência<input name="paid_on" type="date" max="{{ today()->toDateString() }}" value="{{ old('paid_on',today()->toDateString()) }}" required></label>
                <label>Descrição (opcional)<input name="description" maxlength="180" value="{{ old('description') }}"></label>
                <button class="primary justify-center">Registrar transferência</button>
            </form>
        </dialog>
        <p class="my-4 text-sm text-muted">
            @if($camp->income_cents !== null)
                Inclui valores iniciais de R$ {{ number_format($camp->income_cents/100,2,',','.') }} recebidos e R$ {{ number_format($camp->expense_cents/100,2,',','.') }} pagos.
                <a class="underline" href="{{ route('dashboard',['edicao'=>$camp->id]) }}">Ajustar no dashboard</a>
            @else
                Os totais consideram todos os lançamentos válidos da edição, independentemente dos filtros.
            @endif
        </p>
        <div class="mb-5 grid gap-3 sm:grid-cols-3">
            <a href="{{ route('finance.bills',['edicao'=>$camp->id]) }}" class="flex items-center gap-3 rounded-2xl bg-forest p-5 font-semibold text-white">
                <x-icon name="calendar" class="text-orange-300"/> Contas a pagar e receber <x-icon name="next" class="ml-auto"/>
            </a>
            <a href="{{ route('finance.budget',['edicao'=>$camp->id]) }}" class="flex items-center gap-3 rounded-2xl bg-forest p-5 font-semibold text-white">
                <x-icon name="wallet" class="text-orange-300"/> Custos e orçamento <x-icon name="next" class="ml-auto"/>
            </a>
            <a href="{{ route('finance.simulator',['edicao'=>$camp->id]) }}" class="flex items-center gap-3 rounded-2xl bg-forest p-5 font-semibold text-white">
                <x-icon name="users" class="text-orange-300"/> Simulador de inscrições <x-icon name="next" class="ml-auto"/>
            </a>
        </div>
        @include('fundraising')
        <section class="dash-panel" id="lancamentos">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2>Lançamentos</h2>
                @if(request('lancamento'))<span class="text-sm text-muted">Exibindo o lançamento #{{ request()->integer('lancamento') }}</span>@endif
                <button data-open="entry" class="primary"><x-icon name="plus"/> Novo lançamento</button>
            </div>
            <form class="my-5 flex flex-wrap items-center gap-2 text-sm" action="{{ route('finance.index') }}">
                <input type="hidden" name="edicao" value="{{ $camp->id }}">
                <input class="mt-0! min-w-0 flex-1 basis-44" type="search" name="busca" maxlength="100" value="{{ request('busca') }}" placeholder="Descrição ou doador" aria-label="Buscar descrição ou doador">
                <select name="conta" aria-label="Conta" class="max-w-full rounded-lg border border-black/15 p-2.5">
                    <option value="">Todas as contas</option>
                    @foreach($accounts+['pendente'=>'A classificar'] as $key=>$label)
                        <option value="{{ $key }}" @selected(request('conta')===$key)>{{ $label }}</option>
                    @endforeach
                </select>
                @if($campaigns->isNotEmpty())
                    <select name="campanha" aria-label="Campanha" class="max-w-full rounded-lg border border-black/15 p-2.5">
                        <option value="">Todas as campanhas</option>
                        @foreach($campaigns as $item)
                            <option value="{{ $item->id }}" @selected(request('campanha')==$item->id)>{{ $item->name }}</option>
                        @endforeach
                    </select>
                @endif
                <select name="tipo" aria-label="Tipo de lançamento" class="rounded-lg border border-black/15 p-2.5">
                    <option value="">Todos os tipos</option>
                    @foreach(['entrada'=>'Entradas','saida'=>'Saídas','transfer'=>'Transferências','cancelados'=>'Cancelados'] as $key=>$label)
                        <option value="{{ $key }}" @selected(request('tipo')===$key)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="categoria" aria-label="Categoria" class="max-w-full rounded-lg border border-black/15 p-2.5">
                    <option value="">Todas as categorias</option>
                    @foreach($categories as $category)
                        <option @selected(request('categoria')===$category)>{{ $category }}</option>
                    @endforeach
                </select>
                <select name="comprovante" aria-label="Comprovante" class="rounded-lg border border-black/15 p-2.5">
                    <option value="">Todos os comprovantes</option>
                    <option value="com" @selected(request('comprovante')==='com')>Com comprovante</option>
                    <option value="sem" @selected(request('comprovante')==='sem')>Sem comprovante</option>
                </select>
                <button class="rounded-lg bg-forest px-4 py-2.5 text-white">Filtrar</button>
                @if(request()->hasAny(['tipo','busca','categoria','conta','campanha','lancamento','comprovante']))<a class="dash-link" href="{{ route('finance.index',['edicao'=>$camp->id]) }}#lancamentos">Limpar</a>@endif
            </form>
            @forelse($entries as $entry)
                <article class="flex flex-wrap items-center justify-between gap-3 border-t border-black/10 py-4 text-sm">
                    <div class="min-w-0 flex-1 basis-56 wrap-anywhere">
                        <p class="text-muted">{{ $entry->paid_on->format('d/m/Y') }} · {{ $entry->category }} ·
                            @if($entry->type==='transfer')
                                {{ $accounts[$entry->account] }} → {{ $accounts[$entry::destination($entry->account)] }}
                            @else
                                {{ $entry->method }} · {{ $accounts[$entry->account] ?? 'A classificar' }}
                            @endif
                            @if($entry->bill_id) · Baixa da conta #{{ $entry->bill_id }} @endif
                        </p>
                        @if($entry->campaign)<p>Campanha · {{ $entry->campaign->name }}</p>@endif
                        @if($entry->type==='entrada' && $entry->category==='Doações')<p>Doador · {{ $entry->donor ?? 'Anônimo' }}</p>@endif
                        @if(!$entry->account && !$entry->cancelled_at)
                            <form method="post" action="{{ route('finance.assign',[$camp,$entry]) }}" class="my-2 flex flex-wrap gap-3">
                                @csrf
                                @method('PATCH')
                                <select name="account" required aria-label="Classificar lançamento">
                                    <option value="">Escolha a conta</option>
                                    @foreach($accounts as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                                </select>
                                <button class="dash-link">Definir conta</button>
                            </form>
                        @endif
                        <h3 class="my-1 text-base font-semibold">{{ $entry->description }}</h3>
                        <p class="text-xs text-muted">Registrado por {{ $entry->author->name }}</p>
                        <button class="dash-link mt-2" data-open="receipts{{ $entry->id }}">
                            {{ $entry->receipts->isEmpty() ? 'Anexar comprovante' : 'Comprovantes ('.$entry->receipts->count().')' }}
                        </button>
                        <dialog id="receipts{{ $entry->id }}" aria-label="Comprovantes" @if($errors->getBag('receipts'.$entry->id)->any()) data-invalid @endif>
                            <div class="flex justify-between">
                                <h2>Comprovantes</h2>
                                <button type="button" data-close aria-label="Fechar"><x-icon name="close"/></button>
                            </div>
                            <p class="my-3 text-muted">#{{ $entry->id }} · {{ $entry->description }} · R$ {{ number_format($entry->amount_cents/100,2,',','.') }}</p>
                            @foreach($entry->receipts as $receipt)
                                <div class="border-t border-black/10 py-3">
                                    <a class="dash-link underline" href="{{ route('finance.receipts.download',[$camp,$entry,$receipt]) }}">Baixar {{ $receipt->filename }}</a>
                                    <p class="mt-1 text-xs text-muted">{{ ceil($receipt->bytes/1024) }} KB · {{ $receipt->uploader->name }} · {{ $receipt->created_at->format('d/m/Y H:i') }}</p>
                                </div>
                            @endforeach
                            <form class="grid gap-3 border-t border-black/10 pt-4" enctype="multipart/form-data" method="post" action="{{ route('finance.receipts.store',[$camp,$entry]) }}">
                                @csrf
                                @foreach($errors->getBag('receipts'.$entry->id)->all() as $message)
                                    <p role="alert" class="text-red-800">{{ $message }}</p>
                                @endforeach
                                <label>Adicionar arquivo
                                    <input type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png" class="file:mr-3 file:rounded-lg file:bg-forest file:px-3 file:py-2 file:text-white">
                                </label>
                                <p class="text-xs text-muted">PDF, JPG ou PNG de até 2 MB. Envie um arquivo por vez.</p>
                                <button class="primary justify-center">Anexar arquivo</button>
                            </form>
                        </dialog>
                        @if($entry->cancelled_at)
                            <p class="mt-1 text-red-800">Cancelado em {{ $entry->cancelled_at->format('d/m/Y') }} por {{ $entry->canceller->name }} · {{ $entry->reason }}</p>
                        @endif
                    </div>
                    <div class="text-right">
                        <p class="font-semibold {{ $entry->cancelled_at ? 'line-through text-muted' : ($entry->type==='saida' ? 'text-red-800' : 'text-emerald-800') }}">
                            {{ ['entrada'=>'+','saida'=>'−','transfer'=>'⇄'][$entry->type] }} R$ {{ number_format($entry->amount_cents/100,2,',','.') }}
                        </p>
                        @unless($entry->cancelled_at)
                            <button class="mt-1 text-xs text-muted underline" data-open="cancel-{{ $entry->id }}">Cancelar lançamento</button>
                        @endunless
                    </div>
                    @unless($entry->cancelled_at)
                        <dialog id="cancel-{{ $entry->id }}" aria-label="Cancelar lançamento">
                            <form method="post" action="{{ route('finance.cancel',[$camp,$entry]) }}" class="grid gap-4">
                                @csrf
                                @method('PATCH')
                                <h2>Cancelar lançamento?</h2>
                                <p class="wrap-anywhere">{{ $entry->description }} · R$ {{ number_format($entry->amount_cents/100,2,',','.') }}</p>
                                <p>O lançamento sairá dos totais e continuará visível no histórico.</p>
                                @if($entry->bill_id)<p>Este valor voltará a ficar em aberto na conta #{{ $entry->bill_id }}.</p>@endif
                                <label>Motivo<input name="reason" maxlength="180" required></label>
                                <div class="flex flex-wrap justify-between gap-2">
                                    <button type="button" data-close>Voltar</button>
                                    <button class="rounded-xl bg-red-800 p-3 text-white">Confirmar cancelamento</button>
                                </div>
                            </form>
                        </dialog>
                    @endunless
                </article>
            @empty
                <p class="rounded-xl border border-dashed border-black/15 px-4 py-10 text-center text-muted">Nenhum lançamento encontrado.</p>
            @endforelse
            {{ $entries->links() }}
        </section>
        <dialog id="entry" aria-label="Novo lançamento" @if($errors->entry->any()) data-invalid @endif>
            <form method="post" action="{{ route('finance.store',$camp) }}" class="grid gap-4">
                @csrf
                <div class="flex justify-between"><h2>Novo lançamento</h2><button type="button" data-close aria-label="Fechar"><x-icon name="close"/></button></div>
                <p class="text-sm text-muted">{{ $camp->name }} · Registre somente valores já recebidos ou pagos.</p>
                @foreach($errors->entry->all() as $error)<p class="text-sm text-red-800" role="alert">{{ $error }}</p>@endforeach
                <label>Tipo<select name="type" class="mt-1 block w-full rounded-lg border border-black/20 p-3" required>
                    <option value="">Selecione</option>
                    <option value="entrada" @selected(old('type')==='entrada')>Entrada</option>
                    <option value="saida" @selected(old('type')==='saida')>Saída</option>
                </select></label>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label>Valor (R$)<input inputmode="decimal" placeholder="0,00" name="amount" required value="{{ old('amount') }}"></label>
                    <label>Data<input type="date" name="paid_on" max="{{ today()->toDateString() }}" value="{{ old('paid_on',today()->toDateString()) }}" required></label>
                </div>
                <label>Descrição<input name="description" maxlength="180" required value="{{ old('description') }}"></label>
                <label>Categoria<input list="categories" name="category" maxlength="80" required placeholder="Escolha ou digite uma categoria" value="{{ old('category') }}"></label>
                <datalist id="categories">
                    @foreach($categories->merge($budgetCategories)->merge(['Doações','Inscrições','Arrecadação','Alimentação','Transporte','Locação','Materiais','Outros'])->unique() as $category)
                        <option value="{{ $category }}"></option>
                    @endforeach
                </datalist>
                <label>Forma de pagamento<select name="method" required class="mt-1 block w-full rounded-lg border border-black/20 p-3">
                    <option value="">Selecione</option>
                    @foreach($methods as $method)<option @selected(old('method')===$method)>{{ $method }}</option>@endforeach
                </select></label>
                <x-entry-accounts :accounts="$accounts" :campaigns="$campaigns"/>
                <button class="primary justify-center">Registrar lançamento</button>
            </form>
        </dialog>
    @endif
</x-admin>
