<?php

namespace Tests\Feature;

use App\Models\Report;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsMarketplace;
use Tests\TestCase;

class ReportBookTest extends TestCase
{
    use BuildsMarketplace;
    use RefreshDatabase;

    private const REASON = 'Buku ini menjiplak karya penulis lain tanpa izin.';

    public function test_reader_can_report_a_published_book(): void
    {
        $reader = $this->makeReader();
        $book = $this->makeBook();

        $this->actingAs($reader)
            ->post(route('reports.store', ['book' => $book->slug]), ['reason' => self::REASON])
            ->assertRedirect(route('catalog.show', ['book' => $book->slug]).'#lapor')
            ->assertSessionHas('status');

        $report = Report::firstOrFail();
        $this->assertSame($reader->id, (int) $report->user_id);
        $this->assertSame($book->id, (int) $report->book_id);
        $this->assertSame('open', $report->status);
        $this->assertSame(self::REASON, $report->reason);
    }

    public function test_author_can_report_someone_elses_book(): void
    {
        $otherAuthor = $this->makeAuthor();
        $book = $this->makeBook();

        $this->actingAs($otherAuthor)
            ->post(route('reports.store', ['book' => $book->slug]), ['reason' => self::REASON])
            ->assertSessionHas('status');

        $this->assertSame(1, Report::count());
    }

    public function test_guest_must_log_in_to_report(): void
    {
        $book = $this->makeBook();

        $this->post(route('reports.store', ['book' => $book->slug]), ['reason' => self::REASON])
            ->assertRedirect(route('login'));

        $this->assertSame(0, Report::count());
    }

    public function test_reason_is_required_and_has_a_minimum_length(): void
    {
        $reader = $this->makeReader();
        $book = $this->makeBook();
        $url = route('reports.store', ['book' => $book->slug]);

        $this->actingAs($reader)->post($url, ['reason' => ''])
            ->assertSessionHasErrors('reason', null, 'report');

        $this->actingAs($reader)->post($url, ['reason' => 'jelek'])
            ->assertSessionHasErrors('reason', null, 'report');

        $this->assertSame(0, Report::count());
    }

    public function test_same_reader_cannot_file_two_open_reports_for_one_book(): void
    {
        $reader = $this->makeReader();
        $book = $this->makeBook();
        $url = route('reports.store', ['book' => $book->slug]);

        $this->actingAs($reader)->post($url, ['reason' => self::REASON]);
        $this->actingAs($reader)->post($url, ['reason' => self::REASON.' Tolong ditinjau.'])
            ->assertSessionHas('error');

        $this->assertSame(1, Report::count());
    }

    public function test_reader_can_report_again_after_admin_closed_the_report(): void
    {
        $reader = $this->makeReader();
        $book = $this->makeBook();
        $url = route('reports.store', ['book' => $book->slug]);

        $this->actingAs($reader)->post($url, ['reason' => self::REASON]);
        Report::query()->update(['status' => 'closed']);

        $this->actingAs($reader)->post($url, ['reason' => 'Masalah baru: sebagian isi buku dicuri dari blog.'])
            ->assertSessionHas('status');

        $this->assertSame(2, Report::count());
    }

    public function test_author_cannot_report_their_own_book(): void
    {
        $author = $this->makeAuthor();
        $book = $this->makeBook($author);

        $this->actingAs($author)
            ->post(route('reports.store', ['book' => $book->slug]), ['reason' => self::REASON])
            ->assertSessionHas('error');

        $this->assertSame(0, Report::count());
    }

    public function test_admin_cannot_use_the_reader_report_form(): void
    {
        $book = $this->makeBook();

        $this->actingAs($this->makeAdmin())
            ->post(route('reports.store', ['book' => $book->slug]), ['reason' => self::REASON])
            ->assertForbidden();
    }

    public function test_only_published_books_can_be_reported(): void
    {
        $book = $this->makeBook(null, ['status' => 'taken_down']);

        $this->actingAs($this->makeReader())
            ->post(route('reports.store', ['book' => $book->slug]), ['reason' => self::REASON])
            ->assertNotFound();
    }

    public function test_report_form_is_shown_to_readers_but_not_to_the_book_author(): void
    {
        $author = $this->makeAuthor();
        $book = $this->makeBook($author);

        $this->actingAs($this->makeReader())
            ->get(route('catalog.show', ['book' => $book->slug]))
            ->assertOk()
            ->assertSee('Laporkan buku ini');

        $this->actingAs($author)
            ->get(route('catalog.show', ['book' => $book->slug]))
            ->assertOk()
            ->assertDontSee('Laporkan buku ini');

        auth()->logout();
        $this->get(route('catalog.show', ['book' => $book->slug]))
            ->assertOk()
            ->assertDontSee('Laporkan buku ini');
    }

    public function test_reader_sees_that_their_report_is_under_review(): void
    {
        $reader = $this->makeReader();
        $book = $this->makeBook();

        $this->actingAs($reader)->post(route('reports.store', ['book' => $book->slug]), ['reason' => self::REASON]);

        $this->actingAs($reader)
            ->get(route('catalog.show', ['book' => $book->slug]))
            ->assertSee('sedang ditinjau admin')
            ->assertDontSee('Kirim laporan');
    }

    public function test_report_shows_up_in_the_admin_report_panel(): void
    {
        $reader = $this->makeReader();
        $book = $this->makeBook();

        $this->actingAs($reader)->post(route('reports.store', ['book' => $book->slug]), ['reason' => self::REASON]);

        $this->actingAs($this->makeAdmin())
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee(self::REASON);
    }

    public function test_takedown_marks_open_reports_as_reviewed(): void
    {
        $reader = $this->makeReader();
        $book = $this->makeBook();

        $this->actingAs($reader)->post(route('reports.store', ['book' => $book->slug]), ['reason' => self::REASON]);

        $this->actingAs($this->makeAdmin())
            ->post(route('admin.books.takedown', $book), ['reason' => 'Terbukti menjiplak karya lain.'])
            ->assertRedirect();

        $this->assertSame('taken_down', $book->fresh()->status);
        $this->assertSame('reviewed', Report::firstOrFail()->status);
    }
}
