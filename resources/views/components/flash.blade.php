@if (session('success'))
    <div class="rounded-xl bg-emerald-500/10 border border-emerald-400/30 px-4 py-3 text-sm text-emerald-300" role="status">
        {{ session('success') }}
    </div>
@endif

@if (session('info'))
    <div class="rounded-xl bg-amber-400/10 border border-amber-400/30 px-4 py-3 text-sm text-amber-100" role="status">
        {{ session('info') }}
    </div>
@endif

@if (session('error'))
    <div class="rounded-xl bg-rose-500/10 border border-rose-400/30 px-4 py-3 text-sm text-rose-300" role="alert">
        {{ session('error') }}
    </div>
@endif
