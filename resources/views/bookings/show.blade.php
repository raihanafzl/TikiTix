@php
    use App\Enums\BookingStatus;
    $showtime = $booking->showtime;
    $isActiveHold = $booking->status === BookingStatus::Pending && $booking->expires_at?->isFuture();
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="display-title text-4xl leading-none">Detail Pemesanan</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <x-flash />

            <section class="panel space-y-5 p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs text-slate-500">Kode pemesanan</p>
                        <p class="text-xl font-mono font-bold tracking-wider text-gold-700">{{ $booking->booking_code }}</p>
                    </div>
                    <span @class([
                        'rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset ring-slate-200',
                        'bg-amber-400/15 text-amber-800' => $booking->status === BookingStatus::Pending,
                        'bg-emerald-500/15 text-emerald-700' => $booking->status === BookingStatus::Paid,
                        'bg-slate-100 text-slate-700' => in_array($booking->status, [BookingStatus::Cancelled, BookingStatus::Expired], true),
                    ])>{{ $booking->status->label() }}</span>
                </div>

                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-slate-500">Film</dt>
                        <dd class="font-medium text-navy-900">{{ $showtime->film->title }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Bioskop</dt>
                        <dd class="font-medium text-navy-900">{{ $showtime->studio->cinema->name }} · {{ $showtime->studio->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Jadwal</dt>
                        <dd class="font-medium text-navy-900">{{ $showtime->startsAt()->translatedFormat('l, j F Y') }} · {{ $showtime->startsAt()->format('H:i') }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Kursi ({{ $seatCodes->count() }})</dt>
                        <dd class="font-medium text-navy-900">{{ $seatCodes->isEmpty() ? '–' : $seatCodes->implode(', ') }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Total</dt>
                        <dd class="text-2xl font-extrabold tracking-tight text-gold-700">Rp{{ number_format($booking->total_price, 0, ',', '.') }}</dd>
                    </div>
                </dl>

                @if ($isActiveHold)
                    {{-- Hitung mundur hanya tampilan; batas waktu ditegakkan server lewat expires_at. --}}
                    <div class="rounded-xl bg-amber-400/10 border border-amber-400/30 p-4 text-sm text-amber-800"
                         x-data="{
                            deadline: {{ $booking->expires_at->getTimestampMs() }},
                            left: 0,
                            tick() { this.left = Math.max(0, Math.floor((this.deadline - Date.now()) / 1000)) },
                            get label() { return String(Math.floor(this.left / 60)).padStart(2, '0') + ':' + String(this.left % 60).padStart(2, '0') },
                         }"
                         x-init="tick(); setInterval(() => tick(), 1000)">
                        <p>
                            Selesaikan pembayaran sebelum
                            <strong>{{ $booking->expires_at->format('H:i') }}</strong>
                            @php $secondsLeft = max(0, (int) now()->diffInSeconds($booking->expires_at)); @endphp
                            (<span class="font-mono font-semibold" x-text="label">{{ sprintf('%02d:%02d', intdiv($secondsLeft, 60), $secondsLeft % 60) }}</span> lagi).
                        </p>
                        <p class="mt-1" x-show="left === 0" x-cloak>Waktu habis. Kursi akan dilepas dan pemesanan menjadi kedaluwarsa.</p>
                        @if ($booking->payment?->snap_token)
                            <p class="mt-2">Sudah membayar? Tekan tombol di bawah untuk mengecek status pembayaran ke Midtrans.</p>
                            @include('bookings._sync-button')
                        @endif
                        <a href="{{ route('checkout.show', $booking) }}" class="mt-2 inline-block font-semibold text-gold-700 hover:underline">
                            {{ $booking->payment?->snap_token ? 'Kembali ke checkout' : 'Lanjut ke checkout' }} &rarr;
                        </a>
                    </div>
                @elseif ($booking->status === BookingStatus::Paid)
                    <div class="rounded-xl bg-emerald-500/10 border border-emerald-400/30 p-4 text-sm text-emerald-700">
                        Pembayaran berhasil{{ $booking->paid_at ? ' pada '.$booking->paid_at->translatedFormat('j F Y H:i') : '' }}
                        @if ($booking->payment?->method)
                            via {{ str_replace('_', ' ', $booking->payment->method) }}
                        @endif.
                        <a href="{{ route('tickets.show', $booking) }}"
                           class="btn-gold mt-3 !flex w-fit">
                            Lihat E-Ticket
                        </a>
                    </div>
                @elseif ($booking->status === BookingStatus::Pending || $booking->status === BookingStatus::Expired)
                    <div class="rounded-xl bg-white border border-slate-200 p-4 text-sm text-slate-700">
                        Batas waktu pembayaran sudah lewat. Silakan <a href="{{ route('films.show', $showtime->film) }}" class="text-gold-700 hover:underline">pesan ulang</a>.
                        @if ($booking->status === BookingStatus::Pending && $booking->payment?->snap_token)
                            <p class="mt-2">Sempat membayar sebelum waktu habis? Cek dulu statusnya:</p>
                            @include('bookings._sync-button')
                        @endif
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
