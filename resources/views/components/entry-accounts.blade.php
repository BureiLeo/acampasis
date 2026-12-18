@props(['accounts','campaigns'])
<label>Conta do lançamento
    <select name="account" class="mt-1 block w-full rounded-lg border border-black/20 p-3" required>
        <option value="">Selecione a conta</option>
        @foreach($accounts as $key=>$label)
            <option value="{{ $key }}" @selected(old('account')===$key)>{{ $label }}</option>
        @endforeach
    </select>
</label>
@if($campaigns->isNotEmpty())
    <label>Campanha (opcional)
        <select name="campaign_id" class="mt-1 block w-full rounded-lg border border-black/20 p-3">
            <option value="">Sem campanha</option>
            @foreach($campaigns as $item)
                <option value="{{ $item->id }}" @selected(old('campaign_id',request('campanha'))==$item->id)>{{ $item->name }}</option>
            @endforeach
        </select>
    </label>
@endif
