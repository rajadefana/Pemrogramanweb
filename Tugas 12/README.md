# BIMBINGKU

Aplikasi web manajemen kursus dan bimbingan belajar berbasis PHP native dan MySQL.

## Instalasi

1. Import `database.sql` melalui phpMyAdmin atau MySQL CLI.
2. Sesuaikan kredensial database melalui variabel lingkungan `DB_HOST`, `DB_NAME`, `DB_USER`, dan `DB_PASS`, atau ubah nilai default di `config.php`.
3. Jalankan aplikasi melalui Apache/XAMPP dari folder proyek.
4. Login contoh menggunakan password `password`:
   - `admin@bimbingku.test`
   - `cabang@bimbingku.test`
   - `guru@bimbingku.test`
   - `siswa@bimbingku.test`
   - `keuangan@bimbingku.test`

## Modul

- Autentikasi dan RBAC
- Dashboard per role
- Cabang, pengguna, siswa, dan kelas
- Presensi dan nilai
- Materi dan pembayaran
- Pengumuman dan laporan CSV
- Pendaftaran siswa serta kartu member

Seluruh form POST dilindungi CSRF, query menggunakan prepared statement, password menggunakan `password_hash`, dan upload dibatasi tipe serta ukuran file.
