@php
    $seatCodes = $rows->flatten(1)->mapWithKeys(fn ($item) => [$item['seat']->id => $item['seat']->code]);
    $occupiedIds = $rows->flatten(1)->filter(fn ($item) => $item['occupied'])->map(fn ($item) => $item['seat']->id)->values()->all();
    $oldSelected = array_values(array_diff(array_map('intval', (array) old('seats', [])), $occupiedIds));
@endphp

<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('films.show', $showtime->film) }}" class="text-sm text-indigo-600 hover:underline">&larr; Kembali ke jadwal film</a>
    </x-slot>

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
                if (this.isOccupied(id)) return 'bg-gray-400 text-gray-100 cursor-not-allowed';
                return this.selected.includes(id)
                    ? 'bg-indigo-600 text-white cursor-pointer'
                    : 'bg-white border border-gray-300 text-gray-700 hover:border-indigo-500 cursor-pointer';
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

            {{-- Ringkasan jadwal --}}
            <section class="bg-white rounded-lg shadow-sm p-5">
                <h1 class="text-xl font-bold text-gray-900">{{ $showtime->film->title }}</h1>
                <p class="mt-1 text-sm text-gray-600">
                    {{ $showtime->studio->cinema->name }} · {{ $showtime->studio->name }} ({{ $showtime->studio->type->label() }})
                </p>
                <p class="text-sm text-gray-600">
                    {{ $showtime->startsAt()->translatedFormat('l, j F Y') }} · {{ $showtime->startsAt()->format('H:i') }}–{{ $showtime->endsAt()->format('H:i') }}
                </p>
                <p class="mt-1 text-sm font-medium text-indigo-700">
                    Rp{{ number_format($price, 0, ',', '.') }} / kursi
                    <span class="text-gray-500 font-normal">({{ $showtime->isWeekend() ? 'harga weekend' : 'harga weekday' }})</span>
                </p>
            </section>

            <form method="POST" action="{{ route('seats.store', $showtime) }}" class="space-y-6"
                  x-on:submit="submitting = true; stop()">
                @csrf

                {{-- Pemberitahuan perubahan kursi --}}
                <div x-show="notice" x-cloak role="alert"
                     class="flex items-start justify-between gap-3 rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    <p x-text="notice"></p>
                    <button type="button" x-on:click="notice = ''" class="shrink-0 font-semibold hover:underline">Tutup</button>
                </div>

                {{-- Denah --}}
                <section class="bg-white rounded-lg shadow-sm p-5" aria-labelledby="judul-denah">
                    <h2 id="judul-denah" class="sr-only">Denah kursi</h2>

                    <div class="mx-auto mb-6 max-w-md rounded-b-xl bg-gray-300 py-1 text-center text-xs font-semibold tracking-[0.3em] text-gray-700">
                        LAYAR
                    </div>

                    <div class="overflow-x-auto">
                        <div class="mx-auto w-max space-y-2">
                            @foreach ($rows as $label => $seats)
                                <div class="flex items-center gap-2">
                                    <span class="w-6 text-right text-xs font-semibold text-gray-500">{{ $label }}</span>
                                    <div class="flex gap-1.5">
                                        @foreach ($seats as $item)
                                            @php $seat = $item['seat']; @endphp
                                            {{-- Warna kursi diatur Alpine (seatClass) agar bisa berubah saat status diperbarui. --}}
                                            <label class="relative flex h-9 w-9 items-center justify-center rounded-t-lg text-[11px] font-medium select-none"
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
                                                <span class="pointer-events-none absolute inset-0 rounded-t-lg peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500"></span>
                                            </label>
                                        @endforeach
                                    </div>
                                    <span class="w-6 text-xs font-semibold text-gray-500">{{ $label }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Legenda --}}
                    <div class="mt-6 flex flex-wrap justify-center gap-5 text-xs text-gray-600">
                        <span class="flex items-center gap-1.5"><span class="h-4 w-4 rounded-t border border-gray-300 bg-white"></span> Tersedia</span>
                        <span class="flex items-center gap-1.5"><span class="h-4 w-4 rounded-t bg-gray-400"></span> Terisi</span>
                        <span class="flex items-center gap-1.5"><span class="h-4 w-4 rounded-t bg-indigo-600"></span> Dipilih</span>
                    </div>

                    <p class="mt-3 text-center text-xs text-gray-500" aria-live="polite" data-seat-status-info>
                        <span x-show="! problem">Status kursi diperbarui otomatis · terakhir <span x-text="updatedAt"></span></span>
                        <span x-show="problem" x-cloak x-text="problem" class="text-red-600"></span>
                    </p>

                    <x-input-error :messages="array_merge($errors->get('seats'), $errors->get('seats.*') ? array_merge(...array_values($errors->get('seats.*'))) : [])" class="mt-4 text-center" />
                </section>

                {{-- Ringkasan & tombol --}}
                <section class="sticky bottom-0 bg-white rounded-lg shadow-md p-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="text-sm">
                        <p class="text-gray-600">
                            Kursi dipilih:
                            <span class="font-semibold text-gray-900" x-text="count ? labels : '–'">–</span>
                            <span class="text-gray-500" x-show="count >= max" x-cloak>(maksimal {{ $maxSeats }} kursi)</span>
                        </p>
                        <p class="text-gray-600">
                            Total: <span class="text-lg font-bold text-gray-900" x-text="rupiah(total)">Rp0</span>
                            <span class="text-gray-500" x-text="count ? '(' + count + ' × ' + rupiah(price) + ')' : ''"></span>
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
