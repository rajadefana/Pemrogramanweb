# Dokumentasi Update Multi-User PPDB Online SMK Nusantara

Dokumentasi ini merangkum pembaruan sistem Penerimaan Peserta Didik Baru (PPDB) SMK Nusantara pada pengembangan fitur **autentikasi multi-user (Role-Based Access Control)**, konversi halaman utama menjadi PHP dinamis, penyatuan *stylesheet*, serta pembatasan hak akses halaman untuk **Admin**, **Pegawai (Verifikator)**, **Pengurus (Panitia)**, dan **Siswa**.

Link website: jalan di localhost (`http://localhost/Latuhan-Membuat-Fitur-Upload-Form/ppdb-online-smk/`)

---

### Identitas
Nama: Benedictus Imanuel Wicaksono <br>
NRP: 5025251039

---

## 1. Matriks Pembatasan Hak Akses (Multi-User)

Sistem memisahkan empat peran pengguna pada kolom `role` di tabel `users` (`admin`, `pegawai`, `pengurus`, `siswa`) dengan aturan akses halaman sebagai berikut:

| Halaman / Fitur | File Terkait | Admin (`admin`) | Panitia (`pengurus`) | Verifikator (`pegawai`) | Siswa (`siswa`) |
| :--- | :--- | :---: | :---: | :---: | :---: |
| **Dashboard Staf** | `dashboard_staf.php` | Ya | Ya | Ya | Tidak |
| **Pengguna & Log Aktivitas** | `halaman_admin.php` | Ya | Tidak | Tidak | Tidak |
| **Manajemen Jurusan & Kuota** | `halaman_admin.php` | Ya | Tidak | Tidak | Tidak |
| **Verifikasi & Lihat Berkas** | `halaman_pegawai.php` | Ya | Tidak | Ya | Tidak |
| **Laporan Rekapitulasi** | `halaman_pengurus.php` | Ya | Ya | Tidak | Tidak |
| **Halaman Portal Siswa** | `dashboard.php` (Portal Siswa) | Tidak | Tidak | Tidak | Ya |

---

## 2. Daftar File yang Dibuat & Diperbarui

Berikut adalah file *backend* dan *frontend* yang dikerjakan pada pembaruan kali ini:

* **`index.php`** *(dan `beranda.php`)*
  Konversi dari `index.html` statis menjadi halaman PHP dinamis tanpa emoji (diganti ikon SVG ringan), terhubung dengan konstanta `PPDB_TAHUN`, serta mendeteksi sesi aktif untuk menampilkan tombol navigasi yang sesuai.
* **`style.css`**
  Penyatuan seluruh aturan gaya untuk halaman beranda publik (`site-header`, `hero`, `quick-links`, `about`, `schedule`, `details-grid`, `account-actions`, `site-footer`), portal login multi-user (`login-wrap`, `showcase`, `auth-card`), serta antarmuka dashboard staf (`topbar`, `subnav`, `kpi-grid`, `panel`, `table-wrap`, dan mode cetak `@media print`).
* **`koneksi.php`**
  Penghubung ke konfigurasi sesi dan database yang menyediakan fungsi `role_home()` (pengarah dashboard otomatis), `role_label()` (pelabelan peran), `require_roles()` (penjaga hak akses lintas peran), serta `staff_header()` dan `staff_footer()` (navigasi dinamis sesuai izin role).
* **`login.php`**
  Portal autentikasi terpusat satu pintu untuk seluruh level pengguna (`admin`, `pegawai`, `pengurus`, dan `siswa`) lengkap dengan proteksi token CSRF dan fitur *toggle* tampil/sembunyi password.
* **`cek_login.php`**
  Pemroses login yang memvalidasi email dan *password hash* (`password_verify()`), memperbarui ID sesi (`session_regenerate_id(true)`), menyimpan identitas dan `role` ke `$_SESSION['user']`, serta mengarahkan user ke halaman utama masing-masing.
* **`dashboard_staf.php`**
  Beranda bersama bagi **Admin**, **Panitia (`pengurus`)**, dan **Verifikator (`pegawai`)** yang menampilkan ringkasan KPI pendaftar serta kartu pintasan menu yang disesuaikan secara otomatis dengan hak akses masing-masing peran.
* **`halaman_admin.php`**
  Halaman khusus **Admin** untuk menambah dan menghapus akun staf internal, mengatur kuota serta status buka/tutup jurusan, menetapkan keputusan akhir kelulusan (`accepted`/`rejected`), dan memantau log aktivitas perubahan status.
* **`halaman_pegawai.php`**
  Meja verifikasi khusus **Admin** dan **Verifikator (`pegawai`)** untuk mencari pendaftar, meninjau dokumen persyaratan privat secara aman (`?doc_id=...`), memvalidasi status dokumen (`valid`/`invalid`), serta menyimpan catatan verifikasi ke `riwayat_status`.
* **`halaman_pengurus.php`**
  Halaman laporan khusus **Admin** dan **Panitia (`pengurus`)** untuk memantau persentase okupansi kuota per program keahlian dan mencetak rekapitulasi PPDB.
* **`logout.php`**
  Skrip pembersihan seluruh variabel sesi (`$_SESSION`), penghapusan cookie sesi browser, dan pengalihan kembali ke `login.php`.

---

## 3. Query Pembaruan Database (`ppdb_smk_nusantara`)

```sql
USE ppdb_smk_nusantara;

ALTER TABLE users
MODIFY COLUMN role ENUM('admin','pegawai','pengurus','siswa') NOT NULL DEFAULT 'siswa';

INSERT INTO users (nama_lengkap, email, password_hash, role) VALUES
('Administrator PPDB', 'admin@smknusantara.sch.id', '$2y$10$M3S83HyBrxD0m7uA7/whSe9CSPtdrFBCrSDn7K5hcKT/rxddaZKke', 'admin'),
('Staf Verifikator PPDB', 'pegawai@smknusantara.sch.id', '$2y$10$9J30zz86Zf.l.K1AvGlpJ.fHeYQu6sbfsMQgfi2D4Rihq1KELeSfK', 'pegawai'),
('Pengurus Yayasan', 'pengurus@smknusantara.sch.id', '$2y$10$FEFRFH2C6MYaJywKM2rUnOy9PcuV8ImOCWU25.1/yDo5Jz56Yddsi', 'pengurus')
ON DUPLICATE KEY UPDATE
    role = VALUES(role);
```