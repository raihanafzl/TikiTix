<x-admin-layout title="Tambah Studio">
    <div class="panel p-6">
        <form method="POST" action="{{ route('admin.studios.store') }}">
            @include('admin.studios._form')
        </form>
    </div>
</x-admin-layout>
