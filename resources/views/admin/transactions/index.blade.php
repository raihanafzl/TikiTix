@php
    use App\Enums\BookingStatus;

    $rupiah = fn (int $v) => 'Rp'.number_format($v, 0, ',', '.');
    $badge = [
        BookingStatus::Paid->value => 'bg-emerald-500/15 text-emerald-700',
        BookingStatus::Pending->value => 'bg-amber-400/15 text-amber-800',
        BookingStatus::Cancelled->value => 'bg-slate-200 text-slate-700',
        BookingStatus::Expired->value => 'bg-rose-500/15 text-rose-700',
    ];
    $isFiltered = request()->hasAny(['dari', 'sampai', 'bioskop', 'status', 'cari']);
@endphp

<x-admin-layout title="Rekap Transaksi">
    {{-- Filter --}}
    <form method="GET" action="{{ route('admin.transactions.index') }}"
          class="panel p-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-6 sm:items-end">
        <div>
            <x-input-label for="dari" value="Dari tanggal" />
            <x-text-input id="dari" type="date" name="dari" class="mt-1 block w-full"
                          :value="old('dari', $filters['from']->toDateString())" />
            <x-input-error :messages="$errors->get('dari')" class="mt-1" />
        </div>
        <div>
            <x-input-label for="sampai" value="Sampai tanggal" />
            <x-text-input id="sampai" type="date" name="sampai" class="mt-1 block w-full"
                          :value="old('sampai', $filters['to']->toDateString())" />
            <x-input-error :messages="$errors->get('sampai')" class="mt-1" />
        </div>
        <div>
            <x-input-label for="bioskop" value="Bioskop" />
            <select id="bioskop" name="bioskop" class="mt-1 block w-full border-slate-200 focus:border-gold-400 focus:ring-gold-400 rounded-md shadow-sm">
                <option value="">Semua bioskop</option>
                @foreach ($cinemas as $cinema)
                    <option value="{{ $cinema->id }}" @selected($filters['cinema_id'] === $cinema->id)>{{ $cinema->name }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('bioskop')" class="mt-1" />
        </div>
        <div>
            <x-input-label for="status" value="Status" />
            <select id="status" name="status" class="mt-1 block w-full border-slate-200 focus:border-gold-400 focus:ring-gold-400 rounded-md shadow-sm">
                <option value="">Semua status</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected($filters['status'] === $status)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('status')" class="mt-1" />
        </div>
        <div>
            <x-input-label for="cari" value="Cari" />
            <x-text-input id="cari" type="search" name="cari" class="mt-1 block w-full"
                          :value="old('cari', $filters['search'])" placeholder="Kode, nama, atau email" />
            <x-input-error :messages="$errors->get('cari')" class="mt-1" />
        </div>
        <div class="flex items-center gap-3">
            <x-primary-button class="justify-center">Terapkan</x-primary-button>
            @if ($isFiltered)
                <a href="{{ route('admin.transactions.index') }}" class="text-sm text-slate-600 hover:underline">Reset</a>
            @endif
        </div>
    </form>

    <p class="text-sm text-slate-600">
        Periode {{ $filters['from']->translatedFormat('j F Y') }} – {{ $filters['to']->translatedFormat('j F Y') }}
    </p>

    {{-- Ringkasan --}}
    <dl class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-5" data-summary>
        <div class="panel p-4 col-span-2 md:col-span-1">
            <dt class="text-sm text-slate-500">Pendapatan</dt>
            <dd class="mt-1 break-words text-2xl font-extrabold tracking-tight text-gold-700 xl:text-[1.6rem]" data-stat="pendapatan">{{ $rupiah($summary['revenue']) }}</dd>
        </div>
        <div class="panel p-4">
            <dt class="text-sm text-slate-500">Transaksi Lunas</dt>
            <dd class="mt-1 font-display text-4xl leading-none tracking-wide text-navy-900" data-stat="lunas">{{ $summary['paid'] }}</dd>
        </div>
        <div class="panel p-4">
            <dt class="text-sm text-slate-500">Tiket Terjual</dt>
            <dd class="mt-1 font-display text-4xl leading-none tracking-wide text-navy-900" data-stat="tiket">{{ $summary['tickets'] }}</dd>
        </div>
        <div class="panel p-4">
            <dt class="text-sm text-slate-500">Menunggu Pembayaran</dt>
            <dd class="mt-1 font-display text-4xl leading-none tracking-wide text-navy-900" data-stat="menunggu">{{ $summary['pending'] }}</dd>
        </div>
        <div class="panel p-4">
            <dt class="text-sm text-slate-500">Dibatalkan / Kedaluwarsa</dt>
            <dd class="mt-1 font-display text-4xl leading-none tracking-wide text-navy-900" data-stat="batal">{{ $summary['failed'] }}</dd>
        </div>
    </dl>

    {{-- Per bioskop --}}
    <section class="panel" aria-labelledby="judul-per-bioskop">
        <h3 id="judul-per-bioskop" class="px-6 py-4 border-b border-slate-200 font-semibold text-slate-800">Pendapatan per Bioskop</h3>
        @if ($perCinema->isEmpty())
            <p class="px-6 py-4 text-sm text-slate-500">Belum ada transaksi lunas pada periode ini.</p>
        @else
            <div class="overflow-x-auto">
                <table class="table-dark">
                    <thead>
                        <tr>
                            <th class="px-6 py-2">Bioskop</th>
                            <th class="px-6 py-2 text-right">Transaksi Lunas</th>
                            <th class="px-6 py-2 text-right">Tiket</th>
                            <th class="px-6 py-2 text-right">Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($perCinema as $row)
                            <tr data-cinema="{{ $row->cinema_id }}">
                                <td class="px-6 py-2">{{ $row->cinema_name }}</td>
                                <td class="px-6 py-2 text-right tabular-nums">{{ $row->paid }}</td>
                                <td class="px-6 py-2 text-right tabular-nums">{{ $row->tickets }}</td>
                                <td class="px-6 py-2 text-right tabular-nums font-medium">{{ $rupiah($row->revenue) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{-- Daftar transaksi --}}
    <section class="panel" aria-labelledby="judul-transaksi">
        <h3 id="judul-transaksi" class="px-6 py-4 border-b border-slate-200 font-semibold text-slate-800">
            Daftar Transaksi <span class="font-normal text-slate-500">({{ $transactions->total() }})</span>
        </h3>
        <div class="overflow-x-auto">
            <table class="table-dark">
                <thead>
                    <tr>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Pemesan</th>
                        <th class="px-4 py-3">Film &amp; Jadwal</th>
                        <th class="px-4 py-3">Bioskop · Studio</th>
                        <th class="px-4 py-3 text-right">Kursi</th>
                        <th class="px-4 py-3 text-right">Total</th>
                        <th class="px-4 py-3">Metode</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $booking)
                        @php
                            $showtime = $booking->showtime;
                            $status = $booking->effectiveStatus();
                            $method = $booking->payment?->method
                                ? str_replace('_', ' ', $booking->payment->method)
                                : $booking->payment?->channel?->label();
                        @endphp
                        <tr data-booking="{{ $booking->booking_code }}">
                            <td class="px-4 py-2 font-mono whitespace-nowrap">
                                @if ($status === BookingStatus::Paid)
                                    <a href="{{ route('admin.tickets.index', ['kode' => $booking->booking_code]) }}" class="text-gold-700 hover:underline">{{ $booking->booking_code }}</a>
                                @else
                                    {{ $booking->booking_code }}
                                @endif
                            </td>
                            <td class="px-4 py-2 whitespace-nowrap">{{ $booking->created_at->translatedFormat('j M Y H:i') }}</td>
                            <td class="px-4 py-2 min-w-[11rem]">
                                <div class="font-medium text-navy-900">{{ $booking->user->name }}</div>
                                <div class="text-xs text-slate-500">{{ $booking->user->email }}</div>
                            </td>
                            <td class="px-4 py-2 min-w-[12rem]">
                                <div class="font-medium text-navy-900">{{ $showtime->film->title }}</div>
                                <div class="text-xs text-slate-500">{{ $showtime->startsAt()->translatedFormat('D, j M Y') }} · {{ $showtime->startsAt()->format('H:i') }}</div>
                            </td>
                            <td class="px-4 py-2 min-w-[11rem]">{{ $showtime->studio->cinema->name }} · {{ $showtime->studio->name }}</td>
                            <td class="px-4 py-2 text-right tabular-nums">{{ $booking->booking_seats_count }}</td>
                            <td class="px-4 py-2 text-right tabular-nums whitespace-nowrap">{{ $rupiah($booking->total_price) }}</td>
                            <td class="px-4 py-2 capitalize">{{ $method ?? '–' }}</td>
                            <td class="px-4 py-2">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap {{ $badge[$status->value] }}" data-status="{{ $status->value }}">{{ $status->label() }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-6 text-center text-slate-500">Tidak ada transaksi yang cocok dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($transactions->hasPages())
            <div class="px-4 py-3 border-t border-slate-200">{{ $transactions->links() }}</div>
        @endif
    </section>
</x-admin-layout>
