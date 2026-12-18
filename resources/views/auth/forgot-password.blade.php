<x-auth-split-layout title="Lupa kata sandi">
    <div class="mx-auto w-full max-w-sm">

        <h1 class="text-3xl font-semibold tracking-tight text-slate-900">Lupa kata sandi?</h1>
        <p class="mt-3 text-sm leading-relaxed text-slate-700">
            Tidak masalah. Masukkan email akunmu dan kami akan mengirim tautan untuk membuat kata sandi baru.
        </p>

        <x-auth-session-status class="mt-6 !text-green-800" :status="session('status')" />

        <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5">
            @csrf

            <x-auth-input name="email" label="Email" type="email" :value="old('email')"
                placeholder="nama@email.com" autofocus />

            <button type="submit"
                    class="lc-primary-button w-full px-4 py-3 text-sm font-semibold focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-900">
                Kirim tautan reset
            </button>
        </form>

        <div class="mt-6">
            <x-back-link :href="route('login')" tone="light">Kembali ke halaman masuk</x-back-link>
        </div>
    </div>
</x-auth-split-layout>
