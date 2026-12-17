<?php
declare(strict_types=1);
require_once __DIR__ . '/koneksi.php';

$user = require_roles(['admin', 'pengurus', 'pegawai']);
$role = (string)$user['role'];
$pdo = db();

$stats = $pdo->query(
    'SELECT
        COUNT(*) AS total_pendaftar,
        SUM(status = "submitted") AS menunggu_verifikasi,
        SUM(status = "verified") AS terverifikasi,
        SUM(status = "accepted") AS diterima,
        (SELECT COALESCE(SUM(kuota), 0) FROM jurusan WHERE is_active = 1) AS total_kuota
     FROM pendaftaran'
)->fetch() ?: [
    'total_pendaftar'     => 0,
    'menunggu_verifikasi' => 0,
    'terverifikasi'       => 0,
    'diterima'            => 0,
    'total_kuota'         => 0,
];

$err = flash('error');
$ok = flash('success');

staff_header('Dashboard Staf', 'dashboard', $user);
?>
<div class="page-head">
  <div>
    <h1>Dashboard Staf PPDB</h1>
    <p>Masuk sebagai <b><?= e(role_label($role)) ?></b>. Menu di atas disesuaikan dengan hak akses akun Anda.</p>
  </div>
</div>

<?php if ($ok): ?><div class="alert alert-ok"><?= e($ok) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-err"><?= e($err) ?></div><?php endif; ?>

<section class="kpi-grid">
  <div class="kpi"><small>Total Pendaftar</small><strong><?= (int)$stats['total_pendaftar'] ?></strong><span>Seluruh formulir masuk</span></div>
  <div class="kpi"><small>Menunggu Verifikasi</small><strong><?= (int)$stats['menunggu_verifikasi'] ?></strong><span>Antrean cek berkas</span></div>
  <div class="kpi"><small>Terverifikasi</small><strong><?= (int)$stats['terverifikasi'] ?></strong><span>Berkas dinyatakan valid</span></div>
  <div class="kpi"><small>Diterima / Kuota</small><strong><?= (int)$stats['diterima'] ?> / <?= (int)$stats['total_kuota'] ?></strong><span>Kursi terisi aktif</span></div>
</section>

<div class="grid-2">
  <?php if ($role === 'admin'): ?>
  <section class="panel">
    <div class="panel-head"><h2>Pengguna, Log Aktivitas & Jurusan</h2></div>
    <p style="font-size:13px;color:var(--muted);margin:0 0 14px">Kelola akun staf, atur kuota kompetensi keahlian, tetapkan kelulusan, dan pantau log aktivitas sistem.</p>
    <a class="btn btn-sm" href="halaman_admin.php">Buka Manajemen Admin</a>
  </section>
  <?php endif; ?>

  <?php if (in_array($role, ['admin', 'pegawai'], true)): ?>
  <section class="panel">
    <div class="panel-head"><h2>Verifikasi & Lihat Berkas</h2></div>
    <p style="font-size:13px;color:var(--muted);margin:0 0 14px">Periksa dokumen persyaratan calon siswa (KK, Akta, Ijazah) dan validasi kelengkapan berkas.</p>
    <a class="btn btn-sm" href="halaman_pegawai.php">Buka Meja Verifikasi</a>
  </section>
  <?php endif; ?>

  <?php if (in_array($role, ['admin', 'pengurus'], true)): ?>
  <section class="panel">
    <div class="panel-head"><h2>Laporan Rekapitulasi PPDB</h2></div>
    <p style="font-size:13px;color:var(--muted);margin:0 0 14px">Pantau persentase okupansi daya tampung tiap program keahlian dan cetak laporan rekapitulasi.</p>
    <a class="btn btn-sm" href="halaman_pengurus.php">Buka Laporan PPDB</a>
  </section>
  <?php endif; ?>
</div>
<?php staff_footer(); ?>