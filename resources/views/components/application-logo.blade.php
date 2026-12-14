{{-- Wordmark TikiTix: ikon sobekan tiket + tulisan. Atribut tambahan diteruskan ke pembungkus. --}}
@props(['compact' => false, 'light' => false])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2 select-none']) }} data-brand="tikitix">
    <svg viewBox="0 0 40 28" class="h-7 w-auto shrink-0" aria-hidden="true">
        <path fill="#F5B301" d="M4 2h32a2 2 0 0 1 2 2v6a4 4 0 0 0 0 8v6a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-6a4 4 0 0 0 0-8V4a2 2 0 0 1 2-2Z"/>
        <path stroke="#07070C" stroke-width="1.6" stroke-dasharray="2.2 2.2" d="M27 4.5v19"/>
        <path fill="#07070C" d="m14.5 9.5 6.5 4.5-6.5 4.5z"/>
    </svg>
    @unless ($compact)
        <span @class(['font-display text-2xl leading-none tracking-[0.12em]', 'text-white' => $light, 'text-navy-900' => ! $light])>TIKI<span @class(['text-gold-400' => $light, 'text-gold-600' => ! $light])>TIX</span></span>
    @endunless
</span>
