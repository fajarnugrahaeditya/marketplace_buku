<?php

namespace App\Http\Controllers\Author;

use App\Http\Controllers\Controller;
use App\Services\AuthorEarnings;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EarningsController extends Controller
{
    /** Halaman pendapatan: saldo royalti, penjualan per buku, dan riwayat penjualan. */
    public function index(Request $request, AuthorEarnings $earnings): View
    {
        $authorId = (int) $request->user()->id;

        return view('author.earnings', [
            'summary' => $earnings->summary($authorId),
            'perBook' => $earnings->perBook($authorId),
            'history' => $earnings->history($authorId),
        ]);
    }
}
