{{--
    "Lihat dari Kursi (3D)": pratinjau sudut pandang ke layar dari kursi tertentu.
    Dipakai di dalam x-data halaman kursi (membaca selected/occupied/max/isOccupied milik induk).
    Konsep animasi diadaptasi dari prototipe tim frontend (Ilham); logika ada di resources/js/seat3d.js.
--}}
@props(['rows', 'film'])

@php
    $layout = [
        'rows' => $rows->map(fn ($items, $label) => [
            'label' => $label,
            'seats' => collect($items)->map(fn ($item) => [
                'id' => $item['seat']->id,
                'code' => $item['seat']->code,
                'number' => $item['seat']->number,
            ])->values(),
        ])->values(),
    ];
@endphp

<div x-data="seat3d(@js($layout))" data-seat-3d data-rows="{{ $rows->count() }}" data-seats="{{ $rows->flatten(1)->count() }}" data-row-labels="{{ $rows->keys()->implode(',') }}">
    <button type="button" x-on:click="show3d()"
            class="inline-flex items-center gap-2 rounded-full border border-navy-800 bg-white px-4 py-2 text-sm font-semibold text-navy-800 transition hover:bg-navy-800 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-navy-700"
            data-open-3d>
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3 3 7.5v9L12 21l9-4.5v-9L12 3Zm0 0v18m9-13.5-9 4.5-9-4.5"/></svg>
        Lihat dari kursi (3D)
    </button>

    <template x-teleport="body">
        <div x-show="open" x-cloak x-transition.opacity
             class="fixed inset-0 z-[60] flex items-center justify-center bg-navy-950/80 p-2 backdrop-blur-sm sm:p-6"
             x-on:keydown.escape.window="open && close3d()">
            <div x-ref="dialog" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="judul-3d"
                 x-on:keydown="onKey($event)"
                 class="flex max-h-full w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl focus:outline-none"
                 data-seat-3d-dialog>
                {{-- Kepala --}}
                <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-4 py-3 sm:px-6">
                    <div class="min-w-0">
                        <h2 id="judul-3d" class="font-display text-2xl tracking-wide text-navy-900">Pandangan dari Kursi</h2>
                        <p class="truncate text-sm text-slate-600" aria-live="polite" x-text="overview ? 'Tampilan seluruh studio dari belakang' : description"></p>
                    </div>
                    <button type="button" x-on:click="close3d()" class="rounded-full p-2 text-slate-500 hover:bg-slate-100 hover:text-navy-900" aria-label="Tutup pandangan 3D">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                {{-- Panggung 3D --}}
                <div x-ref="stage" class="relative h-[340px] select-none overflow-hidden bg-gradient-to-b from-navy-950 via-navy-900 to-ink-950 sm:h-[440px]"
                     :style="`perspective: ${perspective}px; perspective-origin: 50% 40%;`"
                     aria-hidden="true">
                    <div class="absolute left-1/2 top-1/2 h-0 w-0 [transform-origin:0_0_0] [transform-style:preserve-3d]" :style="worldStyle()">
                        {{-- Layar dengan poster film --}}
                        <div class="absolute left-0 top-0 overflow-hidden rounded-md bg-slate-200 shadow-[0_0_120px_30px_rgba(191,219,254,0.35)] [backface-visibility:hidden]" :style="screenStyle()">
                            @if ($film->poster_url)
                                <img src="{{ $film->poster_url }}" alt="" class="absolute inset-0 h-full w-full scale-110 object-cover opacity-80 blur-[2px]">
                            @endif
                            <div class="absolute inset-0 bg-gradient-to-t from-navy-950/70 via-transparent to-white/10"></div>
                            <p class="absolute inset-x-0 bottom-[8%] text-center font-display text-5xl uppercase tracking-wide text-white drop-shadow-lg">{{ $film->title }}</p>
                        </div>

                        {{-- Anak tangga tiap baris (lantai stadion) --}}
                        <template x-for="(row, r) in rows" :key="'lantai-' + row.label">
                            <div class="absolute left-0 top-0 border-t border-navy-700/60 bg-navy-900/90 transition-opacity duration-500" :style="stepStyle(r)"></div>
                        </template>

                        {{-- Kursi --}}
                        <template x-for="(row, r) in rows" :key="'baris-' + row.label">
                            <div class="absolute left-0 top-0 [transform-style:preserve-3d]">
                                <template x-for="(seat, c) in row.seats" :key="seat.id">
                                    <div class="absolute left-0 top-0 h-[62px] w-[52px] transition-opacity duration-500" :style="seatStyle(r, c)" :data-seat-3d-seat="seat.code">
                                        {{-- Kepala penonton lain di kursi yang terisi --}}
                                        <div x-show="seatState(seat.id) === 'terisi'" class="absolute -top-7 left-1/2 h-8 w-8 -translate-x-1/2 rounded-full bg-ink-950 ring-2 ring-navy-950"></div>
                                        <div class="absolute inset-x-0 top-0 h-[44px] rounded-t-2xl border border-black/30"
                                             :class="{
                                                'bg-curtain-600': seatState(seat.id) === 'tersedia',
                                                'bg-slate-600': seatState(seat.id) === 'terisi',
                                                'bg-gold-400': seatState(seat.id) === 'dipilih',
                                             }"></div>
                                        <div class="absolute inset-x-1 bottom-0 h-[18px] rounded-b-lg bg-black/50"></div>
                                        <span class="absolute inset-x-0 top-3 text-center text-[13px] font-bold text-white/80" x-text="seat.code"></span>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>

                    {{-- Label status kursi kamera --}}
                    <div class="pointer-events-none absolute left-3 top-3 rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wider"
                         x-show="! overview"
                         :class="{
                            'bg-emerald-500 text-white': camStatus === 'tersedia',
                            'bg-slate-600 text-white': camStatus === 'terisi',
                            'bg-gold-400 text-ink-950': camStatus === 'dipilih',
                         }"
                         x-text="camStatus === 'tersedia' ? 'Kursi tersedia' : (camStatus === 'terisi' ? 'Kursi sudah terisi' : 'Sudah Anda pilih')"></div>
                </div>

                {{-- Kontrol --}}
                <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Pindah kursi">
                        <button type="button" x-on:click="stepRow(-1)" :disabled="camRow === 0 || overview" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-semibold text-navy-900 hover:bg-navy-50 disabled:opacity-40" aria-label="Baris lebih dekat ke layar">&uarr; Lebih dekat</button>
                        <button type="button" x-on:click="stepRow(1)" :disabled="camRow === rowCount - 1 || overview" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-semibold text-navy-900 hover:bg-navy-50 disabled:opacity-40" aria-label="Baris lebih jauh dari layar">&darr; Lebih jauh</button>
                        <button type="button" x-on:click="stepCol(-1)" :disabled="camCol === 0 || overview" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-semibold text-navy-900 hover:bg-navy-50 disabled:opacity-40" aria-label="Kursi sebelah kiri">&lsaquo; Kiri</button>
                        <button type="button" x-on:click="stepCol(1)" :disabled="overview || camCol === rows[camRow].seats.length - 1" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-semibold text-navy-900 hover:bg-navy-50 disabled:opacity-40" aria-label="Kursi sebelah kanan">Kanan &rsaquo;</button>
                        <button type="button" x-on:click="toggleOverview()" class="rounded-lg px-3 py-1.5 text-sm font-semibold text-navy-700 underline hover:text-navy-900"
                                x-text="overview ? 'Kembali ke kursi' : 'Lihat seluruh studio'"></button>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" x-on:click="close3d()" class="rounded-full px-4 py-2 text-sm font-semibold text-slate-600 hover:text-navy-900">Kembali ke denah</button>
                        <button type="button" x-on:click="pick()" :disabled="! canPick || overview" class="btn-gold" data-pick-3d>
                            Pilih kursi <span x-text="camSeat ? camSeat.code : ''"></span>
                        </button>
                    </div>
                </div>
                <p class="px-4 pb-3 text-xs text-slate-500 sm:px-6">Gunakan tombol panah keyboard untuk berpindah kursi. Tampilan ini hanya ilustrasi; posisi sebenarnya bisa sedikit berbeda.</p>
            </div>
        </div>
    </template>
</div>
