{{-- Poster film. Bila belum ada gambar, tampil poster pengganti bergradien (warna stabil per film). --}}
@props(['film', 'size' => 'md'])

@php
    $hues = [[350, 20], [32, 8], [262, 300], [200, 235], [150, 180], [12, 330]];
    [$h1, $h2] = $hues[$film->id % count($hues)];
    $titleSize = ['xs' => 'text-sm', 'sm' => 'text-xl', 'md' => 'text-2xl sm:text-3xl', 'lg' => 'text-4xl sm:text-5xl'][$size] ?? 'text-2xl';
@endphp

<div {{ $attributes->merge(['class' => 'relative overflow-hidden bg-slate-100']) }}>
    @if ($film->poster_url)
        <img src="{{ $film->poster_url }}" alt="Poster {{ $film->title }}" class="h-full w-full object-cover" loading="lazy">
    @else
        <div @class(['flex h-full w-full flex-col justify-end', 'p-2' => $size === 'xs', 'p-4' => $size !== 'xs'])
             style="background: radial-gradient(120% 80% at 20% 10%, hsl({{ $h1 }} 70% 45% / .85), transparent 60%), linear-gradient(160deg, hsl({{ $h2 }} 60% 22%), #07070C 85%);">
            <div class="absolute inset-0 opacity-20 [background-image:repeating-linear-gradient(0deg,transparent_0_3px,rgba(255,255,255,.06)_3px_4px)]" aria-hidden="true"></div>
            <span class="relative font-display {{ $titleSize }} uppercase leading-[0.95] tracking-wide text-white drop-shadow-lg">{{ $film->title }}</span>
            @if ($size !== 'xs')
                <span class="relative mt-2 text-[10px] font-semibold uppercase tracking-[0.3em] text-white/60">TikiTix Pictures</span>
            @endif
        </div>
    @endif
</div>
