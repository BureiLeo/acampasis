@props(['id','title','camp'])
<dialog id="{{ $id }}" aria-label="{{ $title }}" @if($errors->getBag($id)->any()) data-invalid @endif>
    <form method="post" action="{{ route('dashboard.'.$id,$camp) }}" class="grid gap-4">
        @csrf
        @method('PUT')
        <div class="flex justify-between"><h2>{{ $title }}</h2><button type="button" data-close aria-label="Fechar"><x-icon name="close"/></button></div>
        <p class="text-sm text-muted">{{ $camp->name }} · {{ $id === 'finance' ? 'Informe apenas valores anteriores ao uso da tesouraria. Eles serão somados aos lançamentos. Este ajuste substitui os valores iniciais anteriores.' : 'Os valores informados substituem os totais anteriores.' }}</p>
        @foreach($errors->getBag($id)->all() as $message)
            <p role="alert" class="text-sm text-red-800">{{ $message }}</p>
        @endforeach
        {{ $slot }}
        <button class="primary justify-center">Salvar totais</button>
    </form>
</dialog>
