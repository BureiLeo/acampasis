<section class="dash-panel mb-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2>Doações e campanhas</h2>
        <div class="flex flex-wrap items-center gap-4">
            <button data-open="campaign" class="dash-link">Criar campanha</button>
            <button data-open="donation" class="primary"><x-icon name="plus"/> Registrar doação</button>
        </div>
    </div>
    <a href="{{ route('finance.index',['edicao'=>$camp->id,'tipo'=>'entrada','categoria'=>'Doações']) }}#lancamentos" class="mt-4 flex flex-wrap items-center gap-2 text-sm hover:underline">
        Doações recebidas na edição <strong>R$ {{ number_format($donations/100,2,',','.') }}</strong> <x-icon name="next" class="size-4"/>
    </a>
    @if($campaigns->isEmpty())
        <p class="mt-3 text-sm text-muted">Crie uma campanha para acompanhar vendas, doações e despesas de uma ação, como uma rifa ou um almoço.</p>
    @else
        <div class="mt-4 grid gap-4 xl:grid-cols-2">
            @foreach($campaigns as $item)
                <article class="min-w-0 rounded-xl bg-[#f3f6f2] p-4 text-sm">
                    <h3 class="text-base font-semibold wrap-anywhere">{{ $item->name }}</h3>
                    @if($item->goal_cents)
                        <progress class="my-2 block h-2 w-full accent-emerald-700" aria-label="Progresso da arrecadação" value="{{ min($item->collected??0,$item->goal_cents) }}" max="{{ $item->goal_cents }}"></progress>
                        <p class="text-muted">{{ number_format(100*$item->collected/$item->goal_cents,1,',','.') }}% da meta bruta de R$ {{ number_format($item->goal_cents/100,2,',','.') }}</p>
                    @endif
                    <dl class="my-3 grid gap-1">
                        @foreach(['Arrecadado'=>$item->collected??0,'Despesas'=>$item->spent??0,'Resultado líquido'=>$item->collected-$item->spent] as $label=>$amount)
                            <div class="flex flex-wrap justify-between gap-2 last:font-semibold"><dt>{{ $label }}</dt><dd>R$ {{ number_format($amount/100,2,',','.') }}</dd></div>
                        @endforeach
                    </dl>
                    <a class="dash-link" href="{{ route('finance.index',['edicao'=>$camp->id,'campanha'=>$item->id]) }}#lancamentos">Ver lançamentos →</a>
                </article>
            @endforeach
        </div>
    @endif
</section>
<dialog id="campaign" aria-label="Criar campanha" @if($errors->campaign->any()) data-invalid @endif>
    <form method="post" action="{{ route('finance.campaign',$camp) }}" class="grid gap-4">
        @csrf
        <div class="flex justify-between"><h2>Criar campanha</h2><button type="button" data-close aria-label="Fechar"><x-icon name="close"/></button></div>
        <p class="text-sm text-muted">{{ $camp->name }}</p>
        @foreach($errors->campaign->all() as $error)<p class="text-sm text-red-800" role="alert">{{ $error }}</p>@endforeach
        <label>Nome da campanha<input name="name" required maxlength="100" placeholder="Ex. Almoço beneficente" value="{{ old('name') }}"></label>
        <label>Meta de arrecadação bruta (R$)<input name="goal" inputmode="decimal" placeholder="Opcional" value="{{ old('goal') }}"></label>
        <p class="text-sm text-muted">A meta acompanha todas as entradas da campanha antes das despesas.</p>
        <button class="primary justify-center">Salvar campanha</button>
    </form>
</dialog>
<dialog id="donation" aria-label="Registrar doação" @if($errors->donation->any()) data-invalid @endif>
    <form method="post" action="{{ route('finance.donate',$camp) }}" class="grid gap-4">
        @csrf
        <div class="flex justify-between"><h2>Registrar doação</h2><button type="button" data-close aria-label="Fechar"><x-icon name="close"/></button></div>
        <p class="text-sm text-muted">{{ $camp->name }} · A doação já será registrada como entrada.</p>
        @foreach($errors->donation->all() as $error)<p class="text-sm text-red-800" role="alert">{{ $error }}</p>@endforeach
        <label>Doador (opcional)<input name="donor" maxlength="120" value="{{ old('donor') }}" placeholder="Anônimo"></label>
        <div class="grid gap-3 sm:grid-cols-2">
            <label>Valor (R$)<input inputmode="decimal" placeholder="0,00" name="amount" required value="{{ old('amount') }}"></label>
            <label>Recebido em<input type="date" name="paid_on" max="{{ today()->toDateString() }}" value="{{ old('paid_on',today()->toDateString()) }}" required></label>
        </div>
        <label>Forma de pagamento<select name="method" required class="mt-1 block w-full rounded-lg border border-black/20 p-3">
            <option value="">Selecione</option>
            @foreach($methods as $method)<option @selected(old('method')===$method)>{{ $method }}</option>@endforeach
        </select></label>
        <x-entry-accounts :accounts="$accounts" :campaigns="$campaigns"/>
        <label>Descrição (opcional)<input name="description" maxlength="180" value="{{ old('description') }}"></label>
        <button class="primary justify-center">Salvar doação</button>
    </form>
</dialog>
