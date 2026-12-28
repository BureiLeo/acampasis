@php($pageTitle = request()->routeIs('finance.*') ? 'Financeiro' : (request()->routeIs('dashboard') ? 'Dashboard' : (request()->routeIs('users.*') ? 'Usuários' : 'Acampamentos')))
@if(request()->routeIs('activity.index'))
    @php($pageTitle = 'Histórico de atividades')
@elseif(request()->routeIs('shirts.*'))
    @php($pageTitle = 'Camisetas')
@elseif(request()->routeIs('tasks.*'))
    @php($pageTitle = 'Tarefas')
@elseif(request()->routeIs('quadrant.*'))
    @php($pageTitle = 'Quadrante')
@elseif(request()->routeIs('registrations.*'))
    @php($pageTitle = 'Inscrições')
@endif
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }} • AcampaSis</title>
    <link rel="icon" href="/acampasis.svg">
    @vite(['resources/css/app.css','resources/js/app.js'])
    @fonts
</head>
<body class="min-h-screen bg-[#f6f7f3] text-forest">
<div id="overlay" hidden class="fixed inset-0 z-20 bg-black/40 lg:hidden"></div>
<aside id="sidebar" class="fixed inset-y-0 left-0 z-30 flex w-62 flex-col overflow-y-auto bg-[#103b33] px-4 py-6 text-white max-lg:hidden">
    <div class="flex items-center gap-2 px-2 text-[25px] font-semibold tracking-tight">
        <img src="/acampasis.svg" width="43" alt="">AcampaSis
        <button class="ml-auto lg:hidden" aria-label="Fechar menu" data-menu><x-icon name="close"/></button>
    </div>
    <nav class="mt-12 grid gap-2" aria-label="Administração">
        <p class="mb-2 px-4 text-[11px] font-semibold tracking-[.17em] text-[#a4bfb5] uppercase">Organização</p>
        <a class="nav-item" href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif><x-icon name="dashboard"/> Dashboard</a>
        <a class="nav-item" href="{{ route('camps.index') }}#edicoes" @if(request()->routeIs('camps.*')) aria-current="page" @endif><x-icon name="tent"/> Acampamentos</a>
        <a class="nav-item" href="{{ route('camps.index') }}#calendario"><x-icon name="calendar"/> Calendário</a>
        @can('manage-shirts')
            <a class="nav-item" href="{{ route('shirts.index') }}" @if(request()->routeIs('shirts.*')) aria-current="page" @endif>
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M8 3a4 4 0 0 0 8 0l7 4-3 5-3-2v11H7V10l-3 2-3-5z"/></svg>
                Camisetas
            </a>
        @endcan
        @can('manage-counts')
            <a class="nav-item" href="{{ route('registrations.index') }}" @if(request()->routeIs('registrations.*')) aria-current="page" @endif>
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 3H5v18h14V8l-5-5v5h5M8 12h8m-8 4h6"/></svg>
                Inscrições
            </a>
            @can('manage-quadrant')
            <a class="nav-item" href="{{ route('quadrant.index') }}" @if(request()->routeIs('quadrant.*')) aria-current="page" @endif>
                <svg class="size-5" viewBox="0 0 20 20" stroke="currentColor" fill="none" stroke-width="1.5" aria-hidden="true"><path d="M2 2h6v6H2zM12 2h6v6h-6zM2 12h6v6H2zM12 12h6v6h-6z"/></svg>
                Quadrante
            </a>
            @endcan
        @endcan
        <a class="nav-item" href="{{ route('tasks.index') }}" @if(request()->routeIs('tasks.*')) aria-current="page" @endif><x-icon name="check"/> Tarefas</a>
        @can('manage-finance')
            <a class="nav-item" href="{{ route('finance.index') }}" @if(request()->routeIs('finance.*') && !request()->routeIs('finance.teams')) aria-current="page" @endif><x-icon name="wallet"/> Financeiro</a>
            <a class="nav-item" href="{{ route('finance.teams') }}" @if(request()->routeIs('finance.teams')) aria-current="page" @endif><x-icon name="check"/> Pagamentos por equipe</a>
        @endcan
        @can('manage-users')
            <a class="nav-item" href="{{ route('activity.index') }}" @if(request()->routeIs('activity.index')) aria-current="page" @endif>
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 4v6h6M3 10a9 9 0 1 1 1 7M12 7v6l4 2"/></svg> Histórico
            </a>
            <a class="nav-item" href="{{ route('users.index') }}" @if(request()->routeIs('users.*')) aria-current="page" @endif><x-icon name="users"/> Usuários</a>
        @endcan
    </nav>
    <div class="mt-auto border-t border-white/15 pt-4">
        <button class="nav-item w-full" data-open="help"><x-icon name="help"/> Como usar</button>
        <div class="mt-3 border-t border-white/15 px-4 pt-4">
            <p class="wrap-anywhere font-semibold">{{ auth()->user()->name }}</p>
            <p class="text-sm text-emerald-100">{{ config('access.roles')[auth()->user()->role] }}</p>
            <div class="mt-4 flex justify-between gap-3 text-sm text-orange-200">
                <button data-open="credentials">Alterar senha</button>
                <form action="{{ route('logout') }}" method="post">@csrf<button>Sair</button></form>
            </div>
        </div>
    </div>
</aside>
<div class="lg:ml-62">
    <header class="flex h-18 items-center gap-3 border-b border-black/8 bg-white px-5 text-sm sm:px-9">
        <button data-menu class="lg:hidden" aria-controls="sidebar" aria-expanded="false" aria-label="Abrir menu"><x-icon name="menu"/></button>
        <span class="text-muted max-sm:hidden">Organização</span><x-icon name="next" class="size-4 text-muted max-sm:hidden"/>
        <span class="font-semibold" id="current">{{ $pageTitle }}</span>
        <span class="ml-auto flex items-center gap-2 text-muted"><x-icon name="calendar" class="size-4"/>{{ today()->translatedFormat('d \d\e F \d\e Y') }}</span>
    </header>
    <main class="mx-auto max-w-[1400px] p-4 sm:p-8 xl:p-10">{{ $slot }}</main>
</div>
<dialog id="help" aria-labelledby="help-title">
    <div class="flex justify-between"><h2 id="help-title">Como usar</h2><button data-close aria-label="Fechar"><x-icon name="close"/></button></div>
    @can('create-camp')
        <p class="mt-5">Em Acampamentos, clique em “Nova edição”. Informe nome, local e datas.</p>
    @endcan
    <p class="mt-3">Busque a edição pelo nome ou local e consulte as datas no calendário.</p>
</dialog>
<dialog id="credentials" aria-label="Alterar senha" @if($errors->passwordChange->any()) data-invalid @endif>
    <form method="post" action="{{ route('password.update') }}" class="grid gap-4">
        @csrf
        @method('PUT')
        <div class="flex justify-between"><h2>Alterar senha</h2><button type="button" data-close aria-label="Fechar"><x-icon name="close"/></button></div>
        @foreach($errors->passwordChange->all() as $message)
            <p role="alert" class="text-sm text-red-800">{{ $message }}</p>
        @endforeach
        <label>Senha atual<input name="current_password" type="password" autocomplete="current-password" required></label>
        <x-new-password/>
        <button class="primary justify-center">Salvar senha</button>
    </form>
</dialog>
</body>
</html>
