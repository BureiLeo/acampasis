<x-admin>
    @php($money = fn($cents) => number_format($cents/100,2,',','.'))
    <a class="dash-link" href="{{ route('finance.index',['edicao'=>$camp->id]) }}">← Financeiro</a>
    <a class="dash-link ml-4" href="{{ route('finance.teams',['edicao'=>$camp->id]) }}">Pagamentos por equipe →</a>
    <div class="my-5 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-3xl font-semibold tracking-tight">Pagamentos das fichas</h1>
        <form action="{{ route('finance.fees') }}">
            <select name="edicao" aria-label="Acampamento" class="finance-select max-w-96 truncate" onchange="this.form.requestSubmit()">
                @foreach($camps as $option)<option value="{{ $option->id }}" @selected($option->is($camp))>{{ $option->name }}</option>@endforeach
            </select>
        </form>
    </div>
    @if(session('status'))<p role="status" class="mb-4 rounded-xl bg-emerald-100 p-4">{{ session('status') }}</p>@endif
    @foreach($errors->all() as $error)<p role="alert" class="mb-4 text-red-800">{{ $error }}</p>@endforeach
    <details class="dash-panel mb-4" @if($camp->camper_fee===null || $errors->hasAny(['camper_fee','worker_fee'])) open @endif>
        <summary class="cursor-pointer font-semibold">Valores da edição @if($camp->camper_fee!==null) · Campistas R$ {{ $money($camp->camper_fee) }} · Servos R$ {{ $money($camp->worker_fee) }} @endif</summary>
        <form class="mt-4 grid items-end gap-3 sm:grid-cols-3" method="post" action="{{ route('finance.fees.update',$camp) }}">
            @csrf @method('PUT')
            @foreach(['camper_fee'=>'Campista','worker_fee'=>'Servo ou coordenador'] as $key=>$label)
                <label>{{ $label }} (R$)<input name="{{ $key }}" required inputmode="decimal" value="{{ old($key,$camp->$key===null?'':$money($camp->$key)) }}"></label>
            @endforeach
            <button class="primary">Salvar valores</button>
        </form>
        <p class="mt-3 text-sm text-muted">A mudança vale para fichas novas e sem pagamento anterior. O primeiro recebimento fixa o preço da ficha. Use 0 para isentar a categoria.</p>
    </details>
    @if($camp->camper_fee!==null)
        @if($tribe)
            <div class="mb-3 flex items-center gap-3"><x-tribe-badge :color="$tribe==='pendente'?null:$tribe" />
                <a class="dash-link" href="{{ route('finance.fees',['edicao'=>$camp->id]) }}">Ver toda a edição</a>
            </div>
        @endif
        <dl class="mb-4 grid gap-3 sm:grid-cols-3">
            @foreach(['Total das fichas'=>$expected,'Recebido nas fichas'=>$received,'Saldo sem vínculo'=>$expected-$received] as $label=>$value)
                <div class="dash-panel"><dt class="text-sm text-muted">{{ $label }}</dt><dd class="text-xl font-semibold">R$ {{ $money($value) }}</dd></div>
            @endforeach
        </dl>
    @endif
    @if($unlinked)
        <p class="mb-4 rounded-xl bg-orange-100 p-4 text-sm text-orange-900">Existem R$ {{ $money($unlinked) }} em entradas da edição inteira sem ficha vinculada. Elas já estão no financeiro e não reduzem o saldo acima. Confira os lotes antes de cobrar. Não registre novamente valores já recebidos.</p>
    @endif
    @if($selected)
        @php($fee=$selected->fee($camp))
        <section class="dash-panel mb-5" id="receber">
            <a class="dash-link float-right" href="{{ request()->fullUrlWithoutQuery('ficha') }}">Fechar</a>
            <h2 class="text-xl font-semibold">#{{ $selected->id }} · {{ $selected->name }}</h2>
            @if($selected->tribeColor())<x-tribe-badge :color="$selected->tribeColor()" />@endif
            <p class="mt-1 text-sm">{{ ucfirst($selected->profile) }} · {{ $selected->paymentStatus($camp) }} @if($fee) · Total R$ {{ $money($fee) }} · Restam R$ {{ $money($fee-$selected->paid) }} @endif</p>
            @foreach($selected->payments as $entry)
                <p class="mt-2 text-sm text-muted">#{{ $entry->id }} · {{ $entry->paid_on->format('d/m/Y') }} · {{ $entry->method }} · {{ \App\Models\FinancialEntry::ACCOUNTS[$entry->account] }} · R$ {{ $money($entry->amount_cents) }}</p>
            @endforeach
            @if($fee && $fee>$selected->paid)
                <form class="mt-4 grid items-end gap-3 sm:grid-cols-2" method="post" action="{{ route('finance.fees.store',[$camp,$selected]) }}">
                    @csrf
                    <input type="hidden" name="operation_id" value="{{ Str::uuid() }}">
                    <input type="hidden" name="fee" value="{{ $fee }}">
                    <label>Valor recebido (R$)<input required inputmode="decimal" name="amount" value="{{ $money($fee-$selected->paid) }}"></label>
                    <label>Data do recebimento<input required name="paid_on" type="date" max="{{ today()->toDateString() }}" value="{{ today()->toDateString() }}"></label>
                    <label>Forma de pagamento<select required class="finance-select" name="method">
                        @foreach(\App\Models\FinancialEntry::METHODS as $method)<option>{{ $method }}</option>@endforeach
                    </select></label>
                    <label>Destino<select required class="finance-select" name="account">
                        <option value="">Selecione a conta</option>
                        @foreach(\App\Models\FinancialEntry::ACCOUNTS as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                    </select></label>
                    <button class="primary">Registrar recebimento</button>
                    <p class="text-sm text-muted">Para pagamento parcial, informe só o valor recebido agora. O lançamento entra automaticamente no financeiro.</p>
                </form>
            @endif
        </section>
    @endif
    <section class="dash-panel">
        <form class="mb-4 grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-5" action="{{ route('finance.fees') }}">
            <input type="hidden" name="edicao" value="{{ $camp->id }}">
            <label>Nome ou nº da ficha<input name="busca" type="search" value="{{ request()->string('busca') }}"></label>
            <label>Perfil<select name="tipo" class="finance-select"><option value="">Todos</option>
                @foreach(['servo','campista'] as $type)<option value="{{ $type }}" @selected(request('tipo')===$type)>{{ ucfirst($type) }}</option>@endforeach
            </select></label>
            <label>Tribo<x-tribe-filter /></label>
            <label>Situação<select class="finance-select" name="situacao"><option value="">Todas</option>
                @foreach(['Sem pagamento vinculado','Parcial','Paga','Isenta','Sem valor'] as $state)<option @selected(request('situacao')===$state)>{{ $state }}</option>@endforeach
            </select></label>
            <button class="primary">Filtrar fichas</button>
        </form>
        @forelse($rows as $row)
            <a class="flex flex-wrap items-center gap-3 border-t border-black/10 py-4 text-sm hover:bg-stone-50" href="{{ request()->fullUrlWithQuery(['ficha'=>$row->id,'edicao'=>$camp->id]) }}">
                <div class="mr-auto"><strong>{{ $row->name }}</strong><p class="text-muted">#{{ $row->id }} · {{ ucfirst($row->profile) }}</p></div>
                @if($row->tribeColor())<x-tribe-badge :color="$row->tribeColor()" />@endif
                @if($row->fee($camp)!==null)<span>R$ {{ $money($row->paid) }} de R$ {{ $money($row->fee($camp)) }}</span>@endif
                <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold">{{ $row->paymentStatus($camp) }}</span>
                <span class="dash-link">Ver ficha →</span>
            </a>
        @empty
            <p class="py-6 text-center text-muted">Nenhuma ficha encontrada.</p>
        @endforelse
        {{ $rows->links() }}
    </section>
</x-admin>
