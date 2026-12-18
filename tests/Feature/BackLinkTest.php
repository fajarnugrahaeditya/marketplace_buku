<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsMarketplace;
use Tests\TestCase;

/** Semua tombol kembali memakai komponen segitiga, bukan tanda panah teks lama. */
class BackLinkTest extends TestCase
{
    use BuildsMarketplace;
    use RefreshDatabase;

    public function test_admin_book_page_uses_the_triangle_back_link(): void
    {
        $book = $this->makeBook();

        $this->actingAs($this->makeAdmin())
            ->get(route('admin.books.show', $book))
            ->assertOk()
            ->assertSee('lc-back-link', false)
            ->assertSee('Kembali ke daftar')
            ->assertDontSee('&larr;', false);
    }

    public function test_order_page_uses_the_triangle_back_link(): void
    {
        $reader = $this->makeReader();
        $order = $this->placeOrder($reader, $this->makeBook());

        $this->actingAs($reader)
            ->get(route('orders.show', ['order' => $order->order_number]))
            ->assertOk()
            ->assertSee('lc-back-link', false)
            ->assertSee('Semua pesanan')
            ->assertDontSee('&larr;', false);
    }

    public function test_checkout_page_uses_the_back_link_for_light_surfaces(): void
    {
        $reader = $this->makeReader();
        $book = $this->makeBook();
        $this->actingAs($reader)->post(route('cart.store', ['book' => $book->slug]));

        $this->actingAs($reader)
            ->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('lc-back-link--on-light', false)
            ->assertSee('Kembali ke keranjang');
    }

    public function test_author_earnings_page_has_a_back_button_with_the_triangle(): void
    {
        $this->actingAs($this->makeAuthor())
            ->get(route('author.earnings'))
            ->assertOk()
            ->assertSee('lc-back-link', false)
            ->assertSee('Kembali ke dashboard');
    }

    public function test_reader_dashboard_panels_are_solid_enough_for_dark_text(): void
    {
        $this->actingAs($this->makeReader())
            ->get(route('reader.dashboard'))
            ->assertOk()
            ->assertSee('bg-white/70', false)
            ->assertDontSee('bg-white/40', false);
    }
}
