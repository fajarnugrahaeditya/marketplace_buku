<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\PaymentSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Menerima notifikasi pembayaran dari Midtrans (Payment Notification URL).
 *
 * Yang memanggil adalah server Midtrans, bukan pengguna, jadi route ini tanpa login dan tanpa CSRF.
 * Keasliannya dijaga lewat signature_key yang diverifikasi dengan Server Key.
 */
class MidtransWebhookController extends Controller
{
    public function __construct(private PaymentSync $sync)
    {
    }

    public function handle(Request $request): JsonResponse
    {
        $serverKey = trim((string) config('services.midtrans.server_key'));

        if ($serverKey === '') {
            return response()->json(['message' => 'Pembayaran belum dikonfigurasi.'], 503);
        }

        $data = $request->json()->all() ?: $request->all();

        $orderId = (string) ($data['order_id'] ?? '');
        $statusCode = (string) ($data['status_code'] ?? '');
        $grossAmount = (string) ($data['gross_amount'] ?? '');
        $signature = (string) ($data['signature_key'] ?? '');

        // 1. Verifikasi signature: SHA512(order_id + status_code + gross_amount + server_key)
        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        if ($signature === '' || ! hash_equals($expected, $signature)) {
            Log::warning('Webhook Midtrans ditolak: signature tidak valid', ['order_id' => $orderId, 'ip' => $request->ip()]);

            return response()->json(['message' => 'Signature tidak valid.'], 403);
        }

        try {
            $payment = Payment::with('order')->where('midtrans_order_id', $orderId)->first();

            // Notifikasi uji dari dashboard Midtrans memakai order_id acak. Balas 200 supaya dianggap berhasil.
            if (! $payment || ! $payment->order) {
                Log::info('Webhook Midtrans diabaikan: transaksi tidak dikenal', ['order_id' => $orderId]);

                return response()->json(['message' => 'Transaksi tidak dikenal, diabaikan.']);
            }

            // 2. Nominal harus sama dengan total pesanan
            if ((int) round((float) $grossAmount) !== (int) $payment->order->total) {
                Log::error('Webhook Midtrans diabaikan: nominal tidak cocok', [
                    'order_id' => $orderId,
                    'gross_amount' => $grossAmount,
                    'total_pesanan' => $payment->order->total,
                ]);

                return response()->json(['message' => 'Nominal tidak cocok, diabaikan.']);
            }

            // 3. Sudah lunas: notifikasi yang telat atau ganda tidak boleh menimpa status (misalnya "pending" setelah "settlement")
            if ($payment->paid_at) {
                return response()->json(['message' => 'Sudah lunas, tidak ada perubahan.']);
            }

            // 4. Terapkan status. Kalau lunas, buku masuk Pustaka Saya dan royalti dicatat (aman dipanggil berulang).
            $this->sync->apply($payment, (object) $data);
        } catch (Throwable $e) {
            Log::error('Webhook Midtrans gagal diproses', ['order_id' => $orderId, 'error' => $e->getMessage()]);

            // 500 membuat Midtrans mengirim ulang notifikasi nanti
            return response()->json(['message' => 'Gagal memproses notifikasi.'], 500);
        }

        return response()->json(['message' => 'OK']);
    }
}
