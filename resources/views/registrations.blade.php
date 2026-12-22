<x-admin>
    <div class="mb-6 flex flex-wrap items-center gap-3">
        <h1 class="mr-auto text-3xl font-semibold tracking-tight">Inscrições</h1>
        @if($camp)
            <a class="dash-link" href="{{ route('quadrant.index',['edicao'=>$camp->id]) }}">Quadrante</a>
            @if(auth()->user()->can('manage-finance'))
                <a class="dash-link print:hidden" href="{{ route('finance.fees',['edicao'=>$camp->id]) }}">Pagamentos das fichas</a>
            @endif
            <a class="inline-flex items-center gap-2 rounded-xl border border-forest px-5 py-3 text-sm font-semibold hover:bg-white" href="{{ route('registrations.form',['edicao'=>$camp->id,'tipo'=>'servo']) }}"><x-icon name="plus"/> Novo servo</a>
            <a class="primary" href="{{ route('registrations.form',['edicao'=>$camp->id,'tipo'=>'campista']) }}"><x-icon name="plus"/> Novo campista</a>
        @endif
    </div>
    @if(!$camp)
        <section class="banner"><h2>Nenhuma edição disponível</h2><p class="mt-2">É preciso ter uma edição para salvar inscrições.</p>
            <a href="{{ route('registrations.form') }}" class="primary mt-5">Imprimir ficha em branco</a>
        </section>
    @else
        @if(session('status'))<p class="mb-4 rounded-xl bg-emerald-100 p-4" role="status">{{ session('status') }}</p>@endif
        <form class="mb-5" action="{{ route('registrations.index') }}">
            <label>Acampamento<select name="edicao" class="finance-select truncate" onchange="this.form.requestSubmit()">
                @foreach($camps as $option)<option value="{{ $option->id }}" @selected($option->is($camp))>{{ $option->name }} · {{ $option->starts_on->format('d/m/Y') }}</option>@endforeach
            </select></label>
            <noscript><button>Selecionar edição</button></noscript>
        </form>
        <div class="mb-6 grid grid-cols-3 gap-2 sm:gap-4">
            @foreach([''=>'Total','campista'=>'Campistas','servo'=>'Servos'] as $key=>$label)
                <a href="{{ route('registrations.index',['edicao'=>$camp->id,'tipo'=>$key]) }}" class="rounded-2xl border border-black/10 p-3 sm:p-5 {{ (request('tipo')??'')===$key?'bg-forest text-white':'bg-white hover:border-forest' }}">
                    <span class="text-sm">{{ $label }}</span>
                    <strong class="mt-2 block text-2xl">{{ $counts[$key]??array_sum($counts) }}</strong>
                </a>
            @endforeach
        </div>
        <section class="dash-panel mb-5">
            <h2>Links de inscrição por equipe</h2>
            <p class="mt-1 text-sm text-muted">Compartilhe o link de coordenadores apenas com quem vai coordenar. Nenhum link dá acesso ao painel.</p>
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                @foreach(\App\Models\Registration::INVITES as $kind=>$label)
                    <form class="min-w-0 rounded-xl border border-black/10 p-4" method="post" action="{{ route('registrations.invite',[$camp,$kind]) }}">
                        @csrf
                        <strong>{{ $label }}</strong>
                        @if(isset($links[$kind]))
                            <input aria-label="Link de {{ $label }}" readonly id="url-{{ $kind }}" value="{{ route('invite.show',[$camp,$links[$kind]]) }}" class="my-3 text-sm" onclick="this.select()">
                            <div class="flex flex-wrap items-center gap-3">
                                <button type="button" class="primary" onclick="const link=document.getElementById('url-{{ $kind }}');link.select();navigator.clipboard?.writeText(link.value).then(()=>this.textContent='Copiado!').catch(()=>this.textContent='Copie o texto selecionado')">Copiar link</button>
                                <button class="dash-link" name="action" value="generate" onclick="return confirm('Renovar e invalidar o link anterior?')">Renovar</button>
                                <button class="text-sm text-red-800" name="action" value="disable" onclick="return confirm('Desativar este link?')">Desativar</button>
                            </div>
                        @else
                            <button class="dash-link ml-4" name="action" value="generate">Gerar link</button>
                        @endif
                    </form>
                @endforeach
            </div>
        </section>
        <section class="dash-panel">
            <form action="{{ route('registrations.index') }}" class="mb-4 flex flex-wrap items-center gap-3">
                <input type="hidden" name="edicao" value="{{ $camp->id }}">
                <input type="hidden" name="tipo" value="{{ request()->string('tipo') }}">
                @if(request('tipo')!=='servo')
                    <x-tribe-filter />
                @endif
                @if(request('tipo')!=='campista')
                    <select class="finance-select mt-0! flex-1 basis-48" name="equipe" aria-label="Filtrar por equipe" onchange="this.form.requestSubmit()">
                        <option value="">Todas as equipes</option>
                        @foreach(\App\Models\Registration::TEAMS as $team)
                            <option @selected(request('equipe')===$team)>{{ $team }}</option>
                        @endforeach
                    </select>
                    <label class="flex items-center gap-2"><input class="m-0 size-4 accent-forest" type="checkbox" value="1" name="coordenadores" @checked(request()->boolean('coordenadores'))>Só coordenadores</label>
                @endif
                <input type="search" class="mt-0! flex-1 basis-48" placeholder="Buscar pelo nome" aria-label="Buscar pelo nome" name="busca" value="{{ request()->string('busca') }}">
                <button class="rounded-xl bg-forest px-5 py-3 text-sm font-semibold text-white">Buscar</button>
                @if(request()->anyFilled(['busca','tipo','coordenadores','equipe','tribo']))<a class="dash-link" href="{{ route('registrations.index',['edicao'=>$camp->id]) }}">Limpar</a>@endif
            </form>
            <p class="text-sm text-muted">{{ $registrations->total() }} {{ $registrations->total()===1?'inscrição encontrada':'inscrições encontradas' }}</p>
            <div class="divide-y divide-black/10">
                @forelse($registrations as $entry)
                    <a href="{{ route('registrations.edit',[$camp,$entry]) }}" class="flex flex-wrap items-center gap-3 py-4 text-sm hover:bg-stone-50">
                        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $entry->profile==='servo'?'bg-orange-100 text-orange-900':'bg-emerald-100 text-emerald-900' }}">{{ ucfirst($entry->profile) }}</span>
                        <div class="min-w-0 flex-1 basis-40 wrap-anywhere">
                            <strong class="text-base">{{ $entry->name }}</strong>
                            @if($entry->tribeColor())
                                <x-tribe-badge :color="$entry->tribeColor()" />
                            @endif
                            @if($entry->profile==='servo')
                                <p class="mt-1 font-semibold">{{ $entry->coordinator?'Coordenador · ':'' }}{{ $entry->details['team']??'Equipe a definir' }}{{ $entry->self_registered?' · Via link':'' }}</p>
                            @endif
                            <p class="mt-1 text-muted">#{{ $entry->id }} · Cadastrado em {{ $entry->created_at->format('d/m/Y') }}</p>
                        </div>
                        <span class="dash-link">Abrir ficha →</span>
                    </a>
                @empty
                    <p class="py-10 text-center text-muted">{{ array_sum($counts) ? 'Nenhum cadastro encontrado com esses filtros.' : 'Esta edição ainda não tem fichas cadastradas.' }}</p>
                @endforelse
            </div>
            {{ $registrations->links() }}
        </section>
    @endif
</x-admin>
