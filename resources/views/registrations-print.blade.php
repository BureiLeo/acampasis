<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ $camp->name }}</title>
    @vite('resources/css/app.css')
    <style>
        @page { size: A4 portrait; margin: 14mm; }
        tr { break-inside: avoid; }
        th, td { padding: 7pt 4pt; border-bottom: 1px solid #cbd5d1; }
        @media print { body { font: 10pt Arial, sans-serif; } }
    </style>
</head>
<body class="bg-stone-100 text-forest print:bg-white">
<main class="mx-auto max-w-4xl bg-white p-4 sm:p-8 print:p-0!">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 print:hidden">
        <a class="dash-link" href="{{ request()->fullUrlWithoutQuery(['imprimir','page']) }}">← Voltar à busca</a>
        @if($registrations->isNotEmpty())
            <button type="button" class="primary" onclick="window.print()">Imprimir / Salvar PDF</button>
        @endif
    </div>
    <header class="mb-4 border-t-4 border-forest pt-4">
        <p class="text-sm font-semibold">{{ $camp->name }}</p>
        <h1 class="my-2 text-2xl font-semibold">{{ $title }}@if($type==='servo' && request()->boolean('coordenadores')) · Só coordenadores @endif</h1>
        @if($search!=='')<p class="wrap-anywhere">Busca por “{{ $search }}”</p>@endif
        <p class="text-sm text-muted">{{ $registrations->count() }} {{ $registrations->count()===1?'pessoa':'pessoas' }} · Emitida em {{ now()->format('d/m/Y H:i') }} · Uso interno</p>
    </header>
    @if($registrations->isEmpty())
        <p>Nenhum cadastro encontrado com esses filtros. Volte à busca para ajustá-los.</p>
    @else
        <table class="w-full text-left">
            <thead>
                <tr><th>Ficha</th><th>Nome</th><th>{{ ['todos'=>'Tribo / Equipe','campista'=>'Tribo','servo'=>'Equipe'][$type] }}</th><th class="text-center">Presença</th></tr>
            </thead>
            <tbody>
                @foreach($registrations as $entry)
                    <tr>
                        <td>#{{ $entry->id }}</td>
                        <td class="wrap-anywhere">{{ $entry->name }}</td>
                        <td>
                            @if($entry->profile==='campista')
                                <x-tribe-badge :color="$entry->tribeColor()" />
                            @else
                                {{ $entry->details['team']??'Equipe a definir' }}{{ $entry->coordinator?' · Coordenador':'' }}
                            @endif
                        </td>
                        <td><span class="mx-auto block size-4 rounded-sm border border-forest"></span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <script>window.addEventListener('load', () => window.print(), { once: true });</script>
    @endif
</main>
</body>
</html>
