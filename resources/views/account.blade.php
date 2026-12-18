<x-admin>
    <form method="post" action="{{ $account->exists ? route('users.update',$account) : route('users.store') }}" class="mx-auto grid max-w-xl gap-4 rounded-2xl border border-black/10 bg-white p-6 sm:p-9">
        @csrf
        @if($account->exists) @method('PUT') @endif
        <h1 class="text-2xl font-semibold">{{ $account->exists ? 'Editar usuário' : 'Novo usuário' }}</h1>
        @foreach($errors->all() as $message)
            <p role="alert" class="text-sm text-red-800">{{ $message }}</p>
        @endforeach
        <label>Nome<input name="name" value="{{ old('name',$account->name) }}" required maxlength="120"></label>
        <label>E-mail<input type="email" name="email" value="{{ old('email',$account->email) }}" required maxlength="254"></label>
        <label>Perfil em todas as edições
            <select name="role" class="mt-1 block w-full rounded-lg border border-black/20 p-3" required>
                @foreach(config('access.roles') as $key=>$label)
                    <option value="{{ $key }}" @selected(old('role',$account->role ?? 'equipe') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>Situação
            <select name="active" class="mt-1 block w-full rounded-lg border border-black/20 p-3">
                <option value="1">Ativo</option>
                <option value="0" @selected(!old('active',$account->active ?? true))>Inativo</option>
            </select>
        </label>
        <x-new-password :optional="$account->exists"/>
        <div class="flex items-center justify-between">
            <a href="{{ route('users.index') }}">Cancelar</a>
            <button class="primary">Salvar usuário</button>
        </div>
    </form>
</x-admin>
