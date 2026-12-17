<?php
declare(strict_types=1);
require_once __DIR__ . '/koneksi.php';

$admin = require_roles(['admin']);
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('error', 'Token keamanan tidak valid.');
        redirect('halaman_admin.php');
    }

    $action = (string)($_POST['action'] ?? '');

    try {
        if ($action === 'create_user') {
            $nama = trim((string)($_POST['nama_lengkap'] ?? ''));
            $email = strtolower(trim((string)($_POST['email'] ?? '')));
            $pass = (string)($_POST['password'] ?? '');
            $role = (string)($_POST['role'] ?? '');

            if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 4 || !in_array($role, ['admin', 'pegawai', 'pengurus'], true)) {
                flash('error', 'Isi data akun dengan benar (password minimal 4 karakter).');
            } else {
                $stmt = $pdo->prepare('INSERT INTO users (nama_lengkap, email, password_hash, role) VALUES (:n, :e, :p, :r)');
                $stmt->execute([
                    'n' => $nama,
                    'e' => $email,
                    'p' => password_hash($pass, PASSWORD_DEFAULT),
                    'r' => $role,
                ]);
                flash('success', 'Akun ' . role_label($role) . ' berhasil ditambahkan.');
            }
        } elseif ($action === 'delete_user') {
            $targetId = (int)($_POST['user_id'] ?? 0);
            if ($targetId === $admin['id']) {
                flash('error', 'Akun yang sedang aktif tidak dapat dihapus.');
            } else {
                $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id AND role IN ("admin","pegawai","pengurus")');
                $stmt->execute(['id' => $targetId]);
                flash('success', 'Akun staf berhasil dihapus.');
            }
        } elseif ($action === 'update_jurusan') {
            $jid = (int)($_POST['jurusan_id'] ?? 0);
            $kuota = max(0, (int)($_POST['kuota'] ?? 0));
            $active = isset($_POST['is_active']) ? 1 : 0;
            $stmt = $pdo->prepare('UPDATE jurusan SET kuota = :k, is_active = :a WHERE id = :id');
            $stmt->execute(['k' => $kuota, 'a' => $active, 'id' => $jid]);
            flash('success', 'Pengaturan kuota jurusan diperbarui.');
        } elseif ($action === 'update_status') {
            $pid = (int)($_POST['pendaftaran_id'] ?? 0);
            $newStatus = (string)($_POST['status'] ?? '');
            $note = trim((string)($_POST['catatan_admin'] ?? ''));

            if (in_array($newStatus, ['draft', 'submitted', 'verified', 'accepted', 'rejected'], true)) {
                $pdo->beginTransaction();
                $cur = $pdo->prepare('SELECT status FROM pendaftaran WHERE id = :id FOR UPDATE');
                $cur->execute(['id' => $pid]);
                $oldStatus = $cur->fetchColumn();

                if ($oldStatus !== false) {
                    $up = $pdo->prepare('UPDATE pendaftaran SET status = :s, catatan_admin = :c WHERE id = :id');
                    $up->execute(['s' => $newStatus, 'c' => $note !== '' ? $note : null, 'id' => $pid]);

                    $log = $pdo->prepare('INSERT INTO riwayat_status (pendaftaran_id, status_lama, status_baru, keterangan, diubah_oleh) VALUES (:pid, :old, :new, :ket, :uid)');
                    $log->execute([
                        'pid' => $pid,
                        'old' => (string)$oldStatus,
                        'new' => $newStatus,
                        'ket' => $note !== '' ? $note : 'Diperbarui oleh Admin',
                        'uid' => $admin['id'],
                    ]);
                }
                $pdo->commit();
                flash('success', 'Status pendaftaran berhasil diperbarui.');
            }
        }
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', $ex->getCode() === '23000' ? 'Email sudah terdaftar di sistem.' : 'Terjadi kesalahan operasi database.');
    }

    redirect('halaman_admin.php');
}

$staffUsers = $pdo->query('SELECT id, nama_lengkap, email, role, created_at FROM users WHERE role IN ("admin","pegawai","pengurus") ORDER BY FIELD(role,"admin","pengurus","pegawai"), id DESC')->fetchAll();
$majors = $pdo->query('SELECT id, kode_jurusan, nama_jurusan, kuota, is_active FROM jurusan ORDER BY kode_jurusan')->fetchAll();
$registrations = $pdo->query(
    'SELECT p.id, p.nomor_pendaftaran, p.status, p.catatan_admin, s.nisn, s.nama_lengkap, j.kode_jurusan
     FROM pendaftaran p
     INNER JOIN siswa s ON s.user_id = p.user_id
     INNER JOIN jurusan j ON j.id = p.jurusan_id
     ORDER BY p.updated_at DESC
     LIMIT 30'
)->fetchAll();
$logs = $pdo->query(
    'SELECT r.created_at, r.status_lama, r.status_baru, r.keterangan,
            p.nomor_pendaftaran, s.nama_lengkap AS nama_siswa, u.nama_lengkap AS aktor, u.role AS aktor_role
     FROM riwayat_status r
     INNER JOIN pendaftaran p ON p.id = r.pendaftaran_id
     INNER JOIN siswa s ON s.user_id = p.user_id
     LEFT JOIN users u ON u.id = r.diubah_oleh
     ORDER BY r.id DESC
     LIMIT 25'
)->fetchAll();

$ok = flash('success');
$err = flash('error');

staff_header('Pengguna, Log & Jurusan', 'admin', $admin);
?>
<div class="page-head">
  <div>
    <h1>Manajemen Pengguna, Log Aktivitas & Jurusan</h1>
    <p>Halaman khusus Administrator untuk pengelolaan akun staf, kuota jurusan, penetapan seleksi, dan audit aktivitas.</p>
  </div>
</div>

<?php if ($ok): ?><div class="alert alert-ok"><?= e($ok) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-err"><?= e($err) ?></div><?php endif; ?>

<div class="grid-2">
  <section class="panel">
    <div class="panel-head"><h2>Tambah Akun Staf</h2></div>
    <form method="post" action="halaman_admin.php">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="create_user">
      <div class="form-row">
        <div class="field">
          <label>Nama Lengkap</label>
          <input name="nama_lengkap" type="text" required placeholder="Nama lengkap petugas">
        </div>
        <div class="field">
          <label>Level Akses</label>
          <select name="role" required>
            <option value="pegawai">Verifikator</option>
            <option value="pengurus">Panitia</option>
            <option value="admin">Admin</option>
          </select>
        </div>
        <div class="field">
          <label>Email</label>
          <input name="email" type="email" required placeholder="petugas@smknusantara.sch.id">
        </div>
        <div class="field">
          <label>Password Awal</label>
          <input name="password" type="password" minlength="4" required placeholder="Minimal 4 karakter">
        </div>
      </div>
      <button class="btn btn-sm" type="submit">Simpan Akun Baru</button>
    </form>
  </section>

  <section class="panel">
    <div class="panel-head"><h2>Kuota Program Keahlian</h2></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Kode</th><th>Jurusan</th><th>Kuota</th><th>Aktif</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php foreach ($majors as $m): ?>
          <tr>
            <td><b><?= e($m['kode_jurusan']) ?></b></td>
            <td><?= e($m['nama_jurusan']) ?></td>
            <td colspan="3">
              <form class="inline-form" method="post" action="halaman_admin.php">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="update_jurusan">
                <input type="hidden" name="jurusan_id" value="<?= (int)$m['id'] ?>">
                <input type="number" name="kuota" min="0" max="500" value="<?= (int)$m['kuota'] ?>" style="width:74px">
                <label style="font-size:11px;display:flex;align-items:center;gap:4px">
                  <input type="checkbox" name="is_active" style="width:auto;min-height:auto" <?= (int)$m['is_active'] === 1 ? 'checked' : '' ?>> Buka
                </label>
                <button class="btn btn-sm btn-soft" type="submit">Simpan</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

<section class="panel">
  <div class="panel-head"><h2>Daftar Akun Staf</h2></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Dibuat</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($staffUsers as $u): ?>
        <tr>
          <td><b><?= e($u['nama_lengkap']) ?></b></td>
          <td><?= e($u['email']) ?></td>
          <td><span class="badge b-<?= e($u['role']) ?>"><?= e(role_label((string)$u['role'])) ?></span></td>
          <td><?= e(date('d M Y', strtotime((string)$u['created_at']))) ?></td>
          <td>
            <?php if ((int)$u['id'] !== $admin['id']): ?>
            <form method="post" action="halaman_admin.php" onsubmit="return confirm('Hapus akun ini?')">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="delete_user">
              <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
              <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
            </form>
            <?php else: ?>
            <small style="color:var(--muted)">Akun Aktif</small>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="panel">
  <div class="panel-head"><h2>Penetapan Hasil & Koreksi Pendaftar</h2></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>No. Daftar</th><th>Calon Siswa</th><th>Jurusan</th><th>Status</th><th>Keputusan Admin</th></tr></thead>
      <tbody>
        <?php if (!$registrations): ?>
          <tr><td colspan="5" style="text-align:center;color:var(--muted)">Belum ada data pendaftaran siswa.</td></tr>
        <?php endif; ?>
        <?php foreach ($registrations as $r): ?>
        <tr>
          <td><b><?= e($r['nomor_pendaftaran']) ?></b><br><small style="color:var(--muted)">NISN: <?= e($r['nisn']) ?></small></td>
          <td><?= e($r['nama_lengkap']) ?></td>
          <td><?= e($r['kode_jurusan']) ?></td>
          <td><span class="badge b-<?= e($r['status']) ?>"><?= e($r['status']) ?></span></td>
          <td>
            <form class="inline-form" method="post" action="halaman_admin.php">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="update_status">
              <input type="hidden" name="pendaftaran_id" value="<?= (int)$r['id'] ?>">
              <select name="status">
                <?php foreach (['draft','submitted','verified','accepted','rejected'] as $st): ?>
                  <option value="<?= $st ?>" <?= $r['status'] === $st ? 'selected' : '' ?>><?= strtoupper($st) ?></option>
                <?php endforeach; ?>
              </select>
              <input type="text" name="catatan_admin" placeholder="Catatan..." value="<?= e((string)$r['catatan_admin']) ?>">
              <button class="btn btn-sm" type="submit">Terapkan</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="panel">
  <div class="panel-head"><h2>Log Aktivitas Perubahan Status</h2></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Waktu</th><th>No. Pendaftaran</th><th>Calon Siswa</th><th>Perubahan Status</th><th>Keterangan</th><th>Oleh</th></tr></thead>
      <tbody>
        <?php if (!$logs): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--muted)">Belum ada riwayat aktivitas.</td></tr>
        <?php endif; ?>
        <?php foreach ($logs as $l): ?>
        <tr>
          <td style="white-space:nowrap"><?= e(date('d-m-Y H:i', strtotime((string)$l['created_at']))) ?></td>
          <td><b><?= e($l['nomor_pendaftaran']) ?></b></td>
          <td><?= e($l['nama_siswa']) ?></td>
          <td>
            <span class="badge"><?= e((string)($l['status_lama'] ?? 'baru')) ?></span>
            &rarr;
            <span class="badge b-<?= e($l['status_baru']) ?>"><?= e($l['status_baru']) ?></span>
          </td>
          <td><?= e((string)($l['keterangan'] ?? '-')) ?></td>
          <td><?= e((string)($l['aktor'] ?? 'Sistem')) ?> <?= !empty($l['aktor_role']) ? '(' . e(role_label((string)$l['aktor_role'])) . ')' : '' ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php staff_footer(); ?>