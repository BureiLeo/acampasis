<x-admin>
    <a class="dash-link" href="{{ route('tasks.index',['edicao'=>$camp->id]) }}">← Voltar ao quadro</a>
    <h1 class="mt-4 text-3xl font-semibold wrap-anywhere">{{ $task->title ?: 'Nova tarefa' }}</h1>
    <p class="mt-2 mb-6 text-sm text-muted">{{ $camp->name }} · {{ $camp->starts_on->format('d/m/Y') }}</p>
    @if(session('status'))<p role="status" class="mb-3 rounded-lg bg-emerald-100 p-3">{{ session('status') }}</p>@endif
    @foreach($errors->all() as $message)<p role="alert" class="mb-3 text-red-800">{{ $message }}</p>@endforeach
    <div class="grid items-start gap-5 {{ $task->exists?'xl:grid-cols-[3fr_2fr]':'max-w-3xl' }}">
        <form method="post" class="dash-panel grid gap-5" action="{{ $task->exists?route('tasks.save',[$camp,$task]):route('tasks.create',$camp) }}">
            @csrf
            @if($task->exists) @method('PUT') @endif
            @if(!$task->exists && request('novo')==='camisetas')
                <input type="hidden" name="template" value="camisetas">
            @endif
            <input type="hidden" name="revision" value="{{ old('revision',$task->revision??0) }}">
            @if($manage)
                <label>Título<input name="title" maxlength="160" required value="{{ old('title',$task->title) }}"></label>
                <label>Descrição<textarea class="finance-select" name="description" rows="3" maxlength="4000">{{ old('description',$task->description) }}</textarea></label>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach(['phase'=>['Etapa',$phases,'antes'],'priority'=>['Prioridade',$priorities,'normal'],'team'=>['Equipe responsável',$teams,null]] as $field=>[$label,$options,$default])
                        <label>{{ $label }}<select name="{{ $field }}" class="finance-select">
                            @if($field==='team')<option value="">Sem equipe</option>@endif
                            @foreach($options as $key=>$name)<option value="{{ $key }}" @selected(old($field,$task->$field??$default)===$key)>{{ $name }}</option>@endforeach
                        </select></label>
                    @endforeach
                    <label>Prazo<input type="date" name="due_on" value="{{ old('due_on',$task->due_on?->format('Y-m-d')) }}"></label>
                </div>
                <fieldset>
                    <legend class="text-sm font-semibold">Responsáveis individuais</legend>
                    <p class="mt-1 mb-3 text-xs text-muted">As pessoas marcadas e todos do perfil escolhido acima poderão atualizar a tarefa e acessar os anexos.</p>
                    <div class="grid max-h-44 gap-2 overflow-y-auto sm:grid-cols-2">
                        @foreach($people->where('active',true) as $person)
                            <label class="flex items-center gap-2 wrap-anywhere"><input class="m-0 size-4 shrink-0 accent-forest" type="checkbox" name="assignees[]" value="{{ $person->id }}" @checked(in_array($person->id,(array)old('assignees',$task->assignees??[])))>{{ $person->name }}</label>
                        @endforeach
                    </div>
                </fieldset>
            @else
                <p class="whitespace-pre-line wrap-anywhere">{{ $task->description }}</p>
                <p>{{ $phases[$task->phase] }} · {{ $priorities[$task->priority] }} · {{ $task->due_on?->format('d/m/Y')??'Sem prazo' }}</p>
                <p>{{ $teams[$task->team]??'' }} {{ $people->only($task->assignees??[])->pluck('name')->implode(', ') }}</p>
            @endif
            @if($task->checklist)
                <fieldset class="grid gap-3 rounded-xl bg-[#f6f7f3] p-4">
                    <legend class="font-semibold">Checklist</legend>
                    @foreach($task->checklist as $item=>$checked)
                        <label class="flex items-start gap-3 wrap-anywhere"><input class="mt-0.5 size-4 shrink-0 accent-forest" name="checked[]" type="checkbox" value="{{ $loop->index }}" @checked($checked)>{{ $item }}</label>
                    @endforeach
                </fieldset>
            @endif
            @if($manage)
                <details @if(!$task->checklist) open @endif>
                    <summary class="dash-link cursor-pointer">Editar checklist</summary>
                    <label class="mt-3 block">Um item por linha<textarea class="finance-select" name="items" rows="5" maxlength="4000">{{ old('items',implode("\n",array_keys($task->checklist??[]))) }}</textarea></label>
                    <p class="mt-1 text-xs text-muted">Itens novos ou renomeados começam desmarcados.</p>
                </details>
            @endif
            <label>Situação<select class="finance-select" name="state">
                @foreach($states as $key=>$label)<option value="{{ $key }}" @selected(old('state',$task->state())===$key)>{{ $label }}</option>@endforeach
            </select></label>
            <button class="primary justify-center">{{ $task->exists?'Salvar alterações':'Criar tarefa' }}</button>
        </form>
        @if($task->exists)
            <section class="dash-panel">
                <h2>Comentários e histórico</h2>
                <form action="{{ route('tasks.comment',[$camp,$task]) }}" class="my-5 grid gap-3" method="post" enctype="multipart/form-data">
                    @csrf
                    <label>Comentário<textarea class="finance-select" name="comment" maxlength="2000" rows="3">{{ old('comment') }}</textarea></label>
                    <label>Anexo opcional · PDF, JPG ou PNG até 2 MB<input class="text-xs" type="file" name="file" accept=".pdf,.jpg,.jpeg,.png"></label>
                    <button class="rounded-xl bg-forest px-4 py-3 text-sm font-semibold text-white">Adicionar registro</button>
                    <small>Salve as alterações da tarefa antes de comentar.</small>
                </form>
                @foreach($events as $event)
                    <article class="border-t border-black/10 py-4 text-sm wrap-anywhere">
                        <strong>{{ $people->get($event->user_id)?->name }}</strong>
                        <time class="block text-xs text-muted">{{ date('d/m/Y H:i',strtotime($event->created_at)) }}</time>
                        <p class="mt-2 whitespace-pre-line">{{ $event->message }}</p>
                        @if($event->path)<a href="{{ route('tasks.download',[$camp,$task,$event->id]) }}" class="dash-link underline">Baixar anexo</a>@endif
                    </article>
                @endforeach
            </section>
        @endif
    </div>
</x-admin>
