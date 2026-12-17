<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_login();

$edit = null;
$errors = [];
$search = get_query('q');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = get_post('action');
    $id = (int) get_post('id');
    $nama = get_post('nama');
    $alamat = get_post('alamat');
    $noHp = get_post('no_hp');

    $errors = validate_required(['nama' => 'Nama', 'alamat' => 'Alamat', 'no_hp' => 'Nomor HP']);

    if (!$errors) {
        if ($action === 'tambah') {
            $statement = mysqli_prepare($db, 'INSERT INTO pelanggan (nama, alamat, no_hp) VALUES (?, ?, ?)');
            mysqli_stmt_bind_param($statement, 'sss', $nama, $alamat, $noHp);
            mysqli_stmt_execute($statement);
            flash('message', 'Pelanggan berhasil ditambahkan.');
        } elseif ($action === 'ubah' && $id > 0) {
            $statement = mysqli_prepare($db, 'UPDATE pelanggan SET nama=?, alamat=?, no_hp=? WHERE id_pelanggan=?');
            mysqli_stmt_bind_param($statement, 'sssi', $nama, $alamat, $noHp, $id);
            mysqli_stmt_execute($statement);
            flash('message', 'Pelanggan berhasil diperbarui.');
        }
        redirect('pelanggan.php');
    }
}

if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    try {
        $statement = mysqli_prepare($db, 'DELETE FROM pelanggan WHERE id_pelanggan=?');
        mysqli_stmt_bind_param($statement, 'i', $id);
        mysqli_stmt_execute($statement);
        flash('message', 'Pelanggan berhasil dihapus.');
    } catch (mysqli_sql_exception $exception) {
        flash('error', 'Pelanggan tidak dapat dihapus karena masih memiliki transaksi.');
    }
    redirect('pelanggan.php');
}

if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $statement = mysqli_prepare($db, 'SELECT * FROM pelanggan WHERE id_pelanggan=?');
    mysqli_stmt_bind_param($statement, 'i', $id);
    mysqli_stmt_execute($statement);
    $edit = mysqli_fetch_assoc(mysqli_stmt_get_result($statement));
}

$sql = 'SELECT * FROM pelanggan';
$params = [];
$types = '';
if ($search !== '') {
    $sql .= ' WHERE nama LIKE ? OR no_hp LIKE ?';
    $term = '%' . $search . '%';
    $params = [$term, $term];
    $types = 'ss';
}
$sql .= ' ORDER BY id_pelanggan DESC';
$statement = mysqli_prepare($db, $sql);
if ($params) {
    mysqli_stmt_bind_param($statement, $types, $params[0], $params[1]);
}
mysqli_stmt_execute($statement);
$result = mysqli_stmt_get_result($statement);

require_once __DIR__ . '/layout.php';
render_header('Pelanggan', 'pelanggan');
?>
<section class="panel">
    <div class="panel-heading"><div><h2><?= $edit ? 'Ubah Pelanggan' : 'Tambah Pelanggan' ?></h2><p>Kelola data kontak pelanggan.</p></div></div>
    <?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
    <form method="post" class="form-grid two-columns">
        <input type="hidden" name="action" value="<?= $edit ? 'ubah' : 'tambah' ?>">
        <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int) $edit['id_pelanggan'] ?>"><?php endif; ?>
        <label>Nama <input name="nama" value="<?= e($edit['nama'] ?? get_post('nama')) ?>" required></label>
        <label>Nomor HP <input name="no_hp" value="<?= e($edit['no_hp'] ?? get_post('no_hp')) ?>" required></label>
        <label class="full">Alamat <textarea name="alamat" rows="3" required><?= e($edit['alamat'] ?? get_post('alamat')) ?></textarea></label>
        <div class="full form-actions">
            <button class="btn primary" type="submit"><?= $edit ? 'Simpan Perubahan' : 'Tambah Pelanggan' ?></button>
            <?php if ($edit): ?><a class="btn secondary" href="pelanggan.php">Batal</a><?php endif; ?>
        </div>
    </form>
</section>

<section class="panel">
    <div class="panel-heading">
        <div><h2>Daftar Pelanggan</h2><p>Cari berdasarkan nama atau nomor HP.</p></div>
        <form method="get" class="search-form"><input name="q" value="<?= e($search) ?>" placeholder="Cari pelanggan..."><button class="btn secondary">Cari</button></form>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>Nama</th><th>Alamat</th><th>No. HP</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?= (int) $row['id_pelanggan'] ?></td><td><?= e($row['nama']) ?></td><td><?= e($row['alamat']) ?></td><td><?= e($row['no_hp']) ?></td>
                    <td class="actions"><a href="?edit=<?= (int) $row['id_pelanggan'] ?>">Ubah</a><a class="danger" href="?hapus=<?= (int) $row['id_pelanggan'] ?>" onclick="return confirm('Hapus pelanggan ini?')">Hapus</a></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</section>
<?php render_footer(); ?>

