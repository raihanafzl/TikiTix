<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 rounded-full bg-curtain-500 px-5 py-2.5 text-sm font-bold uppercase tracking-wider text-navy-900 transition hover:bg-curtain-400 active:bg-curtain-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-curtain-400 focus-visible:ring-offset-2 focus-visible:ring-offset-ink-900 disabled:opacity-40']) }}>
    {{ $slot }}
</button>
