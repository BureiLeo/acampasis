<x-admin>
    @php($brl = static fn($value) => 'R$ '.number_format($value/100,2,',','.'))
    <div class="flex flex-wrap justify-between gap-3">
        <a class="dash-link" href="{{ route('finance.index',['edicao'=>$camp->id]) }}">← Voltar ao financeiro</a>
        <a class="dash-link" href="{{ route('finance.simulator',['edicao'=>$camp->id]) }}">Simular valor das inscrições →</a>
    </div>
    <div class="my-5 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-3xl font-semibold tracking-tight">Custos e orçamento</h1>
        <form class="min-w-0 max-w-full">
            <select class="finance-select max-w-96! truncate" name="edicao" aria-label="Edição" onchange="this.form.requestSubmit()">
                @foreach($camps as $option)
                    <option value="{{ $option->id }}" @selected($option->is($camp))>{{ $option->name }} · {{ $option->starts_on->format('d/m/Y') }}</option>
                @endforeach
            </select>
            <noscript><button class="primary">Ver</button></noscript>
        </form>
    </div>
    @if(session('status'))<p role="status" class="mb-4 rounded-xl bg-emerald-100 p-4">{{ session('status') }}</p>@endif
    <dl class="grid gap-3 sm:grid-cols-3">
        @foreach(['planned'=>'Total orçado','forecast'=>'Custo estimado','balance'=>($report['balance']<0?'Falta arrecadar':'Saldo previsto')] as $key=>$label)
            <div class="min-w-0 rounded-2xl border border-black/10 p-5 {{ $loop->last ? 'bg-forest text-white' : 'bg-white' }}">
                <dt class="mb-2 text-sm">{{ $label }}</dt>
                <dd class="text-xl font-semibold tracking-tight wrap-anywhere xl:text-2xl">{{ $brl(abs($report[$key])) }}</dd>
            </div>
        @endforeach
    </dl>
    <div class="my-4 grid grid-cols-2 gap-3 rounded-xl border border-black/10 bg-white p-4 text-sm sm:grid-cols-4">
        @foreach(['paid'=>'Já pago','due'=>'A pagar','received'=>'Já recebido','receivable'=>'A receber'] as $key=>$label)
            <div class="border-l-2 border-[#a8c9ba] pl-3"><span class="text-muted">{{ $label }}</span><strong class="block wrap-anywhere">{{ $brl($report[$key]) }}</strong></div>
        @endforeach
    </div>
    <section class="dash-panel">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2>Orçamento por categoria</h2>
            <button class="primary" data-open="budget"><x-icon name="plus"/> Novo custo</button>
        </div>
        @if($report['rows']->isEmpty())
            <div class="mt-5 rounded-xl border border-dashed border-black/15 p-7 text-center">
                <p class="font-semibold">Comece pelo primeiro custo previsto</p>
                <p class="mt-2 text-sm text-muted">Por exemplo, 100 refeições a R$ 15,00 somam R$ 1.500,00 em alimentação.</p>
            </div>
        @else
            <div class="mt-4 divide-y divide-black/10">
                @foreach($report['rows'] as $row)
                    <div class="py-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="font-semibold wrap-anywhere">{{ $row['category'] }}</h3>
                            @if($row['planned']===0)
                                <span class="text-sm font-semibold text-red-800">Sem orçamento · {{ $brl($row['committed']) }}</span>
                            @elseif($row['difference']<0)
                                <span class="text-sm font-semibold text-red-800">{{ $brl(-$row['difference']) }} acima do orçamento</span>
                            @else
                                <span class="text-sm text-muted">{{ $brl($row['difference']) }} disponíveis no orçamento</span>
                            @endif
                        </div>
                        <progress class="my-2 block h-2 w-full {{ $row['difference']<0?'accent-red-700':'accent-emerald-700' }}" max="{{ max($row['planned'],$row['committed'],1) }}" value="{{ $row['committed'] }}" aria-label="Comprometido em {{ $row['category'] }}"></progress>
                        <div class="flex flex-wrap gap-x-6 gap-y-1 text-sm text-muted">
                            <span>Orçado {{ $brl($row['planned']) }}</span>
                            <span>Pago {{ $brl($row['paid']) }}</span>
                            <span>A pagar {{ $brl($row['due']) }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
        @if($report['initial'])
            <p class="mt-3 rounded-xl bg-orange-50 p-3 text-sm text-orange-900">Os {{ $brl($report['initial']) }} de despesas iniciais estão fora das categorias e foram somados à previsão. Não inclua esses custos novamente nos itens.</p>
        @endif
        <details class="mt-4 text-sm text-muted">
            <summary class="cursor-pointer font-semibold text-forest">Como calculamos a previsão?</summary>
            <p class="mt-2">Em cada categoria usamos o maior valor entre o orçamento e a soma do que foi pago com o que ainda falta pagar. Use o mesmo nome de categoria nos itens, nas contas e nos lançamentos.</p>
            <p class="mt-2">O saldo previsto considera o que já entrou e as contas a receber, menos o custo estimado. Metas de campanhas e transferências internas não entram como receita.</p>
        </details>
    </section>
    <section class="dash-panel mt-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2>Itens previstos</h2>
            <a class="dash-link" href="{{ route('finance.bills',['edicao'=>$camp->id]) }}">Ver contas e vencimentos →</a>
        </div>
        <div class="mt-4 divide-y divide-black/10">
            @forelse($report['items'] as $item)
                <div class="flex flex-wrap items-center gap-4 py-4 text-sm">
                    <div class="min-w-0 flex-1 basis-44 wrap-anywhere">
                        <p class="font-semibold">{{ $item->description }}</p>
                        <p class="text-muted">{{ $item->category }} · {{ $item->quantity }} × {{ $brl($item->unit_cents) }}</p>
                    </div>
                    <strong>{{ $brl($item->total()) }}</strong>
                    <button class="dash-link" data-open="budget{{ $item->id }}">Editar</button>
                    <button class="text-red-800" data-open="remove{{ $item->id }}">Remover</button>
                    <x-budget-form :camp="$camp" :item="$item"/>
                    <dialog id="remove{{ $item->id }}" aria-label="Remover custo">
                        <form method="post" action="{{ route('finance.budget.destroy',[$camp,$item]) }}" class="grid gap-4">
                            @csrf
                            @method('DELETE')
                            <h2>Remover custo?</h2>
                            <p class="wrap-anywhere">{{ $item->description }} · {{ $brl($item->total()) }}</p>
                            <p>As contas e os lançamentos serão preservados.</p>
                            <div class="flex justify-between"><button type="button" data-close>Cancelar</button><button name="confirm" value="1" class="rounded-lg bg-red-800 p-3 text-white">Remover item</button></div>
                        </form>
                    </dialog>
                </div>
            @empty
                <p class="text-sm text-muted">Nenhum custo planejado nesta edição.</p>
            @endforelse
        </div>
    </section>
    <datalist id="budget-categories">
        @foreach($categories as $category)<option value="{{ $category }}"></option>@endforeach
    </datalist>
    <x-budget-form :camp="$camp"/>
</x-admin>
