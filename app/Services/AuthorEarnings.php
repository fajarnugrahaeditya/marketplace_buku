<?php

namespace App\Services;

use App\Models\RoyaltyTransaction;
use Illuminate\Support\Facades\DB;

/** Ringkasan pendapatan royalti penulis. Sumber datanya tabel royalty_transactions. */
class AuthorEarnings
{
    /** Status penarikan yang sudah mengurangi saldo (yang ditolak dikembalikan ke saldo). */
    private const WITHDRAWAL_COUNTED = ['requested', 'approved', 'transferred'];

    /**
     * @return array{total:int, sold:int, month:int, withdrawn:int, balance:int}
     */
    public function summary(int $authorId): array
    {
        $base = RoyaltyTransaction::where('author_id', $authorId);

        $total = (int) (clone $base)->sum('amount');
        $sold = (int) (clone $base)->count();

        // awal bulan menurut WIB, dikembalikan ke UTC karena database menyimpan UTC
        $monthStart = now('Asia/Jakarta')->startOfMonth()->utc();
        $month = (int) (clone $base)->where('created_at', '>=', $monthStart)->sum('amount');

        $withdrawn = (int) DB::table('withdrawals')
            ->where('author_id', $authorId)
            ->whereIn('status', self::WITHDRAWAL_COUNTED)
            ->sum('amount');

        return [
            'total' => $total,
            'sold' => $sold,
            'month' => $month,
            'withdrawn' => $withdrawn,
            'balance' => max(0, $total - $withdrawn),
        ];
    }

    /** Penjualan dan pendapatan per buku, yang terbesar dulu. */
    public function perBook(int $authorId)
    {
        return DB::table('royalty_transactions as rt')
            ->join('order_items as oi', 'oi.id', '=', 'rt.order_item_id')
            ->join('books as b', 'b.id', '=', 'oi.book_id')
            ->where('rt.author_id', $authorId)
            ->groupBy('b.id', 'b.title', 'b.cover')
            ->selectRaw('b.id, b.title, b.cover, count(*) as sold, sum(rt.amount) as income')
            ->orderByDesc('income')
            ->orderBy('b.title')
            ->get();
    }

    /** Riwayat penjualan, terbaru dulu. Sengaja tanpa data pembeli. */
    public function history(int $authorId, int $perPage = 15)
    {
        return DB::table('royalty_transactions as rt')
            ->join('order_items as oi', 'oi.id', '=', 'rt.order_item_id')
            ->join('books as b', 'b.id', '=', 'oi.book_id')
            ->where('rt.author_id', $authorId)
            ->orderByDesc('rt.created_at')
            ->orderByDesc('rt.id')
            ->select('rt.id', 'rt.created_at', 'rt.amount', 'oi.price', 'oi.royalty_percent', 'b.title')
            ->paginate($perPage);
    }
}
