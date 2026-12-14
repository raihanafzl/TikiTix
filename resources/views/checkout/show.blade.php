@php
    $rupiah = fn (int $v) => 'Rp'.number_format($v, 0, ',', '.');
    $studio = $showtime->studio;
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="display-title text-4xl leading-none">Checkout</h2>
        <p class="mt-1 text-sm text-slate-500">Langkah terakhir sebelum kursimu terkunci.</p>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <x-flash />

            {{-- Countdown: hanya tampilan. Batas waktu ditegakkan server lewat bookings.expires_at. --}}
            <div x-data="{
                    deadline: {{ $booking->expires_at->getTimestampMs() }},
                    left: {{ $secondsLeft }},
                    reloaded: false,
                    tick() {
                        this.left = Math.max(0, Math.floor((this.deadline - Date.now()) / 1000));
                        if (this.left === 0 && ! this.reloaded) {
                            this.reloaded = true;
                            setTimeout(() => window.location.reload(), 1500);
                        }
                    },
                    get label() {
                        return String(Math.floor(this.left / 60)).padStart(2, '0') + ':' + String(this.left % 60).padStart(2, '0');
                    },
                 }"
                 x-init="tick(); setInterval(() => tick(), 1000)"
                 :class="left <= 120 ? 'bg-rose-500/10 border-rose-400/30 text-rose-700' : 'bg-amber-400/10 border-amber-400/30 text-amber-800'"
                 class="rounded-2xl border bg-amber-400/10 border-amber-400/30 text-amber-800 p-4 flex items-center justify-between gap-4"
                 role="timer" aria-live="polite">
                <div class="text-sm">
                    <p class="font-semibold">Selesaikan pembayaran sebelum {{ $booking->expires_at->format('H:i') }}</p>
                    <p x-show="left > 0">Kursi Anda ditahan sementara. Setelah waktu habis, kursi akan dilepas.</p>
                    <p x-show="left === 0" x-cloak>Waktu habis. Memuat ulang halaman…</p>
                </div>
                <div class="text-right">
                    <p class="text-xs">Sisa waktu</p>
                    <p class="font-display text-5xl leading-none tabular-nums tracking-wider" x-text="label" data-countdown>{{ sprintf('%02d:%02d', intdiv($secondsLeft, 60), $secondsLeft % 60) }}</p>
                </div>
            </div>

            {{-- Ringkasan --}}
            <section class="panel p-6" aria-labelledby="judul-ringkasan">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <h3 id="judul-ringkasan" class="display-title text-2xl">Ringkasan Pemesanan</h3>
                    <p class="text-sm text-slate-500">Kode: <span class="font-mono font-semibold text-navy-900">{{ $booking->booking_code }}</span></p>
                </div>

                <dl class="mt-4 divide-y divide-slate-100 text-sm">
                    <div class="flex justify-between gap-4 py-2">
                        <dt class="text-slate-500">Film</dt>
                        <dd class="text-right font-medium text-navy-900">{{ $showtime->film->title }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2">
                        <dt class="text-slate-500">Bioskop</dt>
                        <dd class="text-right font-medium text-navy-900">{{ $studio->cinema->name }}, {{ $studio->cinema->city }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2">
                        <dt class="text-slate-500">Studio</dt>
                        <dd class="text-right font-medium text-navy-900">{{ $studio->name }} ({{ $studio->type->label() }})</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2">
                        <dt class="text-slate-500">Tanggal</dt>
                        <dd class="text-right font-medium text-navy-900">{{ $showtime->startsAt()->translatedFormat('l, j F Y') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2">
                        <dt class="text-slate-500">Jam</dt>
                        <dd class="text-right font-medium text-navy-900">{{ $showtime->startsAt()->format('H:i') }}–{{ $showtime->endsAt()->format('H:i') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2">
                        <dt class="text-slate-500">Kursi</dt>
                        <dd class="text-right font-medium text-navy-900">{{ $seatCodes->implode(', ') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2">
                        <dt class="text-slate-500">Harga</dt>
                        <dd class="text-right text-navy-900">
                            {{ $seatCodes->count() }} × {{ $rupiah($pricePerSeat) }}
                            <span class="text-slate-500">({{ $showtime->isWeekend() ? 'weekend' : 'weekday' }})</span>
                        </dd>
                    </div>
                    <div class="mt-2 flex items-center justify-between gap-4 border-t-2 border-dashed border-slate-200 pt-4">
                        <dt class="font-semibold text-navy-900">Total</dt>
                        <dd class="text-right text-3xl font-extrabold tracking-tight text-gold-700">{{ $rupiah($booking->total_price) }}</dd>
                    </div>
                </dl>
            </section>

            <section class="panel space-y-4 p-6"
                     x-data="{
                        channel: @js($booking->payment?->channel?->value),
                        loading: false,
                        error: '',
                        async pay() {
                            this.error = '';
                            if (! this.channel) {
                                this.error = 'Pilih metode pembayaran terlebih dahulu.';
                                return;
                            }
                            if (typeof window.snap === 'undefined') {
                                this.error = 'Layanan pembayaran belum termuat. Periksa koneksi lalu muat ulang halaman.';
                                return;
                            }
                            this.loading = true;
                            try {
                                const res = await fetch(@js(route('payments.token', $booking)), {
                                    method: 'POST',
                                    headers: {
                                        'Accept': 'application/json',
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                    },
                                    body: JSON.stringify({ channel: this.channel }),
                                });
                                const data = await res.json();
                                if (! res.ok) {
                                    this.error = data.message || 'Gagal memulai pembayaran.';
                                    return;
                                }
                                window.snap.pay(data.token, {
                                    onSuccess: () => this.$refs.syncForm.submit(),
                                    onPending: () => this.$refs.syncForm.submit(),
                                    onError: () => this.error = 'Pembayaran gagal. Silakan coba lagi.',
                                    onClose: () => {},
                                });
                            } catch (e) {
                                this.error = 'Gagal menghubungi server. Silakan coba lagi.';
                            } finally {
                                this.loading = false;
                            }
                        },
                     }">
                <fieldset>
                    <legend class="display-title text-2xl">Metode Pembayaran</legend>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2" data-payment-channels>
                        @foreach (\App\Enums\PaymentChannel::cases() as $option)
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition"
                                   :class="channel === @js($option->value) ? 'border-gold-400 bg-gold-400/10 ring-1 ring-gold-400' : 'border-slate-200 bg-slate-50 hover:border-slate-300'">
                                <input type="radio" name="channel" value="{{ $option->value }}" x-model="channel"
                                       class="mt-1 border-slate-200 text-gold-700 focus:ring-gold-400">
                                <span>
                                    <span class="block font-semibold text-navy-900">{{ $option->label() }}</span>
                                    <span class="block text-sm text-slate-600">{{ $option->description() }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-slate-600">Pembayaran diproses aman oleh Midtrans (mode sandbox).</p>
                    <x-primary-button type="button" id="tombol-bayar" class="justify-center disabled:opacity-50"
                                      x-on:click="pay()" x-bind:disabled="loading || ! channel">
                        <span x-show="! loading">Bayar Sekarang</span>
                        <span x-show="loading" x-cloak>Memproses…</span>
                    </x-primary-button>
                </div>
                <p x-show="error" x-text="error" x-cloak class="text-sm text-rose-700" role="alert"></p>

                {{-- Dikirim otomatis setelah popup Snap selesai: cek status langsung ke Midtrans. --}}
                <form x-ref="syncForm" method="POST" action="{{ route('payments.sync', $booking) }}" class="hidden" data-sync-form>
                    @csrf
                </form>
            </section>

            <script src="{{ $snapJsUrl }}" data-client-key="{{ $clientKey }}"></script>
        </div>
    </div>
</x-app-layout>
