<x-admin>
    <div id="registration-sheet" class="mx-auto max-w-5xl">
        <a href="{{ route('registrations.index',['edicao'=>$camp?->id]) }}" class="dash-link mb-4 inline-block print:hidden">← Inscrições</a>
        <div class="mb-5 flex flex-wrap items-center justify-between gap-4 print:hidden">
            <div>
                <h1 class="text-3xl font-semibold tracking-tight">Ficha de inscrição</h1>
                <p class="mt-1 text-sm text-muted">{{ $registration ? 'Editar cadastro #'.$registration->id : ($camp ? 'Preencha e salve a ficha ou imprima em branco.' : 'Cadastre uma edição para salvar inscrições.') }}</p>
            </div>
            @if($registration?->tribeColor())
                <a class="print:hidden" href="{{ route('registrations.index',['edicao'=>$camp->id,'tipo'=>'campista','tribo'=>$registration->tribeColor()]) }}" title="Ver campistas desta tribo">
                    <x-tribe-badge :color="$registration->tribeColor()" />
                </a>
            @endif
            @if($registration && auth()->user()->can('manage-finance'))
                <a class="dash-link print:hidden" href="{{ route('finance.fees',['edicao'=>$camp->id,'ficha'=>$registration->id]) }}">Ver pagamento</a>
            @endif
            <button class="primary" data-sheet-print>
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M6 9V3h12v6M6 17H3V9h18v8h-3M6 14h12v7H6zM16 11.5h2"/></svg>
                Imprimir / Salvar PDF
            </button>
        </div>
        @if($errors->any())
            <div role="alert" class="mb-4 rounded-xl bg-red-50 p-4 text-sm text-red-900">
                @foreach($errors->all() as $message)<p>{{ $message }}</p>@endforeach
            </div>
        @endif
        <form id="sheet-fields" autocomplete="off" method="post" action="{{ $registration ? route('registrations.update',[$camp,$registration]) : route('registrations.store') }}">
        @csrf
        @if($registration)
            @method('PUT')
            <input type="hidden" name="revision" value="{{ $values['revision']??$registration->revision }}">
        @else
            <input type="hidden" name="submission" value="{{ $values['submission']??Str::uuid() }}">
        @endif
        <div class="mb-5 flex flex-wrap items-end gap-4 print:hidden">
            <label class="min-w-0 flex-1 basis-64">Acampamento
                <select id="sheet-edition" name="camp_id" required class="finance-select truncate">
                    @forelse($camps as $option)
                        <option value="{{ $option->id }}" @disabled($registration && !$option->is($camp)) @selected($option->is($camp))>{{ $option->name }} · {{ $option->starts_on->format('d/m/Y') }} a {{ $option->ends_on->format('d/m/Y') }}</option>
                    @empty
                        <option value="">Acampamento e data __________________________________</option>
                    @endforelse
                </select>
            </label>
            <fieldset class="flex rounded-xl border border-black/10 bg-white p-1">
                <legend class="sr-only">Tipo de inscrição</legend>
                @foreach(['campista'=>'Campista','servo'=>'Servo'] as $key=>$title)
                    <label class="cursor-pointer rounded-lg px-5 py-2 has-checked:bg-forest has-checked:text-white has-focus-visible:ring-2 has-disabled:cursor-not-allowed has-disabled:opacity-50">
                        <input class="sr-only" type="radio" name="profile" value="{{ $key }}" @disabled($registration && $role!==$key) @checked($role===$key)>{{ $title }}
                    </label>
                @endforeach
            </fieldset>
        </div>
        <article class="overflow-hidden rounded-2xl border border-black/10 bg-white">
            <div class="banner rounded-none!">
                <p class="text-xs font-semibold tracking-widest text-orange-200 uppercase print:hidden">Secretaria</p>
                <h2 class="mt-1"><span class="hidden print:inline">Ficha de inscrição · </span><span data-profile="campista">Campista</span><span data-profile="servo">Servo</span></h2>
                <p id="sheet-title" class="mt-1 text-sm wrap-anywhere"></p>
                <p data-profile="servo" class="mt-2 text-xs">* Campos obrigatórios para a equipe de trabalho</p>
                <p data-profile="campista" class="mt-2 text-xs">* Campos obrigatórios para campistas</p>
            </div>
                @foreach($sections as $heading=>$fields)
                    <section class="border-b border-black/10 p-5 sm:p-7" data-profile="{{ [1=>'campista',2=>'servo'][$loop->index]??'todos' }}">
                        <h3 class="mb-4 flex items-center gap-3 text-lg font-semibold">
                            <span class="rounded-lg bg-[#e9f2ed] px-2 py-1 text-sm">0{{ [1,2,2,3,4][$loop->index] }}</span>{{ $heading }}
                        </h3>
                        <div class="sheet-grid grid gap-4 sm:grid-cols-6">
                            @foreach($fields as $key=>[$label,$width])
                                @if($key==='address')
                                    <x-registration-address :values="$values" />
                                    @continue
                                @endif
                                @if($key==='previous_teams')
                                    <div class="sm:col-span-6" style="--span:6">
                                        <x-service-history :values="$values" :checklist="$checklist" />
                                    </div>
                                    @continue
                                @endif
                                @if(isset(\App\Http\Requests\RegistrationRequest::HEALTH[$key]) || $key==='separate_from')
                                    @php([$question,$prompt]=\App\Http\Requests\RegistrationRequest::HEALTH[$key]??[$label,'Nomes completos separados por vírgulas ou números das fichas com #'])
                                    <div class="sm:col-span-6" style="--span:6">
                                        @if($key==='allergies' && isset($values['allergies']) && !isset($values['has_allergies']))
                                            <p class="text-sm text-muted">O registro anterior reunia alergias e restrições alimentares. Confira os dados antes de salvar.</p>
                                        @endif
                                        <x-registration-question :field="$key" :question="$question" :prompt="$prompt" :values="$values" />
                                    </div>
                                    @continue
                                @endif
                                <label class="{{ [1=>'sm:col-span-1',2=>'sm:col-span-2',3=>'sm:col-span-3',4=>'sm:col-span-4',6=>'sm:col-span-6'][$width] }}" style="--span:{{ $width }}">
                                    @php($common = in_array($key,\App\Http\Requests\RegistrationRequest::COMMON,true))
                                    @php($mandatory = $common || ($checklist && in_array($key,\App\Http\Requests\RegistrationRequest::TEAM_CONTACT,true)) || in_array($key,\App\Http\Requests\RegistrationRequest::WORKERS,true))
                                    @php($camperRequired = $common || in_array($key,\App\Http\Requests\RegistrationRequest::CAMPERS,true))
                                    {{ $label }} @if($mandatory)<span data-profile="servo" class="text-red-700" aria-hidden="true">*</span>@endif
                                    @if($camperRequired)<span data-profile="campista" class="text-red-700" aria-hidden="true">*</span>@endif
                                    @if($key==='team')
                                        <select name="team" class="finance-select" data-servo-required @required($role==='servo')>
                                            <option value="">Selecione a equipe</option>
                                            @foreach(array_unique(array_filter([...\App\Models\Registration::TEAMS,$registration?->details['team']??null])) as $team)
                                                <option @selected(($values['team']??'')===$team)>{{ $team }}</option>
                                            @endforeach
                                        </select>
                                    @elseif($key==='sex')
                                        <select name="sex" class="finance-select" data-servo-required @required($role==='servo')>
                                            <option value="">Selecione</option>
                                            @foreach(['M'=>'Masculino','F'=>'Feminino'] as $code=>$option)
                                                <option @selected(in_array($values['sex']??'',[$code,$option],true))>{{ $option }}</option>
                                            @endforeach
                                        </select>
                                    @elseif($label==='Tamanho da camiseta')
                                        <select name="shirt" class="finance-select" data-servo-required data-common-required required>
                                            <option value="">Selecione</option>
                                            @foreach(\App\Models\Registration::SIZES as $size)<option @selected(($values[$key]??null)===$size)>{{ $size }}</option>@endforeach
                                        </select>
                                    @else
                                        <input type="{{ match($label){'E-mail'=>'email',default=>str_contains($label,'Telefone')?'tel':'text'} }}"
                                            name="{{ $key }}" value="{{ $values[$key]??'' }}"
                                            @if($common) data-common-required @endif
                                            @if($mandatory) data-servo-required @endif
                                            @if($camperRequired) data-camper-required @endif
                                            @required($role==='campista'?$camperRequired:$mandatory)
                                            @if($label==='CPF') data-mask="cpf" inputmode="numeric" placeholder="000.000.000-00" pattern="[0-9]{11}|[0-9]{3}\.[0-9]{3}\.[0-9]{3}\x2D[0-9]{2}" title="Digite os 11 números do CPF, com ou sem pontuação."
                                            @elseif($key==='birth_date') data-mask="birth" inputmode="numeric" placeholder="DD/MM/AAAA" maxlength="10"
                                            @elseif(str_ends_with($key,'phone')) data-mask="phone" placeholder="(00) 00000-0000"
                                            @else maxlength="180" @endif>
                                    @endif
                                    <span class="sheet-value hidden"></span>
                                </label>
                            @endforeach
                        </div>
                    </section>
                @endforeach
                <section class="bg-[#f6f8f6] p-5 sm:p-7">
                    <h3 class="mb-4 font-semibold">Uso da Secretaria</h3>
                    <label class="mb-4 block" data-profile="servo">Função na equipe
                        <select class="finance-select" name="coordinator">
                            <option value="0">Servo</option>
                            <option value="1" @selected($values['coordinator']??$registration?->coordinator)>Coordenador da equipe</option>
                        </select><span class="sheet-value hidden"></span>
                    </label>
                    <div class="sheet-grid grid gap-4 sm:grid-cols-6">
                        @foreach(['number'=>'Nº de inscrição','registered_on'=>'Data de inscrição','destination'=>'Destino'] as $key=>$label)
                            <label class="sm:col-span-2" style="--span:2">
                                @if($label==='Destino')
                                    <span data-profile="servo">Conferido por<input name="checked_by" value="{{ $values['checked_by']??'' }}" maxlength="180"><span class="sheet-value hidden"></span></span>
                                @else
                                    {{ $label }}
                                    <input name="{{ $key }}" value="{{ $values[$key]??'' }}" type="{{ $label==='Data de inscrição'?'date':'text' }}" maxlength="180">
                                    <span class="sheet-value hidden"></span>
                                @endif
                            </label>
                        @endforeach
                    </div>
                </section>
                <div class="hidden grid-cols-2 gap-10 pt-12 text-center text-xs print:grid">
                    <p class="border-t pt-2">Assinatura do participante</p>
                    <p class="border-t pt-2">Assinatura do responsável, se menor de idade</p>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-4 p-5 print:hidden">
                    <a class="dash-link" href="{{ route('registrations.index',['edicao'=>$camp?->id]) }}">Cancelar</a>
                    @unless($registration)
                        <button type="button" class="dash-link" id="clear-registration">Limpar ficha</button>
                    @endunless
                    @if($camp)<button type="submit" class="primary">{{ $registration?'Salvar alterações':'Salvar inscrição' }}</button>@endif
                </div>
        </article>
        </form>
    </div>
</x-admin>
