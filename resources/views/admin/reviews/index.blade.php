<x-admin-layout title="Ulasan Film">
    <form method="GET" action="{{ route('admin.reviews.index') }}" class="panel grid gap-3 p-4 sm:grid-cols-[1fr_12rem_auto] sm:items-end">
        <div>
            <x-input-label for="film" value="Film" />
            <select id="film" name="film" class="mt-1 block w-full text-sm">
                <option value="">Semua film</option>
                @foreach ($films as $film)
                    <option value="{{ $film->id }}" @selected($filmId === $film->id)>{{ $film->title }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <x-input-label for="rating" value="Rating" />
            <select id="rating" name="rating" class="mt-1 block w-full text-sm">
                <option value="">Semua rating</option>
                @foreach ([5, 4, 3, 2, 1] as $star)
                    <option value="{{ $star }}" @selected($rating === $star)>{{ $star }} bintang</option>
                @endforeach
            </select>
        </div>
        <x-primary-button>Terapkan</x-primary-button>
    </form>

    <div class="panel overflow-x-auto">
        <table class="table-dark">
            <thead>
                <tr>
                    <th class="px-4 py-3">Film</th>
                    <th class="px-4 py-3">Pengguna</th>
                    <th class="px-4 py-3">Rating</th>
                    <th class="px-4 py-3">Ulasan</th>
                    <th class="px-4 py-3">Tanggal</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reviews as $review)
                    <tr data-admin-review="{{ $review->id }}">
                        <td class="px-4 py-2 font-medium text-navy-900">{{ $review->film->title }}</td>
                        <td class="px-4 py-2">
                            <span class="block text-navy-900">{{ $review->user->name }}</span>
                            <span class="block text-xs text-slate-500">{{ $review->user->email }}</span>
                        </td>
                        <td class="px-4 py-2 whitespace-nowrap"><x-star-rating :value="$review->rating" size="h-3.5 w-3.5" /></td>
                        <td class="max-w-md px-4 py-2 text-slate-600">
                            <span class="line-clamp-3 break-words">{{ $review->comment ?? '–' }}</span>
                        </td>
                        <td class="px-4 py-2 whitespace-nowrap text-slate-500">{{ $review->created_at->translatedFormat('j M Y H:i') }}</td>
                        <td class="px-4 py-2 text-right">
                            <x-admin-delete-button :action="route('admin.reviews.destroy', $review)" :label="'ulasan '.$review->user->name.' untuk '.$review->film->title" />
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada ulasan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $reviews->links() }}
</x-admin-layout>
