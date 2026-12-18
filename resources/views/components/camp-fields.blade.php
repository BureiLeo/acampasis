@props(['camp'=>null])
@foreach($errors->all() as $error)
    <p class="text-sm text-red-800" role="alert">{{ $error }}</p>
@endforeach
<label>Nome do acampamento<input name="name" value="{{ old('name',$camp?->name) }}" maxlength="120" placeholder="Ex. Acampamento de Verão" required></label>
<label>Local<input name="location" value="{{ old('location',$camp?->location) }}" maxlength="150" placeholder="Sítio, chácara ou endereço" required></label>
<div class="grid gap-3 sm:grid-cols-2">
    <label>Início<input type="date" name="starts_on" value="{{ old('starts_on',$camp?->starts_on?->toDateString()) }}" required></label>
    <label>Término<input type="date" name="ends_on" value="{{ old('ends_on',$camp?->ends_on?->toDateString()) }}" required></label>
</div>
