@props([
    'name' => 'password',
    'label' => 'Kata sandi',
    'placeholder' => 'Masukkan kata sandi',
    'autocomplete' => 'current-password',
    'hint' => null,
])

{{-- Kolom kata sandi dengan tombol tampilkan/sembunyikan --}}
<div x-data="{ show: false }">
    <label for="{{ $name }}" class="block text-sm font-medium text-slate-800">{{ $label }}</label>
    <div class="relative mt-1.5">
        <input id="{{ $name }}" name="{{ $name }}" :type="show ? 'text' : 'password'"
               required autocomplete="{{ $autocomplete }}" placeholder="{{ $placeholder }}"
               {{ $attributes->class('lc-glass-input block px-4 py-3 pr-12 text-sm placeholder:text-slate-500') }}>
        <button type="button" @click="show = !show"
                :aria-label="show ? 'Sembunyikan {{ strtolower($label) }}' : 'Tampilkan {{ strtolower($label) }}'"
                :aria-pressed="show.toString()"
                class="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-r-[10px] text-slate-600 transition-colors hover:text-slate-900 focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-slate-900">
            <svg x-show="!show" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>
            </svg>
            <svg x-show="show" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 3l18 18"/><path d="M10.6 5.1A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.1M6.6 6.6A17.4 17.4 0 0 0 2 12s3.6 7 10 7a10 10 0 0 0 4.4-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>
            </svg>
        </button>
    </div>
    @if ($hint)
        <p class="mt-1.5 text-xs text-slate-700">{{ $hint }}</p>
    @endif
    <x-input-error :messages="$errors->get($name)" class="mt-2 !text-red-800" />
</div>
