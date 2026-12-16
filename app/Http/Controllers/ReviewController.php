<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Library;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReviewController extends Controller
{
    /** Kirim ulasan baru, atau ubah ulasan sendiri (satu ulasan per buku per pengguna). */
    public function store(Request $request, Book $book): RedirectResponse
    {
        abort_unless($book->status === 'published', 404);

        $user = $request->user();
        $back = $this->backTo($book);

        // Hanya pemilik buku (ada di Pustaka Saya) yang boleh mengulas
        if (! Library::where('user_id', $user->id)->where('book_id', $book->id)->exists()) {
            return $back->with('error', 'Hanya pembaca yang memiliki buku ini yang bisa memberi ulasan.');
        }

        $validator = Validator::make($request->all(), [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], [
            'rating.required' => 'Pilih jumlah bintang terlebih dahulu.',
            'rating.integer' => 'Rating tidak valid.',
            'rating.between' => 'Rating harus antara 1 sampai 5 bintang.',
            'comment.max' => 'Komentar maksimal 1000 karakter.',
        ]);

        if ($validator->fails()) {
            return $back->withErrors($validator)->withInput();
        }

        $data = $validator->validated();
        $comment = trim((string) ($data['comment'] ?? ''));

        $review = Review::where('user_id', $user->id)->where('book_id', $book->id)->first();
        $isNew = $review === null;

        if ($isNew) {
            $review = new Review;
            $review->user_id = $user->id;
            $review->book_id = $book->id;
        }

        $review->rating = (int) $data['rating'];
        $review->comment = $comment === '' ? null : $comment;
        $review->save();

        return $back->with('status', $isNew ? 'Terima kasih, ulasan Anda sudah dikirim.' : 'Ulasan Anda sudah diperbarui.');
    }

    /** Hapus ulasan milik sendiri. */
    public function destroy(Request $request, Book $book): RedirectResponse
    {
        $deleted = Review::where('user_id', $request->user()->id)
            ->where('book_id', $book->id)
            ->delete();

        return $this->backTo($book)->with(
            $deleted ? 'status' : 'error',
            $deleted ? 'Ulasan Anda sudah dihapus.' : 'Anda belum menulis ulasan untuk buku ini.'
        );
    }

    private function backTo(Book $book): RedirectResponse
    {
        return redirect()->to(route('catalog.show', ['book' => $book->slug]).'#ulasan');
    }
}
