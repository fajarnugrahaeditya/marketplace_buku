<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsMarketplace;
use Tests\TestCase;

class CatalogPageTest extends TestCase
{
    use BuildsMarketplace;
    use RefreshDatabase;

    public function test_book_page_uses_the_triangle_back_link_to_the_catalog(): void
    {
        $book = $this->makeBook();

        $this->get(route('catalog.show', ['book' => $book->slug]))
            ->assertOk()
            ->assertSee('lc-back-link', false)
            ->assertSee('Kembali ke katalog')
            ->assertDontSee('&larr;', false);
    }

    public function test_book_card_secondary_text_is_dark_enough_to_read(): void
    {
        $book = $this->makeBook();

        // nama penulis dan jumlah ulasan tidak boleh kembali memakai abu-abu terang
        $this->view('catalog._book-card', ['book' => $book])
            ->assertSee('text-slate-600', false)
            ->assertDontSee('text-gray-400', false)
            ->assertDontSee('text-gray-500', false)
            ->assertSee($book->title);
    }
}
