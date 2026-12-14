@props(['film', 'href'])

<a href="{{ $href }}" class="group block focus:outline-none" data-film-card>
    <div class="relative overflow-hidden rounded-xl ring-1 ring-white/10 transition duration-300 group-hover:-translate-y-1 group-hover:ring-gold-400/60 group-hover:shadow-glow group-focus-visible:ring-2 group-focus-visible:ring-gold-400">
        <x-poster :film="$film" size="sm" class="aspect-[2/3] transition duration-500 group-hover:scale-[1.03]" />

        <span class="absolute left-2 top-2 rounded-md bg-black/60 px-1.5 py-0.5 text-[10px] font-bold text-white ring-1 ring-white/20 backdrop-blur">{{ $film->rating }}</span>

        <div class="absolute right-2 top-2 flex flex-col items-end gap-1">
            @if ($film->status === \App\Enums\FilmStatus::Upcoming)
                <span class="rounded-md bg-gold-400 px-1.5 py-0.5 text-[10px] font-bold uppercase text-ink-950">Segera</span>
            @endif
            @if (($film->reviews_count ?? 0) > 0)
                <span class="inline-flex items-center gap-1 rounded-md bg-black/70 px-1.5 py-0.5 text-[11px] font-bold text-white ring-1 ring-white/15 backdrop-blur" data-card-rating>
                    <svg class="h-3 w-3 text-gold-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 1.5l2.6 5.3 5.9.9-4.25 4.1 1 5.85L10 14.9l-5.25 2.75 1-5.85L1.5 7.7l5.9-.9L10 1.5z"/></svg>
                    {{ number_format((float) $film->reviews_avg_rating, 1, ',', '') }}
                    <span class="sr-only">dari 5, {{ $film->reviews_count }} ulasan</span>
                </span>
            @endif
        </div>

        <div class="absolute inset-x-0 bottom-0 flex translate-y-full items-center justify-center bg-gradient-to-t from-black/90 to-transparent pb-3 pt-8 transition duration-300 group-hover:translate-y-0">
            <span class="rounded-full bg-gold-400 px-3 py-1 text-xs font-bold uppercase tracking-wider text-ink-950">
                {{ $film->status === \App\Enums\FilmStatus::Upcoming ? 'Lihat detail' : 'Beli tiket' }}
            </span>
        </div>
    </div>
    <div class="px-0.5 pt-3">
        <h3 class="font-semibold leading-snug text-white transition group-hover:text-gold-300">{{ $film->title }}</h3>
        <p class="mt-1 text-xs text-gray-400">{{ $film->genre }} · {{ $film->duration_min }} menit</p>
        @if ($film->status === \App\Enums\FilmStatus::Upcoming)
            <p class="mt-1 text-xs font-medium text-gold-300">Tayang {{ $film->release_date->translatedFormat('j F Y') }}</p>
        @endif
    </div>
</a>
