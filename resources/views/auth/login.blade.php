<x-auth-split-layout title="Masuk">
    <div class="mx-auto w-full max-w-sm">

        <h1 class="text-3xl font-semibold tracking-tight text-slate-900">Masuk</h1>
        <p class="mt-3 text-sm text-slate-700">
            Belum punya akun?
            <a href="{{ route('register') }}"
               class="font-semibold text-slate-900 underline underline-offset-2 transition-colors hover:text-orange-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-900">
                Daftar
            </a>
        </p>

        <x-auth-session-status class="mt-6 !text-green-800" :status="session('status')" />

        <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
            @csrf

            <x-auth-input name="email" label="Email" type="email" :value="old('email')"
                placeholder="nama@email.com" autocomplete="username" autofocus />

            <x-auth-password autocomplete="current-password" />

            {{-- Ingat saya dan lupa kata sandi --}}
            <div class="flex items-center justify-between gap-4">
                <label for="remember_me" class="inline-flex items-center gap-2.5">
                    <input id="remember_me" name="remember" type="checkbox"
                           class="h-4 w-4 rounded border-slate-500 text-slate-800 focus:ring-slate-600">
                    <span class="text-sm text-slate-800">Ingat saya</span>
                </label>

                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}"
                       class="text-sm font-medium text-slate-800 underline underline-offset-2 transition-colors hover:text-orange-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-900">
                        Lupa kata sandi?
                    </a>
                @endif
            </div>

            <button type="submit"
                    class="lc-primary-button w-full px-4 py-3 text-sm font-semibold focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-900">
                Masuk
            </button>
        </form>
    </div>
</x-auth-split-layout>
