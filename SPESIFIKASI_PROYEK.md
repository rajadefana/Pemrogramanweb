# Spesifikasi Proyek Website Pendaftaran Siswa Baru

## Nama Proyek

Aplikasi Pendaftaran Siswa Baru

## Deskripsi

Aplikasi web sederhana untuk mencatat calon siswa baru. Pengguna dapat
menambahkan data pendaftaran, melihat daftar calon siswa, mengubah data,
dan menghapus data yang tidak lagi diperlukan.

## Tujuan

- Mempermudah pencatatan calon siswa baru.
- Menyediakan daftar pendaftar yang dapat dibaca dengan cepat.
- Menyediakan proses perubahan dan penghapusan data secara terpusat.
- Mempraktikkan pengembangan website dengan PHP dan MySQL.

## Front End

- Halaman utama berisi menu daftar baru dan daftar pendaftar.
- Formulir pendaftaran berisi nama, alamat, jenis kelamin, agama, dan sekolah
  asal.
- Formulir perubahan data menggunakan nilai awal dari database.
- Tabel daftar pendaftar menampilkan seluruh data calon siswa.
- Tautan edit dan hapus tersedia pada setiap baris data.
- Pesan status ditampilkan setelah proses pendaftaran.

## Back End

- PHP memproses permintaan formulir dan menghubungkan aplikasi dengan database.
- MySQL menyimpan data pada tabel `calon_siswa`.
- Operasi yang disediakan:
  - `CREATE`: menyimpan calon siswa baru.
  - `READ`: menampilkan semua calon siswa dan data yang akan diedit.
  - `UPDATE`: memperbarui data calon siswa berdasarkan `id`.
  - `DELETE`: menghapus calon siswa berdasarkan `id`.
- Koneksi database dikelola melalui `config.php`.

## Fitur

1. Menampilkan halaman utama.
2. Menambahkan calon siswa baru.
3. Menampilkan daftar calon siswa.
4. Mengubah data calon siswa.
5. Menghapus data calon siswa.
6. Menampilkan status keberhasilan atau kegagalan pendaftaran.

## Rencana Implementasi

1. Membuat database `pendaftaran_siswa` dan tabel `calon_siswa`.
2. Membuat koneksi database pada `config.php`.
3. Membuat halaman utama dan formulir pendaftaran.
4. Membuat proses insert data menggunakan PHP.
5. Membuat halaman daftar pendaftar.
6. Membuat formulir edit dan proses update data.
7. Membuat proses hapus data.
8. Menguji alur tambah, lihat, edit, dan hapus.

## Ruang Lingkup Proyek

### Dalam Ruang Lingkup

- CRUD data calon siswa.
- Tampilan web berbasis PHP.
- Penyimpanan data pada MySQL.
- Validasi dasar dari input formulir.
- Penggunaan prepared statement dan escaping output untuk meningkatkan
  keamanan.

### Di Luar Ruang Lingkup

- Registrasi dan login pengguna.
- Hak akses berdasarkan peran.
- Pembayaran atau integrasi payment gateway.
- API pihak ketiga.
- Dashboard statistik dan laporan lanjutan.

## Struktur Database

Tabel `calon_siswa` memiliki kolom:

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | INT | Primary key dan auto increment |
| `nama` | VARCHAR(64) | Nama calon siswa |
| `alamat` | VARCHAR(255) | Alamat calon siswa |
| `jenis_kelamin` | VARCHAR(16) | Laki-laki atau perempuan |
| `agama` | VARCHAR(16) | Agama calon siswa |
| `sekolah_asal` | VARCHAR(64) | Sekolah asal calon siswa |

## Pengujian

- Pastikan database dapat dibuat dari `pendaftaran_siswa.sql`.
- Pastikan data baru tersimpan dan muncul pada daftar pendaftar.
- Pastikan perubahan data tersimpan dengan benar.
- Pastikan data dapat dihapus dari daftar.
- Pastikan halaman menolak akses tanpa parameter atau data yang diperlukan.
