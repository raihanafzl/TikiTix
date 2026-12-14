@props(['status'])

@php
    // $status: ['label' => ..., 'tone' => success|warning|danger, 'note' => ?string]
    $classes = [
        'success' => 'bg-emerald-500/15 text-emerald-300 ring-1 ring-inset ring-emerald-400/30',
        'warning' => 'bg-amber-400/15 text-amber-200 ring-1 ring-inset ring-amber-400/30',
        'danger' => 'bg-rose-500/15 text-rose-300 ring-1 ring-inset ring-rose-400/30',
    ][$status['tone']];
@endphp

<span class="inline-flex flex-col items-end">
    <span {{ $attributes->class(['rounded-full px-2.5 py-0.5 text-xs font-semibold', $classes]) }} data-status-label>{{ $status['label'] }}</span>
    @if ($status['note'])
        <span class="mt-0.5 text-[11px] text-gray-400">{{ $status['note'] }}</span>
    @endif
</span>
