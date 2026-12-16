@props(['rating' => 0])

@php
    $filled = (int) round((float) $rating);
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex leading-none']) }}
    role="img"
    aria-label="Rating {{ number_format((float) $rating, 1, ',', '.') }} dari 5">
    @for ($i = 1; $i <= 5; $i++)
        <span class="{{ $i <= $filled ? 'text-amber-500' : 'text-gray-300' }}">★</span>
    @endfor
</span>
