<?php

namespace Tests\Feature;

use App\Models\BookFile;
use App\Models\Library;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsMarketplace;
use Tests\TestCase;

class LibraryDownloadTest extends TestCase
{
    use BuildsMarketplace;
    use RefreshDatabase;

    /** Buku dengan file PDF lengkap di disk privat (disk palsu, tidak menyentuh storage asli). */
    private function bookWithFile(array $attributes = [])
    {
        Storage::fake('local');

        $book = $this->makeBook(null, $attributes);
        Storage::disk('local')->put('books/'.$book->id.'/full.pdf', '%PDF-1.4 isi buku');
        BookFile::create(['book_id' => $book->id, 'type' => 'full', 'path' => 'books/'.$book->id.'/full.pdf', 'size' => 17, 'format' => 'pdf']);

        return $book;
    }

    private function own($book)
    {
        $reader = $this->makeReader();
        Library::create(['user_id' => $reader->id, 'book_id' => $book->id, 'download_count' => 0]);

        return $reader;
    }

    public function test_owner_can_download_and_the_counter_goes_up(): void
    {
        $book = $this->bookWithFile();
        $reader = $this->own($book);

        $this->actingAs($reader)->get(route('library.download', ['book' => $book->id]))->assertOk();

        $this->assertSame(1, (int) Library::where('user_id', $reader->id)->value('download_count'));
    }

    public function test_reader_who_does_not_own_the_book_cannot_download_it(): void
    {
        $book = $this->bookWithFile();

        $this->actingAs($this->makeReader())
            ->get(route('library.download', ['book' => $book->id]))
            ->assertNotFound();
    }

    public function test_guest_cannot_download(): void
    {
        $book = $this->bookWithFile();

        $this->get(route('library.download', ['book' => $book->id]))->assertRedirect(route('login'));
    }

    public function test_taken_down_book_cannot_be_downloaded_until_restored(): void
    {
        $book = $this->bookWithFile();
        $reader = $this->own($book);
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post(route('admin.books.takedown', $book), ['reason' => 'Melanggar hak cipta penulis lain.']);

        $this->actingAs($reader)->get(route('library.download', ['book' => $book->id]))->assertForbidden();

        $this->actingAs($admin)->post(route('admin.books.restore', $book));

        $this->actingAs($reader)->get(route('library.download', ['book' => $book->id]))->assertOk();
    }

    public function test_free_book_can_be_claimed_once_into_the_library(): void
    {
        $book = $this->makeBook(null, ['price' => 0]);
        $reader = $this->makeReader();

        $this->actingAs($reader)->post(route('library.claim', ['book' => $book->slug]))->assertSessionHas('status');
        $this->actingAs($reader)->post(route('library.claim', ['book' => $book->slug]));

        $this->assertSame(1, Library::where('user_id', $reader->id)->count());
    }

    public function test_paid_book_cannot_be_claimed_for_free(): void
    {
        $book = $this->makeBook(null, ['price' => 30000]);

        $this->actingAs($this->makeReader())->post(route('library.claim', ['book' => $book->slug]))->assertNotFound();

        $this->assertSame(0, Library::count());
    }
}
