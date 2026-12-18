<x-admin>
    <form method="post" action="{{ route('camps.update',$camp) }}" class="mx-auto grid max-w-xl gap-5 rounded-2xl border border-black/10 bg-white p-6 sm:p-9">
        @csrf
        @method('PUT')
        <h1 class="text-2xl font-semibold">Editar acampamento</h1>
        <x-camp-fields :camp="$camp"/>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('camps.index') }}">Cancelar</a>
            <button class="primary">Salvar alterações</button>
        </div>
    </form>
</x-admin>
