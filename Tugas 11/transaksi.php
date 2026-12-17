<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_login();

$errors = [];
$search = get_query('q');
$statusFilter = get_query('status');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = get_post('action');

    if ($action === 'status') {
        $id = (int) get_post('id');
        $status = get_post('status');
        $allowed = ['Proses', 'Selesai', 'Sudah Diambil'];
        if ($id > 0 && in_array($status, $allowed, true)) {
            $statement = mysqli_prepare($db, 'UPDATE transaksi SET status=? WHERE id_transaksi=?');
            mysqli_stmt_bind_param($statement, 'si', $status, $id);
            mysqli_stmt_execute($statement);
            flash('message', 'Status cucian berhasil diperbarui.');
            redirect('transaksi.php');
        }
        flash('error', 'Status transaksi tidak valid.');
        redirect('transaksi.php');
    }

    $idPelanggan = (int) get_post('id_pelanggan');
    $idLayanan = (int) get_post('id_layanan');
    $tanggalMasuk = get_post('tanggal_masuk');
    $tanggalSelesai = get_post('tanggal_selesai');
    $berat = (float) get_post('berat');

    $errors = validate_required([
        'id_pelanggan' => 'Pelanggan',
        'id_layanan' => 'Layanan',
        'tanggal_masuk' => 'Tanggal masuk',
        'tanggal_selesai' => 'Tanggal selesai',
        'berat' => 'Berat',
    ]);

    if ($idPelanggan <= 0 || $idLayanan <= 0) {
        $errors[] = 'Pelanggan dan layanan harus dipilih.';
    }
    if ($berat <= 0) {
        $errors[] = 'Berat harus lebih dari nol.';
    }
    if ($tanggalSelesai < $tanggalMasuk) {
        $errors[] = 'Tanggal selesai tidak boleh lebih awal dari tanggal masuk.';
    }

    $hargaPerKg = 0.0;
    if ($idLayanan > 0) {
        $statement = mysqli_prepare($db, 'SELECT harga_per_kg FROM layanan WHERE id_layanan=?');
        mysqli_stmt_bind_param($statement, 'i', $idLayanan);
        mysqli_stmt_execute($statement);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($statement));
        $hargaPerKg = (float) ($row['harga_per_kg'] ?? 0);
    }

    if ($hargaPerKg <= 0) {
        $errors[] = 'Layanan yang dipilih tidak tersedia.';
    }

    if (!$errors) {
        $total = round($berat * $hargaPerKg);
        $status = 'Proses';
        $statement = mysqli_prepare($db, '
            INSERT INTO transaksi (id_pelanggan, id_layanan, tanggal_masuk, tanggal_selesai, berat, total_harga, status)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ');
        mysqli_stmt_bind_param($statement, 'iissdds', $idPelanggan, $idLayanan, $tanggalMasuk, $tanggalSelesai, $berat, $total, $status);
        mysqli_stmt_execute($statement);
        flash('message', 'Transaksi berhasil ditambahkan.');
        redirect('transaksi.php');
    }
}

$pelangganResult = mysqli_query($db, 'SELECT id_pelanggan, nama FROM pelanggan ORDER BY nama');
$layananResult = mysqli_query($db, 'SELECT id_layanan, nama_layanan, harga_per_kg FROM layanan ORDER BY nama_layanan');

$sql = "
    SELECT t.*, p.nama AS pelanggan, l.nama_layanan
    FROM transaksi t
    JOIN pelanggan p ON p.id_pelanggan=t.id_pelanggan
    JOIN layanan l ON l.id_layanan=t.id_layanan
    WHERE 1=1
";
$params = [];
$types = '';
if ($search !== '') {
    $sql .= ' AND (p.nama LIKE ? OR l.nama_layanan LIKE ?)';
    $term = '%' . $search . '%';
    $params[] = $term;
    $params[] = $term;
    $types .= 'ss';
}
if ($statusFilter !== '') {
    $sql .= ' AND t.status=?';
    $params[] = $statusFilter;
    $types .= 's';
}
$sql .= ' ORDER BY t.id_transaksi DESC';
$statement = mysqli_prepare($db, $sql);
if (count($params) === 1) {
    mysqli_stmt_bind_param($statement, $types, $params[0]);
} elseif (count($params) === 2) {
    mysqli_stmt_bind_param($statement, $types, $params[0], $params[1]);
} elseif (count($params) === 3) {
    mysqli_stmt_bind_param($statement, $types, $params[0], $params[1], $params[2]);
}
mysqli_stmt_execute($statement);
$result = mysqli_stmt_get_result($statement);

require_once __DIR__ . '/layout.php';
render_header('Transaksi', 'transaksi');
?>
<section class="panel">
    <div class="panel-heading"><div><h2>Tambah Transaksi</h2><p>Total dihitung otomatis dari berat dan tarif layanan.</p></div></div>
    <?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
    <form method="post" class="form-grid two-columns">
        <input type="hidden" name="action" value="tambah">
        <label>Pelanggan
            <select name="id_pelanggan" required>
                <option value="">Pilih pelanggan</option>
                <?php while ($row = mysqli_fetch_assoc($pelangganResult)): ?>
                    <option value="<?= (int) $row['id_pelanggan'] ?>" <?= (int) get_post('id_pelanggan') === (int) $row['id_pelanggan'] ? 'selected' : '' ?>><?= e($row['nama']) ?></option>
                <?php endwhile; ?>
            </select>
        </label>
        <label>Layanan
            <select name="id_layanan" id="serviceSelect" required>
                <option value="">Pilih layanan</option>
                <?php while ($row = mysqli_fetch_assoc($layananResult)): ?>
                    <option value="<?= (int) $row['id_layanan'] ?>" data-price="<?= e((string) $row['harga_per_kg']) ?>" <?= (int) get_post('id_layanan') === (int) $row['id_layanan'] ? 'selected' : '' ?>><?= e($row['nama_layanan']) ?> - <?= format_rupiah($row['harga_per_kg']) ?>/kg</option>
                <?php endwhile; ?>
            </select>
        </label>
        <label>Tanggal Masuk <input type="date" name="tanggal_masuk" value="<?= e(get_post('tanggal_masuk', date('Y-m-d'))) ?>" required></label>
        <label>Tanggal Selesai <input type="date" name="tanggal_selesai" value="<?= e(get_post('tanggal_selesai')) ?>" required></label>
        <label>Berat (kg) <input type="number" min="0.1" step="0.1" name="berat" id="weightInput" value="<?= e(get_post('berat')) ?>" required></label>
        <label>Estimasi Total <input id="totalPreview" value="Rp 0" readonly></label>
        <div class="full form-actions"><button class="btn primary">Simpan Transaksi</button></div>
    </form>
</section>

<section class="panel">
    <div class="panel-heading">
        <div><h2>Daftar Transaksi</h2><p>Cari transaksi dan perbarui status cucian.</p></div>
        <form method="get" class="search-form">
            <input name="q" value="<?= e($search) ?>" placeholder="Cari nama pelanggan...">
            <select name="status">
                <option value="">Semua Status</option>
                <?php foreach (['Proses', 'Selesai', 'Sudah Diambil'] as $option): ?>
                    <option <?= $statusFilter === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn secondary">Cari</button>
        </form>
    </div>
    <div class="table-wrap"><table><thead><tr><th>ID</th><th>Pelanggan</th><th>Layanan</th><th>Berat</th><th>Tanggal</th><th>Total</th><th>Status</th></tr></thead><tbody>
    <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr>
            <td>#<?= (int) $row['id_transaksi'] ?></td><td><?= e($row['pelanggan']) ?></td><td><?= e($row['nama_layanan']) ?></td><td><?= e((string) $row['berat']) ?> kg</td><td><?= format_tanggal($row['tanggal_masuk']) ?><br><small>Selesai <?= format_tanggal($row['tanggal_selesai']) ?></small></td><td><?= format_rupiah($row['total_harga']) ?></td>
            <td>
                <form method="post" class="inline-form">
                    <input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int) $row['id_transaksi'] ?>">
                    <select name="status" onchange="this.form.submit()">
                        <?php foreach (['Proses', 'Selesai', 'Sudah Diambil'] as $option): ?><option <?= $row['status'] === $option ? 'selected' : '' ?>><?= e($option) ?></option><?php endforeach; ?>
                    </select>
                </form>
            </td>
        </tr>
    <?php endwhile; ?>
    </tbody></table></div>
</section>
<?php render_footer(); ?>

