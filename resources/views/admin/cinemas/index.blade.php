<x-admin-layout title="Kelola Bioskop">
    <div class="flex justify-end">
        <a href="{{ route('admin.cinemas.create') }}"><x-primary-button type="button">Tambah Bioskop</x-primary-button></a>
    </div>

    <div class="panel overflow-x-auto">
        <table class="table-dark">
            <thead>
                <tr>
                    <th class="px-4 py-3">Nama</th>
                    <th class="px-4 py-3">Kota</th>
                    <th class="px-4 py-3">Alamat</th>
                    <th class="px-4 py-3">Studio</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($cinemas as $cinema)
                    <tr>
                        <td class="px-4 py-2 font-medium text-navy-900">{{ $cinema->name }}</td>
                        <td class="px-4 py-2">{{ $cinema->city }}</td>
                        <td class="px-4 py-2">{{ $cinema->address }}</td>
                        <td class="px-4 py-2">{{ $cinema->studios_count }}</td>
                        <td class="px-4 py-2 text-right whitespace-nowrap space-x-3">
                            <a href="{{ route('admin.cinemas.edit', $cinema) }}" class="text-gold-700 hover:text-gold-700 font-medium">Ubah</a>
                            <x-admin-delete-button :action="route('admin.cinemas.destroy', $cinema)" :label="'bioskop '.$cinema->name.' beserta studionya'" />
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada bioskop.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $cinemas->links() }}
</x-admin-layout>
