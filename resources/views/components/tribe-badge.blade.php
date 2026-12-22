@props(['color'])
<span class="inline-flex items-center gap-2 rounded-full border border-black/10 bg-white px-3 py-1 text-xs font-semibold text-forest">
    <span class="size-3 shrink-0 rounded-full" style="background-color:{{ \App\Models\Registration::TRIBES[$color]??'#94a3b8' }};print-color-adjust:exact" aria-hidden="true"></span>
    {{ $color ? 'Tribo '.$color : 'Sem cor' }}
</span>
