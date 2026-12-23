@props(['values'])
<div class="grid items-start gap-4 sm:grid-cols-2">
    <x-registration-question field="previous_teams" question="Você já serviu em algum acampamento?" prompt="Em quais equipes? Separe os nomes com vírgulas." :values="$values" />
    <label>Você já fez o Retorno? *
        <select name="has_returned" class="finance-select" required>
            <option value="">Selecione</option>
            <option value="nao" @selected(($values['has_returned']??'')==='nao')>Não</option>
            <option value="sim" @selected(($values['has_returned']??'')==='sim')>Sim</option>
        </select>
        <span class="sheet-value hidden"></span>
    </label>
</div>
