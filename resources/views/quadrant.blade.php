<x-admin>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-3xl font-semibold tracking-tight">Quadrante</h1>
        @if($camp)
            <form action="{{ route('quadrant.index') }}" class="min-w-0 print:hidden">
                <select class="finance-select max-w-96 truncate" aria-label="Acampamento" name="edicao" onchange="this.form.requestSubmit()">
                    @foreach($camps as $option)<option value="{{ $option->id }}" @selected($option->is($camp))>{{ $option->name }}</option>@endforeach
                </select>
            </form>
            <p class="hidden print:block">{{ $camp->name }}</p>
        @endif
    </div>
    @if(session('status'))<p role="status" class="mb-4 rounded-xl bg-emerald-100 p-4">{{ session('status') }}</p>@endif
    @if($errors->any())<p role="alert" class="mb-4 rounded-xl bg-red-50 p-4 text-red-900">{{ $errors->first() }}</p>@endif
    @if(!$camp || $groups->isEmpty())
        <section class="dash-panel">Nenhum campista nesta edição. <a class="dash-link" href="{{ route('registrations.index',['edicao'=>$camp?->id]) }}">Ver inscrições →</a></section>
    @else
        <form id="quadrant" method="post" action="{{ route('quadrant.update',$camp) }}">
            @csrf @method('PUT')
            <section class="banner mb-5">
                <h2 class="text-xl font-semibold">{{ $groups->sum(fn($group)=>$group->count()) }} campistas · 8 tribos</h2>
                <p class="my-3 text-sm print:hidden">Sobrenomes iguais e vínculos informados devem ficar separados. A diferença máxima é de uma pessoa por tribo. As mudanças ficam na prévia até você salvar.</p>
                <div class="flex flex-wrap items-center gap-3 print:hidden">
                    <button class="primary" type="button" data-distribute="all">Distribuir todos</button>
                    <button class="rounded-xl border px-4 py-3 text-sm" type="button" data-distribute="free">Só os sem cor</button>
                    <button type="button" onclick="window.print()">Imprimir</button>
                </div>
            </section>
            @foreach($graph['errors'] as $id=>$message)
                <p class="mb-3 rounded-xl bg-orange-100 p-3 print:hidden">{{ $message }} @can('edit-registration')<a class="dash-link" href="{{ route('registrations.edit',[$camp,$id]) }}">Corrigir ficha</a>@endcan</p>
            @endforeach
            <p data-warning role="alert" class="mb-3 text-red-800 print:hidden"></p>
            <div class="sticky top-0 z-10 mb-4 flex flex-wrap items-center gap-3 rounded-xl bg-white p-3 shadow-sm print:hidden">
                <span class="mr-auto text-sm" aria-live="polite" data-summary></span>
                <a href="{{ route('quadrant.index',['edicao'=>$camp->id]) }}" class="dash-link">Descartar prévia</a>
                <button class="primary">Salvar quadrante</button>
            </div>
            <div class="grid items-start gap-4 lg:grid-cols-2 print:grid-cols-2">
                @foreach([''=>'#64748b']+$tribes as $color=>$hex)
                    <section data-tribe="{{ $color }}" class="min-w-0 break-inside-avoid rounded-2xl border border-black/10 bg-white p-4 {{ $color===''?'lg:col-span-2 print:col-span-2':'' }}" style="border-top:5px solid {{ $hex }}">
                        <h2 class="flex items-center gap-2 text-lg font-semibold">
                            <span class="size-4 rounded-full" style="background:{{ $hex }};print-color-adjust:exact"></span>
                            {{ $color===''?'Sem cor definida':'Tribo '.$color }}
                            <span class="ml-auto rounded-full bg-stone-100 px-3 text-sm" data-count>{{ count($groups[$color]??[]) }}</span>
                        </h2>
                        @if($color)
                            <div class="my-2 flex flex-wrap gap-4 text-sm print:hidden" data-saved-links>
                                <a class="dash-link" href="{{ route('registrations.index',['edicao'=>$camp->id,'tipo'=>'campista','tribo'=>$color]) }}">Inscrições →</a>
                                @can('manage-finance')
                                    <a class="dash-link" href="{{ route('finance.fees',['edicao'=>$camp->id,'tribo'=>$color]) }}">Pagamentos →</a>
                                @endcan
                            </div>
                        @endif
                        <div data-members class="mt-2 divide-y divide-black/10">
                            @foreach($groups[$color]??[] as $person)
                                <div class="flex items-center justify-between gap-2 py-2 text-sm print:py-1" data-member="{{ $person->id }}" data-peers="{{ json_encode($graph['edges'][$person->id]) }}">
                                    <span class="min-w-0 wrap-anywhere">{{ $person->name }} <small class="text-muted">#{{ $person->id }}</small>
                                        @if(!$color && !empty($person->details['tribe']))
                                            <small class="block text-muted" data-old>Anterior: {{ $person->details['tribe'] }}</small>
                                        @endif
                                    </span>
                                    <input type="hidden" name="placements[{{ $person->id }}][revision]" value="{{ $person->revision }}">
                                    <select name="placements[{{ $person->id }}][tribe]" aria-label="Tribo de {{ $person->name }}" class="rounded-lg border border-black/10 p-2 text-sm print:hidden">
                                        <option value="">Sem cor</option>
                                        @foreach($tribes as $choice=>$value)<option @selected($choice===$color)>{{ $choice }}</option>@endforeach
                                    </select>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        </form>
    @endif
</x-admin>
