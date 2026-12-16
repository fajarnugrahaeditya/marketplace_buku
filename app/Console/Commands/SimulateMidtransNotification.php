<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Mengirim notifikasi Midtrans palsu (tapi bertanda tangan asli) ke webhook lokal,
 * untuk menguji webhook tanpa tunnel atau deploy.
 */
class SimulateMidtransNotification extends Command
{
    protected $signature = 'midtrans:simulate
        {order_number : Nomor pesanan, contoh INV-20261214-0001}
        {--status=settlement : settlement, pending, expire, cancel, atau deny}
        {--url= : Alamat webhook (default: APP_URL/midtrans/notification)}';

    protected $description = 'Kirim notifikasi Midtrans simulasi ke webhook lokal (hanya mode sandbox)';

    /** Kode status HTTP yang dipakai Midtrans pada notifikasi */
    private const STATUS_CODES = [
        'settlement' => '200',
        'capture' => '200',
        'pending' => '201',
        'deny' => '202',
        'cancel' => '200',
        'expire' => '407',
    ];

    public function handle(): int
    {
        if (config('services.midtrans.is_production')) {
            $this->error('Perintah ini hanya untuk mode sandbox.');

            return self::FAILURE;
        }

        $serverKey = trim((string) config('services.midtrans.server_key'));

        if ($serverKey === '') {
            $this->error('MIDTRANS_SERVER_KEY belum diisi di .env.');

            return self::FAILURE;
        }

        $status = (string) $this->option('status');

        if (! isset(self::STATUS_CODES[$status])) {
            $this->error('Status tidak dikenal. Pilih: '.implode(', ', array_keys(self::STATUS_CODES)));

            return self::FAILURE;
        }

        $order = Order::where('order_number', $this->argument('order_number'))->first();

        if (! $order) {
            $this->error('Pesanan tidak ditemukan.');

            return self::FAILURE;
        }

        $payment = $order->payments()->orderByDesc('id')->first();

        if (! $payment) {
            $this->error('Pesanan ini belum punya percobaan bayar. Klik "Bayar sekarang" di web dulu.');

            return self::FAILURE;
        }

        $statusCode = self::STATUS_CODES[$status];
        $grossAmount = number_format((int) $order->total, 2, '.', ''); // Midtrans mengirim "50000.00"

        $payload = [
            'transaction_time' => now()->format('Y-m-d H:i:s'),
            'transaction_status' => $status,
            'transaction_id' => (string) Str::uuid(),
            'status_message' => 'Simulasi notifikasi dari midtrans:simulate',
            'status_code' => $statusCode,
            'signature_key' => hash('sha512', $payment->midtrans_order_id.$statusCode.$grossAmount.$serverKey),
            'payment_type' => 'bank_transfer',
            'order_id' => $payment->midtrans_order_id,
            'merchant_id' => 'SIMULASI',
            'gross_amount' => $grossAmount,
            'fraud_status' => 'accept',
            'currency' => 'IDR',
        ];

        $url = $this->option('url') ?: rtrim((string) config('app.url'), '/').'/midtrans/notification';

        $this->line("Mengirim status '{$status}' untuk {$payment->midtrans_order_id} ke {$url}");

        try {
            $response = Http::acceptJson()->timeout(15)->post($url, $payload);
        } catch (Throwable $e) {
            $this->error('Gagal terhubung: '.$e->getMessage());
            $this->line('Pastikan server berjalan (php artisan serve) dan alamatnya benar. Atur dengan --url=http://127.0.0.1:8000/midtrans/notification');

            return self::FAILURE;
        }

        $this->line('Balasan webhook: HTTP '.$response->status().' '.$response->body());

        $order->refresh();
        $this->info('Status pesanan sekarang: '.$order->status);

        return $response->successful() ? self::SUCCESS : self::FAILURE;
    }
}
