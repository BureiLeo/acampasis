<x-admin>
    @php($money=fn($value)=>'R$ '.number_format($value/100,2,',','.'))
    @php($states=['pendente'=>'Em aberto (inclui parciais)','Sem pagamento vinculado'=>'Não paga','Parcial'=>'Parcial','Paga'=>'Paga','Isenta'=>'Isenta','Sem valor'=>'Sem valor'])
    <style>
        @media print {
            body:has(#team-fees) aside, body:has(#team-fees) header {display:none}
            body:has(#team-fees)>div, main:has(#team-fees) {margin:0;padding:0}
            #team-fees article {break-inside:avoid}
            #team-fees h2 {break-after:avoid}
        }
    </style>
    <div id="team-fees" class="grid min-w-0 gap-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-3xl font-semibold tracking-tight">Pagamentos por equipe</h1>
            <form class="min-w-0 print:hidden">
                <select name="edicao" aria-label="Acampamento" class="finance-select max-w-96 truncate" onchange="this.form.requestSubmit()">
                    @foreach($camps as $option)<option value="{{ $option->id }}" @selected($option->is($camp))>{{ $option->name }}</option>@endforeach
                </select>
            </form>
            <p class="hidden print:block">{{ $camp->name }} · {{ $states[$status]??'Todas as situações' }} · {{ request()->string('busca') }}</p>
        </div>
        @if(session('status'))<p role="status" class="rounded-xl bg-emerald-100 p-4 print:hidden">{{ session('status') }}</p>@endif
        @if($errors->any())<p role="alert" class="rounded-xl bg-red-50 p-4 text-red-800">{{ $errors->first() }}</p>@endif
        <form class="dash-panel grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-4 print:hidden">
            <input type="hidden" name="edicao" value="{{ $camp->id }}">
            <label>Equipe<select name="equipe" class="finance-select">
                <option value="">Todas as equipes</option>
                @foreach($teams as $name)<option @selected($team===$name)>{{ $name }}</option>@endforeach
            </select></label>
            <label>Situação<select name="situacao" class="finance-select">
                <option value="">Todas</option>
                @foreach($states as $key=>$label)<option value="{{ $key }}" @selected($status===$key)>{{ $label }}</option>@endforeach
            </select></label>
            <label>Nome ou nº da ficha<input type="search" name="busca" value="{{ request()->string('busca') }}"></label>
            <div class="flex items-center gap-4"><button class="primary">Filtrar</button><a class="dash-link" href="{{ route('finance.teams',['edicao'=>$camp->id]) }}">Limpar</a></div>
        </form>
        <div class="flex flex-wrap items-center gap-4 print:hidden">
            <a class="dash-link" href="{{ route('finance.fees',['edicao'=>$camp->id]) }}">Valores e pagamentos individuais →</a>
            @if($groups->isNotEmpty())<button class="dash-link ml-auto" onclick="window.print()">Imprimir lista filtrada</button>@endif
        </div>
        @if($camp->worker_fee===null)<p class="rounded-xl bg-orange-50 p-4">Defina o valor da ficha de servo em “Valores e pagamentos individuais” para registrar recebimentos.</p>@endif
        @if($unlinked)<p class="rounded-xl bg-orange-50 p-4">Há {{ $money($unlinked) }} em inscrições sem vínculo na edição. Confira essas entradas antes de cobrar ou registrar novamente.</p>@endif
        @forelse($groups as $name=>$members)
            @php($counts=$members->countBy(fn($member)=>$member->paymentStatus($camp)))
            @php($pending=$counts->get('Parcial',0)+$counts->get('Sem pagamento vinculado',0))
            @php($received=$members->sum('paid'))
            <form class="dash-panel" data-team-form method="post" action="{{ route('finance.teams.batch',['camp'=>$camp->id]+request()->only(['equipe','situacao','busca'])) }}">
                @csrf
                <input type="hidden" name="operation_id" value="{{ Str::uuid() }}">
                <input type="hidden" name="team" value="{{ $name }}">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-semibold">{{ $name }}</h2>
                        <p class="text-sm text-muted">Fichas na lista: {{ $members->count() }} · Pagas: {{ $counts->get('Paga',0) }} · Não pagas: {{ $counts->get('Sem pagamento vinculado',0) }} · Parciais: {{ $counts->get('Parcial',0) }}</p>
                    </div>
                    <div class="text-sm">Recebido <strong>{{ $money($received) }}</strong> · A receber <strong>{{ $money($members->sum(fn($member)=>$member->fee($camp)??0)-$received) }}</strong></div>
                </div>
                @foreach($members as $row)
                    @php($state=$row->paymentStatus($camp))
                    @php($balance=($row->fee($camp)??0)-$row->paid)
                    <article class="flex flex-wrap items-center gap-3 border-t border-black/10 py-3 text-sm">
                        <label class="mr-auto flex items-center gap-3">
                            @if($balance>0)
                                <input type="checkbox" class="size-5 shrink-0 accent-emerald-800" data-person="#{{ $row->id }} {{ $row->name }}" name="balances[{{ $row->id }}]" value="{{ $balance }}">
                            @endif
                            <span>{{ $row->name }} <small class="block text-muted">#{{ $row->id }} · {{ $row->coordinator?'Coordenador':'Servo' }}</small></span>
                        </label>
                        <span @class(['rounded-full px-3 py-1 text-xs font-semibold','bg-emerald-100 text-emerald-900'=>$state==='Paga','bg-orange-100 text-orange-900'=>$balance>0,'bg-stone-100'=>$balance<=0 && $state!=='Paga'])>{{ $states[$state] }}</span>
                        <span>Pago {{ $money($row->paid) }} @if($balance>0) · Falta <strong>{{ $money($balance) }}</strong>@endif</span>
                        <a class="dash-link print:hidden" href="{{ route('finance.fees',['edicao'=>$camp->id,'ficha'=>$row->id]) }}#receber">{{ $balance>0?'Receber parte':'Ver ficha' }}</a>
                    </article>
                @endforeach
                @if($pending)
                    <div class="mt-3 rounded-xl bg-stone-50 p-4 print:hidden">
                        <p class="text-sm" data-total aria-live="polite">Marque quem pagou para quitar os saldos desta equipe.</p>
                        <div hidden data-controls>
                            <p class="mt-2 text-sm font-semibold" data-names></p>
                            <p class="my-2 text-sm">Use a mesma data, forma e conta para todos os selecionados. Cada ficha gera uma entrada no financeiro.</p>
                            <div class="grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-4">
                                <label>Data<input required type="date" name="paid_on" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}"></label>
                                <label>Forma<select name="method" required class="finance-select"><option value="">Selecione</option>
                                    @foreach(\App\Models\FinancialEntry::METHODS as $method)<option>{{ $method }}</option>@endforeach
                                </select></label>
                                <label>Destino<select name="account" required class="finance-select"><option value="">Selecione</option>
                                    @foreach(\App\Models\FinancialEntry::ACCOUNTS as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                                </select></label>
                                <button class="primary">Quitar selecionados</button>
                            </div>
                        </div>
                    </div>
                @endif
            </form>
        @empty
            <p class="dash-panel">Nenhuma ficha de equipe encontrada para esses filtros.</p>
        @endforelse
    </div>
    <script>
        document.querySelectorAll('[data-team-form]').forEach(form => {
            const controls = form.querySelector('[data-controls]');
            if (!controls) return;
            const total = form.querySelector('[data-total]');
            const initial = total.textContent;
            function update() {
                const checked = Array.from(form.querySelectorAll('input:checked'));
                const cents = checked.reduce((sum, box) => sum + Number(box.value), 0);
                controls.hidden = !checked.length;
                controls.querySelector('[data-names]').textContent = checked.map(box => box.dataset.person).join(' · ');
                total.textContent = checked.length ? 'Fichas selecionadas: ' + checked.length + ' · Total a registrar: ' + (cents/100).toLocaleString('pt-BR',{style:'currency', currency:'BRL'}) : initial;
            }
            form.addEventListener('change', update);
            window.addEventListener('pageshow', update);
            form.addEventListener('submit', event => {
                update();
                const destination = form.elements.account.selectedOptions[0].textContent;
                const details = [form.elements.team.value, total.textContent, form.elements.method.value, destination, form.elements.paid_on.value.split('-').reverse().join('/')];
                if (controls.hidden || !confirm(details.join(' · ') + '\nConfirmar recebimento e lançar no financeiro?')) event.preventDefault();
            });
        });
    </script>
</x-admin>
