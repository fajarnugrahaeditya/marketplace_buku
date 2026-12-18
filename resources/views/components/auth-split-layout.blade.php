@props([
    'title' => null,
    // Slide perkenalan di panel kiri. Gambar: public/images/perkenalanweb1.webp sampai perkenalanweb3.webp
    'slides' => [
        ['title' => 'Temukan buku digital dari penulis indie', 'text' => 'Jelajahi katalog buku gratis dan berbayar, lengkap dengan pratinjau sebelum membeli.'],
        ['title' => 'Terbitkan karyamu sendiri', 'text' => 'Unggah buku, atur harganya, dan terima 90% royalti dari setiap penjualan.'],
        ['title' => 'Baca kapan saja di Pustaka Saya', 'text' => 'Buku yang sudah kamu miliki tersimpan rapi dan siap diunduh kapan pun.'],
    ],
])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ? $title.' - ' : '' }}{{ config('app.name', 'Laravel') }}</title>

        <link rel="icon" type="image/png" href="{{ asset('images/logo_literacommerce.png') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-900 antialiased">

        {{-- Latar: gradasi yang sama dengan seluruh web, ditambah bercak cahaya yang di-blur --}}
        <div class="lc-page relative isolate flex min-h-screen items-center justify-center overflow-hidden px-4 py-8 sm:px-6">

            <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
                <div class="absolute -left-24 -top-32 h-[28rem] w-[28rem] rounded-full bg-sky-300/30 blur-3xl"></div>
                <div class="absolute -right-32 top-1/3 h-[30rem] w-[30rem] rounded-full bg-white/30 blur-3xl"></div>
                <div class="absolute -bottom-40 left-1/4 h-[26rem] w-[26rem] rounded-full bg-blue-500/30 blur-3xl"></div>
            </div>

            {{-- Card utama. Radius luar 28px, jarak 12px, radius panel dalam 16px (konsentris) --}}
            <div class="lc-glass-strong grid w-full max-w-5xl gap-3 !rounded-[28px] p-3 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">

                {{-- Panel kiri: slide perkenalan web (hanya di layar lebar) --}}
                <section
                    x-data="introSlider({{ count($slides) }})"
                    @keydown.left.prevent="go(i - 1)"
                    @keydown.right.prevent="go(i + 1)"
                    @mouseenter="paused = true" @mouseleave="paused = false"
                    @focusin="paused = true" @focusout="paused = false"
                    tabindex="0"
                    role="region" aria-roledescription="carousel" aria-label="Perkenalan LiteraCommerce"
                    class="relative hidden min-h-[34rem] select-none overflow-hidden rounded-2xl bg-slate-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white lg:block">

                    {{-- Jalur slide: bisa digeser dengan jari atau mouse --}}
                    <div class="absolute inset-0 cursor-grab touch-pan-y active:cursor-grabbing"
                         @pointerdown="down($event)" @pointermove="move($event)"
                         @pointerup="up()" @pointercancel="up()">
                        <div class="flex h-full"
                             :style="{ transform: `translateX(calc(${-i * 100}% + ${shown()}px))`, transition: dragging ? 'none' : 'transform 500ms cubic-bezier(0.22, 0.8, 0.3, 1)' }">
                            @foreach ($slides as $n => $slide)
                                <div class="relative h-full w-full shrink-0" role="group" aria-roledescription="slide"
                                     aria-label="{{ $n + 1 }} dari {{ count($slides) }}">
                                    {{-- Cadangan bila gambar belum ada --}}
                                    <div class="absolute inset-0 bg-gradient-to-br from-[#1F2937] via-[#304F78] to-[#A9C9EC]"></div>
                                    <img src="{{ asset('images/perkenalanweb'.($n + 1).'.webp') }}" alt=""
                                         draggable="false" onerror="this.remove()"
                                         class="absolute inset-0 h-full w-full object-cover">
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Peredup di atas dan bawah agar tulisan putih selalu terbaca di atas gambar apa pun --}}
                    <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 h-32 bg-gradient-to-b from-slate-950/60 to-transparent"></div>
                    <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 bottom-0 h-72 bg-gradient-to-t from-slate-950/85 via-slate-950/55 to-transparent"></div>

                    {{-- Merek dan tombol kembali --}}
                    <div class="absolute inset-x-6 top-6 flex items-center justify-between gap-3">
                        <a href="{{ route('catalog.index') }}" class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-white/95 p-1.5">
                                <img src="{{ asset('images/logo_literacommerce.png') }}" alt="" class="h-full w-full object-contain">
                            </span>
                            <span class="leading-tight">
                                <span class="block text-sm font-semibold text-white">LiteraCommerce</span>
                                <span class="block text-xs text-white/85">e-commerce buku digital</span>
                            </span>
                        </a>

                        <x-back-link :href="route('catalog.index')"
                            class="rounded-full bg-slate-950/40 px-3.5 py-1.5 text-xs backdrop-blur">
                            Kembali ke katalog
                        </x-back-link>
                    </div>

                    {{-- Keterangan slide dan penanda halaman --}}
                    <div class="pointer-events-none absolute inset-x-8 bottom-8">
                        <div aria-live="polite" class="min-h-[6.5rem]">
                            @foreach ($slides as $n => $slide)
                                <div x-show="i === {{ $n }}" x-cloak
                                     x-transition.opacity.duration.300ms>
                                    <p class="text-2xl font-semibold leading-snug text-white">{{ $slide['title'] }}</p>
                                    <p class="mt-2 text-sm leading-relaxed text-white/90">{{ $slide['text'] }}</p>
                                </div>
                            @endforeach
                        </div>

                        <div class="pointer-events-auto mt-5 flex items-center justify-center gap-2">
                            @foreach ($slides as $n => $slide)
                                <button type="button" @click="go({{ $n }})"
                                    aria-label="Tampilkan slide {{ $n + 1 }}"
                                    :aria-current="i === {{ $n }} ? 'true' : 'false'"
                                    class="group flex h-6 items-center">
                                    <span class="block h-1 rounded-full transition-all duration-300"
                                          :class="i === {{ $n }} ? 'w-12 bg-white' : 'w-8 bg-white/45 group-hover:bg-white/75'"></span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </section>

                {{-- Panel kanan: isi halaman (formulir) --}}
                <main class="flex flex-col justify-center px-4 py-8 sm:px-10 lg:px-12">
                    {{-- Merek ringkas untuk layar kecil, saat panel kiri disembunyikan --}}
                    <div class="mb-8 flex items-center justify-between gap-3 lg:hidden">
                        <a href="{{ route('catalog.index') }}" class="flex items-center gap-3">
                            <img src="{{ asset('images/logo_literacommerce.png') }}" alt="" class="h-9 w-9 object-contain">
                            <span class="leading-tight">
                                <span class="block text-sm font-semibold text-slate-900">LiteraCommerce</span>
                                <span class="block text-xs text-slate-600">e-commerce buku digital</span>
                            </span>
                        </a>
                        <x-back-link :href="route('catalog.index')" class="!text-slate-700 hover:!text-orange-800 text-xs">
                            Katalog
                        </x-back-link>
                    </div>

                    {{ $slot }}
                </main>
            </div>
        </div>

        <script>
            // Komponen slider perkenalan: geser dengan jari/mouse, panah keyboard, penanda halaman, dan putar otomatis
            document.addEventListener('alpine:init', () => {
                Alpine.data('introSlider', (total) => ({
                    i: 0, total, dx: 0, startX: null, dragging: false, paused: false, width: 1, timer: null,

                    init() {
                        const measure = () => { this.width = this.$el.clientWidth || 1; };
                        measure();
                        window.addEventListener('resize', measure);

                        // Putar otomatis tiap 6 detik, kecuali pengguna meminta gerak dikurangi
                        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                            this.timer = setInterval(() => {
                                if (!this.paused && !this.dragging && !document.hidden) this.go(this.i + 1);
                            }, 6000);
                        }
                    },

                    destroy() { clearInterval(this.timer); },

                    go(n) { this.i = (n + this.total) % this.total; },

                    // Di slide pertama/terakhir, geseran keluar ujung terasa berat
                    shown() {
                        const atEdge = (this.i === 0 && this.dx > 0) || (this.i === this.total - 1 && this.dx < 0);
                        return atEdge ? this.dx * 0.3 : this.dx;
                    },

                    down(e) {
                        if (e.pointerType === 'mouse' && e.button !== 0) return;
                        this.startX = e.clientX; this.dx = 0; this.dragging = true;
                        e.currentTarget.setPointerCapture?.(e.pointerId);
                    },

                    move(e) { if (this.dragging) this.dx = e.clientX - this.startX; },

                    up() {
                        if (!this.dragging) return;
                        if (Math.abs(this.dx) > this.width * 0.15) {
                            const next = this.i + (this.dx < 0 ? 1 : -1);
                            if (next >= 0 && next < this.total) this.go(next);
                        }
                        this.dragging = false; this.dx = 0;
                    },
                }));
            });
        </script>
    </body>
</html>
