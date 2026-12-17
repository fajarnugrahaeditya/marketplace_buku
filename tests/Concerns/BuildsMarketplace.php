<?php

namespace Tests\Concerns;

use App\Models\AuthorProfile;
use App\Models\Book;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;

/** Pembantu kecil untuk menyiapkan data marketplace di tes. */
trait BuildsMarketplace
{
    protected function makeReader(): User
    {
        return User::factory()->create();
    }

    protected function makeAdmin(): User
    {
        return User::factory()->admin()->create();
    }

    /** Pengguna berperan penulis lengkap dengan profil penulisnya. */
    protected function makeAuthor(): User
    {
        $profile = AuthorProfile::factory()->create();

        return User::findOrFail($profile->user_id);
    }

    protected function makeBook(?User $author = null, array $attributes = []): Book
    {
        $author ??= $this->makeAuthor();

        return Book::factory()->create(['author_id' => $author->id] + $attributes);
    }

    /** Pembaca memasukkan buku ke keranjang lalu checkout lewat route yang sama dengan browser. */
    protected function placeOrder(User $reader, Book ...$books): Order
    {
        foreach ($books as $book) {
            $this->actingAs($reader)->post(route('cart.store', ['book' => $book->slug]));
        }

        $this->actingAs($reader)->post(route('checkout.store'));

        return Order::where('user_id', $reader->id)->latest('id')->firstOrFail();
    }

    /** Percobaan bayar Midtrans untuk sebuah pesanan (tanpa menghubungi Midtrans sungguhan). */
    protected function makePayment(Order $order, string $status = 'pending'): Payment
    {
        return Payment::create([
            'order_id' => $order->id,
            'midtrans_order_id' => $order->order_number.'-1',
            'status' => $status,
        ]);
    }
}
