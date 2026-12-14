@if (session('success'))
    <div class="rounded-xl bg-emerald-500/10 border border-emerald-400/30 px-4 py-3 text-sm text-emerald-700" role="status">
        {{ session('success') }}
    </div>
@endif

@if (session('info'))
    <div class="rounded-xl bg-amber-400/10 border border-amber-400/30 px-4 py-3 text-sm text-amber-800" role="status">
        {{ session('info') }}
    </div>
@endif

@if (session('error'))
    <div class="rounded-xl bg-rose-500/10 border border-rose-400/30 px-4 py-3 text-sm text-rose-700" role="alert">
        {{ session('error') }}
    </div>
@endif
