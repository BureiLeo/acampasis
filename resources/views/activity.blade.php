<x-admin>
    <h1 class="text-3xl font-semibold tracking-tight">Histórico de atividades</h1>
    <p class="mt-2 mb-5 text-sm text-muted">Ações registradas desde a ativação do histórico. Horário de Brasília.</p>
    @if($errors->any())<p class="mb-3 text-red-800" role="alert">Confira os filtros informados.</p>@endif
    <form class="dash-panel mb-5 grid items-end gap-4 sm:grid-cols-2 xl:grid-cols-4" action="{{ route('activity.index') }}">
        <label>Usuário<select class="finance-select truncate" name="usuario">
            <option value="">Todos</option>
            <option value="0" @selected(request('usuario')==='0')>Sem login</option>
            @foreach($users as $user)<option value="{{ $user->id }}" @selected(request('usuario')===(string)$user->id)>{{ $user->name }} · #{{ $user->id }}</option>@endforeach
        </select></label>
        <label>Área<select class="finance-select" name="area">
            <option value="">Todas</option>
            @foreach($areas as $area)<option @selected(request('area')===$area)>{{ $area }}</option>@endforeach
        </select></label>
        <label class="xl:col-span-2">Acampamento<select class="finance-select truncate" name="edicao">
            <option value="">Todas as edições</option>
            @foreach($camps as $camp)<option value="{{ $camp->id }}" @selected(request('edicao')===(string)$camp->id)>{{ $camp->name }}</option>@endforeach
        </select></label>
        <label>De<input type="date" name="inicio" value="{{ request()->string('inicio') }}"></label>
        <label>Até<input type="date" name="fim" value="{{ request()->string('fim') }}"></label>
        <label>Nº do registro<input type="number" min="1" name="registro" placeholder="Ex. 42" value="{{ request()->string('registro') }}"></label>
        <div class="flex items-center gap-4"><button class="primary">Filtrar</button><a class="dash-link" href="{{ route('activity.index') }}">Limpar</a></div>
    </form>
    <section class="dash-panel">
        <h2>{{ $logs->total() }} {{ $logs->total()===1?'atividade':'atividades' }}</h2>
        <div class="my-3 divide-y divide-black/10">
            @forelse($logs as $log)
                <article class="grid items-start gap-2 py-4 text-sm lg:grid-cols-4">
                    <div>
                        <time>{{ date('d/m/Y H:i:s',strtotime($log->created_at)) }}</time>
                        <p class="mt-1 font-semibold wrap-anywhere">{{ $log->actor }} @if($log->actor_id)· #{{ $log->actor_id }}@endif</p>
                    </div>
                    <span class="w-fit rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-forest">{{ $log->area }} @if($log->record_id)· #{{ $log->record_id }}@endif</span>
                    <div class="lg:col-span-2">
                        <strong>{{ $log->action }}</strong>
                        @if($log->summary)<p>{{ $log->summary }}</p>@endif
                        @if($log->camp_id)<p class="mt-1 text-xs text-muted">{{ $camps->find($log->camp_id)?->name ?? 'Edição removida' }} · #{{ $log->camp_id }}</p>@endif
                    </div>
                </article>
            @empty
                <p class="py-8 text-center text-muted">Nenhuma atividade encontrada.</p>
            @endforelse
        </div>
        {{ $logs->links() }}
    </section>
</x-admin>
