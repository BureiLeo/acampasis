<section id="graficos" aria-label="Gráficos financeiros" class="mb-5 grid scroll-mt-24 gap-4 lg:grid-cols-2 print:block">
    <figure class="dash-panel lg:col-span-2 print:mb-6">
        <figcaption class="text-xl font-semibold">Entradas e saídas por mês</figcaption>
        @if($months)
            <p class="mt-1 text-sm text-muted">Meses com movimentação no período selecionado. As barras usam a mesma escala.</p>
            <div class="mt-4 divide-y divide-black/10 text-sm tabular-nums">
                @foreach($months as $month=>$totals)
                    <div class="grid break-inside-avoid items-center gap-2 py-3 sm:grid-cols-[5rem_1fr]">
                        <strong>{{ $month }}</strong>
                        <div class="grid gap-2">
                            @foreach(['entrada'=>'Entradas','saida'=>'Saídas'] as $type=>$label)
                                <div class="grid grid-cols-[4rem_1fr_7rem] items-center gap-2 sm:grid-cols-[5rem_1fr_9rem]">
                                    <span>{{ $label }}</span>
                                    <div aria-hidden="true" class="h-3 overflow-hidden rounded-full bg-stone-100">
                                        <div class="h-full rounded-full {{ $type==='entrada' ? 'bg-emerald-700' : 'bg-orange-500' }}" style="width: {{ 100*$totals[$type]/max(1,$monthlyPeak) }}%"></div>
                                    </div>
                                    <span class="text-right font-semibold wrap-anywhere">{{ $brl($totals[$type]) }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="mt-2 text-sm text-muted">Os gráficos mensais e por categoria aparecem quando houver entradas ou saídas válidas no período.</p>
        @endif
    </figure>
    @if($months)
        @foreach(['entrada'=>'Origem das entradas','saida'=>'Destino dos gastos'] as $type=>$title)
            @php($total = $type==='entrada' ? $income : $expense)
            <figure class="dash-panel print:mb-6">
                <figcaption class="text-xl font-semibold">{{ $title }}</figcaption>
                <p class="mt-1 text-sm text-muted">Total de {{ $brl($total) }}</p>
                <ol class="mt-5 grid gap-4 text-sm tabular-nums">
                    @forelse($ranking[$type] as $category=>$amount)
                        @php($percent = 100*$amount/max(1,$total))
                        <li class="break-inside-avoid">
                            <div class="mb-2 flex flex-wrap items-baseline justify-between gap-x-3">
                                <span class="font-semibold wrap-anywhere">{{ $category }}</span>
                                <span>{{ $brl($amount) }} · {{ number_format($percent,1,',','.') }}%</span>
                            </div>
                            <div aria-hidden="true" class="h-2 overflow-hidden rounded-full bg-stone-100">
                                <div class="h-full rounded-full {{ $type==='entrada' ? 'bg-emerald-700' : 'bg-orange-500' }}" style="width: {{ $percent }}%"></div>
                            </div>
                        </li>
                    @empty
                        <li>{{ $type==='entrada' ? 'Nenhuma entrada no período.' : 'Nenhuma saída no período.' }}</li>
                    @endforelse
                </ol>
            </figure>
        @endforeach
    @endif
</section>
