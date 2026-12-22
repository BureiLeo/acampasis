<select name="tribo" aria-label="Filtrar por tribo" class="finance-select mt-0! flex-1 basis-40">
    <option value="">Todas as tribos</option>
    @foreach(\App\Models\Registration::TRIBES as $color=>$hex)
        <option value="{{ $color }}" @selected(request('tribo')===$color)>Tribo {{ $color }}</option>
    @endforeach
    <option value="pendente" @selected(request('tribo')==='pendente')>Sem cor</option>
</select>
