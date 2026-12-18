<x-admin>
    @php($brl = static fn($cents) => 'R$ '.number_format($cents/100,2,',','.'))
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 print:hidden">
        <a class="dash-link" href="{{ route('finance.index',['edicao'=>$camp->id]) }}">← Financeiro</a>
        <a class="dash-link ml-auto" href="{{ route('finance.report.csv',['edicao'=>$camp->id,'inicio'=>$from,'fim'=>$until]) }}">Exportar CSV</a>
        <button class="primary" onclick="window.print()">Imprimir / Salvar PDF</button>
    </div>
    <section class="statement">
        <h1 class="text-3xl font-semibold tracking-tight">Prestação de contas</h1>
        <p class="mt-2 text-lg font-semibold wrap-anywhere">{{ $camp->name }}</p>
        <p class="mt-1 text-sm text-muted">
            {{ $from ? 'De '.date('d/m/Y',strtotime($from)) : 'Desde o início' }}
            {{ $until ? 'até '.date('d/m/Y',strtotime($until)) : 'até o último lançamento' }}
            · Emitido em {{ now()->format('d/m/Y H:i') }}
        </p>
        <form class="my-5 flex flex-wrap items-end gap-3 print:hidden" action="{{ route('finance.report') }}">
            <label class="min-w-0 flex-1 basis-52">Edição
                <select name="edicao" class="finance-select truncate">
                    @foreach($camps as $option)
                        <option value="{{ $option->id }}" @selected($option->is($camp))>{{ $option->name }} · {{ $option->starts_on->format('d/m/Y') }}</option>
                    @endforeach
                </select>
            </label>
            <label>Início<input class="bg-white" type="date" name="inicio" value="{{ $from }}"></label>
            <label>Fim<input class="bg-white" type="date" name="fim" value="{{ $until }}"></label>
            <button class="rounded-xl bg-forest px-4 py-3 text-sm font-semibold text-white">Gerar relatório</button>
            @if($from || $until)<a class="dash-link py-3" href="{{ route('finance.report',['edicao'=>$camp->id]) }}">Edição inteira</a>@endif
        </form>
        @foreach($errors->all() as $message)<p role="alert" class="text-red-800">{{ $message }}</p>@endforeach
        <dl class="mt-5 grid grid-cols-2 gap-3 xl:grid-cols-4 print:grid-cols-4">
            @foreach(['Saldo anterior'=>$opening,'Entradas'=>$income,'Saídas'=>$expense,'Saldo final'=>$balance] as $label=>$amount)
                <div class="min-w-0 rounded-2xl border border-black/10 p-4 {{ $loop->last ? 'bg-forest text-white' : 'bg-white' }}">
                    <dt class="text-sm">{{ $label }}</dt>
                    <dd class="mt-1 text-xl font-semibold wrap-anywhere">{{ $brl($amount) }}</dd>
                </div>
            @endforeach
        </dl>
        <p class="my-4 text-sm text-muted">O saldo anterior inclui os valores iniciais da edição ({{ $brl($initial) }} líquidos) e as movimentações válidas anteriores ao período. Contas sem baixa ficam fora deste relatório.</p>
        @include('finance-charts')
        <section class="dash-panel mb-5">
            <h2>Resumo por categoria</h2>
            <div class="statement-scroll">
                <table>
                    <thead><tr><th>Categoria</th><th>Entradas</th><th>Saídas</th><th>Resultado</th></tr></thead>
                    <tbody>
                        @forelse($categories as $name=>$totals)
                            <tr>
                                <td>{{ $name }}</td><td>{{ $brl($totals['entrada']) }}</td>
                                <td>{{ $brl($totals['saida']) }}</td><td>{{ $brl($totals['entrada']-$totals['saida']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4">Nenhuma entrada ou saída no período.</td></tr>
                        @endforelse
                        <tr class="font-semibold"><td>Total do período</td><td>{{ $brl($income) }}</td><td>{{ $brl($expense) }}</td><td>{{ $brl($income-$expense) }}</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
        <section class="dash-panel">
            <h2>Extrato e comprovantes</h2>
            <p class="mt-2 text-sm text-muted">Transferências internas válidas ({{ $transfers }}) e cancelamentos ({{ $cancelled }}) não alteram o saldo geral.</p>
            <p class="mt-2 text-sm font-semibold {{ $missing ? 'text-orange-900' : '' }}">Lançamentos válidos sem comprovante · {{ $missing }}</p>
            <div class="statement-scroll">
                <table>
                    <thead><tr><th>Data</th><th>Descrição</th><th>Valor</th><th>Saldo</th><th>Comprovantes</th></tr></thead>
                    <tbody>
                        @forelse($lines as $line)
                            @php($entry=$line['entry'])
                            <tr>
                                <td>{{ $entry->paid_on->format('d/m/Y') }}<br>#{{ $entry->id }}</td>
                                <td>
                                    <strong>{{ $entry->description }}</strong>
                                    <small>{{ $line['type'] }} · {{ $entry->category }} · {{ $line['account'] }} · {{ $entry->method }}</small>
                                    @if($entry->campaign)<small>Campanha · {{ $entry->campaign->name }}</small>@endif
                                    <small>Registro · {{ $entry->author->name }}</small>
                                    @if($entry->cancelled_at)<small class="font-semibold text-red-800">Cancelado por {{ $entry->canceller->name }} em {{ $entry->cancelled_at->format('d/m/Y') }} · {{ $entry->reason }}</small>@endif
                                </td>
                                <td @class(['line-through'=>$entry->cancelled_at])>{{ ['entrada'=>'+','saida'=>'−','transfer'=>'⇄'][$entry->type] }} {{ $brl($entry->amount_cents) }}</td>
                                <td>{{ $brl($line['balance']) }}</td>
                                <td>
                                    @forelse($entry->receipts as $receipt)
                                        <a class="block underline" href="{{ route('finance.receipts.download',[$camp,$entry,$receipt]) }}">Arquivo #{{ $receipt->id }}</a>
                                    @empty
                                        <span>Sem anexo</span>
                                    @endforelse
                                    <a class="dash-link block print:hidden" href="{{ route('finance.index',['edicao'=>$camp->id,'lancamento'=>$entry->id]) }}#lancamentos">Anexar</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5">Nenhum lançamento no período.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        <div class="mt-16 hidden grid-cols-2 gap-16 text-center text-sm print:grid">
            <p class="border-t pt-2">Tesouraria</p><p class="border-t pt-2">Coordenação</p>
        </div>
    </section>
</x-admin>
