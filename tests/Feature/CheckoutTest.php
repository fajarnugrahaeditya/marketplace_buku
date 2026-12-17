<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Library;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsMarketplace;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use BuildsMarketplace;
    use RefreshDatabase;

    public function test_checkout_creates_a_pending_order_and_empties_the_cart(): void
    {
        $reader = $this->makeReader();
        $book = $this->makeBook(null, ['price' => 20000]);

        $order = $this->placeOrder($reader, $book);

        $this->assertSame('pending', $order->status);
        $this->assertSame(20000, $order->total);
        $this->assertTrue($order->expires_at->isFuture());
        $this->assertSame(0, CartItem::count());
        $this->assertSame(1, $order->items()->count());
    }

    public function test_order_expires_after_24_hours_by_default(): void
    {
        $order = $this->placeOrder($this->makeReader(), $this->makeBook());

        $this->assertEqualsWithDelta(24 * 3600, $order->created_at->diffInSeconds($order->expires_at), 5);
    }

    public function test_royalty_is_split_90_10_and_rounded_down_for_the_author(): void
    {
        // 12.345 x 90% = 11.110,5 -> penulis 11.110, sisanya 1.235 untuk platform
        $order = $this->placeOrder($this->makeReader(), $this->makeBook(null, ['price' => 12345]));

        $line = $order->items()->firstOrFail();
        $this->assertSame(90, (int) $line->royalty_percent);
        $this->assertSame(12345, (int) $line->price);
        $this->assertSame(11110, (int) $line->author_share);
        $this->assertSame(1235, (int) $line->platform_share);
        $this->assertSame((int) $line->price, (int) ($line->author_share + $line->platform_share));
    }

    public function test_royalty_percent_follows_the_setting_and_is_frozen_on_the_order_line(): void
    {
        Setting::create(['key' => 'royalty_author_percent', 'value' => '80']);

        $book = $this->makeBook(null, ['price' => 10000]);
        $order = $this->placeOrder($this->makeReader(), $book);

        // mengubah pengaturan setelah pesanan dibuat tidak boleh mengubah transaksi lama
        Setting::where('key', 'royalty_author_percent')->update(['value' => '50']);

        $line = $order->items()->firstOrFail()->fresh();
        $this->assertSame(80, (int) $line->royalty_percent);
        $this->assertSame(8000, (int) $line->author_share);
    }

    public function test_author_cannot_buy_their_own_book(): void
    {
        $author = $this->makeAuthor();
        $book = $this->makeBook($author);

        $this->actingAs($author)->post(route('cart.store', ['book' => $book->slug]))
            ->assertSessionHas('error');

        $this->assertSame(0, CartItem::count());
    }

    public function test_book_already_in_library_cannot_be_added_to_the_cart(): void
    {
        $reader = $this->makeReader();
        $book = $this->makeBook();
        Library::create(['user_id' => $reader->id, 'book_id' => $book->id, 'download_count' => 0]);

        $this->actingAs($reader)->post(route('cart.store', ['book' => $book->slug]))
            ->assertSessionHas('error');

        $this->assertSame(0, CartItem::count());
    }

    public function test_free_and_unpublished_books_cannot_be_added_to_the_cart(): void
    {
        $reader = $this->makeReader();
        $free = $this->makeBook(null, ['price' => 0]);
        $pending = $this->makeBook(null, ['status' => 'pending']);

        $this->actingAs($reader)->post(route('cart.store', ['book' => $free->slug]))->assertSessionHas('error');
        $this->post(route('cart.store', ['book' => $pending->slug]))->assertSessionHas('error');

        $this->assertSame(0, CartItem::count());
    }

    public function test_checkout_with_an_empty_cart_creates_no_order(): void
    {
        $this->actingAs($this->makeReader())
            ->post(route('checkout.store'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');

        $this->assertSame(0, Order::count());
    }

    public function test_same_book_cannot_be_in_two_unpaid_orders(): void
    {
        $reader = $this->makeReader();
        $book = $this->makeBook();

        $this->placeOrder($reader, $book);

        // buku dimasukkan lagi ke keranjang, lalu checkout kedua harus ditolak
        $this->actingAs($reader)->post(route('cart.store', ['book' => $book->slug]));
        $this->actingAs($reader)->post(route('checkout.store'))
            ->assertRedirect(route('orders.index'))
            ->assertSessionHas('error');

        $this->assertSame(1, Order::count());
        $this->assertSame(1, OrderItem::count());
    }

    public function test_overdue_pending_orders_become_expired(): void
    {
        $reader = $this->makeReader();
        $order = $this->placeOrder($reader, $this->makeBook());

        Order::whereKey($order->id)->update(['expires_at' => now()->subMinute()]);

        $this->actingAs($reader)->get(route('orders.index'))->assertOk();

        $this->assertSame('expired', $order->fresh()->status);
    }

    public function test_guest_is_sent_to_login_and_admin_is_forbidden(): void
    {
        $this->get(route('checkout.show'))->assertRedirect(route('login'));
        $this->post(route('checkout.store'))->assertRedirect(route('login'));

        $this->actingAs($this->makeAdmin())->get(route('cart.index'))->assertForbidden();
    }

    public function test_reader_cannot_open_someone_elses_order(): void
    {
        $owner = $this->makeReader();
        $order = $this->placeOrder($owner, $this->makeBook());

        $response = $this->actingAs($this->makeReader())
            ->get(route('orders.show', ['order' => $order->order_number]));

        $this->assertContains($response->getStatusCode(), [403, 404]);
    }
}
