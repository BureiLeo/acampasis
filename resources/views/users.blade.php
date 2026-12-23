<x-admin>
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl font-semibold tracking-tight">Usuários e acessos</h1>
        <a href="{{ route('users.create') }}" class="primary"><x-icon name="plus"/> Novo usuário</a>
    </div>
    <p class="my-5 text-muted">Os perfis valem para todas as edições. Desative uma conta para suspender o acesso.</p>
    @if(session('status'))
        <p role="status" class="mb-4 rounded-xl bg-emerald-100 p-4">{{ session('status') }}</p>
    @endif
    <section class="mb-5 divide-y divide-black/10 rounded-2xl border border-black/10 bg-white">
        @foreach($users as $user)
            <div class="flex flex-wrap items-center gap-4 p-5">
                <div class="min-w-0 flex-1 basis-52 wrap-anywhere">
                    <h2 class="text-base!">{{ $user->name }}</h2>
                    <p class="text-sm text-muted">{{ $user->email }}</p>
                </div>
                <span>{{ config('access.roles')[$user->role] ?? 'Sem perfil' }} @if($user->permission_overrides)<small class="block font-semibold text-emerald-800">Acesso personalizado</small>@endif</span>
                <span class="rounded-full bg-[#eef2eb] px-3 py-1 text-sm">{{ $user->active ? 'Ativo' : 'Inativo' }}</span>
                @if($user->is(auth()->user()))
                    <span class="text-sm text-muted">Você</span>
                @else
                    <a class="font-semibold underline" href="{{ route('users.edit',$user) }}">Editar acessos</a>
                @endif
            </div>
        @endforeach
    </section>
    {{ $users->links() }}
    <h2 class="mt-9 mb-4">Permissões por perfil</h2>
    <div class="grid gap-2">
        @foreach(config('access.roles') as $role=>$label)
            <div class="rounded-xl bg-white px-5 py-3">
                <strong>{{ $label }}</strong>
                <p class="text-sm text-muted">Consultar edições e calendário
                @if(in_array($role,config('access.permissions.create-camp'))) · Criar, editar, arquivar e restaurar edições @endif
                @if(in_array($role,config('access.permissions.delete-camp'))) · Excluir edições sem registros @endif
                @if(in_array($role,config('access.permissions.manage-users'))) · Gerenciar usuários @endif
                @if(in_array($role,config('access.permissions.manage-counts'))) · Atualizar participantes @endif
                @if(in_array($role,config('access.permissions.manage-tasks'))) · Gerenciar pendências @endif
                @if(in_array($role,config('access.permissions.manage-finance'))) · Consultar e atualizar financeiro @endif
                </p>
            </div>
        @endforeach
    </div>
</x-admin>
