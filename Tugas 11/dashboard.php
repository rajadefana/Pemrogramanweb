<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_login();

$pelanggan = mysqli_fetch_assoc(mysqli_query($db, 'SELECT COUNT(*) AS total FROM pelanggan'))['total'];
$transaksi = mysqli_fetch_assoc(mysqli_query($db, 'SELECT COUNT(*) AS total FROM transaksi'))['total'];
$pendapatan = mysqli_fetch_assoc(mysqli_query($db, 'SELECT COALESCE(SUM(total_harga), 0) AS total FROM transaksi'))['total'];
$aktif = mysqli_fetch_assoc(mysqli_query($db, "SELECT COUNT(*) AS total FROM transaksi WHERE status != 'Sudah Diambil'"))['total'];

$chartData = [];
$chartResult = mysqli_query($db, "
    SELECT DATE(tanggal_masuk) AS tanggal, COALESCE(SUM(total_harga), 0) AS pendapatan
    FROM transaksi
    WHERE tanggal_masuk >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(tanggal_masuk)
    ORDER BY tanggal
");
while ($row = mysqli_fetch_assoc($chartResult)) {
    $chartData[] = $row;
}

require_once __DIR__ . '/layout.php';
render_header('Dashboard', 'dashboard');
?>
<section class="stats-grid">
    <article class="stat-card"><span>Pelanggan</span><strong><?= (int) $pelanggan ?></strong></article>
    <article class="stat-card"><span>Total Transaksi</span><strong><?= (int) $transaksi ?></strong></article>
    <article class="stat-card"><span>Cucian Aktif</span><strong><?= (int) $aktif ?></strong></article>
    <article class="stat-card accent"><span>Total Pendapatan</span><strong><?= format_rupiah($pendapatan) ?></strong></article>
</section>

<section class="panel">
    <div class="panel-heading">
        <div><h2>Pendapatan 7 Hari Terakhir</h2><p>Ringkasan pendapatan harian.</p></div>
    </div>
    <canvas id="incomeChart" height="110" data-chart='<?= e(json_encode($chartData, JSON_UNESCAPED_UNICODE)) ?>'></canvas>
</section>

<section class="panel">
    <div class="panel-heading">
        <div><h2>Transaksi Terbaru</h2><p>Status cucian paling baru.</p></div>
        <a class="btn secondary" href="transaksi.php">Lihat Semua</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>Pelanggan</th><th>Layanan</th><th>Tanggal</th><th>Total</th><th>Status</th></tr></thead>
            <tbody>
            <?php
            $result = mysqli_query($db, "
                SELECT t.id_transaksi, p.nama AS pelanggan, l.nama_layanan, t.tanggal_masuk, t.total_harga, t.status
                FROM transaksi t
                JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
                JOIN layanan l ON l.id_layanan = t.id_layanan
                ORDER BY t.id_transaksi DESC LIMIT 5
            ");
            while ($row = mysqli_fetch_assoc($result)):
            ?>
                <tr>
                    <td>#<?= (int) $row['id_transaksi'] ?></td>
                    <td><?= e($row['pelanggan']) ?></td>
                    <td><?= e($row['nama_layanan']) ?></td>
                    <td><?= format_tanggal($row['tanggal_masuk']) ?></td>
                    <td><?= format_rupiah($row['total_harga']) ?></td>
                    <td><span class="badge <?= e(strtolower(str_replace(' ', '-', $row['status']))) ?>"><?= e($row['status']) ?></span></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</section>
<?php render_footer(); ?>

