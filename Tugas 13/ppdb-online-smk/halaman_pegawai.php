<?php
declare(strict_types=1);
require_once __DIR__ . '/koneksi.php';

$actor = require_roles(['admin', 'pegawai']);
$pdo = db();

if (isset($_GET['doc_id'])) {
    $docId = filter_input(INPUT_GET, 'doc_id', FILTER_VALIDATE_INT);
    if ($docId && $docId > 0) {
        $stmt = $pdo->prepare('SELECT nama_file_simpan, mime_type, nama_file_asli FROM dokumen_pendaftaran WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $docId]);
        $doc = $stmt->fetch();
        if ($doc) {
            $path = __DIR__ . '/storage/dokumen/' . basename((string)$doc['nama_file_simpan']);
            if (is_file($path)) {
                header('Content-Type: ' . $doc['mime_type']);
                header('Content-Length: ' . (string)filesize($path));
                header('X-Content-Type-Options: nosniff');
                header('Content-Disposition: inline; filename="' . basename((string)$doc['nama_file_asli']) . '"');
                readfile($path);
                exit;
            }
        }
    }
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('error', 'Token keamanan tidak valid.');
        redirect('halaman_pegawai.php');
    }

    $action = (string)($_POST['action'] ?? '');

    try {
        if ($action === 'verify_doc') {
            $docId = (int)($_POST['doc_id'] ?? 0);
            $val = (string)($_POST['status_verifikasi'] ?? '');
            if (in_array($val, ['pending', 'valid', 'invalid'], true)) {
                $stmt = $pdo->prepare('UPDATE dokumen_pendaftaran SET status_verifikasi = :v WHERE id = :id');
                $stmt->execute(['v' => $val, 'id' => $docId]);
                flash('success', 'Status dokumen diperbarui menjadi ' . strtoupper($val) . '.');
            }
        } elseif ($action === 'verify_reg') {
            $pid = (int)($_POST['pendaftaran_id'] ?? 0);
            $status = (string)($_POST['status'] ?? '');
            $catatan = trim((string)($_POST['catatan_admin'] ?? ''));

            if (in_array($status, ['verified', 'rejected', 'draft'], true)) {
                $pdo->beginTransaction();
                $cur = $pdo->prepare('SELECT status FROM pendaftaran WHERE id = :id FOR UPDATE');
                $cur->execute(['id' => $pid]);
                $old = $cur->fetchColumn();

                if ($old !== false) {
                    $up = $pdo->prepare('UPDATE pendaftaran SET status = :s, catatan_admin = :c WHERE id = :id');
                    $up->execute(['s' => $status, 'c' => $catatan !== '' ? $catatan : null, 'id' => $pid]);

                    $log = $pdo->prepare('INSERT INTO riwayat_status (pendaftaran_id, status_lama, status_baru, keterangan, diubah_oleh) VALUES (:pid, :old, :new, :ket, :uid)');
                    $log->execute([
                        'pid' => $pid,
                        'old' => (string)$old,
                        'new' => $status,
                        'ket' => $catatan !== '' ? $catatan : 'Verifikasi berkas oleh ' . role_label((string)$actor['role']),
                        'uid' => $actor['id'],
                    ]);
                }
                $pdo->commit();
                flash('success', 'Hasil verifikasi pendaftaran disimpan.');
            }
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log($ex->getMessage());
        flash('error', 'Gagal memproses verifikasi.');
    }

    redirect('halaman_pegawai.php');
}

$filterStatus = (string)($_GET['status'] ?? 'all');
$keyword = trim((string)($_GET['q'] ?? ''));

$where = [];
$params = [];
if (in_array($filterStatus, ['draft', 'submitted', 'verified', 'accepted', 'rejected'], true)) {
    $where[] = 'p.status = :status';
    $params['status'] = $filterStatus;
}
if ($keyword !== '') {
    $where[] = '(s.nama_lengkap LIKE :kw OR s.nisn LIKE :kw OR p.nomor_pendaftaran LIKE :kw)';
    $params['kw'] = '%' . $keyword . '%';
}

$sql = 'SELECT p.id, p.nomor_pendaftaran, p.status, p.catatan_admin, p.tanggal_kirim,
               s.nisn, s.nama_lengkap, s.asal_sekolah, s.no_hp, j.kode_jurusan,
               GROUP_CONCAT(CONCAT(d.id, ":", d.jenis_dokumen, ":", d.status_verifikasi) ORDER BY d.id SEPARATOR "|") AS docs_raw
        FROM pendaftaran p
        INNER JOIN siswa s ON s.user_id = p.user_id
        INNER JOIN jurusan j ON j.id = p.jurusan_id
        LEFT JOIN dokumen_pendaftaran d ON d.pendaftaran_id = p.id'
      . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
      . ' GROUP BY p.id ORDER BY FIELD(p.status,"submitted","draft","verified","accepted","rejected"), p.updated_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$counts = $pdo->query(
    'SELECT
        SUM(status = "submitted") AS antrean,
        SUM(status = "verified") AS terverifikasi,
        SUM(status = "rejected") AS ditolak,
        (SELECT COUNT(*) FROM dokumen_pendaftaran WHERE status_verifikasi = "pending") AS doc_pending
     FROM pendaftaran'
)->fetch() ?: ['antrean' => 0, 'terverifikasi' => 0, 'ditolak' => 0, 'doc_pending' => 0];

$ok = flash('success');
$err = flash('error');

staff_header('Verifikasi & Berkas', 'verifikasi', $actor);
?>
<div class="page-head">
  <div>
    <h1>Verifikasi Data & Lihat Berkas Pendaftar</h1>
    <p>Halaman khusus Admin dan Verifikator untuk memeriksa keabsahan dokumen persyaratan calon siswa.</p>
  </div>
</div>

<?php if ($ok): ?><div class="alert alert-ok"><?= e($ok) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-err"><?= e($err) ?></div><?php endif; ?>

<section class="kpi-grid">
  <div class="kpi"><small>Menunggu Verifikasi</small><strong><?= (int)$counts['antrean'] ?></strong><span>Status submitted</span></div>
  <div class="kpi"><small>Dokumen Pending</small><strong><?= (int)$counts['doc_pending'] ?></strong><span>Berkas belum dinilai</span></div>
  <div class="kpi"><small>Sudah Terverifikasi</small><strong><?= (int)$counts['terverifikasi'] ?></strong><span>Berkas dinyatakan lengkap</span></div>
  <div class="kpi"><small>Ditolak / Bermasalah</small><strong><?= (int)$counts['ditolak'] ?></strong><span>Tidak memenuhi syarat</span></div>
</section>

<section class="panel">
  <form class="filter-bar" method="get" action="halaman_pegawai.php">
    <input type="text" name="q" placeholder="Cari nama, NISN, nomor daftar..." value="<?= e($keyword) ?>">
    <select name="status">
      <option value="all">Semua Status</option>
      <?php foreach (['submitted','draft','verified','accepted','rejected'] as $st): ?>
        <option value="<?= $st ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= strtoupper($st) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-sm" type="submit">Filter</button>
    <a class="btn btn-sm btn-soft" href="halaman_pegawai.php">Reset</a>
  </form>

  <div class="table-wrap">
    <table>
      <thead><tr><th>Calon Siswa</th><th>Jurusan</th><th>Dokumen Persyaratan</th><th>Status</th><th>Keputusan Verifikasi</th></tr></thead>
      <tbody>
        <?php if (!$rows): ?>
          <tr><td colspan="5" style="text-align:center;color:var(--muted)">Tidak ada data pendaftar sesuai filter.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td>
            <b><?= e($r['nama_lengkap']) ?></b><br>
            <small style="color:var(--muted)"><?= e($r['nomor_pendaftaran']) ?> · NISN <?= e($r['nisn']) ?></small><br>
            <small style="color:var(--muted)"><?= e((string)($r['asal_sekolah'] ?? '-')) ?> · <?= e($r['no_hp']) ?></small>
          </td>
          <td><b><?= e($r['kode_jurusan']) ?></b></td>
          <td>
            <?php if (!$r['docs_raw']): ?>
              <small style="color:var(--muted)">Belum unggah dokumen</small>
            <?php else: ?>
              <div class="doc-links">
                <?php foreach (explode('|', (string)$r['docs_raw']) as $item):
                  [$did, $dtype, $dstat] = explode(':', $item); ?>
                  <div style="display:flex;align-items:center;gap:4px">
                    <a class="doc-pill" href="halaman_pegawai.php?doc_id=<?= (int)$did ?>" target="_blank"><?= e(strtoupper($dtype)) ?></a>
                    <form method="post" action="halaman_pegawai.php" style="display:inline">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="verify_doc">
                      <input type="hidden" name="doc_id" value="<?= (int)$did ?>">
                      <select name="status_verifikasi" onchange="this.form.submit()" class="badge b-<?= e($dstat) ?>" style="min-height:24px;padding:2px 6px;border:0;cursor:pointer">
                        <option value="pending" <?= $dstat === 'pending' ? 'selected' : '' ?>>PENDING</option>
                        <option value="valid" <?= $dstat === 'valid' ? 'selected' : '' ?>>VALID</option>
                        <option value="invalid" <?= $dstat === 'invalid' ? 'selected' : '' ?>>INVALID</option>
                      </select>
                    </form>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </td>
          <td><span class="badge b-<?= e($r['status']) ?>"><?= e($r['status']) ?></span></td>
          <td>
            <form class="inline-form" method="post" action="halaman_pegawai.php">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="verify_reg">
              <input type="hidden" name="pendaftaran_id" value="<?= (int)$r['id'] ?>">
              <select name="status">
                <option value="verified" <?= $r['status'] === 'verified' ? 'selected' : '' ?>>VERIFIED</option>
                <option value="draft" <?= $r['status'] === 'draft' ? 'selected' : '' ?>>KEMBALIKAN DRAFT</option>
                <option value="rejected" <?= $r['status'] === 'rejected' ? 'selected' : '' ?>>REJECTED</option>
              </select>
              <input type="text" name="catatan_admin" placeholder="Catatan verifikasi" value="<?= e((string)$r['catatan_admin']) ?>">
              <button class="btn btn-sm" type="submit">Simpan</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php staff_footer(); ?>