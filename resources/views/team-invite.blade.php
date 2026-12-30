<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $title = 'Inscrição · '.$camp->name;
        $profile = match ($kind) {
            'campista' => 'campista',
            'coordenador' => 'coordenador de equipe',
            default => 'servo',
        };
        $description = Str::limit("Preencha a ficha de inscrição de {$profile} para o {$camp->name} no AcampaSis.", 159, '…');
        $canonical = route('invite.show', [$camp, $token]);
        $image = asset('inscricoes.png');
        $alt = 'Ficha de inscrição do AcampaSis com uma barraca laranja entre pinheiros e montanhas.';
    @endphp
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ $canonical }}">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="AcampaSis">
    <meta property="og:locale" content="pt_BR">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ $image }}">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="{{ $alt }}">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $title }}">
    <meta name="twitter:description" content="{{ $description }}">
    <meta name="twitter:image" content="{{ $image }}">
    <meta name="twitter:image:alt" content="{{ $alt }}">

    @vite(['resources/css/app.css','resources/js/app.js'])
    @fonts
</head>
<body class="bg-[#f6f7f3] text-forest">
<main class="mx-auto max-w-3xl px-4 py-7 sm:py-12">
    <div class="mb-6 flex items-center gap-2 text-xl font-semibold"><img src="/acampasis.svg" width="38" alt="">AcampaSis</div>
    @php($camper=$kind==='campista')
    <header class="banner">
        <p class="text-sm font-semibold text-orange-200">{{ match($kind){'campista'=>'Inscrição de campista','coordenador'=>'Inscrição de coordenador de equipe',default=>'Inscrição de servo'} }}</p>
        <h1 class="my-2 text-3xl font-semibold tracking-tight wrap-anywhere">{{ $camp->name }}</h1>
        <p class="text-sm">{{ $camp->starts_on->format('d/m/Y') }} a {{ $camp->ends_on->format('d/m/Y') }} · {{ $camp->location }}</p>
    </header>
    @if($sent)
        <section class="dash-panel mt-5" role="status">
            <h2>Formulário recebido</h2>
            <p class="mt-2">Se já havia uma inscrição com esse CPF, ela foi mantida. Para corrigir dados ou mudar de função, fale com a Secretaria.</p>
        </section>
    @else
        <form @unless($camper) data-worker-invite @endunless method="post" action="{{ route('invite.submit',[$camp,$token]) }}" class="mt-5 grid gap-4" autocomplete="off">
            @csrf
            <p class="text-sm font-semibold">* Campo obrigatório. Preencha todos os campos exibidos.</p>
            <input type="hidden" name="submission" value="{{ $values['submission']??Str::uuid() }}">
            @if($errors->any())
                <div class="rounded-xl bg-red-50 p-4 text-sm text-red-900" role="alert">
                    @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif
            <section class="dash-panel grid gap-4 sm:grid-cols-2">
                <h2 class="sm:col-span-2">{{ $camper?'Seus dados':'01 · Dados pessoais' }}</h2>
                @php($fields=['name'=>['Nome completo','text'],'birth_date'=>['Data de nascimento (DD/MM/AAAA)','text'],'cpf'=>['CPF','text']]+($camper?[
                    'phone'=>['Telefone pessoal','tel'],
                    'community'=>['Paróquia','text'],
                    'favorite_food'=>['Comida favorita','text'],
                    'emergency_name'=>['Nome do contato de emergência','text'],
                    'emergency_phone'=>['Telefone de emergência','tel'],
                ]:['sex'=>['Sexo','text'],'phone'=>['Telefone de contato','tel'],'community'=>['Paróquia ou comunidade','text']]))
                @foreach($fields as $key=>[$label,$type])
                    <label class="{{ in_array($key,['name','sex'])?'sm:col-span-2':'' }}">{{ $label }} *
                        @if($key==='sex')
                            <select name="sex" class="finance-select" required>
                                <option value="">Selecione</option>
                                @foreach(['M'=>'Masculino','F'=>'Feminino'] as $code=>$option)
                                    <option @selected(in_array($values['sex']??'',[$code,$option],true))>{{ $option }}</option>
                                @endforeach
                            </select>
                        @else
                            <input required type="{{ $type }}" name="{{ $key }}" value="{{ $values[$key]??'' }}" maxlength="{{ $key==='birth_date'?10:180 }}"
                                @if($key==='cpf') data-mask="cpf" inputmode="numeric" placeholder="000.000.000-00" @endif
                                @if($type==='tel') data-mask="phone" placeholder="(00) 00000-0000" @endif
                                @if($key==='birth_date') data-mask="birth" inputmode="numeric" placeholder="DD/MM/AAAA" autocomplete="bday" @endif>
                        @endif
                    </label>
                @endforeach
            </section>
            <section class="dash-panel grid gap-4 sm:grid-cols-2">
                <h2 class="sm:col-span-2">Endereço</h2>
                <x-registration-address :values="$values" external />
            </section>
            <section class="dash-panel grid gap-4 sm:grid-cols-2">
                <h2 class="sm:col-span-2">{{ $camper?'Camiseta':'02 · Equipe e camiseta' }}</h2>
                @unless($camper)
                <label>Equipe em que vai servir *
                    <select class="finance-select" name="team" required>
                        <option value="">Selecione a equipe</option>
                        @foreach(\App\Models\Registration::TEAMS as $team)<option @selected(($values['team']??'')===$team)>{{ $team }}</option>@endforeach
                    </select>
                </label>
                @endunless
                <label class="{{ $camper?'sm:col-span-2':'' }}">Tamanho da camiseta *
                    <select class="finance-select" name="shirt" data-followup="shirt_notes" required>
                        <option value="">Selecione o tamanho</option>
                        @foreach(\App\Models\Registration::SIZES as $size)<option @selected(($values['shirt']??'')===$size)>{{ $size }}</option>@endforeach
                    </select>
                </label>
                <label class="sm:col-span-2">Se escolheu Outro, informe o tamanho *<input name="shirt_notes" maxlength="180" value="{{ $values['shirt_notes']??'' }}"></label>
                @unless($camper)
                    <div class="grid gap-4 sm:col-span-2">
                        <h2>Campista</h2>
                        <label>Qual foi seu acampamento? *
                            <input name="previous_camp" value="{{ $values['previous_camp']??'' }}" maxlength="180" required>
                        </label>
                        <x-service-history :values="$values" checklist />
                    </div>
                @endunless
            </section>
            @unless($camper)
                <section class="dash-panel grid gap-4 sm:grid-cols-2">
                    <h2 class="sm:col-span-2">03 · Contato de emergência</h2>
                    <label>Nome do contato de emergência *
                        <input required name="emergency_name" maxlength="180" value="{{ $values['emergency_name']??'' }}">
                    </label>
                    <label>Telefone de emergência *
                        <input required type="tel" name="emergency_phone" data-mask="phone" placeholder="(00) 00000-0000" value="{{ $values['emergency_phone']??'' }}">
                    </label>
                </section>
            @endunless
            <section class="dash-panel grid gap-4">
                <h2>Saúde e alimentação</h2>
                <p class="text-sm text-muted">A equipe usará essas respostas para organizar as refeições e os cuidados durante o acampamento.</p>
                @foreach(\App\Http\Requests\RegistrationRequest::HEALTH as $field=>[$question,$prompt])
                    <x-registration-question :field="$field" :question="$question" :prompt="$prompt" :values="$values" />
                @endforeach
            </section>
            @if($camper)
                <section class="dash-panel grid gap-4">
                    <h2>Amigos e parentes</h2>
                    <x-registration-question field="separate_from" question="Algum amigo próximo ou parente também vai participar como campista?" prompt="Nomes completos, separados por vírgulas" :values="$values" />
                </section>
            @endif
            <p class="text-sm text-muted">A organização usará esses dados para a inscrição e o contato sobre o acampamento. Confira os dados antes de enviar.</p>
            <button class="primary justify-center">Enviar inscrição como {{ $kind }}</button>
        </form>
    @endif
</main>
</body>
</html>
