<x-admin-layout title="Kelola Film">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" action="{{ route('admin.films.index') }}" class="flex gap-2">
            <x-text-input type="search" name="q" :value="$search" placeholder="Cari judul film…" class="w-full sm:w-64" />
            <x-secondary-button type="submit">Cari</x-secondary-button>
        </form>
        <a href="{{ route('admin.films.create') }}"><x-primary-button type="button">Tambah Film</x-primary-button></a>
    </div>

    <div class="panel overflow-x-auto">
        <table class="table-dark">
            <thead>
                <tr>
                    <th class="px-4 py-3">Poster</th>
                    <th class="px-4 py-3">Judul</th>
                    <th class="px-4 py-3">Genre</th>
                    <th class="px-4 py-3">Durasi</th>
                    <th class="px-4 py-3">Rating</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Jadwal</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($films as $film)
                    <tr>
                        <td class="px-4 py-2">
                            <x-poster :film="$film" size="xs" class="h-16 w-11 rounded-md ring-1 ring-slate-200 [&_span]:!text-[7px]" />
                        </td>
                        <td class="px-4 py-2 font-medium text-navy-900">{{ $film->title }}</td>
                        <td class="px-4 py-2">{{ $film->genre }}</td>
                        <td class="px-4 py-2 whitespace-nowrap">{{ $film->duration_min }} menit</td>
                        <td class="px-4 py-2">{{ $film->rating }}</td>
                        <td class="px-4 py-2">{{ $film->status->label() }}</td>
                        <td class="px-4 py-2">{{ $film->showtimes_count }}</td>
                        <td class="px-4 py-2 text-right whitespace-nowrap space-x-3">
                            <a href="{{ route('admin.films.edit', $film) }}" class="text-gold-700 hover:text-gold-700 font-medium">Ubah</a>
                            <x-admin-delete-button :action="route('admin.films.destroy', $film)" :label="'film '.$film->title" />
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-6 text-center text-slate-500">Belum ada film.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $films->links() }}
</x-admin-layout>
