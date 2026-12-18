@php
    $rupiah = fn ($n) => 'Rp'.number_format((int) $n, 0, ',', '.');
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-white leading-tight">
                    Pendapatan
                </h2>
                <p class="mt-1 text-sm text-white/70">
                    Pantau saldo royalti dan penjualan buku Anda.
                </p>
            </div>

            <x-back-link :href="route('author.dashboard')"
                class="justify-center rounded-xl border border-white/20 bg-[#1F2937] px-5 py-3 text-xs font-semibold uppercase tracking-widest !text-white shadow-lg transition-all duration-300 hover:-translate-y-0.5 hover:bg-[#111827] hover:!text-[var(--lc-orange-bright)] hover:shadow-xl focus-visible:!text-[var(--lc-orange-bright)]">
                Kembali ke dashboard
            </x-back-link>
        </div>
    </x-slot>

    <div class="py-10 sm:py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Ringkasan --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <x-stat-card label="Saldo royalti" :value="$rupiah($summary['balance'])" />
                <x-stat-card label="Total pendapatan" :value="$rupiah($summary['total'])" />
                <x-stat-card label="Pendapatan bulan ini" :value="$rupiah($summary['month'])" />
                <x-stat-card label="Buku terjual" :value="$summary['sold']" />
            </div>

            
            <p class="text-sm text-white">
                Royalti dicatat otomatis saat pembeli melunasi pesanan, sesuai persentase bagi hasil
                yang berlaku pada saat transaksi. Penarikan saldo belum tersedia di versi ini.
            </p>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                {{-- Penjualan per buku --}}
                <section class="lc-glass-card p-5 sm:p-6 space-y-5 lg:col-span-1">
                    <h3 class="font-bold text-gray-900">
                        Penjualan per buku
                    </h3>

                    @forelse ($perBook as $row)
                        <div class="flex items-center gap-3 rounded-xl border border-white/60 bg-white/40 p-3">
                            <img
                                src="{{ asset('storage/'.$row->cover) }}"
                                alt="Cover {{ $row->title }}"
                                class="w-10 h-14 object-cover rounded-lg shadow-sm shrink-0"
                            >

                            <div class="flex-1 min-w-0">
                                <p class="font-semibold text-sm text-gray-900 truncate">
                                    {{ $row->title }}
                                </p>
                                <p class="text-xs text-gray-500">
                                    {{ number_format($row->sold, 0, ',', '.') }} terjual
                                </p>
                            </div>

                            <span class="text-sm font-semibold text-gray-900 shrink-0">
                                {{ $rupiah($row->income) }}
                            </span>
                        </div>
                    @empty
                        <div class="rounded-xl border border-white/60 bg-white/40 p-5">
                            <p class="text-sm leading-relaxed text-gray-600">
                                Belum ada penjualan. Terbitkan buku berbayar agar pembaca bisa membelinya.
                            </p>
                        </div>
                    @endforelse
                </section>

                {{-- Riwayat penjualan --}}
                <section class="lc-glass-card overflow-hidden lg:col-span-2">
                    <div class="p-5 sm:p-6 pb-3">
                        <h3 class="font-bold text-gray-900">
                            Riwayat penjualan
                        </h3>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-gray-700">
                            <thead class="border-y border-white/70 bg-white/50 text-xs uppercase tracking-wider text-gray-600">
                                <tr>
                                    <th class="whitespace-nowrap px-6 py-3">Waktu (WIB)</th>
                                    <th class="w-full px-6 py-3">Buku</th>
                                    <th class="whitespace-nowrap px-6 py-3 text-right">Harga</th>
                                    <th class="whitespace-nowrap px-6 py-3 text-right">Bagian Anda</th>
                                    <th class="whitespace-nowrap px-6 py-3 text-right">Royalti</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-white/70">
                                @forelse ($history as $row)
                                    <tr class="transition-colors hover:bg-white/40">
                                        <td class="whitespace-nowrap px-6 py-3">
                                            {{ \Illuminate\Support\Carbon::parse($row->created_at, 'UTC')->timezone('Asia/Jakarta')->format('d M Y H:i') }}
                                        </td>
                                        <td class="px-6 py-3 font-semibold text-gray-900">
                                            {{ $row->title }}
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-3 text-right">
                                            {{ $rupiah($row->price) }}
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-3 text-right">
                                            {{ $row->royalty_percent }}%
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-3 text-right font-semibold text-gray-900">
                                            {{ $rupiah($row->amount) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-6 py-10 text-center text-sm text-gray-600">
                                            Belum ada riwayat penjualan.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($history->hasPages())
                        <div class="p-4">
                            {{ $history->links() }}
                        </div>
                    @endif
                </section>
            </div>

        </div>
    </div>
</x-app-layout>
