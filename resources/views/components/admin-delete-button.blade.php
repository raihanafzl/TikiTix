@props(['action', 'label'])

<form method="POST" action="{{ $action }}" class="inline"
      onsubmit="return confirm(@js('Hapus '.$label.'? Tindakan ini tidak bisa dibatalkan.'))">
    @csrf
    @method('DELETE')
    <button type="submit" class="font-medium text-rose-700 hover:text-rose-700">Hapus</button>
</form>
