# Hall GOR Badminton Lebah

Aplikasi web untuk membantu pelanggan melihat jadwal dan memesan lapangan di Hall GOR Badminton Lebah. Admin dapat mengelola lapangan, jadwal, booking, pembayaran, dan laporan.

## Fitur

### Customer

- Membuat akun dan masuk ke aplikasi.
- Melihat ketersediaan lapangan dan memesan jadwal bermain.
- Membayar booking melalui Midtrans Snap; QRIS tersedia sesuai konfigurasi akun Midtrans.
- Melihat status serta riwayat booking dan mencetak bukti booking.
- Mengelola profil akun.

### Admin

- Mengelola data lapangan, jadwal, dan booking langsung di lokasi.
- Memeriksa booking dan pembayaran, termasuk pembayaran QRIS atau tunai di kasir.
- Melihat data customer, laporan, dan ringkasan aktivitas.
- Membuat serta mengelola backup data.

Jam operasional yang digunakan aplikasi adalah **07.00–22.00 WIB**.

## Teknologi

- PHP 8.3+ dan Laravel 13
- MariaDB
- Tailwind CSS 4 dan Vite
- Alpine.js dan Chart.js
- Midtrans Snap

## Instalasi lokal

### Prasyarat

Pastikan PHP 8.3 atau lebih baru, Composer, Node.js/npm, dan MariaDB sudah terpasang.

### Langkah-langkah

1. Clone repositori dan masuk ke folder proyek:

   ```bash
   git clone https://github.com/fathmuiz/badminton-hub-platform.git
   cd badminton-hub-platform
   ```

2. Pasang dependensi PHP dan buat file konfigurasi lokal:

   ```bash
   composer install
   cp .env.example .env
   ```

   Jika menggunakan Windows PowerShell, gunakan `Copy-Item .env.example .env` sebagai pengganti perintah `cp`.

3. Buat database kosong di MariaDB, misalnya `badminton_hub`, lalu sesuaikan pengaturan database di `.env`:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=badminton_hub
   DB_USERNAME=root
   DB_PASSWORD=password_database
   ```

4. Isi kredensial Midtrans Sandbox di `.env` untuk pengujian pembayaran:

   ```dotenv
   MIDTRANS_SERVER_KEY=your-sandbox-server-key
   MIDTRANS_CLIENT_KEY=your-sandbox-client-key
   MIDTRANS_IS_PRODUCTION=false
   ```

   Jangan masukkan kredensial asli atau file `.env` ke commit.

5. Buat application key, jalankan migrasi dan data awal, lalu siapkan aset frontend:

   ```bash
   php artisan key:generate
   php artisan migrate --seed
   npm install
   npm run build
   ```

   Seeder menyediakan data awal untuk pengembangan lokal. Jangan gunakan data demo sebagai konfigurasi produksi.

6. Jalankan aplikasi:

   ```bash
   php artisan serve
   ```

   Buka <http://127.0.0.1:8000> di browser. Untuk menjalankan tugas terjadwal lokal—termasuk melepas slot booking ketika batas waktu pembayarannya habis—jalankan `php artisan schedule:work` di terminal terpisah.

Untuk membuat akun admin lokal, jalankan `php artisan admin:provision` dan ikuti pertanyaannya. Fitur email seperti OTP memerlukan konfigurasi SMTP di `.env`.
