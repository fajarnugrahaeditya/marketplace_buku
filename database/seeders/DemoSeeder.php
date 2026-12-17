<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderFulfillment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Data contoh untuk demo, screenshot, dan presentasi.
 *
 * Tidak ikut dijalankan oleh `php artisan db:seed` biasa supaya database kerja tetap bersih.
 * Jalankan sendiri kalau perlu:
 *
 *     php artisan db:seed --class=DemoSeeder
 *
 * Aman dijalankan berulang (data dikenali lewat email, slug, dan nomor pesanan tetap).
 * Semua akun demo memakai kata sandi "password". Jangan dipakai di server publik.
 */
class DemoSeeder extends Seeder
{
    /** @var array<string, int> email => user id */
    private array $users = [];

    /** @var array<string, int> slug => book id */
    private array $books = [];

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('DemoSeeder tidak boleh dijalankan di production.');

            return;
        }

        $this->call([SettingSeeder::class, CategorySeeder::class, AdminSeeder::class]);

        $this->seedUsers();
        $this->seedBooks();
        $this->seedLibraryAndOrders();
        $this->seedReviews();
        $this->seedFollows();
        $this->seedReports();

        $this->command?->info('Data demo siap. Masuk sebagai penulis: nadira@example.com, raka@example.com, sari@example.com');
        $this->command?->info('Pembaca: budi@example.com, citra@example.com, dian@example.com. Admin: admin@example.com. Kata sandi semua: password');
    }

    private function seedUsers(): void
    {
        $now = now();

        $accounts = [
            // email => [nama, role, nama pena / bio]
            'nadira@example.com' => ['Nadira Putri', 'author', 'Nadira Putri', 'Menulis cerita pendek dan puisi tentang kota, hujan, dan orang-orang yang pulang.'],
            'raka@example.com' => ['Raka Mahendra', 'author', 'Raka Mahendra', 'Pengembang web dan mentor. Menulis panduan teknologi yang ringkas dan praktis.'],
            'sari@example.com' => ['Sari Wulandari', 'author', 'Sari Wulandari', 'Penulis fantasi dan cerita anak dengan sentuhan dongeng Nusantara.'],
            'budi@example.com' => ['Budi Santoso', 'reader', null, null],
            'citra@example.com' => ['Citra Lestari', 'reader', null, null],
            'dian@example.com' => ['Dian Prasetyo', 'reader', null, null],
        ];

        foreach ($accounts as $email => [$name, $role, $penName, $bio]) {
            DB::table('users')->updateOrInsert(['email' => $email], [
                'name' => $name,
                'password' => Hash::make('password'),
                'role' => $role,
                'is_active' => true,
                'email_verified_at' => $now,
                'created_at' => $now->copy()->subDays(30),
                'updated_at' => $now,
            ]);

            $this->users[$email] = (int) DB::table('users')->where('email', $email)->value('id');

            if ($role === 'author') {
                DB::table('author_profiles')->updateOrInsert(['user_id' => $this->users[$email]], [
                    'pen_name' => $penName,
                    'bio' => $bio,
                    'rights_agreed_at' => $now->copy()->subDays(29),
                    'created_at' => $now->copy()->subDays(29),
                    'updated_at' => $now,
                ]);
            }
        }

        $this->users['admin@example.com'] = (int) DB::table('users')->where('email', 'admin@example.com')->value('id');
    }

    private function seedBooks(): void
    {
        $catalog = [
            // slug, penulis, judul, harga, status, kategori, sinopsis, [lisensi, sumber, alasan ditolak, alasan takedown]
            ['demo-hujan-di-ujung-senja', 'nadira@example.com', 'Hujan di Ujung Senja', 35000, 'published', ['kumpulan-cerpen'],
                'Dua belas cerita pendek tentang pertemuan singkat di stasiun, warung kopi, dan halte yang basah oleh hujan.'],
            ['demo-surat-untuk-kota-padang', 'nadira@example.com', 'Surat untuk Kota Padang', 0, 'published', ['puisi'],
                'Kumpulan puisi pendek tentang pantai, ombak, dan rindu pada kota yang dulu ditinggalkan.'],
            ['demo-rumah-di-seberang-danau', 'nadira@example.com', 'Rumah di Seberang Danau', 45000, 'pending', ['romance'],
                'Novel romansa tentang seorang arsitek yang kembali ke kampung halaman dan bertemu cinta lamanya.'],

            ['demo-belajar-laravel-dari-nol', 'raka@example.com', 'Belajar Laravel dari Nol', 59000, 'published', ['teknologi-dan-komputer'],
                'Panduan langkah demi langkah membangun aplikasi web pertama dengan Laravel, dari instalasi sampai pembayaran online.'],
            ['demo-panduan-freelance-pemula', 'raka@example.com', 'Panduan Freelance untuk Pemula', 39000, 'published', ['bisnis-dan-keuangan'],
                'Cara mencari klien pertama, menentukan harga, dan menulis proposal yang meyakinkan.'],
            ['demo-catatan-produktif-mahasiswa', 'raka@example.com', 'Catatan Produktif Mahasiswa', 0, 'published', ['pengembangan-diri'],
                'Kebiasaan kecil untuk mengatur waktu kuliah, tugas, dan organisasi tanpa kehabisan tenaga.'],
            ['demo-kumpulan-soal-basis-data', 'raka@example.com', 'Kumpulan Soal Basis Data', 25000, 'rejected', ['pendidikan-dan-modul-belajar'],
                'Latihan soal ERD, normalisasi, dan SQL beserta pembahasan.', ['own_work', null, 'Cover dan berkas PDF belum sesuai. Perbaiki lalu ajukan ulang.', null]],

            ['demo-negeri-di-balik-kabut', 'sari@example.com', 'Negeri di Balik Kabut', 52000, 'published', ['fantasi'],
                'Seorang gadis desa menemukan pintu menuju negeri yang hanya terlihat saat kabut turun.'],
            ['demo-dongeng-si-kancil', 'sari@example.com', 'Dongeng Si Kancil', 0, 'published', ['cerita-anak'],
                'Kumpulan dongeng Si Kancil yang diceritakan ulang untuk dibaca anak-anak.', ['public_domain', 'https://id.wikisource.org', null, null]],
            ['demo-pantun-nusantara-pilihan', 'sari@example.com', 'Pantun Nusantara Pilihan', 15000, 'published', ['puisi'],
                'Pantun pilihan dari berbagai daerah, dikelompokkan menurut tema.', ['creative_commons', 'https://creativecommons.org/licenses/by/4.0/', null, null]],
            ['demo-draf-novel-tanpa-judul', 'sari@example.com', 'Draf Novel Tanpa Judul', 30000, 'draft', ['fiksi-ilmiah'],
                'Draf novel fiksi ilmiah yang masih dikerjakan.'],
            ['demo-salinan-modul-akuntansi', 'sari@example.com', 'Salinan Modul Akuntansi', 20000, 'taken_down', ['pendidikan-dan-modul-belajar'],
                'Ringkasan modul akuntansi dasar.', ['with_permission', 'https://example.com/izin', null, 'Terbukti menyalin modul penerbit lain tanpa izin.']],
        ];

        $now = now();
        $palettes = [
            ['#1e3a8a', '#3b82f6'], ['#7c2d12', '#f97316'], ['#064e3b', '#10b981'],
            ['#581c87', '#a855f7'], ['#831843', '#ec4899'], ['#134e4a', '#2dd4bf'],
        ];

        foreach ($catalog as $i => $row) {
            [$slug, $authorEmail, $title, $price, $status, $categories, $synopsis] = $row;
            [$license, $source, $rejected, $takedown] = $row[7] ?? ['own_work', null, null, null];

            $authorId = $this->users[$authorEmail];
            $penName = (string) DB::table('author_profiles')->where('user_id', $authorId)->value('pen_name');

            $cover = 'covers/'.$slug.'.svg';
            Storage::disk('public')->put($cover, $this->coverSvg($title, $penName, $palettes[$i % count($palettes)]));

            $published = $status === 'published' || $status === 'taken_down';
            $createdAt = $now->copy()->subDays(28 - $i);

            DB::table('books')->updateOrInsert(['slug' => $slug], [
                'author_id' => $authorId,
                'title' => $title,
                'synopsis' => $synopsis,
                'cover' => $cover,
                'price' => $price,
                'status' => $status,
                'rejected_reason' => $rejected,
                'takedown_reason' => $takedown,
                'license_type' => $license,
                'source_url' => $source,
                'reviewed_at' => in_array($status, ['published', 'rejected', 'taken_down'], true) ? $createdAt->copy()->addDay() : null,
                'published_at' => $published ? $createdAt->copy()->addDay() : null,
                'created_at' => $createdAt,
                'updated_at' => $now,
            ]);

            $bookId = (int) DB::table('books')->where('slug', $slug)->value('id');
            $this->books[$slug] = $bookId;

            foreach ($categories as $categorySlug) {
                $categoryId = DB::table('categories')->where('slug', $categorySlug)->value('id');

                if ($categoryId) {
                    DB::table('book_category')->updateOrInsert(['book_id' => $bookId, 'category_id' => $categoryId], []);
                }
            }

            $this->seedFile($bookId, 'full', $title);

            if ($price > 0) {
                $this->seedFile($bookId, 'preview', $title.' (pratinjau)');
            }
        }
    }

    private function seedFile(int $bookId, string $type, string $title): void
    {
        $path = "books/{$bookId}/demo-{$type}.pdf";
        $pdf = $this->miniPdf($title);

        Storage::disk('local')->put($path, $pdf);

        DB::table('book_files')->updateOrInsert(['book_id' => $bookId, 'type' => $type], [
            'path' => $path,
            'size' => strlen($pdf),
            'format' => 'pdf',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function seedLibraryAndOrders(): void
    {
        $now = now();
        $b = $this->users;
        $s = $this->books;

        // Buku gratis diambil langsung (tanpa pesanan)
        $claims = [
            ['budi@example.com', 'demo-surat-untuk-kota-padang', 3],
            ['budi@example.com', 'demo-catatan-produktif-mahasiswa', 1],
            ['citra@example.com', 'demo-catatan-produktif-mahasiswa', 2],
            ['dian@example.com', 'demo-dongeng-si-kancil', 0],
        ];

        foreach ($claims as [$email, $slug, $downloads]) {
            DB::table('library')->updateOrInsert(['user_id' => $b[$email], 'book_id' => $s[$slug]], [
                'order_id' => null,
                'download_count' => $downloads,
                'created_at' => $now->copy()->subDays(9),
                'updated_at' => $now->copy()->subDays(9),
            ]);
        }

        // nomor pesanan => [pembaca, [slug buku], status, umur pesanan dalam hari]
        $orders = [
            'LCDEMO-0001' => ['budi@example.com', ['demo-hujan-di-ujung-senja', 'demo-belajar-laravel-dari-nol'], 'paid', 12],
            'LCDEMO-0002' => ['citra@example.com', ['demo-belajar-laravel-dari-nol', 'demo-negeri-di-balik-kabut'], 'paid', 8],
            'LCDEMO-0003' => ['dian@example.com', ['demo-panduan-freelance-pemula'], 'paid', 5],
            'LCDEMO-0004' => ['dian@example.com', ['demo-negeri-di-balik-kabut'], 'pending', 0],
            'LCDEMO-0005' => ['citra@example.com', ['demo-hujan-di-ujung-senja'], 'expired', 3],
        ];

        foreach ($orders as $number => [$email, $slugs, $status, $ageDays]) {
            $existing = Order::where('order_number', $number)->first();

            if ($existing) {
                continue; // sudah pernah dibuat
            }

            $createdAt = $now->copy()->subDays($ageDays);
            $prices = array_map(fn ($slug) => (int) DB::table('books')->where('id', $s[$slug])->value('price'), $slugs);

            $orderId = DB::table('orders')->insertGetId([
                'user_id' => $b[$email],
                'order_number' => $number,
                'total' => array_sum($prices),
                'status' => $status === 'paid' ? 'pending' : $status, // dilunasi lewat OrderFulfillment di bawah
                'expires_at' => $status === 'pending' ? $now->copy()->addHours(20) : $createdAt->copy()->addHours(24),
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            foreach ($slugs as $n => $slug) {
                $price = $prices[$n];
                $authorShare = intdiv($price * 90, 100);

                DB::table('order_items')->insert([
                    'order_id' => $orderId,
                    'book_id' => $s[$slug],
                    'price' => $price,
                    'royalty_percent' => 90,
                    'author_share' => $authorShare,
                    'platform_share' => $price - $authorShare,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
            }

            if ($status !== 'paid') {
                continue;
            }

            $payment = Payment::create([
                'order_id' => $orderId,
                'midtrans_order_id' => $number.'-1',
                'method' => 'bank_transfer',
                'status' => 'settlement',
                'paid_at' => $createdAt,
            ]);

            // jalur yang sama dengan pembayaran sungguhan: buku masuk Pustaka Saya dan royalti dicatat
            app(OrderFulfillment::class)->markPaid($payment->order);

            // sebarkan tanggal supaya grafik dan riwayat terlihat wajar
            DB::table('library')->where('order_id', $orderId)->update(['created_at' => $createdAt, 'updated_at' => $createdAt, 'download_count' => 1]);
            DB::table('royalty_transactions')
                ->whereIn('order_item_id', DB::table('order_items')->where('order_id', $orderId)->pluck('id'))
                ->update(['created_at' => $createdAt, 'updated_at' => $createdAt]);
        }
    }

    private function seedReviews(): void
    {
        $now = now();

        // [pembaca, buku, bintang, komentar] — hanya pemilik buku yang boleh mengulas
        $reviews = [
            ['budi@example.com', 'demo-hujan-di-ujung-senja', 5, 'Cerita-ceritanya pendek tapi membekas. Favorit saya yang di stasiun.'],
            ['budi@example.com', 'demo-belajar-laravel-dari-nol', 4, 'Langkahnya jelas, cocok untuk pemula. Semoga ada bab tentang pengujian.'],
            ['citra@example.com', 'demo-belajar-laravel-dari-nol', 5, 'Akhirnya paham alur dari route sampai pembayaran. Sangat membantu tugas kuliah.'],
            ['citra@example.com', 'demo-negeri-di-balik-kabut', 4, 'Dunianya indah dan tokohnya hidup. Bagian akhir agak terburu-buru.'],
            ['citra@example.com', 'demo-catatan-produktif-mahasiswa', 5, 'Ringan dibaca dan langsung bisa dipraktikkan.'],
            ['dian@example.com', 'demo-panduan-freelance-pemula', 3, 'Isinya berguna, tapi saya berharap ada contoh proposal lengkap.'],
            ['budi@example.com', 'demo-surat-untuk-kota-padang', 5, 'Puisinya hangat, terasa dekat dengan kota sendiri.'],
        ];

        foreach ($reviews as $n => [$email, $slug, $rating, $comment]) {
            DB::table('reviews')->updateOrInsert(['user_id' => $this->users[$email], 'book_id' => $this->books[$slug]], [
                'rating' => $rating,
                'comment' => $comment,
                'created_at' => $now->copy()->subDays(6 - ($n % 5)),
                'updated_at' => $now->copy()->subDays(6 - ($n % 5)),
            ]);
        }
    }

    private function seedFollows(): void
    {
        $pairs = [
            ['budi@example.com', 'nadira@example.com'],
            ['budi@example.com', 'raka@example.com'],
            ['citra@example.com', 'sari@example.com'],
            ['citra@example.com', 'raka@example.com'],
            ['dian@example.com', 'sari@example.com'],
        ];

        foreach ($pairs as [$reader, $author]) {
            DB::table('follows')->updateOrInsert(['user_id' => $this->users[$reader], 'author_id' => $this->users[$author]], []);
        }
    }

    private function seedReports(): void
    {
        $now = now();

        // [pelapor, buku, alasan, status]
        $reports = [
            ['budi@example.com', 'demo-pantun-nusantara-pilihan', 'Beberapa pantun terlihat sama persis dengan kumpulan pantun di buku lain. Mohon dicek sumbernya.', 'open'],
            ['dian@example.com', 'demo-pantun-nusantara-pilihan', 'Tidak ada keterangan sumber untuk pantun-pantun daerah di bagian akhir.', 'open'],
            ['citra@example.com', 'demo-salinan-modul-akuntansi', 'Isi buku ini sama dengan modul akuntansi terbitan penerbit lain.', 'reviewed'],
            ['budi@example.com', 'demo-negeri-di-balik-kabut', 'Salah klik, sebenarnya tidak ada masalah pada buku ini.', 'closed'],
        ];

        foreach ($reports as $n => [$email, $slug, $reason, $status]) {
            DB::table('reports')->updateOrInsert(['user_id' => $this->users[$email], 'book_id' => $this->books[$slug], 'reason' => $reason], [
                'status' => $status,
                'created_at' => $now->copy()->subDays(4 - $n),
                'updated_at' => $now->copy()->subDays(4 - $n),
            ]);
        }
    }

    /** Cover SVG sederhana (gradien dan judul) supaya katalog demo tidak kosong. */
    private function coverSvg(string $title, string $penName, array $colors): string
    {
        $lines = explode("\n", wordwrap($title, 14, "\n", true));
        $size = count($lines) > 3 ? 34 : 42;
        $startY = 230 - (count($lines) - 1) * ($size / 2 + 6);

        $text = '';
        foreach ($lines as $n => $line) {
            $y = $startY + $n * ($size + 10);
            $text .= '<text x="200" y="'.$y.'" text-anchor="middle" font-family="Georgia, serif" font-size="'.$size.'" font-weight="bold" fill="#ffffff">'
                .htmlspecialchars($line, ENT_XML1).'</text>';
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 533" width="400" height="533">'
            .'<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="'.$colors[0].'"/><stop offset="1" stop-color="'.$colors[1].'"/></linearGradient></defs>'
            .'<rect width="400" height="533" fill="url(#g)"/>'
            .'<rect x="24" y="24" width="352" height="485" fill="none" stroke="#ffffff" stroke-opacity="0.45" stroke-width="2"/>'
            .$text
            .'<text x="200" y="470" text-anchor="middle" font-family="Arial, sans-serif" font-size="20" fill="#ffffff" fill-opacity="0.9">'
            .htmlspecialchars($penName, ENT_XML1).'</text></svg>';
    }

    /** PDF satu halaman yang valid, cukup untuk menguji pratinjau dan unduhan. */
    private function miniPdf(string $title): string
    {
        $safe = preg_replace('/[^A-Za-z0-9 ().,-]/', '', $title) ?: 'Buku';
        $stream = "BT /F1 24 Tf 72 720 Td ({$safe}) Tj ET\nBT /F1 12 Tf 72 690 Td (Berkas contoh untuk demo LiteraCommerce.) Tj ET";

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $n => $body) {
            $offsets[] = strlen($pdf);
            $pdf .= ($n + 1)." 0 obj\n{$body}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf."trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }
}
