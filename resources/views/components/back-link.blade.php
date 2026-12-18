@props(['href', 'tone' => 'dark'])

{{-- Tombol kembali: segitiga menghadap kiri. Warna dan hover diatur oleh .lc-back-link di app.css.
     tone="dark"  : untuk latar gelap/gradasi (teks putih)
     tone="light" : untuk di dalam card atau permukaan terang (teks gelap) --}}
<a href="{{ $href }}" {{ $attributes->class(['lc-back-link', 'lc-back-link--on-light' => $tone === 'light']) }}>
    <svg class="lc-back-link__icon" viewBox="0 0 12 12" aria-hidden="true">
        <path d="M10 1.8v8.4L2.2 6 10 1.8Z" fill="currentColor" stroke="currentColor"
              stroke-width="1.4" stroke-linejoin="round"/>
    </svg>
    <span>{{ $slot }}</span>
</a>
