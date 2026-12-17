<?php
declare(strict_types=1);
require_once __DIR__ . '/koneksi.php';

$actor = require_roles(['admin', 'pengurus']);
$pdo = db();

$summary = $pdo->query(
    'SELECT
        COUNT(*) AS total_pendaftar,
        SUM(status IN ("submitted","verified","accepted")) AS aktif_seleksi,
        SUM(status = "accepted") AS total_diterima,
        (SELECT COALESCE(SUM(kuota), 0) FROM jurusan WHERE is_active = 1) AS total_kuota
     FROM pendaftaran'
)->fetch() ?: ['total_pendaftar' => 0, 'aktif_seleksi' => 0, 'total_diterima' => 0, 'total_kuota' => 0];

$rekapJurusan = $pdo->query(
    'SELECT j.kode_jurusan, j.nama_jurusan, j.kuota, j.is_active,
            COUNT(p.id) AS pendaftar,
            SUM(p.status = "verified") AS terverifikasi,
            SUM(p.status = "accepted") AS diterima
     FROM jurusan j
     LEFT JOIN pendaftaran p ON p.jurusan_id = j.id
     GROUP BY j.id
     ORDER BY j.kode_jurusan'
)->fetchAll();

$okupansi = (int)$summary['total_kuota'] > 0
    ? round(((int)$summary['total_diterima'] / (int)$summary['total_kuota']) * 100, 1)
    : 0.0;

staff_header('Laporan PPDB', 'laporan', $actor);
?>
<div class="page-head">
  <div>
    <h1>Laporan Rekapitulasi PPDB</h1>
    <p>Halaman khusus Admin dan Panitia untuk memantau rasio keterisian daya tampung tiap program keahlian.</p>
  </div>
  <button class="btn btn-sm btn-soft no-print" type="button" onclick="window.print()">Cetak Laporan</button>
</div>

<section class="kpi-grid">
  <div class="kpi"><small>Total Kuota Aktif</small><strong><?= (int)$summary['total_kuota'] ?></strong><span>Kapasitas seluruh jurusan</span></div>
  <div class="kpi"><small>Total Pendaftar</small><strong><?= (int)$summary['total_pendaftar'] ?></strong><span>Akun siswa memilih jurusan</span></div>
  <div class="kpi"><small>Siswa Diterima</small><strong><?= (int)$summary['total_diterima'] ?></strong><span>Terisi <?= $okupansi ?>% dari kuota</span></div>
  <div class="kpi"><small>Dalam Proses Seleksi</small><strong><?= (int)$summary['aktif_seleksi'] ?></strong><span>Submitted, verified & accepted</span></div>
</section>

<section class="panel">
  <div class="panel-head"><h2>Rekapitulasi Daya Tampung per Jurusan</h2></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Kode</th><th>Program Keahlian</th><th>Kuota</th><th>Pendaftar</th><th>Terverifikasi</th><th>Diterima</th><th style="width:180px">Okupansi Kursi</th></tr></thead>
      <tbody>
        <?php foreach ($rekapJurusan as $j):
          $kuota = (int)$j['kuota'];
          $diterima = (int)$j['diterima'];
          $pct = $kuota > 0 ? min(100, round(($diterima / $kuota) * 100, 1)) : 0;
        ?>
        <tr>
          <td><b><?= e($j['kode_jurusan']) ?></b></td>
          <td><?= e($j['nama_jurusan']) ?> <?= (int)$j['is_active'] === 0 ? '<span class="badge b-rejected">Tutup</span>' : '' ?></td>
          <td><?= $kuota ?></td>
          <td><?= (int)$j['pendaftar'] ?></td>
          <td><?= (int)$j['terverifikasi'] ?></td>
          <td><b><?= $diterima ?></b></td>
          <td>
            <small style="font-weight:700"><?= $pct ?>% (<?= $diterima ?>/<?= $kuota ?>)</small>
            <div class="bar"><i style="width:<?= $pct ?>%"></i></div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php staff_footer(); ?>