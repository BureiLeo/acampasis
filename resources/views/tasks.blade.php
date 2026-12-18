<x-admin>
    @if(!$camp)
        <section class="banner"><h1 class="text-3xl font-semibold">Tarefas</h1><p class="mt-3">Nenhuma edição disponível.</p></section>
    @else
        @php($base = ['edicao'=>$camp->id])
        @php($done = $tasks->where('done',true)->count())
        @php($progress = round(100*$done/max(1,$tasks->count())))
        <div class="mb-5 flex flex-wrap items-center gap-4">
            <h1 class="mr-auto text-3xl font-semibold tracking-tight">{{ $manage?'Quadro de tarefas':'Minhas tarefas' }}</h1>
            @if($manage)
                @if($camps->count()>1)
                    <button class="dash-link" data-open="copy">Importar de outra edição</button>
                    <dialog id="copy" aria-label="Importar tarefas">
                        <form class="grid gap-4" action="{{ route('tasks.copy',$camp) }}" method="post">
                            @csrf
                            <h2>Importar tarefas</h2>
                            <label>Edição de origem<select class="finance-select" required name="source">
                                @foreach($camps->except($camp->id) as $source)
                                    <option value="{{ $source->id }}">{{ $source->name }} · {{ $source->starts_on->format('d/m/Y') }}</option>
                                @endforeach
                            </select></label>
                            <p class="text-sm">As tarefas virão pendentes, com o prazo ajustado ao início desta edição. Mantemos a equipe e o checklist, sem marcações, pessoas, comentários ou anexos. Títulos já existentes serão ignorados.</p>
                            <div class="flex justify-between"><button type="button" data-close>Cancelar</button><button class="primary">Importar</button></div>
                        </form>
                    </dialog>
                @endif
                <a class="primary" href="{{ route('tasks.index',$base+['novo'=>1]) }}"><x-icon name="plus"/> Nova tarefa</a>
            @endif
        </div>
        @if(session('status'))<p role="status" class="mb-4 rounded-xl bg-emerald-100 p-4 wrap-anywhere">{{ session('status') }}</p>@endif
        <form class="mb-5 flex flex-wrap items-end gap-3" action="{{ route('tasks.index') }}">
            <label class="min-w-0 flex-1 basis-56">Edição<select class="finance-select truncate" name="edicao" onchange="this.form.requestSubmit()">
                @foreach($camps as $option)<option value="{{ $option->id }}" @selected($option->is($camp))>{{ $option->name }} · {{ $option->starts_on->format('d/m/Y') }}</option>@endforeach
            </select></label>
            <label>Etapa<select class="finance-select" name="fase"><option value="">Todas</option>
                @foreach($phases as $key=>$label)<option value="{{ $key }}" @selected(request('fase')===$key)>{{ $label }}</option>@endforeach
            </select></label>
            @if($manage)
                <label class="min-w-0 max-w-full">Responsável<select class="finance-select truncate sm:max-w-52" name="responsavel"><option value="">Todos</option>
                    @foreach($people as $person)<option value="{{ $person->id }}" @selected(request()->integer('responsavel')===$person->id)>{{ $person->name }}</option>@endforeach
                </select></label>
                <label class="flex items-center gap-2 py-3"><input class="m-0 size-4 accent-forest" type="checkbox" name="minhas" value="1" @checked(request()->boolean('minhas'))>Minhas tarefas</label>
            @endif
            <label class="flex items-center gap-2 py-3"><input type="checkbox" class="m-0 size-4 accent-forest" name="atrasadas" value="1" @checked(request()->boolean('atrasadas'))>Atrasadas</label>
            <button class="rounded-xl bg-forest px-4 py-3 text-sm font-semibold text-white">Filtrar</button>
            @if(request()->anyFilled(['fase','responsavel','minhas','atrasadas']))<a class="dash-link py-3" href="{{ route('tasks.index',$base) }}">Limpar</a>@endif
        </form>
        <div class="mb-6 flex flex-wrap items-center gap-5 rounded-2xl bg-forest p-5 text-white">
            <div class="min-w-48 flex-1">
                <div class="mb-2 flex justify-between text-sm"><span>{{ $done }} de {{ $tasks->count() }} concluídas</span><strong>{{ $progress }}%</strong></div>
                <div class="h-2 rounded-full bg-white/20"><div class="h-full rounded-full bg-orange-300" style="width:{{ $progress }}%"></div></div>
            </div>
            <p class="text-sm">{{ $tasks->filter(fn($item)=>$item->overdue())->count() }} atrasadas · {{ $tasks->filter(fn($item)=>!$item->done && $item->due_on?->between(today(),today()->addDays(6)))->count() }} com prazo nos próximos 7 dias</p>
        </div>
        @if($manage)
            <a class="mb-5 flex flex-wrap items-center gap-3 rounded-xl border border-orange-200 bg-orange-50 p-4 text-sm" href="{{ route('tasks.index',$base+['novo'=>'camisetas']) }}">
                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M8 3a4 4 0 0 0 8 0l6 4-3 5-2-1v10H7V11l-2 1-3-5z"/></svg>
                <strong>Camisetas · Secretaria</strong><span>Do orçamento à entrega, em 8 etapas</span><span class="dash-link ml-auto">Usar modelo →</span>
            </a>
        @endif
        <div class="grid items-start gap-4 md:grid-cols-3">
            @foreach($states as $key=>$label)
                @php($cards=$columns->get($key,collect()))
                <section class="min-w-0 rounded-2xl bg-[#e9eee9] p-3">
                    <h2 class="mb-3 flex items-center gap-2 px-1 text-base"><span class="size-2.5 rounded-full {{ ['pendente'=>'bg-slate-400','andamento'=>'bg-orange-400','feita'=>'bg-emerald-600'][$key] }}"></span>{{ $label }} <span class="ml-auto rounded-full bg-white px-2 text-sm">{{ $cards->count() }}</span></h2>
                    <div class="grid gap-3">
                        @forelse($cards as $item)
                            <a href="{{ route('tasks.index',$base+['tarefa'=>$item->id]) }}" class="grid min-w-0 gap-3 rounded-xl border border-black/5 bg-white p-4 text-sm wrap-anywhere shadow-sm hover:border-emerald-600">
                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
                                    {{ $phases[$item->phase] }}
                                    <span class="rounded-full px-2 py-1 font-semibold {{ ['alta'=>'bg-orange-100 text-orange-900','urgente'=>'bg-red-100 text-red-900'][$item->priority]??'bg-stone-100' }}">{{ $priorities[$item->priority] }}</span>
                                </div>
                                <strong class="text-base">{{ $item->title }}</strong>
                                <span>{{ collect([$teams[$item->team]??null])->merge($people->only($item->assignees??[])->pluck('name'))->filter()->implode(' · ') ?: 'Sem responsável' }}</span>
                                @if($item->checklist)
                                    @php($completed=count(array_filter($item->checklist)))
                                    <div class="text-xs">Checklist · {{ $completed }}/{{ count($item->checklist) }}
                                        <div class="mt-2 h-1.5 rounded-full bg-stone-100"><div class="h-full rounded-full bg-emerald-600" style="width:{{ 100*$completed/count($item->checklist) }}%"></div></div>
                                    </div>
                                @endif
                                <span class="flex items-center gap-2 border-t border-black/5 pt-3 text-xs {{ $item->overdue()?'font-semibold text-red-700':'text-muted' }}"><x-icon name="calendar" class="size-4"/> {{ $item->overdue()?'Atrasada · ':'' }}{{ $item->due_on?->format('d/m/Y')??'Sem prazo' }}</span>
                            </a>
                        @empty
                            <p class="rounded-xl border border-dashed border-black/15 p-6 text-center text-sm text-muted">Nenhuma tarefa</p>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>
    @endif
</x-admin>
