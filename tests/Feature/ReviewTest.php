<?php

namespace Tests\Feature;

use App\Models\Library;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsMarketplace;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use BuildsMarketplace;
    use RefreshDatabase;

    /** Pembaca yang sudah memiliki buku (ada di Pustaka Saya). */
    private function ownerOf($book)
    {
        $reader = $this->makeReader();
        Library::create(['user_id' => $reader->id, 'book_id' => $book->id, 'download_count' => 0]);

        return $reader;
    }

    public function test_owner_can_review_a_book(): void
    {
        $book = $this->makeBook();
        $reader = $this->ownerOf($book);

        $this->actingAs($reader)
            ->post(route('reviews.store', ['book' => $book->slug]), ['rating' => 5, 'comment' => 'Ceritanya bagus sekali.'])
            ->assertSessionHas('status');

        $review = Review::firstOrFail();
        $this->assertSame(5, $review->rating);
        $this->assertSame('Ceritanya bagus sekali.', $review->comment);
        $this->assertSame($reader->id, (int) $review->user_id);
    }

    public function test_comment_is_optional(): void
    {
        $book = $this->makeBook();

        $this->actingAs($this->ownerOf($book))
            ->post(route('reviews.store', ['book' => $book->slug]), ['rating' => 4]);

        $this->assertNull(Review::firstOrFail()->comment);
    }

    public function test_reader_who_does_not_own_the_book_cannot_review(): void
    {
        $book = $this->makeBook();

        $this->actingAs($this->makeReader())
            ->post(route('reviews.store', ['book' => $book->slug]), ['rating' => 5])
            ->assertSessionHas('error');

        $this->assertSame(0, Review::count());
    }

    public function test_author_cannot_review_their_own_book(): void
    {
        $author = $this->makeAuthor();
        $book = $this->makeBook($author);

        $this->actingAs($author)
            ->post(route('reviews.store', ['book' => $book->slug]), ['rating' => 5])
            ->assertSessionHas('error');

        $this->assertSame(0, Review::count());
    }

    public function test_sending_a_second_review_updates_the_first_one(): void
    {
        $book = $this->makeBook();
        $reader = $this->ownerOf($book);
        $url = route('reviews.store', ['book' => $book->slug]);

        $this->actingAs($reader)->post($url, ['rating' => 2, 'comment' => 'Kurang suka.']);
        $this->actingAs($reader)->post($url, ['rating' => 5, 'comment' => 'Setelah dibaca ulang, bagus.']);

        $this->assertSame(1, Review::count());
        $this->assertSame(5, Review::firstOrFail()->rating);
    }

    public function test_rating_must_be_a_whole_number_from_1_to_5(): void
    {
        $book = $this->makeBook();
        $reader = $this->ownerOf($book);
        $url = route('reviews.store', ['book' => $book->slug]);

        foreach (['', 0, 6, -1, 'abc', 3.5] as $bad) {
            $this->actingAs($reader)->post($url, ['rating' => $bad])->assertSessionHasErrors('rating');
        }

        $this->assertSame(0, Review::count());
    }

    public function test_comment_is_limited_to_1000_characters(): void
    {
        $book = $this->makeBook();

        $this->actingAs($this->ownerOf($book))
            ->post(route('reviews.store', ['book' => $book->slug]), ['rating' => 3, 'comment' => str_repeat('a', 1001)])
            ->assertSessionHasErrors('comment');
    }

    public function test_reviews_for_unpublished_books_are_not_found(): void
    {
        $book = $this->makeBook(null, ['status' => 'taken_down']);

        $this->actingAs($this->ownerOf($book))
            ->post(route('reviews.store', ['book' => $book->slug]), ['rating' => 5])
            ->assertNotFound();
    }

    public function test_reader_can_delete_only_their_own_review(): void
    {
        $book = $this->makeBook();
        $mine = $this->ownerOf($book);
        $other = $this->ownerOf($book);

        $this->actingAs($mine)->post(route('reviews.store', ['book' => $book->slug]), ['rating' => 4]);
        $this->actingAs($other)->post(route('reviews.store', ['book' => $book->slug]), ['rating' => 1]);

        $this->actingAs($mine)->delete(route('reviews.destroy', ['book' => $book->slug]));

        $this->assertSame(1, Review::count());
        $this->assertSame($other->id, (int) Review::firstOrFail()->user_id);
    }

    public function test_guest_must_log_in_to_review(): void
    {
        $book = $this->makeBook();

        $this->post(route('reviews.store', ['book' => $book->slug]), ['rating' => 5])
            ->assertRedirect(route('login'));
    }

    public function test_average_rating_is_shown_on_the_book_page(): void
    {
        $book = $this->makeBook();

        $this->actingAs($this->ownerOf($book))->post(route('reviews.store', ['book' => $book->slug]), ['rating' => 5, 'comment' => 'Mantap.']);
        $this->actingAs($this->ownerOf($book))->post(route('reviews.store', ['book' => $book->slug]), ['rating' => 3, 'comment' => 'Lumayan.']);

        $this->get(route('catalog.show', ['book' => $book->slug]))
            ->assertOk()
            ->assertSee('Mantap.')
            ->assertSee('Lumayan.');
    }
}
