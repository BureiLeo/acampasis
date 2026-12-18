<x-admin>
    <section class="banner">
        <div class="relative">
            <h1 class="text-3xl font-semibold tracking-tight sm:text-[42px] sm:leading-tight" id="heading">Acampamentos</h1>
            <p class="mt-2 text-sm text-[#def0e8] sm:text-base" id="subtitle">Gerencie as edições do seu acampamento.</p>
            @can('create-camp')
                <button class="primary mt-6" data-open="create"><x-icon name="plus"/> Nova edição</button>
            @endcan
        </div>
    </section>
    @if(session('status'))
        <p role="status" class="mt-5 rounded-xl bg-emerald-100 p-4">{{ session('status') }}</p>
    @endif
    <section class="mt-8">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <h2 class="flex items-center gap-3"><span id="list-title">Suas edições</span><span id="count" class="rounded-full bg-[#e0ebe4] px-2.5 py-1 text-sm">{{ $camps->count() }}</span></h2>
            @can('create-camp')
                <a href="{{ route('camps.archived') }}" class="dash-link mr-auto">Arquivadas</a>
            @endcan
            <label class="relative w-full sm:w-65" id="search-box">
                <x-icon name="search" class="absolute top-3 left-3 size-4.5 text-muted"/>
                <input type="search" class="mt-0! bg-white pl-10!" placeholder="Buscar edição ou local" aria-label="Buscar edição ou local">
            </label>
            <div id="month-picker" hidden class="flex items-center gap-2">
                <button aria-label="Mês anterior" id="previous"><x-icon name="next" class="rotate-180"/></button>
                <input type="month" aria-label="Mês" class="mt-0! bg-white" value="{{ today()->format('Y-m') }}">
                <button aria-label="Próximo mês" id="next"><x-icon name="next"/></button>
            </div>
        </div>
        <div id="days" hidden class="mb-6 grid grid-cols-7 rounded-2xl border border-black/10 bg-white p-3 text-center text-sm"></div>
        <div class="grid gap-4 xl:grid-cols-2">
            @foreach($camps as $camp)
                <article data-start="{{ $camp->starts_on->toDateString() }}" data-end="{{ $camp->ends_on->toDateString() }}" class="rounded-2xl border border-black/10 bg-white p-6 wrap-anywhere">
                    <p class="flex items-center gap-2 text-sm text-[#487565]"><x-icon name="calendar"/>{{ $camp->starts_on->format('d/m/Y') }} – {{ $camp->ends_on->format('d/m/Y') }}</p>
                    <h3 class="my-3 text-xl font-semibold">{{ $camp->name }}</h3>
                    <p class="flex items-center gap-2"><x-icon name="pin"/>{{ $camp->location }}</p>

                    <a class="mt-4 inline-flex items-center font-semibold hover:underline" href="{{ route('dashboard',['edicao'=>$camp->id]) }}">Ver dashboard <x-icon name="next"/></a>
                    @can('create-camp')
                        <div class="mt-4 flex flex-wrap items-center gap-5 border-t border-black/10 pt-4">
                            <a href="{{ route('camps.edit',$camp) }}" class="dash-link">Editar</a>
                            <form method="post" action="{{ route('camps.archive',$camp) }}">
                                @csrf
                                @method('PATCH')
                                <button class="dash-link">Arquivar</button>
                            </form>
                            @can('delete-camp')
                                @if(!$camp->hasHistory())
                                    <button class="ml-auto text-sm font-semibold text-red-800" data-open="delete-{{ $camp->id }}">Excluir</button>
                                    <dialog id="delete-{{ $camp->id }}" aria-label="Excluir edição">
                                        <form method="post" action="{{ route('camps.destroy',$camp) }}">
                                            @csrf
                                            @method('DELETE')
                                            <h2>Excluir edição?</h2>
                                            <p class="my-5">A edição <strong>{{ $camp->name }}</strong> ({{ $camp->starts_on->format('d/m/Y') }}) será excluída permanentemente. Para guardar o histórico, use Arquivar.</p>
                                            <div class="flex flex-wrap justify-between gap-3">
                                                <button type="button" data-close autofocus>Cancelar</button>
                                                <button name="confirm" value="1" class="rounded-xl bg-red-800 px-4 py-3 text-sm font-semibold text-white">Excluir definitivamente</button>
                                            </div>
                                        </form>
                                    </dialog>
                                @else
                                    <span class="text-xs text-muted">O histórico desta edição impede a exclusão.</span>
                                @endif
                            @endcan
                        </div>
                    @endcan
                </article>
            @endforeach
        </div>
        <div id="empty" @if($camps->isNotEmpty()) hidden @endif class="rounded-2xl border border-black/10 bg-white px-5 py-12 text-center">
            <svg viewBox="0 0 150 94" class="mx-auto mb-4 w-35" aria-hidden="true">
                <circle fill="#eff4eb" cx="75" cy="50" r="44"/>
                <circle fill="#ffbd74" cx="94" cy="24" r="11"/>
                <path fill="#78a487" d="M30 78 43 51h-7l13-28 13 28h-7l13 27zm61 0 11-19h-5l12-22 13 22h-6l11 19z"/>
                <g stroke="#16493e" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round">
                    <path fill="#ffb66d" d="m44 79 27-46 19 1 24 45z"/>
                    <path fill="#ffe4b3" d="m44 79 27-46 26 46z"/>
                    <path fill="#16493e" d="m58 79 13-24 12 24z"/>
                    <path fill="none" d="m67 26 4 7 4-7M26 79h105m-89 7h12m37 0h25"/>
                </g>
            </svg>
            <h3 class="text-xl font-semibold" id="empty-title">Nenhuma edição cadastrada</h3>
            <p class="mt-2 text-sm text-muted" id="empty-hint">Crie a primeira edição para começar a organizar seu acampamento.</p>
            <button id="empty-action" class="mt-5 inline-flex items-center gap-1 font-semibold text-[#206958] hover:underline"><x-icon name="plus"/> Criar primeira edição</button>
        </div>
    </section>
    @can('create-camp')
    <dialog id="create" aria-labelledby="form-title" @if($errors->any()) data-invalid @endif>
        <form action="{{ route('camps.store') }}" method="post" class="grid gap-4">
            @csrf
            <div class="flex justify-between"><h2 id="form-title">Nova edição</h2><button type="button" data-close aria-label="Fechar"><x-icon name="close"/></button></div>
            <x-camp-fields/>
            <button class="primary justify-center">Criar edição</button>
        </form>
    </dialog>
    @endcan
</x-admin>
