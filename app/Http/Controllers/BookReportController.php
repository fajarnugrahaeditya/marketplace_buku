<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BookReportController extends Controller
{
    /** Pembaca melaporkan buku yang sedang tayang. Laporan masuk ke panel Laporan admin. */
    public function store(Request $request, Book $book): RedirectResponse
    {
        abort_unless($book->status === 'published', 404);

        $user = $request->user();
        $back = redirect()->to(route('catalog.show', ['book' => $book->slug]).'#lapor');

        // Penulis tidak perlu melaporkan bukunya sendiri (bisa mengarsipkannya)
        if ((int) $book->author_id === (int) $user->id) {
            return $back->with('error', 'Anda tidak bisa melaporkan buku milik sendiri.');
        }

        $validator = Validator::make($request->all(), [
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'reason.required' => 'Tuliskan alasan laporan Anda.',
            'reason.min' => 'Alasan laporan minimal 10 karakter agar admin paham masalahnya.',
            'reason.max' => 'Alasan laporan maksimal 1000 karakter.',
        ]);

        if ($validator->fails()) {
            // error bag terpisah supaya tidak tertukar dengan error form ulasan
            return $back->withErrors($validator, 'report')->withInput();
        }

        // Satu laporan terbuka per pengguna per buku, supaya admin tidak dibanjiri laporan ganda
        $alreadyOpen = Report::where('user_id', $user->id)
            ->where('book_id', $book->id)
            ->where('status', 'open')
            ->exists();

        if ($alreadyOpen) {
            return $back->with('error', 'Anda sudah melaporkan buku ini dan laporannya masih ditinjau admin.');
        }

        Report::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'reason' => trim((string) $validator->validated()['reason']),
        ]);

        return $back->with('status', 'Terima kasih, laporan Anda sudah dikirim ke admin.');
    }
}
