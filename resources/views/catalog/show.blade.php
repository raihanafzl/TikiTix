@php
    use App\Enums\FilmStatus;
    $selectClass = 'text-sm';
    $rupiah = fn (int $v) => 'Rp'.number_format($v, 0, ',', '.');
@endphp

<x-app-layout>
    {{-- Info film: latar poster diburamkan, teks putih --}}
    <section class="relative isolate overflow-hidden bg-navy-950 text-white" data-film-hero>
        <div class="absolute inset-0 -z-10" aria-hidden="true">
            <x-poster :film="$film" size="lg" class="h-full w-full scale-110 opacity-45 blur-2xl" />
            <div class="absolute inset-0 bg-gradient-to-r from-navy-950 via-navy-950/85 to-navy-950/40"></div>
        </div>

        <div class="mx-auto max-w-6xl px-4 pb-20 pt-6 sm:px-6 lg:px-8">
            <a href="{{ route('home', $film->status === FilmStatus::Upcoming ? ['tab' => 'upcoming'] : []) }}" class="text-sm text-slate-300 hover:text-white">&larr; Kembali ke daftar film</a>

            <div class="mt-6 flex flex-col gap-8 sm:flex-row sm:items-center">
                <div class="w-44 shrink-0 self-center overflow-hidden rounded-xl shadow-2xl ring-1 ring-white/20 sm:w-56 sm:self-auto">
                    <x-poster :film="$film" size="md" class="aspect-[2/3]" />
                </div>
                <div class="min-w-0">
                    <span @class([
                        'inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-bold uppercase tracking-widest',
                        'bg-curtain-500 text-white' => $film->status === FilmStatus::NowPlaying,
                        'bg-gold-400 text-ink-950' => $film->status === FilmStatus::Upcoming,
                    ])>{{ $film->status->label() }}</span>
                    <h1 class="mt-3 font-display text-5xl uppercase leading-[0.95] tracking-wide sm:text-6xl">{{ $film->title }}</h1>
                    <p class="mt-2 text-sm font-semibold uppercase tracking-wider text-slate-200">{{ $film->genre }} · {{ intdiv($film->duration_min, 60) }}j {{ $film->duration_min % 60 }}m</p>
                    <dl class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-slate-200">
                        <div><dt class="sr-only">Rating usia</dt><dd><span class="rounded border border-slate-300 px-1.5 text-xs font-semibold">{{ $film->rating }}</span></dd></div>
                        <span class="text-slate-500" aria-hidden="true">|</span>
                        <div><dt class="sr-only">Durasi</dt><dd>{{ $film->duration_min }} menit</dd></div>
                        <span class="text-slate-500" aria-hidden="true">|</span>
                        <div><dt class="inline text-slate-300">Rilis:</dt> <dd class="inline">{{ $film->release_date->translatedFormat('j F Y') }}</dd></div>
                    </dl>
                    @if ($reviewSummary['count'] > 0)
                        <a href="#ulasan" class="mt-3 inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-sm ring-1 ring-white/20 transition hover:bg-white/20" data-film-rating>
                            <x-star-rating :value="$reviewSummary['average']" />
                            <span class="font-bold text-white">{{ number_format($reviewSummary['average'], 1, ',', '') }}</span>
                            <span class="text-slate-300">({{ $reviewSummary['count'] }} ulasan)</span>
                        </a>
                    @endif
                    <p class="mt-4 max-w-2xl leading-relaxed text-slate-200"><span class="font-semibold text-white">Sinopsis:</span> {{ $film->synopsis }}</p>
                </div>
            </div>
        </div>
    </section>

    <div class="pb-8">
        <div class="mx-auto max-w-6xl space-y-6 px-4 sm:px-6 lg:px-8">
            {{-- Jadwal --}}
            <section id="jadwal" class="relative -mt-12 scroll-mt-28 space-y-5" aria-labelledby="judul-jadwal">
                <h2 id="judul-jadwal" class="sr-only">Jadwal Tayang</h2>

                @if ($film->status === FilmStatus::Upcoming)
                    <p class="panel p-6 text-slate-600">Segera tayang mulai {{ $film->release_date->translatedFormat('j F Y') }}. Jadwal akan diumumkan kemudian.</p>
                @else
                    {{-- Bar pilihan: bioskop, tipe studio, tanggal --}}
                    <div class="panel flex flex-col gap-3 p-3 shadow-lg lg:flex-row lg:items-stretch" data-schedule-bar>
                        <form method="GET" action="{{ route('films.show', $film) }}#jadwal" class="flex flex-1 flex-col gap-2 sm:flex-row sm:items-center">
                            @if ($selectedDate)
                                <input type="hidden" name="tanggal" value="{{ $selectedDate->toDateString() }}">
                            @endif
                            <label for="cabang" class="sr-only">Bioskop</label>
                            <select id="cabang" name="cabang" onchange="this.form.submit()" class="flex-1 border-0 bg-slate-50 font-semibold text-navy-900 {{ $selectClass }}">
                                <option value="">Semua bioskop</option>
                                @foreach ($cinemas as $cinema)
                                    <option value="{{ $cinema->id }}" @selected($filters->cinemaId === $cinema->id)>{{ $cinema->city }} – {{ $cinema->name }}</option>
                                @endforeach
                            </select>
                            <label for="tipe" class="sr-only">Tipe studio</label>
                            <select id="tipe" name="tipe" onchange="this.form.submit()" class="flex-1 border-0 bg-slate-50 font-semibold text-navy-900 {{ $selectClass }}">
                                <option value="">Semua tipe studio</option>
                                @foreach ($types as $type)
                                    <option value="{{ $type->value }}" @selected($filters->type === $type)>{{ $type->label() }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="sr-only focus:not-sr-only focus:rounded-md focus:bg-navy-800 focus:px-3 focus:py-2 focus:text-sm focus:text-white">Terapkan</button>
                        </form>

                        @if ($dates->isNotEmpty())
                            {{-- Pilihan tanggal --}}
                            <nav class="flex gap-1 overflow-x-auto lg:border-s lg:border-slate-200 lg:ps-3" aria-label="Pilih tanggal">
                                @foreach ($dates as $date)
                                    @php $active = $selectedDate && $date->isSameDay($selectedDate); @endphp
                                    <a href="{{ route('films.show', array_merge(['film' => $film], $filters->query(['tab' => null, 'q' => null, 'tanggal' => $date->toDateString()]))) }}#jadwal"
                                       @class([
                                           'w-16 shrink-0 rounded-lg px-1 py-1.5 text-center text-sm transition',
                                           'bg-navy-800 text-white' => $active,
                                           'text-slate-500 hover:bg-navy-50 hover:text-navy-900' => ! $active,
                                       ])
                                       @if ($active) aria-current="date" @endif>
                                        <span class="block text-[11px] uppercase">{{ $date->translatedFormat('M') }}</span>
                                        <span class="block text-lg font-bold leading-tight">{{ $date->translatedFormat('j') }}</span>
                                        <span class="block whitespace-nowrap text-[11px]">{{ $date->isToday() ? 'Hari ini' : $date->translatedFormat('D') }}</span>
                                    </a>
                                @endforeach
                            </nav>
                        @endif
                    </div>

                    @if ($dates->isEmpty())
                        <p class="panel p-6 text-slate-600">Tidak ada jadwal yang sesuai dalam 7 hari ke depan.</p>
                    @else
                        {{-- Jadwal per bioskop, dikelompokkan per studio --}}
                        <div class="space-y-4">
                            @foreach ($schedule as $group)
                                <div class="panel overflow-hidden" data-cabang="{{ $group['cinema']->id }}" x-data="{ buka: true }">
                                    <button type="button" @click="buka = ! buka" :aria-expanded="buka"
                                            class="flex w-full items-center justify-between gap-3 px-5 py-4 text-left">
                                        <span>
                                            <h3 class="text-lg font-bold text-navy-900">{{ $group['cinema']->name }}</h3>
                                            <span class="block text-xs text-slate-500">{{ $group['cinema']->city }} · {{ $group['cinema']->address }}</span>
                                        </span>
                                        <svg class="h-5 w-5 shrink-0 text-slate-400 transition" :class="buka || 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m18 15-6-6-6 6"/></svg>
                                    </button>

                                    <div x-show="buka" class="space-y-4 border-t border-slate-100 bg-slate-50/70 px-5 py-4">
                                        @foreach ($group['showtimes']->groupBy('studio_id') as $studioShowtimes)
                                            @php $studio = $studioShowtimes->first()->studio; @endphp
                                            <div data-studio="{{ $studio->id }}">
                                                <p class="text-sm">
                                                    <span class="font-bold uppercase text-navy-900">{{ $studio->type->label() }}</span>
                                                    <span class="text-slate-400">·</span>
                                                    <span class="text-slate-600">{{ $studio->name }}</span>
                                                    <span class="text-slate-400">·</span>
                                                    <span class="font-semibold text-gold-700">{{ $rupiah($studioShowtimes->first()->price()) }}</span>
                                                </p>
                                                <ul class="mt-2 flex flex-wrap gap-2">
                                                    @foreach ($studioShowtimes as $showtime)
                                                        <li>
                                                            <a href="{{ route('seats.show', $showtime) }}"
                                                               class="block rounded-md border border-slate-300 bg-white px-4 py-1.5 text-sm font-semibold text-navy-900 transition hover:border-navy-800 hover:bg-navy-800 hover:text-white focus:outline-none focus:ring-2 focus:ring-navy-700"
                                                               title="Selesai {{ $showtime->endsAt()->format('H:i') }}"
                                                               aria-label="Pilih kursi {{ $showtime->startsAt()->format('H:i') }} di {{ $studio->name }}">
                                                                {{ $showtime->startsAt()->format('H:i') }}
                                                            </a>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                @endif
            </section>

            @include('catalog._reviews')
        </div>
    </div>
</x-app-layout>
