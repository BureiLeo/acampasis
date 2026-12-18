@props(['camp','item'=>null])
@php($id = 'budget'.($item?->id ?? ''))
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" @if($errors->getBag($id)->any()) data-invalid @endif>
    <form class="grid gap-4" method="post" data-budget-form action="{{ $item ? route('finance.budget.update',[$camp,$item]) : route('finance.budget.store',$camp) }}">
        @csrf
        @if($item) @method('PUT') @endif
        <div class="flex justify-between">
            <h2 id="{{ $id }}-title">{{ $item ? 'Editar custo' : 'Novo custo' }}</h2>
            <button type="button" aria-label="Fechar" data-close><x-icon name="close"/></button>
        </div>
        <p class="text-sm text-muted">{{ $camp->name }} · Esta previsão não gera cobrança nem movimenta o saldo.</p>
        @foreach($errors->getBag($id)->all() as $error)
            <p class="text-sm text-red-800" role="alert">{{ $error }}</p>
        @endforeach
        @php($retry = $errors->getBag($id)->any())
        <label>Descrição<input name="description" maxlength="180" required placeholder="Ex. Almoço de sábado" value="{{ $retry ? old('description') : $item?->description }}"></label>
        <label>Categoria<input name="category" list="budget-categories" maxlength="80" required placeholder="Ex. Alimentação" value="{{ $retry ? old('category') : $item?->category }}"></label>
        <div class="grid grid-cols-2 gap-3">
            <label>Quantidade<input name="quantity" type="number" min="1" max="99999" required value="{{ $retry ? old('quantity') : ($item?->quantity ?? 1) }}"></label>
            <label>Valor unitário (R$)<input name="unit_price" inputmode="decimal" required placeholder="0,00" value="{{ $retry ? old('unit_price') : ($item ? number_format($item->unit_cents/100,2,',','.') : '') }}"></label>
        </div>
        <div class="flex flex-wrap justify-between gap-2 rounded-xl bg-[#eef4ef] p-4 font-semibold">
            Total previsto <output class="wrap-anywhere">—</output>
        </div>
        <button class="primary justify-center">Salvar custo</button>
    </form>
</dialog>
