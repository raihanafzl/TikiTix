@php
    use App\Enums\BookingStatus;
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="display-title text-4xl leading-none">Riwayat Pemesanan</h2>
        <p class="mt-1 text-sm text-slate-500">Tiket aktif, transaksi, dan koleksi film yang sudah kamu tonton.</p>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            @if ($watched->isEmpty() && $transactions->total() === 0)
                <div class="panel flex flex-col items-center p-12 text-center">
                    <svg class="h-12 w-12 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 0 1 0 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 0 1 0-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375Z"/></svg>
                    <p class="mt-3 text-slate-600">Belum ada pemesanan.</p>
                    <a href="{{ route('home') }}" class="btn-gold mt-5">Cari film sekarang</a>
                </div>
            @endif

            @if ($watched->isNotEmpty())
                <section aria-labelledby="watched-heading">
                    <h3 id="watched-heading" class="display-title text-3xl">Koleksi Watched</h3>
                    <p class="text-sm text-slate-500">Film yang sudah Anda tonton. Simpan kartunya sebagai kenang-kenangan.</p>

                    <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                        @foreach ($watched as $booking)
                            <x-watched-card :booking="$booking" :seat-codes="$history->seatCodes($booking)" />
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($transactions->total() > 0)
                <section aria-labelledby="transactions-heading">
                    <h3 id="transactions-heading" class="display-title text-3xl">Transaksi</h3>

                    <ul class="mt-4 space-y-3">
                        @foreach ($transactions as $booking)
                            @php
                                $showtime = $booking->showtime;
                                $status = $history->displayStatus($booking);
                                $effective = $history->effectiveStatus($booking);
                            @endphp
                            <li class="panel p-4 transition hover:border-slate-300" data-booking="{{ $booking->booking_code }}">
                                <div class="flex items-start justify-between gap-4">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-navy-900">{{ $showtime->film->title }}</p>
                                        <p class="text-sm text-slate-600">
                                            {{ $showtime->startsAt()->translatedFormat('D, j M Y') }} · {{ $showtime->startsAt()->format('H:i') }}
                                            · {{ $showtime->studio->cinema->name }} · {{ $showtime->studio->name }}
                                        </p>
                                        <p class="text-sm text-slate-600">
                                            Kursi {{ $history->seatCodes($booking)->implode(', ') ?: '–' }}
                                            · Rp{{ number_format($booking->total_price, 0, ',', '.') }}
                                        </p>
                                        <p class="mt-1 font-mono text-xs text-slate-500">{{ $booking->booking_code }}</p>
                                    </div>
                                    <x-booking-status-badge :status="$status" />
                                </div>

                                <div class="mt-3 flex flex-wrap gap-3 text-sm">
                                    <a href="{{ route('bookings.show', $booking) }}" class="rounded-full border border-slate-200 px-3 py-1 text-slate-600 hover:border-slate-400 hover:text-navy-900">Detail</a>
                                    @if ($effective === BookingStatus::Paid)
                                        <a href="{{ route('tickets.show', $booking) }}" class="rounded-full bg-gold-400 px-3 py-1 font-semibold text-ink-950 hover:bg-gold-300">Lihat E-Ticket</a>
                                    @elseif ($effective === BookingStatus::Pending)
                                        <a href="{{ route('checkout.show', $booking) }}" class="rounded-full border border-amber-400/40 px-3 py-1 font-semibold text-amber-800 hover:bg-amber-400/10">Lanjutkan Pembayaran</a>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-4">{{ $transactions->links() }}</div>
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
