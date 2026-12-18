@props(['name'])
<svg {{ $attributes->merge(['class'=>'size-5 shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
<path d="{{ [
    'wallet'=>'M20 8V5H5a2 2 0 0 0 0 4h16v11H5a2 2 0 0 1-2-2V7m18 5h-4a2 2 0 0 0 0 4h4',
    'dashboard'=>'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
    'check'=>'M5 12l4 4L19 6',
    'tent'=>'M2 20 14 3M22 20 10 3M2 20h20M8 20l4-7 4 7',
    'calendar'=>'M5 5h14q2 0 2 2v12q0 2-2 2H5q-2 0-2-2V7q0-2 2-2M3 10h18M8 3v4m8-4v4M8 14h1m3 0h1m3 0h1M8 17h1m3 0h1',
    'plus'=>'M12 5v14M5 12h14',
    'close'=>'M6 6l12 12M18 6 6 18',
    'menu'=>'M3 6h18M3 12h18M3 18h18',
    'help'=>'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0M9 9a3 3 0 1 1 4 3q-1 .4-1 2m0 3h.01',
    'next'=>'m9 6 6 6-6 6',
    'pin'=>'M20 10q0 5-8 12-8-7-8-12a8 8 0 1 1 16 0M15 10a3 3 0 1 1-6 0 3 3 0 1 1 6 0',
    'users'=>'M14 20v-2a5 5 0 0 0-5-5H7a5 5 0 0 0-5 5v2M12 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0M16 4a3 3 0 0 1 0 6m1 4q5 0 5 6',
    'search'=>'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0m-2 5 6 6',
][$name] }}"/>
</svg>
