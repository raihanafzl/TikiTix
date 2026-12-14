@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-lg border-white/15 bg-ink-850 text-gray-100 shadow-sm placeholder-gray-500 focus:border-gold-400 focus:ring-gold-400 disabled:opacity-50']) }}>
