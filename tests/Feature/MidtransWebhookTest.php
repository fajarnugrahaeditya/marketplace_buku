<?php

namespace Tests\Feature;

use App\Models\Library;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RoyaltyTransaction;
use App\Services\AuthorEarnings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsMarketplace;
use Tests\TestCase;

class MidtransWebhookTest extends TestCase
{
    use BuildsMarketplace;
    use RefreshDatabase;

    private const SERVER_KEY = 'SB-Mid-server-contoh-untuk-tes';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.midtrans.server_key' => self::SERVER_KEY]);
    }

    /** Kirim notifikasi seperti yang dikirim server Midtrans, lengkap dengan signature_key yang sah. */
    private function notify(Payment $payment, array $overrides = [])
    {
        $payload = array_merge([
            'order_id' => $payment->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => number_format($payment->order->total, 2, '.', ''),
            'transaction_status' => 'settlement',
            'payment_type' => 'bank_transfer',
            'fraud_status' => 'accept',
        ], $overrides);

        $payload['signature_key'] ??= hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].self::SERVER_KEY
        );

        return $this->postJson(route('midtrans.notification'), $payload);
    }

    /** Pesanan satu buku seharga 50.000 milik pembaca baru, dengan satu percobaan bayar. */
    private function pendingPayment(): array
    {
        $reader = $this->makeReader();
        $author = $this->makeAuthor();
        $book = $this->makeBook($author, ['price' => 50000]);
        $order = $this->placeOrder($reader, $book);

        return [$this->makePayment($order), $order, $reader, $author, $book];
    }

    public function test_settlement_marks_order_paid_and_adds_the_book_to_the_library(): void
    {
        [$payment, $order, $reader, , $book] = $this->pendingPayment();

        $this->notify($payment)->assertOk();

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertNotNull($payment->fresh()->paid_at);
        $this->assertSame('settlement', $payment->fresh()->status);
        $this->assertTrue(Library::where('user_id', $reader->id)->where('book_id', $book->id)->exists());
    }

    public function test_settlement_records_the_author_royalty(): void
    {
        [$payment, , , $author] = $this->pendingPayment();

        $this->notify($payment)->assertOk();

        $royalty = RoyaltyTransaction::firstOrFail();
        $this->assertSame($author->id, (int) $royalty->author_id);
        $this->assertSame(45000, (int) $royalty->amount); // 90% dari 50.000
    }

    public function test_invalid_signature_is_rejected_and_changes_nothing(): void
    {
        [$payment, $order] = $this->pendingPayment();

        $this->notify($payment, ['signature_key' => str_repeat('a', 128)])->assertForbidden();

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame(0, Library::count());
        $this->assertSame(0, RoyaltyTransaction::count());
    }

    public function test_missing_signature_is_rejected(): void
    {
        [$payment, $order] = $this->pendingPayment();

        $this->notify($payment, ['signature_key' => ''])->assertForbidden();

        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_signature_made_with_a_different_server_key_is_rejected(): void
    {
        [$payment, $order] = $this->pendingPayment();

        $forged = hash('sha512', $payment->midtrans_order_id.'200'.'50000.00'.'kunci-palsu');
        $this->notify($payment, ['signature_key' => $forged])->assertForbidden();

        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_amount_that_does_not_match_the_order_total_is_ignored(): void
    {
        [$payment, $order] = $this->pendingPayment();

        $this->notify($payment, ['gross_amount' => '1000.00'])->assertOk();

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame(0, Library::count());
        $this->assertSame(0, RoyaltyTransaction::count());
    }

    public function test_unknown_order_id_is_acknowledged_but_ignored(): void
    {
        [$payment, $order] = $this->pendingPayment();

        $this->notify($payment, ['order_id' => 'ORDER-TIDAK-ADA-1'])->assertOk();

        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_duplicate_notifications_do_not_duplicate_library_or_royalty(): void
    {
        [$payment] = $this->pendingPayment();

        $this->notify($payment)->assertOk();
        $this->notify($payment)->assertOk();
        $this->notify($payment)->assertOk();

        $this->assertSame(1, Library::count());
        $this->assertSame(1, RoyaltyTransaction::count());
    }

    public function test_late_pending_notification_does_not_undo_a_paid_order(): void
    {
        [$payment, $order] = $this->pendingPayment();

        $this->notify($payment)->assertOk();
        $this->notify($payment, ['transaction_status' => 'pending'])->assertOk();

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame('settlement', $payment->fresh()->status);
        $this->assertNotNull($payment->fresh()->paid_at);
    }

    public function test_pending_notification_alone_does_not_grant_the_book(): void
    {
        [$payment, $order] = $this->pendingPayment();

        $this->notify($payment, ['transaction_status' => 'pending'])->assertOk();

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame(0, Library::count());
    }

    public function test_failed_or_expired_payments_do_not_grant_the_book(): void
    {
        foreach (['deny', 'cancel', 'expire'] as $status) {
            [$payment, $order] = $this->pendingPayment();

            $this->notify($payment, ['transaction_status' => $status])->assertOk();

            $this->assertNotSame('paid', $order->fresh()->status, "status $status tidak boleh melunasi pesanan");
        }

        $this->assertSame(0, Library::count());
        $this->assertSame(0, RoyaltyTransaction::count());
    }

    public function test_card_capture_is_paid_only_when_fraud_status_is_accept(): void
    {
        [$challenge, $challengeOrder] = $this->pendingPayment();
        $this->notify($challenge, ['transaction_status' => 'capture', 'fraud_status' => 'challenge'])->assertOk();
        $this->assertSame('pending', $challengeOrder->fresh()->status);

        [$accepted, $acceptedOrder] = $this->pendingPayment();
        $this->notify($accepted, ['transaction_status' => 'capture', 'fraud_status' => 'accept'])->assertOk();
        $this->assertSame('paid', $acceptedOrder->fresh()->status);
    }

    public function test_payment_that_arrives_after_the_order_expired_is_still_honoured(): void
    {
        [$payment, $order] = $this->pendingPayment();
        Order::whereKey($order->id)->update(['status' => 'expired']);

        $this->notify($payment)->assertOk();

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame(1, Library::count());
    }

    public function test_webhook_answers_503_when_no_server_key_is_configured(): void
    {
        [$payment] = $this->pendingPayment();
        config(['services.midtrans.server_key' => '']);

        $this->notify($payment)->assertStatus(503);
    }

    public function test_webhook_needs_no_login_and_no_csrf_token(): void
    {
        [$payment] = $this->pendingPayment();

        // tanpa actingAs: yang memanggil adalah server Midtrans
        $this->notify($payment)->assertOk();
    }

    public function test_author_earnings_page_reflects_paid_sales(): void
    {
        [$payment, , , $author] = $this->pendingPayment();
        $this->notify($payment)->assertOk();

        $summary = app(AuthorEarnings::class)->summary($author->id);
        $this->assertSame(45000, $summary['total']);
        $this->assertSame(1, $summary['sold']);
        $this->assertSame(45000, $summary['balance']);

        $this->actingAs($author)->get(route('author.earnings'))->assertOk();
    }
}
