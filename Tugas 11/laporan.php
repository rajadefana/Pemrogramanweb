<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_login();

$periode = get_query('periode', 'bulan');
$tanggalMulai = get_query('tanggal_mulai');
$tanggalSelesai = get_query('tanggal_selesai');
$where = '1=1';
$params = [];
$types = '';

if ($tanggalMulai !== '' && $tanggalSelesai !== '') {
    $where = 'DATE(tanggal_masuk) BETWEEN ? AND ?';
    $params = [$tanggalMulai, $tanggalSelesai];
    $types = 'ss';
} elseif ($periode === 'hari') {
    $where = 'DATE(tanggal_masuk)=CURDATE()';
} elseif ($periode === 'minggu') {
    $where = 'tanggal_masuk >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)';
} else {
    $where = 'tanggal_masuk >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)';
}

$summarySql = "SELECT COUNT(*) AS jumlah, COALESCE(SUM(total_harga),0) AS pendapatan, COALESCE(SUM(berat),0) AS berat FROM transaksi WHERE {$where}";
$summaryStatement = mysqli_prepare($db, $summarySql);
if ($params) {
    mysqli_stmt_bind_param($summaryStatement, $types, $params[0], $params[1]);
}
mysqli_stmt_execute($summaryStatement);
$summary = mysqli_fetch_assoc(mysqli_stmt_get_result($summaryStatement));

$detailSql = "
    SELECT t.*, p.nama AS pelanggan, l.nama_layanan
    FROM transaksi t
    JOIN pelanggan p ON p.id_pelanggan=t.id_pelanggan
    JOIN layanan l ON l.id_layanan=t.id_layanan
    WHERE {$where}
    ORDER BY t.tanggal_masuk DESC, t.id_transaksi DESC
";
$detailStatement = mysqli_prepare($db, $detailSql);
if ($params) {
    mysqli_stmt_bind_param($detailStatement, $types, $params[0], $params[1]);
}
mysqli_stmt_execute($detailStatement);
$detail = mysqli_stmt_get_result($detailStatement);

require_once __DIR__ . '/layout.php';
render_header('Laporan', 'laporan');
?>
<section class="panel">
    <div class="panel-heading"><div><h2>Filter Laporan</h2><p>Pilih periode atau rentang tanggal.</p></div></div>
    <form method="get" class="form-grid report-filter">
        <label>Periode
            <select name="periode">
                <?php foreach (['hari' => 'Hari Ini', 'minggu' => '7 Hari Terakhir', 'bulan' => '30 Hari Terakhir'] as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $periode === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Tanggal Mulai <input type="date" name="tanggal_mulai" value="<?= e($tanggalMulai) ?>"></label>
        <label>Tanggal Selesai <input type="date" name="tanggal_selesai" value="<?= e($tanggalSelesai) ?>"></label>
        <button class="btn primary">Tampilkan</button>
    </form>
</section>
<section class="stats-grid">
    <article class="stat-card"><span>Jumlah Transaksi</span><strong><?= (int) $summary['jumlah'] ?></strong></article>
    <article class="stat-card"><span>Total Berat</span><strong><?= number_format((float) $summary['berat'], 1, ',', '.') ?> kg</strong></article>
    <article class="stat-card accent"><span>Pendapatan</span><strong><?= format_rupiah($summary['pendapatan']) ?></strong></article>
</section>
<section class="panel">
    <div class="panel-heading"><div><h2>Rincian Pendapatan</h2><p>Transaksi sesuai filter laporan.</p></div></div>
    <div class="table-wrap"><table><thead><tr><th>ID</th><th>Tanggal</th><th>Pelanggan</th><th>Layanan</th><th>Berat</th><th>Pendapatan</th></tr></thead><tbody>
    <?php while ($row = mysqli_fetch_assoc($detail)): ?>
        <tr><td>#<?= (int) $row['id_transaksi'] ?></td><td><?= format_tanggal($row['tanggal_masuk']) ?></td><td><?= e($row['pelanggan']) ?></td><td><?= e($row['nama_layanan']) ?></td><td><?= e((string) $row['berat']) ?> kg</td><td><?= format_rupiah($row['total_harga']) ?></td></tr>
    <?php endwhile; ?>
    </tbody></table></div>
</section>
<?php render_footer(); ?>

