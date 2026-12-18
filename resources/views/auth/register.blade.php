<x-auth-split-layout title="Daftar">
    <div class="mx-auto w-full max-w-sm">

        <h1 class="text-3xl font-semibold tracking-tight text-slate-900">Buat akun</h1>
        <p class="mt-3 text-sm text-slate-700">
            Sudah punya akun?
            <a href="{{ route('login') }}"
               class="font-semibold text-slate-900 underline underline-offset-2 transition-colors hover:text-orange-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-900">
                Masuk
            </a>
        </p>

        <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-5">
            @csrf

            <x-auth-input name="name" label="Nama" :value="old('name')"
                placeholder="Nama lengkap" autocomplete="name" autofocus />

            <x-auth-input name="email" label="Email" type="email" :value="old('email')"
                placeholder="nama@email.com" autocomplete="username" />

            <x-auth-password autocomplete="new-password" placeholder="Buat kata sandi"
                hint="Minimal 8 karakter." />

            <x-auth-password name="password_confirmation" label="Ulangi kata sandi"
                autocomplete="new-password" placeholder="Ketik ulang kata sandi" />

            <button type="submit"
                    class="lc-primary-button w-full px-4 py-3 text-sm font-semibold focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-900">
                Daftar
            </button>
        </form>
    </div>
</x-auth-split-layout>
