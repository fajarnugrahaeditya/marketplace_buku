@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'placeholder' => null,
    'autocomplete' => null,
    'autofocus' => false,
    'hint' => null,
])

{{-- Kolom isian untuk halaman masuk/daftar: label terlihat, isian kaca, pesan galat dari validasi --}}
<div>
    <label for="{{ $name }}" class="block text-sm font-medium text-slate-800">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}"
           required @if ($autofocus) autofocus @endif
           @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
           @if ($placeholder) placeholder="{{ $placeholder }}" @endif
           {{ $attributes->class('lc-glass-input mt-1.5 block px-4 py-3 text-sm placeholder:text-slate-500') }}>
    @if ($hint)
        <p class="mt-1.5 text-xs text-slate-700">{{ $hint }}</p>
    @endif
    <x-input-error :messages="$errors->get($name)" class="mt-2 !text-red-800" />
</div>
