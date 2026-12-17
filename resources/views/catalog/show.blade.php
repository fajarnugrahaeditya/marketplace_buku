
@php
    $licenseLabels = [
        'own_work' => 'Karya sendiri',
        'creative_commons' => 'Creative Commons',
        'public_domain' => 'Domain publik',
        'with_permission' => 'Dengan izin pemilik',
    ];

    $isAdmin = auth()->check() && auth()->user()->role === 'admin';

    $btn = 'inline-flex items-center justify-center px-4 py-2 rounded-xl font-semibold text-sm transition-all duration-200';
@endphp

<x-catalog-layout :title="$book->title">
    <div class="py-10">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">

            {{-- Kembali ke katalog --}}
            <a href="{{ route('catalog.index') }}"
                class="inline-flex items-center gap-2 text-sm font-medium text-white/90 hover:text-white transition-colors">
                &larr; Kembali ke katalog
            </a>

            {{-- Notifikasi --}}
            @if (session('status'))
                <div class="lc-glass-card p-4 text-sm text-green-700">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="lc-glass-card p-4 text-sm text-red-700">
                    {{ session('error') }}
                </div>
            @endif

            {{-- Detail buku --}}
            <div class="lc-glass-card p-6 md:p-8 flex flex-col md:flex-row gap-8">

                {{-- Cover buku --}}
                <div class="w-full md:w-64 shrink-0">
                    <div class="overflow-hidden rounded-2xl bg-white/50 shadow-md">
                        <img
                            src="{{ asset('storage/'.$book->cover) }}"
                            alt="Cover {{ $book->title }}"
                            class="w-full h-auto object-contain"
                        >
                    </div>
                </div>

                {{-- Informasi buku --}}
                <div class="flex-1 min-w-0 space-y-5">

                    {{-- Judul dan penulis --}}
                    <div>
                        <span class="lc-glass-badge">
                            Detail Buku
                        </span>

                        <h1 class="mt-4 text-2xl sm:text-3xl font-bold leading-tight text-gray-900">
                            {{ $book->title }}
                        </h1>

                        @if ($book->author)
                            <p class="mt-2 text-sm text-gray-600">
                                oleh
                                <a href="{{ route('authors.show', ['authorProfile' => $book->author_id]) }}"
                                    class="font-semibold text-blue-700 hover:text-blue-800 hover:underline">
                                    {{ $book->author->pen_name }}
                                </a>
                            </p>
                        @endif

                        @if ($ratingSummary['count'] > 0)
                            <a href="#ulasan"
                                class="mt-2 inline-flex items-center gap-2 text-sm text-gray-600 hover:text-gray-900">
                                <x-stars :rating="$ratingSummary['avg']" class="text-base" />
                                <span class="font-semibold text-gray-900">{{ number_format($ratingSummary['avg'], 1, ',', '.') }}</span>
                                <span>({{ $ratingSummary['count'] }} ulasan)</span>
                            </a>
                        @endif
                    </div>

                    {{-- Kategori --}}
                    @if ($book->categories->isNotEmpty())
                        <div class="flex flex-wrap gap-2">
                            @foreach ($book->categories as $category)
                                <a href="{{ route('catalog.index', ['kategori' => $category->slug]) }}"
                                    class="inline-flex items-center px-3 py-1.5 rounded-full
                                           border border-white/70 bg-white/60
                                           text-xs font-medium text-gray-700
                                           hover:bg-white/90 transition-colors">
                                    {{ $category->name }}
                                </a>
                            @endforeach
                        </div>
                    @endif

                    {{-- Harga --}}
                    <div class="rounded-2xl border border-white/70 bg-white/50 p-4">
                        <p class="text-xs font-medium text-gray-500">
                            Harga Buku
                        </p>

                        <div class="mt-1 text-2xl font-bold text-gray-900">
                            {{ $book->price === 0 ? 'Gratis' : 'Rp'.number_format($book->price, 0, ',', '.') }}
                        </div>
                    </div>

                    {{-- Informasi lisensi --}}
                    <div class="text-sm text-gray-600">
                        <span class="font-semibold text-gray-800">Lisensi:</span>

                        <span class="inline-flex items-center ml-1 px-2.5 py-1 rounded-full
                                     bg-blue-50 text-blue-700 font-medium text-xs">
                            {{ $licenseLabels[$book->license_type] ?? $book->license_type }}
                        </span>

                        @if ($book->license_type !== 'own_work' && $book->source_url)
                            <div class="mt-2">
                                <a href="{{ $book->source_url }}"
                                    target="_blank"
                                    rel="noopener noreferrer nofollow"
                                    class="text-blue-700 hover:text-blue-800 hover:underline font-medium">
                                    Lihat sumber atau bukti izin &rarr;
                                </a>
                            </div>
                        @endif
                    </div>

                    {{-- Sinopsis --}}
                    @if ($book->synopsis)
                        <div class="border-t border-gray-300/50 pt-4">
                            <h2 class="text-base font-bold text-gray-900">
                                Sinopsis
                            </h2>

                            <p class="mt-2 text-sm leading-relaxed text-gray-600 whitespace-pre-line">
                                {{ $book->synopsis }}
                            </p>
                        </div>
                    @endif

                    {{-- Tombol aksi --}}
                    <div class="pt-2 space-y-4">

                        @if ($book->isFree())
                            @guest
                                <a href="{{ route('login') }}"
                                    class="{{ $btn }} lc-primary-button">
                                    Masuk untuk mengambil buku gratis
                                </a>
                            @else
                                @if ($isAdmin)
                                    <p class="text-sm text-gray-500">
                                        Akun admin tidak dapat mengambil buku.
                                    </p>
                                @elseif ($isOwnBook)
                                    <p class="text-sm text-gray-500">
                                        Ini buku Anda.
                                    </p>
                                @elseif ($owned)
                                    <a href="{{ route('library.index') }}"
                                        class="{{ $btn }} bg-green-100 text-green-700 hover:bg-green-200">
                                        Sudah ada di Pustaka Saya
                                    </a>
                                @else
                                    <form method="POST"
                                        action="{{ route('library.claim', ['book' => $book->slug]) }}">
                                        @csrf

                                        <button type="submit"
                                            class="{{ $btn }} lc-primary-button">
                                            Ambil buku gratis
                                        </button>
                                    </form>
                                @endif
                            @endguest
                        @else
                            @guest
                                <a href="{{ route('login') }}"
                                    class="{{ $btn }} lc-primary-button">
                                    Masuk untuk membeli buku
                                </a>
                            @else
                                @if ($isAdmin)
                                    <p class="text-sm text-gray-500">
                                        Akun admin tidak dapat membeli buku.
                                    </p>
                                @elseif ($isOwnBook)
                                    <p class="text-sm text-gray-500">
                                        Ini buku Anda.
                                    </p>
                                @elseif ($owned)
                                    <a href="{{ route('library.index') }}"
                                        class="{{ $btn }} bg-green-100 text-green-700 hover:bg-green-200">
                                        Sudah ada di Pustaka Saya
                                    </a>
                                @elseif ($inCart)
                                    <a href="{{ route('cart.index') }}"
                                        class="{{ $btn }} bg-yellow-100 text-yellow-800 hover:bg-yellow-200">
                                        Sudah di keranjang &mdash; lihat keranjang
                                    </a>
                                @else
                                    <form method="POST"
                                        action="{{ route('cart.store', ['book' => $book->slug]) }}">
                                        @csrf

                                        <button type="submit"
                                            class="{{ $btn }} lc-primary-button">
                                            Tambah ke keranjang
                                        </button>
                                    </form>
                                @endif
                            @endguest
                        @endif

                        {{-- Pratinjau PDF --}}
                        @if ($book->previewFile)
                            <div>
                                @guest
                                    <a href="{{ route('login') }}"
                                        class="text-sm font-medium text-[#EA5924] hover:underline">
                                        Masuk untuk mengunduh pratinjau &rarr;
                                    </a>
                                @else
                                    <a href="{{ route('catalog.preview', ['book' => $book->slug]) }}"
                                        target="_blank"
                                        class="text-sm font-medium text-blue-700 hover:text-blue-800 hover:underline">
                                        Buka pratinjau (PDF) &rarr;
                                    </a>
                                @endguest
                            </div>
                        @endif

                        {{-- Salin tautan --}}
                        <div x-data="{
                            copied: false,
                            copy() {
                                const url = @js(route('catalog.show', ['book' => $book->slug]));
                                const done = () => {
                                    this.copied = true;
                                    setTimeout(() => this.copied = false, 2000);
                                };

                                if (navigator.clipboard && window.isSecureContext) {
                                    navigator.clipboard.writeText(url).then(done);
                                } else {
                                    const t = document.createElement('textarea');
                                    t.value = url;
                                    t.style.position = 'fixed';
                                    t.style.opacity = '0';
                                    document.body.appendChild(t);
                                    t.select();

                                    try {
                                        document.execCommand('copy');
                                        done();
                                    } catch (e) {}

                                    document.body.removeChild(t);
                                }
                            }
                        }">
                            <button type="button"
                                @click="copy()"
                                class="{{ $btn }} border border-gray-300/70 bg-white/60 text-gray-700 hover:bg-white/90">
                                <span x-text="copied ? 'Tautan disalin!' : 'Salin tautan'">
                                    Salin tautan
                                </span>
                            </button>
                        </div>

                        {{-- Laporkan buku --}}
                        @auth
                            @unless ($isAdmin || $isOwnBook)
                                @if ($myOpenReport)
                                    <p id="lapor" class="text-xs text-gray-500">
                                        Laporan Anda untuk buku ini sedang ditinjau admin.
                                    </p>
                                @else
                                    <div id="lapor" x-data="{ open: {{ $errors->report->any() ? 'true' : 'false' }} }">
                                        <button type="button" @click="open = !open"
                                            class="text-xs font-medium text-gray-500 hover:text-red-600 hover:underline">
                                            Laporkan buku ini
                                        </button>

                                        <form x-show="open" x-cloak method="POST"
                                            action="{{ route('reports.store', ['book' => $book->slug]) }}"
                                            class="mt-3 rounded-2xl border border-white/70 bg-white/50 p-4 space-y-3">
                                            @csrf

                                            <label for="report_reason" class="block text-sm font-semibold text-gray-800">
                                                Apa masalah pada buku ini?
                                            </label>
                                            <p class="text-xs text-gray-500">
                                                Contoh: buku ini menjiplak karya orang lain atau melanggar hak distribusi.
                                            </p>

                                            <textarea id="report_reason" name="reason" rows="3" maxlength="1000" required
                                                class="w-full rounded-xl border-gray-300/70 bg-white/70 text-sm focus:border-blue-400 focus:ring-blue-400">{{ old('reason') }}</textarea>

                                            @error('reason', 'report')
                                                <p class="text-xs text-red-600">{{ $message }}</p>
                                            @enderror

                                            <button type="submit" class="{{ $btn }} lc-primary-button">
                                                Kirim laporan
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            @endunless
                        @endauth

                    </div>
                </div>
            </div>

            {{-- Ulasan --}}
            <section id="ulasan" class="lc-glass-card p-6 md:p-8 space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-lg font-bold text-gray-900">
                        Ulasan pembaca
                    </h2>

                    @if ($ratingSummary['count'] > 0)
                        <div class="flex items-center gap-2 text-sm text-gray-600">
                            <x-stars :rating="$ratingSummary['avg']" class="text-lg" />
                            <span class="font-semibold text-gray-900">{{ number_format($ratingSummary['avg'], 1, ',', '.') }}</span>
                            <span>({{ $ratingSummary['count'] }} ulasan)</span>
                        </div>
                    @endif
                </div>

                {{-- Form ulasan --}}
                @guest
                    <p class="text-sm text-gray-600">
                        <a href="{{ route('login') }}" class="font-semibold text-blue-700 hover:underline">Masuk</a>
                        dan miliki buku ini untuk menulis ulasan.
                    </p>
                @else
                    @if ($isAdmin)
                        {{-- admin tidak menulis ulasan --}}
                    @elseif ($isOwnBook)
                        <p class="text-sm text-gray-500">
                            Anda tidak bisa mengulas buku milik sendiri.
                        </p>
                    @elseif ($owned)
                        <form method="POST"
                            action="{{ route('reviews.store', ['book' => $book->slug]) }}"
                            x-data="{ rating: {{ (int) old('rating', $myReview->rating ?? 0) }}, hover: 0 }"
                            class="rounded-2xl border border-white/70 bg-white/50 p-4 space-y-3">
                            @csrf

                            <p class="text-sm font-semibold text-gray-800">
                                {{ $myReview ? 'Ubah ulasan Anda' : 'Tulis ulasan Anda' }}
                            </p>

                            <div class="flex items-center gap-1" @mouseleave="hover = 0">
                                @for ($i = 1; $i <= 5; $i++)
                                    <button type="button"
                                        @click="rating = {{ $i }}"
                                        @mouseenter="hover = {{ $i }}"
                                        class="text-3xl leading-none transition-colors"
                                        :class="(hover || rating) >= {{ $i }} ? 'text-amber-500' : 'text-gray-300'"
                                        aria-label="Beri {{ $i }} bintang">★</button>
                                @endfor

                                <span class="ml-2 text-xs text-gray-500" x-show="rating === 0">Pilih bintang</span>
                            </div>

                            <input type="hidden" name="rating" x-model="rating">

                            @error('rating')
                                <p class="text-xs text-red-600">{{ $message }}</p>
                            @enderror

                            <textarea name="comment" rows="3" maxlength="1000"
                                placeholder="Ceritakan pendapat Anda tentang buku ini (opsional)"
                                class="w-full rounded-xl border-gray-300/70 bg-white/70 text-sm focus:border-blue-400 focus:ring-blue-400">{{ old('comment', $myReview->comment ?? '') }}</textarea>

                            @error('comment')
                                <p class="text-xs text-red-600">{{ $message }}</p>
                            @enderror

                            <button type="submit" class="{{ $btn }} lc-primary-button">
                                {{ $myReview ? 'Simpan perubahan' : 'Kirim ulasan' }}
                            </button>
                        </form>

                        @if ($myReview)
                            <form method="POST"
                                action="{{ route('reviews.destroy', ['book' => $book->slug]) }}"
                                onsubmit="return confirm('Hapus ulasan Anda?')">
                                @csrf
                                @method('DELETE')

                                <button type="submit" class="text-xs font-medium text-red-600 hover:underline">
                                    Hapus ulasan saya
                                </button>
                            </form>
                        @endif
                    @else
                        <p class="text-sm text-gray-500">
                            Hanya pembaca yang memiliki buku ini yang dapat menulis ulasan.
                        </p>
                    @endif
                @endguest

                {{-- Daftar ulasan --}}
                <div class="space-y-3">
                    @forelse ($reviews as $review)
                        <article class="rounded-2xl border border-white/70 bg-white/50 p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-semibold text-gray-900">{{ $review->user?->name }}</span>

                                    @if ($myReview && $review->id === $myReview->id)
                                        <span class="lc-glass-badge">Ulasan Anda</span>
                                    @endif
                                </div>

                                <span class="text-xs text-gray-500">
                                    {{ $review->updated_at->timezone('Asia/Jakarta')->format('d M Y') }}
                                </span>
                            </div>

                            <x-stars :rating="$review->rating" class="mt-1 text-base" />

                            @if ($review->comment)
                                <p class="mt-2 text-sm leading-relaxed text-gray-700 whitespace-pre-line">{{ $review->comment }}</p>
                            @endif
                        </article>
                    @empty
                        <p class="text-sm text-gray-600">
                            Belum ada ulasan untuk buku ini.
                        </p>
                    @endforelse

                    @if ($reviews->hasPages())
                        <div>
                            {{ $reviews->links() }}
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>
</x-catalog-layout>
