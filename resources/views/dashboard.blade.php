<x-admin>
    @if(session('status'))
        <p role="status" class="mb-4 rounded-xl bg-emerald-100 p-3">{{ session('status') }}</p>
    @endif
    @if(!$camp)
        <section class="banner">
            <h1 class="text-3xl font-semibold">Nenhuma edição cadastrada</h1>
            <a class="primary mt-5" href="{{ route('camps.index') }}">Ver acampamentos</a>
        </section>
    @else
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-3xl font-semibold tracking-tight">Visão geral</h1>
            <form method="get" action="{{ route('dashboard') }}" class="flex min-w-0 max-w-full items-center gap-2">
                <select name="edicao" aria-label="Edição do acampamento" class="min-w-0 max-w-90 truncate rounded-xl border border-black/15 bg-white p-2.5 text-sm font-medium" onchange="this.form.requestSubmit()">
                    @foreach($camps as $option)
                        <option value="{{ $option->id }}" @selected($option->is($camp))>{{ $option->name }} · {{ $option->starts_on->format('d/m/Y') }}</option>
                    @endforeach
                </select>
                <noscript><button class="primary">Ver</button></noscript>
            </form>
        </div>
        <section class="banner dashboard-banner">
            <div class="relative sm:max-w-[60%]">
                <p class="mb-3 inline-flex items-center gap-2 rounded-full bg-[#ffdbad] px-3 py-1 text-sm font-semibold text-forest"><x-icon name="calendar" class="size-4"/>{{ $countdown }}</p>
                <h2 class="text-3xl! leading-tight wrap-anywhere">{{ $camp->name }}</h2>
                <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-sm text-emerald-50">
                    <p class="flex items-center gap-2"><x-icon name="calendar" class="size-4"/>{{ $camp->starts_on->format('d/m/Y') }} a {{ $camp->ends_on->format('d/m/Y') }}</p>
                    <p class="flex items-center gap-2 wrap-anywhere"><x-icon name="pin" class="size-4"/>{{ $camp->location }}</p>
                </div>
            </div>
        </section>
        <section class="dash-panel my-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2>Participantes</h2>
                @can('manage-counts')
                    <a class="dash-link" href="{{ route('registrations.index',['edicao'=>$camp->id]) }}">Ver inscrições →</a>
                    <button class="dash-link" data-open="counts">{{ is_null($camp->campers) ? 'Informar totais' : 'Atualizar totais' }}</button>
                @endcan
            </div>
            <div class="my-5 grid grid-cols-2 gap-4">
                @foreach(['Campistas'=>array_sum($counts)?$counts['campista']:$camp->campers, 'Servos'=>array_sum($counts)?$counts['servo']:$camp->volunteers] as $label=>$value)
                    <div class="border-l-3 border-[#a8c9ba] pl-3 first:border-[#ffab60]">
                        <p class="text-sm text-muted">{{ $label }}</p>
                        <p class="mt-1 text-2xl font-semibold">{{ $value ?? '—' }}</p>
                    </div>
                @endforeach
            </div>
            <p class="text-sm text-muted">
                @if(array_sum($counts))
                    Fichas cadastradas nesta edição.
                    @if(!is_null($camp->campers)) Totais manuais à parte · {{ $camp->campers }} campistas e {{ $camp->volunteers }} servos. @endif
                @else
                    {{ is_null($camp->campers) ? 'Sem dados de inscrições.' : 'Totais manuais' }}
                @endif
            </p>
            @if(array_diff_key($tribes,['pendente'=>true]))
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach([...array_keys(\App\Models\Registration::TRIBES),'pendente'] as $color)
                        @if(isset($tribes[$color]))
                            <a href="{{ route('registrations.index',['edicao'=>$camp->id,'tipo'=>'campista','tribo'=>$color]) }}" class="inline-flex items-center gap-1 text-sm font-semibold">
                                <x-tribe-badge :color="$color==='pendente'?null:$color" /> {{ $tribes[$color] }}
                            </a>
                        @endif
                    @endforeach
                </div>
            @endif
        </section>
        <div class="grid gap-5 @can('manage-finance') md:grid-cols-2 @endcan">
            <section class="dash-panel">
                <h2 class="flex items-center gap-3">Pendências <span class="rounded-full bg-[#ffead1] px-2.5 py-0.5 text-sm">{{ $pending }}</span></h2>
                <div class="mt-3 flex flex-wrap gap-3 text-sm">
                    <a class="dash-link" href="{{ route('tasks.index',['edicao'=>$camp->id]) }}">Abrir quadro →</a>
                    <a class="dash-link" href="{{ route('tasks.index',['edicao'=>$camp->id,'minhas'=>1]) }}">Minhas tarefas</a>
                    <span>{{ $tasks->count()-$pending }} concluídas · {{ $tasks->filter(fn($item)=>$item->overdue())->count() }} atrasadas</span>
                </div>
                @can('manage-tasks')
                    <form method="post" action="{{ route('tasks.store',$camp) }}" class="mt-4 flex items-end gap-2">
                        @csrf
                        <input class="mt-0! min-w-0" name="title" aria-label="Nova pendência" placeholder="Ex. Confirmar transporte" required maxlength="160" value="{{ old('title') }}">
                        <button aria-label="Adicionar pendência" class="primary px-3!"><x-icon name="plus"/></button>
                    </form>
                    @error('title','task') <p role="alert">{{ $message }}</p> @enderror
                @endcan
                <ul class="mt-3 divide-y divide-black/10">
                    @forelse($tasks as $task)
                        <li class="flex items-center justify-between gap-3 py-3 text-sm">
                            <a href="{{ route('tasks.index',['edicao'=>$camp->id,'tarefa'=>$task->id]) }}" class="wrap-anywhere hover:underline {{ $task->done ? 'text-muted line-through' : '' }}">{{ $task->title }} @if($task->due_on)<small class="block {{ $task->overdue()?'text-red-700':'' }}">{{ $task->due_on->format('d/m/Y') }}</small>@endif</a>
                            @can('manage-tasks')
                                <form method="post" action="{{ route('tasks.update',[$camp,$task]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="dash-link" name="done" value="{{ $task->done ? 0 : 1 }}">{{ $task->done ? 'Reabrir' : 'Concluir' }}</button>
                                </form>
                            @endcan
                        </li>
                    @empty
                        <li class="pt-3 text-sm text-muted">Nenhuma pendência cadastrada.</li>
                    @endforelse
                </ul>
            </section>
            @can('manage-finance')
                <section class="dash-panel">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2>Financeiro</h2>
                        <a class="dash-link" href="{{ route('finance.index',['edicao'=>$camp->id]) }}">Abrir financeiro →</a>
                    </div>
                    @if(!$summary['hasData'])
                        <p class="mt-5 text-sm text-muted">Sem dados financeiros. Registre as entradas e saídas no financeiro.</p>
                    @else
                        <dl class="mt-3 divide-y divide-black/10">
                            @foreach(['Recebido'=>$summary['income'],'Pago'=>$summary['expense'],'Saldo'=>$summary['balance']] as $label=>$amount)
                                <div class="flex flex-wrap justify-between gap-2 py-2 last:font-semibold">
                                    <dt>{{ $label }}</dt><dd class="{{ $amount<0 ? 'text-red-800' : '' }}">R$ {{ number_format($amount/100,2,',','.') }}</dd>
                                </div>
                            @endforeach
                        </dl>

                    @endif
                    <div class="mt-4 flex flex-wrap justify-between gap-3">
                        <button class="dash-link" data-open="finance">Ajustar valores iniciais</button>
                        <a class="dash-link" href="{{ route('finance.budget',['edicao'=>$camp->id]) }}">Custos e orçamento →</a>
                    </div>
                </section>
            @endcan
        </div>
        @can('manage-counts')
            <x-totals id="counts" title="Totais de participantes" :camp="$camp">
                <label>Campistas confirmados<input type="number" name="campers" required min="0" max="99999" value="{{ old('campers',$camp->campers) }}"></label>
                <label>Servos confirmados<input type="number" name="volunteers" required min="0" max="99999" value="{{ old('volunteers',$camp->volunteers) }}"></label>
            </x-totals>
        @endcan
        @can('manage-finance')
            <x-totals id="finance" title="Valores iniciais" :camp="$camp">
                @foreach(['income'=>'Total recebido','expense'=>'Total pago'] as $key=>$label)
                    @php($amount = $camp->{$key.'_cents'})
                    <label>{{ $label }} (R$)<input name="{{ $key }}" inputmode="decimal" placeholder="0,00" required value="{{ old($key,is_null($amount) ? '' : number_format($amount/100,2,',','.')) }}"></label>
                @endforeach
                <label>Saldo inicial em espécie (R$)
                    <input name="cash" inputmode="decimal" placeholder="Opcional" value="{{ old('cash',is_null($camp->opening_cash_cents) ? '' : number_format($camp->opening_cash_cents/100,2,',','.')) }}">
                </label>
                <p class="text-sm text-muted">O restante do saldo inicial vai para o banco. Informe 0 para colocar tudo no banco ou deixe em branco para classificar depois.</p>
            </x-totals>
        @endcan
    @endif
</x-admin>
