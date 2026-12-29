@props(['values','external'=>false])
@foreach(['cep'=>'CEP','city'=>'Cidade e estado','address'=>'Rua ou logradouro','house_number'=>'Número da casa','neighborhood'=>'Bairro ou localidade','complement'=>'Complemento'] as $key=>$label)
    @php($mandatory=$external || !in_array($key,['cep','complement'],true))
    <label class="{{ $external?'':'sm:col-span-3' }}" style="--span:3">
        {{ $label }}@unless($mandatory) (opcional)@endunless @if($mandatory && !$external)*@endif
        <input name="{{ $key }}" value="{{ $values[$key]??'' }}" @required($mandatory)
            @if($key==='cep') autocomplete="postal-code" inputmode="numeric" maxlength="9" placeholder="00000-000" aria-describedby="cep-status"
            @elseif($key==='complement' && $external) maxlength="180" placeholder="Ex. Apto 12 ou Sem complemento"
            @elseif($key==='city') maxlength="180" placeholder="Ex. Candói - PR"
            @elseif($key==='house_number') maxlength="30" placeholder="Ex. 123 ou S/N"
            @else maxlength="180" @endif>
        <span class="sheet-value hidden"></span>
        @if($key==='complement' && $external)
            <span class="block text-sm text-muted">Se não houver complemento, escreva “Sem complemento”.</span>
        @endif
        @if($key==='cep')
            <span class="block text-sm text-muted print:hidden" id="cep-status" role="status">Digite o CEP para preencher a cidade e o estado automaticamente.</span>
        @endif
    </label>
@endforeach
