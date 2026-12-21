<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscrição · {{ $camp->name }}</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
    @fonts
</head>
<body class="bg-[#f6f7f3] text-forest">
<main class="mx-auto max-w-3xl px-4 py-7 sm:py-12">
    <div class="mb-6 flex items-center gap-2 text-xl font-semibold"><img src="/acampasis.svg" width="38" alt="">AcampaSis</div>
    <header class="banner">
        <p class="text-sm font-semibold text-orange-200">{{ $kind==='coordenador'?'Inscrição de coordenador de equipe':'Inscrição de servo' }}</p>
        <h1 class="my-2 text-3xl font-semibold tracking-tight wrap-anywhere">{{ $camp->name }}</h1>
        <p class="text-sm">{{ $camp->starts_on->format('d/m/Y') }} a {{ $camp->ends_on->format('d/m/Y') }} · {{ $camp->location }}</p>
    </header>
    @if($sent)
        <section class="dash-panel mt-5" role="status">
            <h2>Formulário recebido</h2>
            <p class="mt-2">Se já havia uma inscrição com esse CPF, ela foi mantida. Para corrigir dados ou mudar de função, fale com a Secretaria.</p>
        </section>
    @else
        <form method="post" action="{{ route('invite.submit',[$camp,$token]) }}" class="mt-5 grid gap-4" autocomplete="off">
            @csrf
            <input type="hidden" name="submission" value="{{ $values['submission']??Str::uuid() }}">
            @if($errors->any())
                <div class="rounded-xl bg-red-50 p-4 text-sm text-red-900" role="alert">
                    @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif
            <section class="dash-panel grid gap-4 sm:grid-cols-2">
                <h2 class="sm:col-span-2">Equipe e camiseta</h2>
                <label>Equipe em que vai servir
                    <select class="finance-select" name="team" required>
                        <option value="">Selecione a equipe</option>
                        @foreach(\App\Models\Registration::TEAMS as $team)<option @selected(($values['team']??'')===$team)>{{ $team }}</option>@endforeach
                    </select>
                </label>
                <label>Tamanho da camiseta
                    <select class="finance-select" name="shirt" required>
                        <option value="">Selecione o tamanho</option>
                        @foreach(\App\Models\Registration::SIZES as $size)<option @selected(($values['shirt']??'')===$size)>{{ $size }}</option>@endforeach
                    </select>
                </label>
                <label class="sm:col-span-2">Outro tamanho ou observação sobre a camiseta (opcional)<input name="shirt_notes" maxlength="180" value="{{ $values['shirt_notes']??'' }}"></label>
            </section>
            <section class="dash-panel grid gap-4 sm:grid-cols-2">
                <h2 class="sm:col-span-2">Seus dados</h2>
                @foreach(['name'=>['Nome completo','text'],'birth_date'=>['Data de nascimento','date'],'cpf'=>['CPF','text'],'sex'=>['Sexo','text'],'phone'=>['Telefone de contato','tel'],'external_phone'=>['Telefone para contato externo','tel']] as $key=>[$label,$type])
                    <label class="{{ in_array($key,['name','sex'])?'sm:col-span-2':'' }}">{{ $label }}
                        @if($key==='sex')
                            <select name="sex" class="finance-select" required>
                                <option value="">Selecione</option>
                                @foreach(['M'=>'Masculino','F'=>'Feminino'] as $code=>$option)
                                    <option @selected(in_array($values['sex']??'',[$code,$option],true))>{{ $option }}</option>
                                @endforeach
                            </select>
                        @else
                            <input required type="{{ $type }}" name="{{ $key }}" value="{{ $values[$key]??'' }}" maxlength="180"
                                @if($key==='cpf') data-mask="cpf" inputmode="numeric" placeholder="000.000.000-00" @endif
                                @if($type==='tel') data-mask="phone" placeholder="(00) 00000-0000" @endif
                                @if($type==='date') max="{{ today()->toDateString() }}" @endif>
                        @endif
                    </label>
                @endforeach
            </section>
            <p class="text-sm text-muted">A organização usará esses dados para a inscrição e o contato sobre o acampamento. Confira a equipe antes de enviar.</p>
            <button class="primary justify-center">Enviar inscrição como {{ $kind }}</button>
        </form>
    @endif
</main>
</body>
</html>
