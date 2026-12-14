<x-admin-layout title="Ubah Bioskop">
    <div class="panel p-6">
        <form method="POST" action="{{ route('admin.cinemas.update', $cinema) }}">
            @method('PUT')
            @include('admin.cinemas._form')
        </form>
    </div>
</x-admin-layout>
