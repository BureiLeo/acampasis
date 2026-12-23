<x-admin>
    <style>
        @media print {
            body:has(#shirts) aside, body:has(#shirts) header, #shirts.summary-only .names { display:none!important }
            body:has(#shirts) > div, main:has(#shirts) { margin:0; padding:0 }
            #shirts tr, #shirts article { break-inside:avoid }
        }
    </style>
    <div id="shirts" class="grid min-w-0 gap-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-3xl font-semibold tracking-tight">Camisetas</h1>
            @if($camp)
                <form class="min-w-0 print:hidden">
                    <select class="finance-select max-w-96 truncate" aria-label="Acampamento" name="edicao" onchange="this.form.requestSubmit()">
                        @foreach($camps as $option)<option value="{{ $option->id }}" @selected($option->is($camp))>{{ $option->name }}</option>@endforeach
                    </select>
                </form>
                <strong class="hidden print:block">{{ $camp->name }}</strong>
            @endif
        </div>
        @if(!$camp)
            <p class="dash-panel">Nenhum acampamento cadastrado.</p>
        @else
            @if(session('status'))<p role="status" class="rounded-xl bg-emerald-100 p-3 print:hidden">{{ session('status') }}</p>@endif
            <form class="dash-panel grid gap-3 sm:grid-cols-2 xl:grid-cols-3 print:hidden">
                <input type="hidden" name="edicao" value="{{ $camp->id }}">
                <label>Nome<input name="nome" placeholder="Buscar participante" value="{{ $filters['nome'] }}"></label>
                @foreach(['tipo'=>['Perfil',['campista'=>'Campistas','servo'=>'Servos e coordenadores']], 'tamanho'=>['Tamanho',array_combine($sizes,$sizes)], 'situacao'=>['Entrega',['pendente'=>'Pendentes','entregue'=>'Entregues']]] as $key=>[$label,$options])
                    <label>{{ $label }}
                        <select class="finance-select" name="{{ $key }}">
                            <option value="">Todos</option>
                            @foreach($options as $value=>$title)<option value="{{ $value }}" @selected($filters[$key]===$value)>{{ $title }}</option>@endforeach
                        </select>
                    </label>
                @endforeach
                <label>Tribo ou equipe
                    <select class="finance-select" name="grupo">
                        <option value="">Todas</option>
                        @foreach($groups as $label=>$options)
                            <optgroup label="{{ $label }}">@foreach($options as $option)<option @selected($filters['grupo']===$option)>{{ $option }}</option>@endforeach</optgroup>
                        @endforeach
                    </select>
                </label>
                <div class="flex items-end gap-4"><button class="primary">Filtrar</button><a class="dash-link py-3" href="{{ route('shirts.index',['edicao'=>$camp->id]) }}">Limpar</a></div>
            </form>
            <section class="dash-panel">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-xl font-semibold">Resumo por tamanho</h2>
                    @if($rows->isNotEmpty())
                        <button class="dash-link print:hidden" onclick="document.getElementById('shirts').classList.add('summary-only'); window.print()">Imprimir resumo sem nomes</button>
                    @endif
                </div>
                <p class="mb-4 text-sm">{{ $rows->count() }} de {{ $total }} fichas · {{ $delivered }} {{ $delivered===1?'entregue':'entregues' }} · <strong>{{ $rows->count()-$delivered }} {{ $rows->count()-$delivered===1?'pendente':'pendentes' }}</strong></p>
                @if($filters->filter()->isNotEmpty())
                    <p class="mb-3 rounded-lg bg-orange-50 p-2 text-sm">Resumo filtrado · {{ $filters->except('nome')->filter()->implode(' · ') }} {{ $filters['nome']!==''?' · Busca por nome':'' }}</p>
                @endif
                <table class="w-full text-right text-sm">
                    <thead><tr><th class="text-left">Tamanho</th><th>Campistas</th><th>Servos</th><th>Total</th></tr></thead>
                    <tbody>
                        @foreach($sizes as $size)
                            @if($batch=$bySize->get($size))
                                <tr class="border-t border-black/10">
                                    <th class="py-2 text-left">{{ $size }}</th><td>{{ $batch->where('type','campista')->count() }}</td><td>{{ $batch->where('type','servo')->count() }}</td><td class="font-semibold">{{ $batch->count() }}</td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                    <tfoot class="bg-emerald-50 font-semibold"><tr><th class="py-2 text-left">Total</th><td>{{ $rows->where('type','campista')->count() }}</td><td>{{ $rows->where('type','servo')->count() }}</td><td>{{ $rows->count() }}</td></tr></tfoot>
                </table>
                @if($bySize->has('Outro') || $bySize->has('Sem tamanho'))
                    <p class="mt-3 text-sm text-orange-900">Confira os tamanhos especiais ou ausentes na lista antes de fechar o pedido.</p>
                @endif
            </section>
            <section class="names dash-panel">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-xl font-semibold">Controle de entregas</h2>
                    @if($rows->isNotEmpty())<button class="dash-link print:hidden" onclick="window.print()">Imprimir lista filtrada</button>@endif
                </div>
                @forelse($rows as $row)
                    <article id="ficha-{{ $row['id'] }}" class="flex flex-wrap items-center gap-3 border-t border-black/10 py-3 text-sm">
                        <strong class="rounded-xl bg-emerald-50 px-3 py-2">{{ $row['size'] }}</strong>
                        <div class="min-w-0 flex-1 basis-48 wrap-anywhere">
                            <strong>{{ $row['name'] }}</strong> · #{{ $row['id'] }}
                            <div class="mt-1">
                                @if($row['type']==='campista')
                                    <x-tribe-badge :color="$row['group']==='Sem tribo'?null:$row['group']"/>
                                @else
                                    {{ $row['group'] }}
                                @endif
                                @if($row['note']) · {{ $row['note'] }} @endif
                            </div>
                        </div>
                        <span>{{ $row['date'] ? 'Entregue em '.$row['date']->format('d/m/Y H:i') : 'Pendente' }}</span>
                        <form method="post" class="print:hidden" action="{{ route('shirts.update',[$camp,$row['id']]) }}" @if($row['date']) onsubmit="return confirm('Desfazer esta entrega?')" @endif>
                            @csrf @method('PUT')
                            <button class="dash-link" name="delivered" value="{{ $row['date']?0:1 }}">{{ $row['date']?'Desfazer':'Marcar entrega' }}</button>
                        </form>
                    </article>
                @empty
                    <p>Nenhuma ficha encontrada. Confira os filtros ou selecione outra edição.</p>
                @endforelse
            </section>
            <script>window.addEventListener('afterprint', () => document.getElementById('shirts').classList.remove('summary-only'));</script>
        @endif
    </div>
</x-admin>
