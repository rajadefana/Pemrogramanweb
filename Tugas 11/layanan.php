<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_role(['admin']);

$edit = null;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = get_post('action');
    $id = (int) get_post('id');
    $nama = get_post('nama_layanan');
    $harga = (float) get_post('harga_per_kg');
    $errors = validate_required(['nama_layanan' => 'Nama layanan', 'harga_per_kg' => 'Harga']);

    if ($harga <= 0) {
        $errors[] = 'Harga per kg harus lebih dari nol.';
    }

    if (!$errors) {
        if ($action === 'tambah') {
            $statement = mysqli_prepare($db, 'INSERT INTO layanan (nama_layanan, harga_per_kg) VALUES (?, ?)');
            mysqli_stmt_bind_param($statement, 'sd', $nama, $harga);
            mysqli_stmt_execute($statement);
            flash('message', 'Layanan berhasil ditambahkan.');
        } elseif ($action === 'ubah' && $id > 0) {
            $statement = mysqli_prepare($db, 'UPDATE layanan SET nama_layanan=?, harga_per_kg=? WHERE id_layanan=?');
            mysqli_stmt_bind_param($statement, 'sdi', $nama, $harga, $id);
            mysqli_stmt_execute($statement);
            flash('message', 'Layanan berhasil diperbarui.');
        }
        redirect('layanan.php');
    }
}

if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    try {
        $statement = mysqli_prepare($db, 'DELETE FROM layanan WHERE id_layanan=?');
        mysqli_stmt_bind_param($statement, 'i', $id);
        mysqli_stmt_execute($statement);
        flash('message', 'Layanan berhasil dihapus.');
    } catch (mysqli_sql_exception $exception) {
        flash('error', 'Layanan tidak dapat dihapus karena masih digunakan transaksi.');
    }
    redirect('layanan.php');
}

if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $statement = mysqli_prepare($db, 'SELECT * FROM layanan WHERE id_layanan=?');
    mysqli_stmt_bind_param($statement, 'i', $id);
    mysqli_stmt_execute($statement);
    $edit = mysqli_fetch_assoc(mysqli_stmt_get_result($statement));
}

$result = mysqli_query($db, 'SELECT * FROM layanan ORDER BY id_layanan DESC');
require_once __DIR__ . '/layout.php';
render_header('Layanan', 'layanan');
?>
<section class="panel">
    <div class="panel-heading"><div><h2><?= $edit ? 'Ubah Layanan' : 'Tambah Layanan' ?></h2><p>Atur nama dan tarif per kilogram.</p></div></div>
    <?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
    <form method="post" class="form-grid two-columns">
        <input type="hidden" name="action" value="<?= $edit ? 'ubah' : 'tambah' ?>">
        <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int) $edit['id_layanan'] ?>"><?php endif; ?>
        <label>Nama Layanan <input name="nama_layanan" value="<?= e($edit['nama_layanan'] ?? get_post('nama_layanan')) ?>" required></label>
        <label>Harga per Kg <input type="number" min="1" step="100" name="harga_per_kg" value="<?= e($edit['harga_per_kg'] ?? get_post('harga_per_kg')) ?>" required></label>
        <div class="full form-actions"><button class="btn primary"><?= $edit ? 'Simpan Perubahan' : 'Tambah Layanan' ?></button><?php if ($edit): ?><a class="btn secondary" href="layanan.php">Batal</a><?php endif; ?></div>
    </form>
</section>
<section class="panel">
    <div class="panel-heading"><div><h2>Daftar Layanan</h2><p>Tarif yang digunakan untuk menghitung transaksi.</p></div></div>
    <div class="table-wrap"><table><thead><tr><th>ID</th><th>Nama Layanan</th><th>Harga/kg</th><th>Aksi</th></tr></thead><tbody>
    <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr><td><?= (int) $row['id_layanan'] ?></td><td><?= e($row['nama_layanan']) ?></td><td><?= format_rupiah($row['harga_per_kg']) ?></td><td class="actions"><a href="?edit=<?= (int) $row['id_layanan'] ?>">Ubah</a><a class="danger" href="?hapus=<?= (int) $row['id_layanan'] ?>" onclick="return confirm('Hapus layanan ini?')">Hapus</a></td></tr>
    <?php endwhile; ?>
    </tbody></table></div>
</section>
<?php render_footer(); ?>

