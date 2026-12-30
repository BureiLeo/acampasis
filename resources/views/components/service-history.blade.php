@props(['values','checklist'=>false])
<div class="grid items-start gap-4 sm:grid-cols-2">
    @if($checklist)
        <label>Você já serviu em algum acampamento? *
            <select name="has_previous_teams" class="finance-select" data-team-history required>
                <option value="">Selecione</option>
                <option value="nao" @selected(($values['has_previous_teams']??'')==='nao')>Não</option>
                <option value="sim" @selected(($values['has_previous_teams']??'')==='sim')>Sim</option>
            </select>
            <span class="sheet-value hidden"></span>
        </label>
    @else
        <x-registration-question field="previous_teams" question="Você já serviu em algum acampamento?" prompt="Em quais equipes? Separe os nomes com vírgulas." :values="$values" />
    @endif
    <label>Você já fez o Retorno? *
        <select name="has_returned" class="finance-select" required>
            <option value="">Selecione</option>
            <option value="nao" @selected(($values['has_returned']??'')==='nao')>Não</option>
            <option value="sim" @selected(($values['has_returned']??'')==='sim')>Sim</option>
        </select>
        <span class="sheet-value hidden"></span>
    </label>
    @if($checklist)
        <fieldset class="min-w-0 sm:col-span-2" data-previous-teams>
            <legend class="mb-2 text-sm font-semibold">Em quais equipes você já serviu? *</legend>
            <p class="mb-3 text-sm text-muted print:hidden">Marque todas as equipes em que já trabalhou.</p>
            <div class="grid gap-2 sm:grid-cols-2 print:hidden">
                @foreach(\App\Models\Registration::TEAMS as $team)
                    <label class="flex items-center gap-3 rounded-lg border border-black/10 p-3 has-checked:bg-emerald-50">
                        <input type="checkbox" class="size-5 shrink-0 accent-emerald-800" name="previous_teams[]" value="{{ $team }}" @checked(in_array($team,(array)($values['previous_teams']??[]),true))>
                        <span>{{ $team }}</span>
                    </label>
                @endforeach
            </div>
            <span class="hidden print:block" data-teams-print></span>
        </fieldset>
    @endif
</div>
