<x-admin-layout title="Kelola Jadwal">
    <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
        <form method="GET" action="{{ route('admin.showtimes.index') }}" class="flex flex-wrap items-end gap-2">
            <div>
                <x-input-label for="tanggal" value="Tanggal" />
                <x-text-input id="tanggal" type="date" name="tanggal" :value="$filters['tanggal'] ?? ''" class="mt-1" />
            </div>
            <div>
                <x-input-label for="studio" value="Studio" />
                <select id="studio" name="studio" class="mt-1 border-slate-200 focus:border-gold-400 focus:ring-gold-400 rounded-md shadow-sm">
                    <option value="">Semua studio</option>
                    @foreach ($studios as $studio)
                        <option value="{{ $studio->id }}" @selected((int) ($filters['studio'] ?? 0) === $studio->id)>{{ $studio->cinema->name }} · {{ $studio->name }}</option>
                    @endforeach
                </select>
            </div>
            <x-secondary-button type="submit">Terapkan</x-secondary-button>
            @if (array_filter($filters))
                <a href="{{ route('admin.showtimes.index') }}" class="text-sm text-slate-600 hover:underline self-center">Reset</a>
            @endif
        </form>
        <a href="{{ route('admin.showtimes.create') }}"><x-primary-button type="button">Tambah Jadwal</x-primary-button></a>
    </div>

    <div class="panel overflow-x-auto">
        <table class="table-dark">
            <thead>
                <tr>
                    <th class="px-4 py-3">Tanggal</th>
                    <th class="px-4 py-3">Jam</th>
                    <th class="px-4 py-3">Film</th>
                    <th class="px-4 py-3">Studio</th>
                    <th class="px-4 py-3">Harga Weekday</th>
                    <th class="px-4 py-3">Harga Weekend</th>
                    <th class="px-4 py-3">Pesanan</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($showtimes as $showtime)
                    <tr>
                        <td class="px-4 py-2 whitespace-nowrap">{{ $showtime->show_date->format('d/m/Y') }}</td>
                        <td class="px-4 py-2 whitespace-nowrap">{{ $showtime->startsAt()->format('H:i') }}–{{ $showtime->endsAt()->format('H:i') }}</td>
                        <td class="px-4 py-2 font-medium text-navy-900">{{ $showtime->film->title }}</td>
                        <td class="px-4 py-2">{{ $showtime->studio->cinema->name }} · {{ $showtime->studio->name }}</td>
                        <td class="px-4 py-2 whitespace-nowrap">Rp{{ number_format($showtime->price_weekday, 0, ',', '.') }}</td>
                        <td class="px-4 py-2 whitespace-nowrap">Rp{{ number_format($showtime->price_weekend, 0, ',', '.') }}</td>
                        <td class="px-4 py-2">{{ $showtime->bookings_count }}</td>
                        <td class="px-4 py-2 text-right whitespace-nowrap space-x-3">
                            @if ($showtime->bookings_count === 0)
                                <a href="{{ route('admin.showtimes.edit', $showtime) }}" class="text-gold-700 hover:text-gold-700 font-medium">Ubah</a>
                                <x-admin-delete-button :action="route('admin.showtimes.destroy', $showtime)" :label="'jadwal '.$showtime->film->title.' '.$showtime->show_date->format('d/m/Y')" />
                            @else
                                <span class="text-slate-500" title="Jadwal sudah memiliki pemesanan">Terkunci</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-6 text-center text-slate-500">Tidak ada jadwal.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $showtimes->links() }}
</x-admin-layout>
