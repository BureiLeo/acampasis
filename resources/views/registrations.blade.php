<x-admin>
    <div class="mb-6 flex flex-wrap items-center gap-3">
        <h1 class="mr-auto text-3xl font-semibold tracking-tight">Inscrições</h1>
        @if($camp)
            @can('manage-quadrant')
            <a class="dash-link" href="{{ route('quadrant.index',['edicao'=>$camp->id]) }}">Quadrante</a>
            @endcan
            @if(auth()->user()->can('manage-finance'))
                <a class="dash-link print:hidden" href="{{ route('finance.fees',['edicao'=>$camp->id]) }}">Pagamentos das fichas</a>
                @if(($type??null)==='servo')
                    <a class="dash-link print:hidden" href="{{ route('finance.teams',['edicao'=>$camp->id,'equipe'=>request('equipe')]) }}">Pagamentos por equipe</a>
                @endif
            @endif
            @can('create-registration')
            <a class="inline-flex items-center gap-2 rounded-xl border border-forest px-5 py-3 text-sm font-semibold hover:bg-white" href="{{ route('registrations.form',['edicao'=>$camp->id,'tipo'=>'servo']) }}"><x-icon name="plus"/> Novo servo</a>
            <a class="primary" href="{{ route('registrations.form',['edicao'=>$camp->id,'tipo'=>'campista']) }}"><x-icon name="plus"/> Novo campista</a>
            @endcan
        @endif
    </div>
    @if(!$camp)
        <section class="banner"><h2>Nenhuma edição disponível</h2><p class="mt-2">É preciso ter uma edição para salvar inscrições.</p>
            @can('create-registration')
            <a href="{{ route('registrations.form') }}" class="primary mt-5">Imprimir ficha em branco</a>
            @endcan
        </section>
    @else
        @if(session('status'))<p class="mb-4 rounded-xl bg-emerald-100 p-4" role="status">{{ session('status') }}</p>@endif
        <form class="mb-5" action="{{ route('registrations.index') }}">
            <label>Acampamento<select name="edicao" class="finance-select truncate" onchange="this.form.requestSubmit()">
                @foreach($camps as $option)<option value="{{ $option->id }}" @selected($option->is($camp))>{{ $option->name }} · {{ $option->starts_on->format('d/m/Y') }}</option>@endforeach
            </select></label>
            <noscript><button>Selecionar edição</button></noscript>
        </form>
            @can('manage-invites')
        <details class="dash-panel mb-5" @if(session('status') && str_starts_with(session('status'),'Link ')) open @endif>
            <summary class="cursor-pointer font-semibold">Links de inscrição</summary>
            <p class="mt-1 text-sm text-muted">Compartilhe o link de coordenadores apenas com quem vai coordenar. Nenhum link dá acesso ao painel.</p>
            <div class="mt-4 grid gap-4 lg:grid-cols-3">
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
        </details>
            @endcan
        <section class="dash-panel">
            <form action="{{ route('registrations.index') }}" class="mb-4 flex flex-wrap items-center gap-3">
                <input type="hidden" name="edicao" value="{{ $camp->id }}">
                <fieldset class="mb-1 grid w-full min-w-0 grid-cols-3 gap-1 rounded-2xl bg-stone-100 p-1">
                    <legend class="sr-only">Pesquisar em</legend>
                    @foreach(['todos'=>'Todos','campista'=>'Campistas','servo'=>'Equipe'] as $key=>$label)
                        <label class="flex cursor-pointer flex-wrap items-center justify-center gap-1 rounded-xl px-1 py-3 text-center text-xs has-focus-visible:ring-2 sm:gap-3 sm:text-base {{ $type===$key?'bg-forest text-white':'hover:bg-white' }}">
                            <input type="radio" class="sr-only" name="tipo" value="{{ $key }}" @checked($type===$key) onchange="this.form.requestSubmit()">
                            {{ $label }}
                            <span class="rounded-full px-2 py-0.5 text-xs {{ $type===$key?'bg-white/20':'bg-white' }}">{{ $counts[$key]??array_sum($counts) }}</span>
                        </label>
                    @endforeach
                </fieldset>
                <input type="search" class="mt-0! flex-1 basis-64" placeholder="Nome ou nº da ficha" aria-label="Nome ou número da ficha" name="busca" value="{{ request()->string('busca') }}">
                @if($type==='campista')
                    <div class="flex flex-1 basis-48" onchange="this.closest('form').requestSubmit()"><x-tribe-filter /></div>
                @elseif($type==='servo')
                    <select class="finance-select mt-0! flex-1 basis-48" name="equipe" aria-label="Filtrar por equipe" onchange="this.form.requestSubmit()">
                        <option value="">Todas as equipes</option>
                        @foreach(\App\Models\Registration::TEAMS as $team)
                            <option @selected(request('equipe')===$team)>{{ $team }}</option>
                        @endforeach
                    </select>
                    <label class="flex items-center gap-2"><input class="m-0 size-4 accent-forest" type="checkbox" value="1" name="coordenadores" onchange="this.form.requestSubmit()" @checked(request()->boolean('coordenadores'))>Só coordenadores</label>
                @endif
                <button class="rounded-xl bg-forest px-5 py-3 text-sm font-semibold text-white">Buscar</button>
            @can('print-list')
                <button type="submit" name="imprimir" value="1" formtarget="_blank" class="inline-flex items-center gap-2 rounded-xl border border-forest px-4 py-3 text-sm font-semibold hover:bg-stone-50">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M6 9V3h12v6M6 17H3V9h18v8h-3M6 14h12v7H6zM16 11.5h2"/></svg>
                    Imprimir lista
                </button>
            @endcan
                @if(request()->filled('busca') || ($type==='servo' && request()->anyFilled(['coordenadores','equipe'])) || ($type==='campista' && request()->filled('tribo')))<a class="dash-link" href="{{ route('registrations.index',['edicao'=>$camp->id,'tipo'=>$type]) }}">Limpar</a>@endif
            </form>
            <p class="text-sm text-muted">{{ $registrations->total() }} {{ $registrations->total()===1?'inscrição encontrada':'inscrições encontradas' }}</p>
            <div class="divide-y divide-black/10">
                @forelse($registrations as $entry)
                    <a @can('edit-registration') href="{{ route('registrations.edit',[$camp,$entry]) }}" @endcan class="flex flex-wrap items-center gap-3 py-4 text-sm hover:bg-stone-50">
                        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $entry->profile==='servo'?'bg-orange-100 text-orange-900':'bg-emerald-100 text-emerald-900' }}">{{ ucfirst($entry->profile) }}</span>
                        <div class="min-w-0 flex-1 basis-40 wrap-anywhere">
                            <strong class="text-base">{{ $entry->name }}</strong>
                            @if($entry->profile==='campista' && $entry->self_registered)<span class="text-sm text-muted"> · Via link</span>@endif
                            @if($entry->tribeColor())
                                <x-tribe-badge :color="$entry->tribeColor()" />
                            @endif
                            @if($entry->profile==='servo')
                                <p class="mt-1 font-semibold">{{ $entry->coordinator?'Coordenador · ':'' }}{{ $entry->details['team']??'Equipe a definir' }}{{ $entry->self_registered?' · Via link':'' }}</p>
                            @endif
                            <p class="mt-1 text-muted">#{{ $entry->id }} · Cadastrado em {{ $entry->created_at->format('d/m/Y') }}</p>
                        </div>
            @can('edit-registration')
                        <span class="dash-link">Abrir ficha →</span>
            @endcan
                    </a>
                @empty
                    <p class="py-10 text-center text-muted">{{ array_sum($counts) ? 'Nenhum cadastro encontrado com esses filtros.' : 'Esta edição ainda não tem fichas cadastradas.' }}</p>
                @endforelse
            </div>
            {{ $registrations->links() }}
        </section>
    @endif
</x-admin>
