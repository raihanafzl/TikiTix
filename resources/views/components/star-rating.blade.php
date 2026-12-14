{{-- Bintang statis (hanya tampilan). value: 0–5, boleh desimal (dibulatkan ke setengah bintang). --}}
@props(['value' => 0, 'size' => 'h-4 w-4'])

@php
    $rounded = round((float) $value * 2) / 2;
    $uid = 'bintang-'.\Illuminate\Support\Str::random(6);
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-0.5']) }} role="img" aria-label="{{ number_format((float) $value, 1, ',', '') }} dari 5 bintang">
    @for ($i = 1; $i <= 5; $i++)
        @php
            $fill = $rounded >= $i ? '#F5B301' : ($rounded >= $i - 0.5 ? "url(#{$uid})" : '#CBD5E1');
        @endphp
        <svg class="{{ $size }} shrink-0" viewBox="0 0 20 20" aria-hidden="true">
            @if ($i === 1)
                <defs>
                    <linearGradient id="{{ $uid }}"><stop offset="50%" stop-color="#F5B301"/><stop offset="50%" stop-color="#CBD5E1"/></linearGradient>
                </defs>
            @endif
            <path fill="{{ $fill }}" d="M10 1.5l2.6 5.3 5.9.9-4.25 4.1 1 5.85L10 14.9l-5.25 2.75 1-5.85L1.5 7.7l5.9-.9L10 1.5z"/>
        </svg>
    @endfor
</span>
