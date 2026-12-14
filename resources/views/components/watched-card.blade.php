@props(['booking', 'seatCodes'])

@php
    $showtime = $booking->showtime;
    $film = $showtime->film;
    $shareText = 'Saya sudah menonton '.$film->title.' di '.$showtime->studio->cinema->name
        .' pada '.$showtime->startsAt()->translatedFormat('j F Y').' 🎬 #TikiTix';
@endphp

<div x-data="watchedCard(@js('watched-'.$booking->booking_code.'.png'))" class="flex flex-col"
     data-watched="{{ $booking->booking_code }}" data-share-text="{{ $shareText }}">
    {{-- Area yang dirender html2canvas --}}
    <article x-ref="card" class="relative overflow-hidden rounded-2xl bg-ink-950 text-white shadow-xl shadow-slate-900/20 ring-1 ring-white/10">
        <div class="relative aspect-[2/3] w-full">
            @if ($film->poster_url)
                <img src="{{ $film->poster_url }}" alt="Poster {{ $film->title }}" crossorigin="anonymous"
                     class="absolute inset-0 h-full w-full object-cover">
            @else
                <div class="absolute inset-0 flex items-center justify-center bg-gradient-to-br from-curtain-600 via-[#3b0a2a] to-ink-950 p-4 text-center">
                    <span class="font-display text-3xl uppercase leading-none tracking-wide">{{ $film->title }}</span>
                </div>
            @endif

            <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/20 to-transparent"></div>

            {{-- Stempel --}}
            <span class="absolute right-3 top-4 rotate-12 rounded-md border-2 border-curtain-400 bg-black/40 px-2 py-0.5 font-display text-lg uppercase tracking-[0.2em] text-curtain-400">
                Watched
            </span>

            <div class="absolute inset-x-0 bottom-0 p-3">
                <h3 class="font-display text-2xl uppercase leading-none tracking-wide">{{ $film->title }}</h3>
                <p class="mt-1 text-xs text-gray-200">{{ $showtime->startsAt()->translatedFormat('j F Y') }} · {{ $showtime->startsAt()->format('H:i') }}</p>
                <p class="text-xs text-gray-300">{{ $showtime->studio->cinema->name }} · {{ $showtime->studio->name }}</p>
                <p class="mt-1 text-xs font-semibold">Kursi {{ $seatCodes->implode(', ') }}</p>
                <p class="mt-2 border-t border-dashed border-white/20 pt-2 text-[10px] uppercase tracking-widest text-gold-300/80">TikiTix · {{ $booking->booking_code }}</p>
            </div>
        </div>
    </article>

    <div class="mt-2 flex flex-col gap-2" data-html2canvas-ignore>
        <button type="button" @click="share" :disabled="busy" data-share
                class="inline-flex items-center justify-center gap-1.5 rounded-full bg-gold-400 px-3 py-1.5 text-xs font-bold uppercase tracking-wider text-ink-950 transition hover:bg-gold-300 disabled:opacity-50">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8.7 13.3l6.6 3.4M15.3 7.3l-6.6 3.4M18 8a3 3 0 100-6 3 3 0 000 6zM6 15a3 3 0 100-6 3 3 0 000 6zm12 7a3 3 0 100-6 3 3 0 000 6z"/>
            </svg>
            Bagikan
        </button>
        <button type="button" @click="save" :disabled="busy"
                class="rounded-full border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 disabled:opacity-50">
            <span x-show="!busy">Simpan sebagai gambar</span>
            <span x-show="busy" x-cloak>Memproses…</span>
        </button>
    </div>
    <a href="{{ route('films.show', $film) }}#ulasan" class="mt-2 inline-flex items-center justify-center gap-1 text-xs font-semibold text-gold-700 hover:text-gold-600" data-review-link>
        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 1.5l2.6 5.3 5.9.9-4.25 4.1 1 5.85L10 14.9l-5.25 2.75 1-5.85L1.5 7.7l5.9-.9L10 1.5z"/></svg>
        Beri ulasan
    </a>
    <p x-show="info" x-text="info" x-cloak class="mt-1 text-xs text-slate-500" role="status"></p>
    <p x-show="error" x-text="error" x-cloak class="mt-1 text-xs text-rose-300" role="alert"></p>
</div>
