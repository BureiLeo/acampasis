<x-admin>
    <form method="post" action="{{ $account->exists ? route('users.update',$account) : route('users.store') }}" class="mx-auto grid max-w-3xl gap-4 rounded-2xl border border-black/10 bg-white p-6 sm:p-9">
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
        <fieldset class="min-w-0 rounded-xl border border-black/10 p-4" data-permissions>
            <legend class="px-2 text-lg font-semibold">Permissões personalizadas</legend>
            <p class="text-sm text-muted">Valem em todas as edições. Permissões personalizadas continuam ao trocar de perfil. Só a Administração gerencia usuários e consulta o histórico.</p>
            <button type="button" class="dash-link my-3" data-restore>Restaurar padrão do perfil</button>
            @foreach(config('access.customizable') as $ability => $description)
                @if($ability==='manage-counts')
                    <h2 class="mt-4 font-semibold">Inscrições</h2>
                    <p class="mb-2 text-sm text-muted">Para cadastrar, abrir fichas, imprimir listas, gerenciar links ou acessar o Quadrante, permita também a consulta das listas.</p>
                @endif
                <label class="grid items-center gap-2 border-t border-black/10 py-3 sm:grid-cols-2">
                    <span>{{ $description }}</span>
                    <select name="permissions[{{ $ability }}]" data-roles="{{ implode(',',config('access.permissions.'.$ability)) }}" class="w-full rounded-lg border border-black/20 p-2">
                        @foreach(['inherit'=>'Padrão do perfil','allow'=>'Permitir','deny'=>'Bloquear'] as $mode=>$title)
                            <option value="{{ $mode }}" @selected(old('permissions.'.$ability,$account->permission_overrides[$ability] ?? 'inherit')===$mode)>{{ $title }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
        </fieldset>
        <script>
            (() => {
                const panel = document.querySelector('[data-permissions]');
                const role = panel.form.elements.role;
                const fields = panel.querySelectorAll('select');
                function refreshDefaults() {
                    fields.forEach(field => {
                        const allowed = field.dataset.roles.split(',').includes(role.value);
                        field.options[0].textContent = 'Perfil · ' + (allowed ? 'Permitido' : 'Bloqueado');
                    });
                }
                role.addEventListener('change', refreshDefaults);
                panel.querySelector('[data-restore]').addEventListener('click', () => {
                    fields.forEach(field => field.value = 'inherit');
                });
                refreshDefaults();
            })();
        </script>
        <div class="flex items-center justify-between">
            <a href="{{ route('users.index') }}">Cancelar</a>
            <button class="primary">Salvar usuário</button>
        </div>
    </form>
</x-admin>
