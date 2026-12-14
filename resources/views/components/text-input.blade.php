@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-lg border-slate-200 bg-white text-slate-800 shadow-sm placeholder-slate-400 focus:border-gold-400 focus:ring-gold-400 disabled:opacity-50']) }}>
