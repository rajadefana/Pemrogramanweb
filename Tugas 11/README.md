# LaundryCrafty

Aplikasi manajemen laundry berbasis PHP 8.x dan MySQL/MariaDB sesuai modul studi kasus LaundryCrafty.

## Fitur

- Login admin/kasir dengan `password_hash()` dan session.
- CRUD pelanggan.
- CRUD layanan untuk admin.
- Input transaksi dengan perhitungan tarif otomatis.
- Pembaruan status: Proses, Selesai, Sudah Diambil.
- Dashboard statistik dan grafik pendapatan 7 hari.
- Pencarian pelanggan/transaksi.
- Laporan harian, mingguan, bulanan, dan rentang tanggal.
- Validasi input di sisi server.

## Instalasi

1. Jalankan Apache dan MySQL/MariaDB melalui XAMPP atau Laragon.
2. Import `laundrycrafty.sql` melalui phpMyAdmin.
3. Sesuaikan koneksi database pada `config.php` atau gunakan environment variable:
   - `DB_HOST`
   - `DB_USER`
   - `DB_PASSWORD`
   - `DB_NAME`
4. Letakkan folder proyek di document root web server.
5. Buka `login.php`.

Login awal:

- Username: `admin`
- Password: `password`

## Struktur

- `config.php` dan `bootstrap.php`: koneksi dan otentikasi.
- `dashboard.php`: statistik dan grafik.
- `pelanggan.php`: CRUD pelanggan.
- `layanan.php`: CRUD layanan.
- `transaksi.php`: pencatatan dan status cucian.
- `laporan.php`: laporan pendapatan.
- `assets/`: CSS dan JavaScript.
- `laundrycrafty.sql`: struktur dan data awal.

