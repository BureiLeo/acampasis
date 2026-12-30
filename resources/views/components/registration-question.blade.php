@props(['field','question','prompt','values'])
@php($choice=$field==='separate_from'?'has_contacts':'has_'.$field)
@php($answer=$values[$choice]??null)
<div class="grid gap-3">
    <label>{{ $question }} *
        <select class="finance-select" name="{{ $choice }}" data-followup="{{ $field }}" required>
            <option value="">Selecione</option>
            <option value="nao" @selected($answer==='nao')>Não</option>
            <option value="sim" @selected($answer==='sim')>Sim</option>
        </select>
        <span class="sheet-value hidden"></span>
    </label>
    <label>{{ $prompt }} *
        <input name="{{ $field }}" value="{{ $values[$field]??'' }}" maxlength="{{ $field==='separate_from'?2000:180 }}">
        <span class="sheet-value hidden"></span>
    </label>
</div>
