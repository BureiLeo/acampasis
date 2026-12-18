<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $setup ? 'Primeiro acesso' : 'Entrar' }} • AcampaSis</title>
    <link rel="icon" href="/acampasis.svg">
    @vite('resources/css/app.css')
    @fonts
</head>
<body class="grid min-h-screen place-items-center bg-[#f6f7f3] p-4 text-forest">
    <main class="grid w-full max-w-4xl overflow-hidden rounded-3xl border border-black/10 bg-white shadow-lg md:grid-cols-[.9fr_1fr]">
        <section class="flex flex-col bg-forest text-white">
            <div class="flex items-center gap-3 p-6 text-3xl font-semibold tracking-tight md:p-10">
                <img src="/acampasis.svg" width="50" alt="">AcampaSis
            </div>
            <p class="px-10 text-xl text-emerald-50 max-md:hidden">Gestão de acampamentos</p>
            <img src="/serra.svg" alt="" class="mt-auto h-68 w-full object-cover object-right max-md:hidden">
        </section>
        <form method="post" action="{{ route($setup ? 'setup' : 'login.store') }}" class="grid gap-4 p-6 sm:p-10">
            @csrf
            <h1 class="text-3xl font-semibold tracking-tight">{{ $setup ? 'Primeiro acesso' : 'Entrar no painel' }}</h1>
            <p class="text-sm text-muted">{{ $setup ? 'Crie sua conta de administrador. Depois você poderá cadastrar os outros responsáveis.' : 'Use o e-mail e a senha da sua conta.' }}</p>
            @foreach($errors->all() as $message)
                <p role="alert" class="text-sm text-red-800">{{ $message }}</p>
            @endforeach
            @if($setup)
                <label>Nome<input name="name" value="{{ old('name') }}" autocomplete="name" required maxlength="120"></label>
            @endif
            <label>E-mail<input name="email" type="email" value="{{ old('email') }}" autocomplete="username" required maxlength="254"></label>
            @if($setup)
                <x-new-password/>
            @else
                <label>Senha<input name="password" type="password" autocomplete="current-password" required></label>
            @endif
            <button class="primary mt-2 justify-center">{{ $setup ? 'Criar conta e entrar' : 'Entrar' }}</button>
        </form>
    </main>
</body>
</html>
