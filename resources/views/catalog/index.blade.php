@php
    use App\Enums\FilmStatus;
    $isNowPlaying = $filters->tab === FilmStatus::NowPlaying;
@endphp

<x-app-layout>
    @if ($heroFilms->isNotEmpty())
        {{-- Slider hero (model bioskop): film terlaris dulu, berganti otomatis --}}
        <section class="relative isolate overflow-hidden bg-navy-950 text-white" data-hero
                 x-data="{ aktif: 0, jumlah: {{ $heroFilms->count() }}, timer: null,
                           ke(i) { this.aktif = (i + this.jumlah) % this.jumlah },
                           mulai() { if (this.jumlah > 1) this.timer = setInterval(() => this.ke(this.aktif + 1), 6000) },
                           henti() { clearInterval(this.timer) } }"
                 x-init="mulai()" @mouseenter="henti()" @mouseleave="mulai()"
                 aria-roledescription="carousel" aria-label="Film pilihan">
            @foreach ($heroFilms as $hero)
                <div class="relative" data-hero-slide
                     @if (! $loop->first) x-cloak @endif
                     x-show="aktif === {{ $loop->index }}"
                     x-transition:enter="transition-opacity duration-700" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                     aria-roledescription="slide" aria-label="{{ $loop->iteration }} dari {{ $heroFilms->count() }}">
                    <div class="absolute inset-0 -z-10" aria-hidden="true">
                        <x-poster :film="$hero" size="lg" class="h-full w-full scale-110 opacity-50 blur-2xl" />
                        <div class="absolute inset-0 bg-gradient-to-r from-navy-950 via-navy-950/80 to-navy-950/20"></div>
                    </div>

                    <div class="mx-auto grid min-h-[380px] max-w-7xl items-center gap-8 px-4 py-12 sm:px-6 md:grid-cols-[1fr_auto] lg:min-h-[440px] lg:px-8 xl:px-16">
                        <div class="max-w-xl">
                            @if ($loop->first)
                                <h1 class="font-display text-5xl uppercase leading-[0.95] tracking-wide sm:text-6xl lg:text-7xl">{{ $hero->title }}</h1>
                            @else
                                <h2 class="font-display text-5xl uppercase leading-[0.95] tracking-wide sm:text-6xl lg:text-7xl">{{ $hero->title }}</h2>
                            @endif
                            <p class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm font-semibold uppercase tracking-wider text-slate-200">
                                <span>{{ $hero->genre }}</span>
                                <span class="text-slate-400">•</span>
                                <span>{{ intdiv($hero->duration_min, 60) }}j {{ $hero->duration_min % 60 }}m</span>
                                <span class="rounded border border-slate-300 px-1.5 text-xs">{{ $hero->rating }}</span>
                            </p>
                            <p class="mt-4 line-clamp-3 text-slate-300">{{ $hero->synopsis }}</p>
                            <div class="mt-6 flex flex-wrap gap-3">
                                <a href="{{ route('films.show', $hero) }}#jadwal" class="btn-gold">Pesan Sekarang</a>
                                <a href="{{ route('films.show', $hero) }}" class="inline-flex items-center rounded-full border border-white/70 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-white hover:text-navy-900">Detail Film</a>
                            </div>
                        </div>

                        <div class="hidden w-52 overflow-hidden rounded-xl shadow-2xl ring-1 ring-white/20 md:block lg:w-60">
                            <x-poster :film="$hero" size="md" class="aspect-[2/3]" />
                        </div>
                    </div>
                </div>
            @endforeach

            @if ($heroFilms->count() > 1)
                <button type="button" @click="ke(aktif - 1)" aria-label="Film sebelumnya"
                        class="absolute left-3 top-1/2 hidden h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/15 text-white ring-1 ring-white/30 backdrop-blur transition hover:bg-white/30 xl:flex">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6"/></svg>
                </button>
                <button type="button" @click="ke(aktif + 1)" aria-label="Film berikutnya"
                        class="absolute right-3 top-1/2 hidden h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/15 text-white ring-1 ring-white/30 backdrop-blur transition hover:bg-white/30 xl:flex">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6"/></svg>
                </button>
                <div class="absolute inset-x-0 bottom-4 flex justify-center gap-2">
                    @foreach ($heroFilms as $hero)
                        <button type="button" @click="ke({{ $loop->index }})" aria-label="Tampilkan {{ $hero->title }}"
                                class="h-2 rounded-full transition-all"
                                :class="aktif === {{ $loop->index }} ? 'w-6 bg-gold-400' : 'w-2 bg-white/50 hover:bg-white'"></button>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    <div class="scroll-mt-28 py-10" id="daftar-film">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <h2 class="font-display text-5xl tracking-wide text-navy-900">Pilih Film</h2>

                {{-- Tab --}}
                <nav class="mt-4 inline-flex gap-8" aria-label="Kategori film">
                    @foreach ([FilmStatus::NowPlaying, FilmStatus::Upcoming] as $tab)
                        <a href="{{ route('home', $tab === FilmStatus::NowPlaying ? array_filter(['q' => $filters->search]) : array_filter(['tab' => $tab->value, 'q' => $filters->search])) }}#daftar-film"
                           @class(['border-b-2 pb-1.5 text-lg font-bold transition',
                                   'border-navy-800 text-navy-800' => $filters->tab === $tab,
                                   'border-transparent text-slate-400 hover:text-navy-700' => $filters->tab !== $tab])
                           @if ($filters->tab === $tab) aria-current="page" @endif>
                            {{ $tab->label() }}
                        </a>
                    @endforeach
                </nav>
            </div>

            {{-- Pencarian & lokasi dipilih lewat header; di sini cukup info filter aktif + tombol hapus. --}}
            @if ($filters->search || $filters->hasScheduleFilters())
                @php $activeCinema = $filters->cinemaId ? $cinemas->firstWhere('id', $filters->cinemaId) : null; @endphp
                <div class="flex flex-wrap items-center justify-center gap-2 text-sm text-slate-600" data-active-filters>
                    @if ($filters->search)
                        <span class="rounded-full bg-navy-50 px-3 py-1">Hasil pencarian: <strong class="text-navy-900">“{{ $filters->search }}”</strong></span>
                    @endif
                    @if ($activeCinema)
                        <span class="rounded-full bg-navy-50 px-3 py-1">Bioskop: <strong class="text-navy-900">{{ $activeCinema->name }}</strong></span>
                    @endif
                    @if ($filters->date)
                        <span class="rounded-full bg-navy-50 px-3 py-1">Tanggal: <strong class="text-navy-900">{{ $filters->date->translatedFormat('D, j M') }}</strong></span>
                    @endif
                    @if ($filters->type)
                        <span class="rounded-full bg-navy-50 px-3 py-1">Studio: <strong class="text-navy-900">{{ $filters->type->label() }}</strong></span>
                    @endif
                    <a href="{{ route('home', $isNowPlaying ? [] : ['tab' => $filters->tab->value]) }}#daftar-film"
                       class="font-semibold text-navy-700 underline hover:text-navy-900" data-clear-filters>Hapus filter</a>
                </div>
            @endif

            {{-- Daftar film --}}
            @if ($films->isEmpty())
                <div class="panel flex flex-col items-center p-12 text-center text-slate-600">
                    <svg class="h-12 w-12 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.375 19.5h17.25m-17.25 0a1.125 1.125 0 0 1-1.125-1.125M3.375 19.5h1.5C5.496 19.5 6 18.996 6 18.375m-3.75.125v-13.5c0-.621.504-1.125 1.125-1.125h17.25c.621 0 1.125.504 1.125 1.125v13.5m-19.5 0V5.625M21 18.375V5.625M6 18.375V5.625m12 12.75V5.625"/></svg>
                    <p class="mt-3 font-semibold">Film tidak ditemukan.</p>
                    <p class="mt-1 text-sm text-slate-500">Coba ubah kata kunci atau filter yang dipilih.</p>
                </div>
            @else
                <div class="grid grid-cols-2 gap-x-5 gap-y-8 sm:grid-cols-3 lg:grid-cols-5">
                    @foreach ($films as $film)
                        <x-film-card :film="$film"
                                     :href="route('films.show', array_merge(['film' => $film], $filters->query(['tab' => null, 'q' => null])))" />
                    @endforeach
                </div>

                {{ $films->links() }}
            @endif
        </div>
    </div>
    @if ($bestSellers->isNotEmpty() || $topRated->isNotEmpty())
        <div class="mx-auto max-w-7xl space-y-10 px-4 pb-4 pt-6 sm:px-6 lg:px-8" data-recommendations>
            @if ($bestSellers->isNotEmpty())
                @include('catalog._recommendation-row', ['kind' => 'terlaris', 'films' => $bestSellers])
            @endif
            @if ($topRated->isNotEmpty())
                @include('catalog._recommendation-row', ['kind' => 'rating', 'films' => $topRated])
            @endif
        </div>
    @endif
</x-app-layout>
