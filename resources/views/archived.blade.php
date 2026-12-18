<x-admin>
    <a class="dash-link" href="{{ route('camps.index') }}">← Voltar aos acampamentos</a>
    <h1 class="mt-6 text-3xl font-semibold">Edições arquivadas</h1>
    <p class="mt-2 mb-6 text-muted">Restaure uma edição para voltar a vê-la no dashboard e no calendário.</p>
    <div class="grid gap-4 xl:grid-cols-2">
        @forelse($camps as $camp)
            <article class="dash-panel wrap-anywhere">
                <p class="text-sm text-muted">{{ $camp->starts_on->format('d/m/Y') }} a {{ $camp->ends_on->format('d/m/Y') }}</p>
                <h2 class="my-2">{{ $camp->name }}</h2>
                <p>{{ $camp->location }}</p>
                <form method="post" action="{{ route('camps.restore',$camp) }}" class="mt-5">
                    @csrf
                    @method('PATCH')
                    <button class="primary">Restaurar edição</button>
                </form>
            </article>
        @empty
            <p>Nenhuma edição arquivada.</p>
        @endforelse
    </div>
</x-admin>
