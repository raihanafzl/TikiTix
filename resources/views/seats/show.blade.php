@php
    $seatCodes = $rows->flatten(1)->mapWithKeys(fn ($item) => [$item['seat']->id => $item['seat']->code]);
    $occupiedIds = $rows->flatten(1)->filter(fn ($item) => $item['occupied'])->map(fn ($item) => $item['seat']->id)->values()->all();
    $oldSelected = array_values(array_diff(array_map('intval', (array) old('seats', [])), $occupiedIds));
@endphp

<x-app-layout>

    <div class="py-8"
         {{-- Status kursi diperbarui berkala lewat seats.status (hanya tampilan; server tetap penentu saat Lanjut). --}}
         x-data="{
            selected: @js($oldSelected),
            occupied: @js($occupiedIds),
            price: {{ $price }},
            max: {{ $maxSeats }},
            codes: @js($seatCodes),
            statusUrl: @js(route('seats.status', $showtime)),
            interval: 5000,
            timer: null,
            submitting: false,
            notice: '',
            problem: '',
            updatedAt: '',
            get count() { return this.selected.length },
            get total() { return this.count * this.price },
            get labels() { return this.sortCodes(this.selected) },
            sortCodes(ids) { return ids.map(id => this.codes[id]).sort((a, b) => a.localeCompare(b, 'id', { numeric: true })).join(', ') },
            rupiah(v) { return 'Rp' + v.toLocaleString('id-ID') },
            isOccupied(id) { return this.occupied.includes(id) },
            seatClass(id) {
                if (this.isOccupied(id)) return 'bg-slate-500 text-slate-300 cursor-not-allowed [background-image:repeating-linear-gradient(45deg,transparent_0_4px,rgba(255,255,255,.15)_4px_6px)]';
                return this.selected.includes(id)
                    ? 'bg-gold-400 text-ink-950 font-bold shadow-glow -translate-y-0.5 cursor-pointer'
                    : 'bg-white text-slate-700 ring-1 ring-inset ring-slate-300 hover:bg-gold-400/20 hover:text-navy-900 hover:ring-gold-500 cursor-pointer';
            },
            init() {
                this.updatedAt = new Date().toLocaleTimeString('id-ID');
                this.start();
                document.addEventListener('visibilitychange', () => {
                    if (document.hidden) { this.stop(); } else { this.refresh(); this.start(); }
                });
            },
            start() {
                this.stop();
                if (! this.submitting) this.timer = setInterval(() => this.refresh(), this.interval);
            },
            stop() { clearInterval(this.timer); this.timer = null; },
            async refresh() {
                if (this.submitting || document.hidden) return;
                try {
                    const res = await fetch(this.statusUrl, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
                    if (res.status === 410) {
                        this.stop();
                        this.problem = 'Jadwal sudah dimulai. Kursi tidak bisa dipesan lagi.';
                        return;
                    }
                    if (res.status === 401 || res.status === 419) {
                        this.stop();
                        this.problem = 'Sesi Anda berakhir. Muat ulang halaman untuk melanjutkan.';
                        return;
                    }
                    if (! res.ok) throw new Error(res.status);
                    this.apply((await res.json()).occupied);
                    this.problem = '';
                    this.updatedAt = new Date().toLocaleTimeString('id-ID');
                } catch (e) {
                    this.problem = 'Gagal memperbarui status kursi. Mencoba lagi…';
                }
            },
            apply(ids) {
                const lost = this.selected.filter(id => ids.includes(id));
                this.occupied = ids;
                if (lost.length) {
                    this.selected = this.selected.filter(id => ! ids.includes(id));
                    this.notice = 'Kursi ' + this.sortCodes(lost) + ' baru saja dipesan orang lain dan dihapus dari pilihan Anda.';
                }
            },
         }">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <x-flash />

            <a href="{{ route('films.show', $showtime->film) }}" class="inline-block text-sm text-slate-500 hover:text-gold-700">&larr; Kembali ke jadwal film</a>

            {{-- Ringkasan jadwal --}}
            <section class="panel flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
                <x-poster :film="$showtime->film" size="xs" class="hidden aspect-[2/3] w-20 shrink-0 rounded-lg ring-1 ring-slate-200 sm:block" />
                <div class="min-w-0 flex-1">
                <h1 class="font-display text-4xl uppercase leading-none tracking-wide text-navy-900">{{ $showtime->film->title }}</h1>
                <p class="mt-1 text-sm text-slate-600">
                    {{ $showtime->studio->cinema->name }} · {{ $showtime->studio->name }} ({{ $showtime->studio->type->label() }})
                </p>
                <p class="text-sm text-slate-600">
                    {{ $showtime->startsAt()->translatedFormat('l, j F Y') }} · {{ $showtime->startsAt()->format('H:i') }}–{{ $showtime->endsAt()->format('H:i') }}
                </p>
                <p class="mt-1 text-sm font-medium text-gold-700">
                    Rp{{ number_format($price, 0, ',', '.') }} / kursi
                    <span class="text-slate-500 font-normal">({{ $showtime->isWeekend() ? 'harga weekend' : 'harga weekday' }})</span>
                </p>
                </div>
            </section>

            <form method="POST" action="{{ route('seats.store', $showtime) }}" class="space-y-6"
                  x-on:submit="submitting = true; stop()">
                @csrf

                {{-- Pemberitahuan perubahan kursi --}}
                <div x-show="notice" x-cloak role="alert"
                     class="flex items-start justify-between gap-3 rounded-xl border border-amber-400/40 bg-amber-400/10 px-4 py-3 text-sm text-amber-800">
                    <p x-text="notice"></p>
                    <button type="button" x-on:click="notice = ''" class="shrink-0 font-semibold hover:underline">Tutup</button>
                </div>

                {{-- Denah --}}
                <section class="panel overflow-hidden px-4 pb-6 pt-8 sm:px-8" aria-labelledby="judul-denah">
                    <h2 id="judul-denah" class="sr-only">Denah kursi</h2>

                    {{-- Inovasi: pratinjau sudut pandang 3D dari kursi --}}
                    <div class="-mt-2 mb-6 flex flex-col items-center gap-1 text-center">
                        <x-seat-3d-view :rows="$rows" :film="$showtime->film" />
                        <p class="text-xs text-slate-500">Lihat dulu pandangan ke layar sebelum memilih kursi.</p>
                    </div>

                    {{-- Layar melengkung yang menyala --}}
                    <div class="relative mx-auto mb-12 max-w-xl" aria-hidden="false">
                        <div class="h-3 rounded-[50%/100%_100%_0_0] border-t-4 border-navy-700 shadow-screen"></div>
                        <div class="pointer-events-none absolute inset-x-6 top-2 h-16 bg-gradient-to-b from-navy-100 to-transparent [clip-path:polygon(0_0,100%_0,90%_100%,10%_100%)]"></div>
                        <p class="mt-1 text-center text-xs font-semibold tracking-[0.5em] text-slate-500">LAYAR</p>
                    </div>

                    <div class="overflow-x-auto">
                        <div class="mx-auto w-max space-y-2">
                            @foreach ($rows as $label => $seats)
                                <div class="flex items-center gap-2">
                                    <span class="w-6 text-right font-display text-lg text-slate-500">{{ $label }}</span>
                                    <div class="flex gap-1.5">
                                        @foreach ($seats as $item)
                                            @php $seat = $item['seat']; @endphp
                                            {{-- Warna kursi diatur Alpine (seatClass) agar bisa berubah saat status diperbarui. --}}
                                            <label class="relative flex h-9 w-9 items-center justify-center rounded-t-xl rounded-b-md text-[11px] font-medium transition duration-150 select-none"
                                                   :class="seatClass({{ $seat->id }})"
                                                   title="{{ $seat->code }} – {{ $item['occupied'] ? 'Terisi' : 'Tersedia' }}"
                                                   :title="@js($seat->code) + ' – ' + (isOccupied({{ $seat->id }}) ? 'Terisi' : 'Tersedia')"
                                                   data-seat="{{ $seat->code }}"
                                                   data-status="{{ $item['occupied'] ? 'terisi' : 'tersedia' }}"
                                                   :data-status="isOccupied({{ $seat->id }}) ? 'terisi' : 'tersedia'">
                                                <input type="checkbox" name="seats[]" value="{{ $seat->id }}"
                                                       class="sr-only peer"
                                                       aria-label="Kursi {{ $seat->code }}{{ $item['occupied'] ? ' (terisi)' : '' }}"
                                                       :aria-label="'Kursi ' + @js($seat->code) + (isOccupied({{ $seat->id }}) ? ' (terisi)' : '')"
                                                       @disabled($item['occupied'])
                                                       @checked(in_array($seat->id, $oldSelected, true))
                                                       x-model.number="selected"
                                                       :disabled="isOccupied({{ $seat->id }}) || (!selected.includes({{ $seat->id }}) && count >= max)">
                                                <span>{{ $seat->number }}</span>
                                                <span class="pointer-events-none absolute inset-0 rounded-t-xl rounded-b-md peer-focus-visible:ring-2 peer-focus-visible:ring-gold-400"></span>
                                            </label>
                                        @endforeach
                                    </div>
                                    <span class="w-6 font-display text-lg text-slate-500">{{ $label }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Legenda --}}
                    <div class="mt-8 flex flex-wrap justify-center gap-6 text-xs text-slate-600">
                        <span class="flex items-center gap-2"><span class="h-4 w-4 rounded-t-md rounded-b-sm bg-white ring-1 ring-inset ring-slate-300"></span> Tersedia</span>
                        <span class="flex items-center gap-2"><span class="h-4 w-4 rounded-t-md rounded-b-sm bg-slate-500"></span> Terisi</span>
                        <span class="flex items-center gap-2"><span class="h-4 w-4 rounded-t-md rounded-b-sm bg-gold-400 shadow-glow"></span> Dipilih</span>
                    </div>

                    <p class="mt-3 text-center text-xs text-slate-500" aria-live="polite" data-seat-status-info>
                        <span x-show="! problem">Status kursi diperbarui otomatis · terakhir <span x-text="updatedAt"></span></span>
                        <span x-show="problem" x-cloak x-text="problem" class="text-rose-700"></span>
                    </p>

                    <x-input-error :messages="array_merge($errors->get('seats'), $errors->get('seats.*') ? array_merge(...array_values($errors->get('seats.*'))) : [])" class="mt-4 text-center" />
                </section>

                {{-- Ringkasan & tombol --}}
                <section class="sticky bottom-3 z-10 flex flex-col gap-3 rounded-2xl border border-gold-400/20 bg-white/95 p-4 shadow-2xl shadow-slate-900/10 backdrop-blur sm:flex-row sm:items-center sm:justify-between">
                    <div class="text-sm">
                        <p class="text-slate-600">
                            Kursi dipilih:
                            <span class="font-semibold text-navy-900" x-text="count ? labels : '–'">–</span>
                            <span class="text-slate-500" x-show="count >= max" x-cloak>(maksimal {{ $maxSeats }} kursi)</span>
                        </p>
                        <p class="text-slate-600">
                            Total: <span class="text-xl font-bold text-gold-700" x-text="rupiah(total)">Rp0</span>
                            <span class="text-slate-500" x-text="count ? '(' + count + ' × ' + rupiah(price) + ')' : ''"></span>
                        </p>
                    </div>
                    <x-primary-button x-bind:disabled="count === 0" class="justify-center disabled:opacity-50 disabled:cursor-not-allowed">
                        Lanjut
                    </x-primary-button>
                </section>
            </form>
        </div>
    </div>
</x-app-layout>
