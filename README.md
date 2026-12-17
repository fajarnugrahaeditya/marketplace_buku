<p align="center">
  <img src="public/images/logo_literacommerce.png" alt="LiteraCommerce" width="140">
</p>

<h1 align="center">LiteraCommerce</h1>

<p align="center">
  Marketplace buku digital dan platform self-publishing untuk penulis indie
</p>

<p align="center">
  <img alt="Laravel" src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white">
  <img alt="PHP" src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white">
  <img alt="Tailwind CSS" src="https://img.shields.io/badge/Tailwind_CSS-06B6D4?logo=tailwindcss&logoColor=white">
  <img alt="Midtrans" src="https://img.shields.io/badge/Midtrans-Sandbox-003D79">
</p>

---

## Tentang Proyek

**LiteraCommerce** adalah platform web untuk penulis indie yang ingin menerbitkan dan menjual karyanya sendiri tanpa lewat penerbit besar, sekaligus tempat pembaca menemukan dan membeli buku digital.

Penulis mengunggah buku dan menentukan harga. Admin meninjau setiap buku berbayar sebelum tayang di katalog. Pembaca membayar lewat Midtrans, lalu bukunya langsung masuk ke **Pustaka Saya** dan bisa diunduh. Setiap penjualan mencatat bagi hasil untuk penulis secara otomatis.

Proyek ini dibangun sebagai tugas mata kuliah semester 5 (Manajemen Informatika, Politeknik Negeri Padang).

### Jenis web


**Kategori** Marketplace produk digital (e-book) 
**Sifat** Web dinamis *full-stack* berbasis web application dengan login dan tiga peran pengguna 
**Model bisnis**  Banyak penjual (penulis) di satu platform, dengan admin sebagai perantara dan bagi hasil 90% untuk penulis, 10% untuk platform 

Berbeda dari toko online biasa (satu penjual), di sini banyak penulis menjual bukunya masing-masing, dan platform meninjau serta membagi hasil penjualannya. Produknya digital, jadi tidak ada pengiriman. Gantinya ada Pustaka Saya dan unduhan yang hanya bisa diakses pemiliknya.

---

## Tampilan

<table>
  <tr>
    <td width="50%"><img src="public/screenshots/katalog.png" alt="Katalog buku"><br><sub><b>Katalog buku</b></sub></td>
    <td width="50%"><img src="public/screenshots/dashboard-reader.png" alt="Dashboard pembaca"><br><sub><b>Dashboard pembaca</b></sub></td>
  </tr>
  <tr>
    <td width="50%"><img src="public/screenshots//pembayaran-midtrans.png" alt="Pembayaran Midtrans"><br><sub><b>Pembayaran Midtrans (sandbox)</b></sub></td>
    <td width="50%"><img src="public/screenshots//kelolabuku_author.png" alt="kelola buki oleh penulis(penjual)"><br><sub><b>Kelola buku oleh penulis(penjual)</b></sub></td>
  </tr>
</table>

---

## Aturan Bisnis Singkat

- Buku gratis langsung terbit. **Buku berbayar menunggu persetujuan admin** sebelum tampil di katalog.
- Penulis tidak bisa membeli bukunya sendiri, dan satu buku tidak bisa dimiliki dua kali oleh pembaca yang sama.
- Satu buku tidak bisa berada di dua pesanan yang sama-sama belum dibayar.
- Pesanan yang tidak dibayar dalam 24 jam kedaluwarsa otomatis.
- Buku yang di-takedown tidak bisa diunduh lagi oleh pemiliknya sampai dipulihkan admin.


---

## Fitur Utama

### Pembaca
- Menjelajahi katalog buku, dengan pencarian dan filter kategori
- Pratinjau PDF sebelum membeli
- Mengikuti penulis favorit dan melihat karya terbarunya di dashboard
- Mengambil buku gratis, atau membeli buku berbayar lewat keranjang dan checkout
- **Pustaka Saya:** koleksi buku yang sudah dimiliki, dengan unduhan yang hanya bisa diakses pemiliknya
- Riwayat dan status pesanan
- **Review dan rating** untuk buku yang dimiliki (satu ulasan per buku, bisa diubah atau dihapus)
- **Melaporkan buku** yang dinilai melanggar (jiplakan, pelanggaran hak distribusi), dengan satu laporan terbuka per buku

### Penulis
- Mendaftar sebagai penulis dengan menyetujui pernyataan hak distribusi
- Mengelola buku: tambah, edit, terbitkan, arsipkan, dan terbitkan ulang
- Mengunggah cover, file PDF lengkap, dan PDF pratinjau
- Mengatur harga, kategori, serta status hak distribusi (karya sendiri, Creative Commons, domain publik, atau dengan izin)
- Mengedit profil penulis (nama pena, bio, foto) dan membagikan tautan buku
- Dashboard ringkasan buku, unduhan, dan pengikut
- **Halaman Pendapatan:** saldo royalti, penjualan per buku, dan riwayat penjualan

### Admin
- Meninjau buku berbayar sebelum tayang: **setujui** atau **tolak** dengan alasan
- **Takedown** buku yang melanggar dan memulihkannya kembali
- Membuka file pratinjau dan PDF lengkap untuk keperluan tinjauan
- Melihat dan menindaklanjuti laporan pembaca
- Dashboard statistik pengguna dan buku

### Pembayaran
- Integrasi **Midtrans Snap (sandbox)** lewat popup pembayaran
- Pesanan menunggu pembayaran dengan batas waktu 24 jam, lalu kedaluwarsa otomatis
- Cek status pembayaran langsung ke Midtrans
- Setelah lunas, buku otomatis masuk Pustaka Saya
- Bagi hasil dicatat per transaksi: harga dan persentase royalti dibekukan saat pesanan dibuat, sehingga perubahan pengaturan nanti tidak memengaruhi transaksi lama

---

## Desain UI

Dirancang agar **sederhana dan mudah digunakan**:

- **Alur singkat dan jelas:** dari katalog sampai buku siap diunduh hanya lima langkah (pilih, keranjang, checkout, bayar, unduh)
- **Tampilan seragam** di semua halaman dan semua peran: setiap halaman punya judul dan keterangan singkat di header
- **Navigasi yang mudah dikenali:** menu aktif ditandai garis gradien, dan menu menyesuaikan peran sehingga hanya menampilkan yang relevan
- **Umpan balik yang jelas:** status berwarna, pesan sukses dan error yang mudah dipahami, termasuk alasan saat buku ditolak admin
- **Responsif** di HP maupun desktop, dengan gaya *glassmorphism* dan gradien navy ke biru muda yang bersih dan tidak ramai

---

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | Laravel 13, PHP 8.3+ |
| Database | MariaDB (atau MySQL) |
| Autentikasi | Laravel Breeze, dengan middleware peran (reader, author, admin) |
| Frontend | Blade, Tailwind CSS, Alpine.js, Vite |
| Pembayaran | Midtrans Snap (`midtrans/midtrans-php`), mode sandbox |
| Penyimpanan file | Disk privat Laravel (file buku tidak bisa diakses lewat URL publik) |

---

## Cara Menjalankan

**Prasyarat:** PHP 8.3+, Composer, Node.js, dan MariaDB atau MySQL.

```bash
# 1. Unduh proyek
git clone https://github.com/fajarnugrahaeditya/marketplace_buku.git
cd marketplace_buku

# 2. Pasang dependensi
composer install
npm install

# 3. Siapkan environment
copy .env.example .env        # di Mac/Linux: cp .env.example .env
php artisan key:generate
```

Buka `.env`, lalu atur koneksi database. Contoh:

```env
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=marketplace_buku
DB_USERNAME=root
DB_PASSWORD=
```

Buat database kosong dengan nama yang sama, lalu lanjutkan:

```bash
# 4. Buat tabel dan data awal (kategori, pengaturan, akun admin)
php artisan migrate --seed

# 5. Tautkan folder penyimpanan publik
php artisan storage:link

# 6. Bangun aset frontend, lalu jalankan server
npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000`.

### Akun admin awal

Seeder membuat satu akun admin dengan email `admin@example.com`. Kata sandinya ada di `database/seeders/AdminSeeder.php`. **Ganti keduanya sebelum dipakai di luar uji coba.**

### Mengaktifkan pembayaran Midtrans (sandbox)

Pembayaran memakai **Midtrans Sandbox**, yaitu mode uji coba tanpa uang asli.

1. Daftar akun gratis di Midtrans, lalu buka dashboard mode **Sandbox**.
2. Di menu **Settings, Access Keys**, buat Server Key dan ambil Client Key.
3. Isi di `.env`:

   ```env
   MIDTRANS_SERVER_KEY=
   MIDTRANS_CLIENT_KEY=
   MIDTRANS_SIGNATURE_SECRET_KEY=
   MIDTRANS_IS_PRODUCTION=false
   ```

4. Jalankan `php artisan config:clear`.

> **Jangan pernah meng-commit file `.env`.** Kunci Midtrans bersifat rahasia.

Untuk mencoba pembayaran, ikuti data uji di dokumentasi sandbox Midtrans (kartu uji, simulator pembayaran).

#### Webhook notifikasi pembayaran

Status pembayaran diperbarui otomatis lewat webhook di `POST /midtrans/notification` (tanpa login, dijaga verifikasi signature dengan Server Key). Isi alamat publik webhook di dashboard Midtrans Sandbox, menu **Settings, Payment, Notification URL**. Server lokal tidak bisa dijangkau Midtrans, jadi pakai tunnel seperti ngrok atau Cloudflare Tunnel.

Untuk menguji tanpa tunnel, kirim notifikasi simulasi ke server lokal:

```bash
php artisan midtrans:simulate NOMOR-PESANAN --status=settlement
```

Status yang tersedia: `settlement`, `pending`, `expire`, `cancel`, `deny`. Tombol "Cek status" di halaman pesanan tetap ada sebagai cadangan.

> **Pengguna Windows:** kalau muncul error `SSL certificate ... unable to get local issuer certificate` saat memanggil Midtrans, unduh `cacert.pem` dari curl.se, lalu isi `curl.cainfo` dan `openssl.cafile` di `php.ini` dengan jalur file tersebut dan mulai ulang server.

---

## Data Demo

Untuk mencoba semua tampilan (katalog berisi, pesanan, ulasan, laporan) tanpa mengisi data satu per satu, jalankan seeder demo. Seeder ini sengaja tidak ikut `migrate --seed` supaya database kerja tetap bersih:

```bash
php artisan db:seed --class=DemoSeeder
```

Seeder membuat 3 penulis, 3 pembaca, 12 buku dalam berbagai status (terbit, menunggu tinjau, ditolak, di-takedown, draft), pesanan lunas, menunggu, dan kedaluwarsa, ulasan, pengikut, serta laporan. Aman dijalankan berulang. Semua akun demo memakai kata sandi `password`:

| Peran | Email |
|---|---|
| Admin | `admin@example.com` |
| Penulis | `nadira@example.com`, `raka@example.com`, `sari@example.com` |
| Pembaca | `budi@example.com`, `citra@example.com`, `dian@example.com` |

> Jangan jalankan di server publik. Seeder menolak berjalan saat `APP_ENV=production`.

---

## Pengujian Otomatis

Tes memakai SQLite di memori (lihat `phpunit.xml`; ekstensi PHP `pdo_sqlite` harus aktif), jadi **tidak menyentuh database MariaDB kerjamu**. Jalankan:

```bash
php artisan test
```

Yang diuji:

| Area | Contoh yang dipastikan |
|---|---|
| Checkout | pesanan dibuat dari keranjang, bagi hasil 90/10 dibulatkan ke bawah untuk penulis, persentase royalti dibekukan di item pesanan, penulis tidak bisa membeli bukunya sendiri, satu buku tidak bisa ada di dua pesanan belum dibayar |
| Webhook Midtrans | signature palsu atau kosong ditolak, nominal tidak cocok diabaikan, notifikasi ganda tidak menggandakan Pustaka dan royalti, notifikasi `pending` terlambat tidak membatalkan pesanan lunas, `deny`/`cancel`/`expire` tidak memberi buku |
| Ulasan | hanya pemilik buku yang bisa mengulas, satu ulasan per buku, rating 1 sampai 5 |
| Laporan buku | validasi alasan, satu laporan terbuka per pengguna per buku, penulis dan admin tidak bisa memakai form, takedown menandai laporan terbuka sebagai ditinjau |
| Unduhan | hanya pemilik yang bisa mengunduh, buku yang di-takedown diblokir sampai dipulihkan |

> Migration melewati perintah `CHECK` dan trigger khusus MariaDB saat memakai SQLite, jadi aturan di tingkat database itu (misalnya larangan mengikuti diri sendiri) dijaga di MariaDB, bukan di tes.

---

## Status dan Rencana Pengembangan

Proyek ini masih dikembangkan. Yang sudah berjalan: peran pengguna, katalog, kelola dan tinjau buku, Pustaka Saya, keranjang, checkout, pembayaran Midtrans sandbox, webhook notifikasi pembayaran, halaman pendapatan penulis (saldo royalti, penjualan per buku, riwayat penjualan), review dan rating buku, form laporan buku dari pembaca, pengujian otomatis alur utama, dan data demo.

Rencana berikutnya:
- Kelola kategori, pengguna, dan pengaturan royalti oleh admin
- Penjadwalan otomatis untuk pesanan kedaluwarsa
- Penarikan saldo royalti untuk penulis
- Deploy ke server online

---

## Pembuat

**Fajar Nugraha Editya**
Mahasiswa Manajemen Informatika, Politeknik Negeri Padang

[GitHub](https://github.com/fajarnugrahaeditya)