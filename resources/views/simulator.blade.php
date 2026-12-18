<x-admin>
    <a href="{{ route('finance.budget',['edicao'=>$camp->id]) }}" class="dash-link">← Custos e orçamento</a>
    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-3xl font-semibold tracking-tight">Simulador de inscrições</h1>
        <form class="min-w-0 max-w-full">
            <select name="edicao" aria-label="Edição" class="finance-select max-w-96! truncate" onchange="this.form.requestSubmit()">
                @foreach($camps as $option)
                    <option value="{{ $option->id }}" @selected($option->is($camp))>{{ $option->name }} · {{ $option->starts_on->format('d/m/Y') }}</option>
                @endforeach
            </select>
        </form>
    </div>
    <p class="mt-2 mb-5 text-sm text-muted">Teste preços sem alterar o orçamento, os cadastros ou o caixa. Os cenários duram até sair desta página.</p>
    <noscript>Ative o JavaScript para calcular os valores.</noscript>
    <div id="fee-simulator">
        <div class="grid items-start gap-5 lg:grid-cols-[1.25fr_1fr]">
            <div class="grid min-w-0 gap-5">
                <section class="dash-panel">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2>Custos e receitas</h2>
                        <button class="dash-link" data-reset>Reiniciar</button>
                    </div>
                    <div class="mt-4 grid gap-3 sm:grid-cols-[1.6fr_1fr]">
                        <label>Custo estimado (R$)
                            <input name="cost" inputmode="decimal" value="{{ number_format($forecast/100,2,',','.') }}">
                        </label>
                        <label>Reserva (%)
                            <input name="reserve" inputmode="decimal" value="0">
                        </label>
                    </div>
                    @if($forecast)
                        <button class="dash-link mt-2" data-fill="cost" data-amount="{{ number_format($forecast/100,2,',','.') }}">Usar orçamento de R$ {{ number_format($forecast/100,2,',','.') }}</button>
                    @else
                        <p class="mt-2 text-xs text-muted">Ainda não há custos no orçamento. Digite uma estimativa para simular.</p>
                    @endif
                    <label class="mt-4 block">Outras receitas (R$)
                        <input name="other" inputmode="decimal" value="0,00">
                    </label>
                    <p class="mt-2 text-xs text-muted">Inclua doações, patrocínios e arrecadações. Deixe de fora as inscrições que serão simuladas abaixo.</p>
                    @if($donations>0)
                        <button class="dash-link mt-2" data-fill="other" data-amount="{{ number_format($donations/100,2,',','.') }}">Usar somente doações recebidas · R$ {{ number_format($donations/100,2,',','.') }}</button>
                    @endif
                </section>
                <section class="dash-panel">
                    <h2>Inscrições</h2>
                    <p class="mt-1 mb-4 text-sm text-muted">Considere apenas pagantes. Para isentar um grupo, use preço zero.</p>
                    @foreach([['Campistas','campers','camperFee',$camp->campers],['Servos','volunteers','volunteerFee',$camp->volunteers]] as [$label,$count,$price,$confirmed])
                        <fieldset class="mb-3 grid grid-cols-2 gap-3 last:mb-0">
                            <legend class="mb-1 font-semibold">{{ $label }}</legend>
                            <label class="text-muted">Pagantes<input class="text-forest" type="number" name="{{ $count }}" aria-label="{{ $label }} pagantes" min="0" max="99999" value="{{ $confirmed ?? 0 }}"></label>
                            <label class="text-muted">Preço (R$)<input class="text-forest" name="{{ $price }}" aria-label="Preço de {{ strtolower($label) }}" inputmode="decimal" value="0,00"></label>
                        </fieldset>
                    @endforeach
                    @if(!is_null($camp->campers) || !is_null($camp->volunteers))
                        <p class="mt-3 text-xs text-muted">As quantidades começam com os totais confirmados. Desconte as isenções individuais.</p>
                    @endif
                </section>
            </div>
            <div class="grid min-w-0 gap-5">
                <p data-error role="alert" hidden class="rounded-xl bg-orange-100 p-5 text-sm">Confira os campos destacados. Informe valores como 150,50, quantidades inteiras de 0 a 99.999 e reserva de 0 a 100%. Use zero nos campos sem valor.</p>
                <section data-result aria-live="polite" class="min-w-0 rounded-2xl bg-forest p-5 text-white sm:p-6">
                    <p data-value="status" class="font-semibold text-[#ffbd80]">Resultado da simulação</p>
                    <p data-value="balance" class="mt-1 text-3xl font-semibold tracking-tight wrap-anywhere">—</p>
                    <progress data-coverage max="100" value="0" aria-label="Cobertura dos custos" class="my-4 block h-2 w-full accent-orange-300"></progress>
                    <dl class="grid gap-2 text-sm">
                        @foreach(['extra'=>'Reserva para imprevistos','target'=>'Custo com reserva','needed'=>'Meta das inscrições','camperTotal'=>'Campistas','volunteerTotal'=>'Servos','other'=>'Outras receitas','revenue'=>'Receita total'] as $key=>$title)
                            <div class="flex flex-wrap justify-between gap-x-2 {{ in_array($key,['camperTotal','revenue']) ? 'mt-1 border-t border-white/20 pt-3' : '' }}">
                                <dt class="text-emerald-50">{{ $title }}</dt>
                                <dd class="font-semibold wrap-anywhere" data-value="{{ $key }}">—</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
                <section class="dash-panel" data-prices>
                    <h2>Preços mínimos</h2>
                    <p class="mt-1 text-sm text-muted">Cada opção cobre o custo com reserva. Escolha uma por vez.</p>
                    <p data-no-payers hidden class="mt-3 text-sm text-orange-900">Informe a quantidade de pagantes para calcular os preços.</p>
                    @foreach(['camperFee'=>'Campista, mantendo o preço dos servos','volunteerFee'=>'Servo, mantendo o preço dos campistas','equal'=>'Preço igual para os dois grupos'] as $key=>$title)
                        <div class="mt-3 border-t border-black/10 pt-3 text-sm">
                            <p class="text-muted">{{ $title }}</p>
                            <div class="mt-1 flex flex-wrap items-center justify-between gap-2">
                                <strong class="text-lg wrap-anywhere" data-value="{{ $key }}">—</strong>
                                <button class="dash-link disabled:hidden" data-price="{{ $key }}" aria-label="Aplicar preço · {{ $title }}">Aplicar</button>
                            </div>
                        </div>
                    @endforeach
                </section>
            </div>
        </div>
        <section class="dash-panel mt-5">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2>Comparar cenários</h2>
                    <p class="mt-1 text-sm text-muted">Fixe os valores atuais e altere os campos para ver a diferença no resultado.</p>
                </div>
                <button class="primary disabled:opacity-50" data-pin>Fixar cenário atual</button>
            </div>
            <div hidden data-comparison class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-[#eff4ee] p-4 text-sm">
                <p>Campistas e servos<br><strong data-value="previous"></strong></p>
                <p>Saldo fixado<br><strong data-value="oldBalance"></strong></p>
                <p>Diferença no saldo<br><strong data-value="change"></strong></p>
                <button class="dash-link" data-restore>Restaurar cenário</button>
            </div>
        </section>
    </div>
</x-admin>
