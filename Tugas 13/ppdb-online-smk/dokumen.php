<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/student_layout.php';
require_student();

$pdo = db();
$userId = (int) $_SESSION['user']['id'];
$registration = current_registration($pdo, $userId);
$errors = [];
$types = [
    'kk'     => 'Kartu Keluarga',
    'akta'   => 'Akta Kelahiran',
    'ijazah' => 'Ijazah / SKL',
];
$maxBytes = 2 * 1024 * 1024;
$uploadDir = __DIR__ . '/storage/dokumen';

if (!$registration) {
    flash('error', 'Buat draft pendaftaran dan pilih jurusan terlebih dahulu.');
    redirect('pendaftaran.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Token keamanan tidak valid. Muat ulang halaman.';
    } elseif ($registration['status'] !== 'draft') {
        $errors[] = 'Dokumen tidak dapat diubah setelah pendaftaran dikirim.';
    } else {
        $kind = (string) ($_POST['jenis_dokumen'] ?? '');
        if (!isset($types[$kind])) {
            $errors[] = 'Jenis dokumen tidak valid.';
        } elseif (!isset($_FILES['file_dokumen']) || !is_array($_FILES['file_dokumen'])) {
            $errors[] = 'Pilih file yang akan diunggah.';
        } else {
            $file = $_FILES['file_dokumen'];
            if ((int)$file['error'] !== UPLOAD_ERR_OK) {
                $uploadErrors = [
                    UPLOAD_ERR_INI_SIZE => 'Ukuran file melebihi batas konfigurasi PHP.',
                    UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas formulir.',
                    UPLOAD_ERR_PARTIAL => 'File hanya terunggah sebagian. Coba kembali.',
                    UPLOAD_ERR_NO_FILE => 'Pilih file terlebih dahulu.',
                    UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara PHP tidak tersedia.',
                    UPLOAD_ERR_CANT_WRITE => 'Server gagal menulis file.',
                    UPLOAD_ERR_EXTENSION => 'Upload dihentikan oleh ekstensi PHP.',
                ];
                $errors[] = $uploadErrors[(int)$file['error']] ?? 'Upload file gagal.';
            } elseif (!is_uploaded_file($file['tmp_name'])) {
                $errors[] = 'Sumber file upload tidak valid.';
            } elseif ((int)$file['size'] <= 0 || (int)$file['size'] > $maxBytes) {
                $errors[] = 'Ukuran file harus lebih dari 0 dan maksimal 2 MB.';
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']);
                $allowed = [
                    'application/pdf' => 'pdf',
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                ];

                if (!is_string($mime) || !isset($allowed[$mime])) {
                    $errors[] = 'Dokumen harus berformat PDF, JPG, atau PNG.';
                }

                if (!$errors) {
                    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0750, true) && !is_dir($uploadDir)) {
                        $errors[] = 'Folder penyimpanan tidak dapat dibuat.';
                    } elseif (!is_writable($uploadDir)) {
                        $errors[] = 'Folder storage/dokumen tidak memiliki izin tulis.';
                    } else {
                        $storedName = bin2hex(random_bytes(20)) . '.' . $allowed[$mime];
                        $destination = $uploadDir . DIRECTORY_SEPARATOR . $storedName;
                        $oldName = null;
                        $moved = false;
                        try {
                            if (!move_uploaded_file($file['tmp_name'], $destination)) {
                                throw new RuntimeException('File gagal dipindahkan ke folder penyimpanan.');
                            }
                            $moved = true;

                            $oldStmt = $pdo->prepare(
                                'SELECT nama_file_simpan FROM dokumen_pendaftaran
                                 WHERE pendaftaran_id = :pid AND jenis_dokumen = :jenis LIMIT 1'
                            );
                            $oldStmt->execute(['pid' => $registration['id'], 'jenis' => $kind]);
                            $oldName = $oldStmt->fetchColumn() ?: null;

                            $pdo->beginTransaction();
                            $save = $pdo->prepare(
                                'INSERT INTO dokumen_pendaftaran
                                    (pendaftaran_id, jenis_dokumen, nama_file_asli, nama_file_simpan,
                                     mime_type, ukuran_file, status_verifikasi)
                                 VALUES
                                    (:pid, :jenis, :original, :stored, :mime, :size, "pending")
                                 ON DUPLICATE KEY UPDATE
                                    nama_file_asli = VALUES(nama_file_asli),
                                    nama_file_simpan = VALUES(nama_file_simpan),
                                    mime_type = VALUES(mime_type),
                                    ukuran_file = VALUES(ukuran_file),
                                    status_verifikasi = "pending",
                                    updated_at = CURRENT_TIMESTAMP'
                            );
                            $save->execute([
                                'pid' => $registration['id'],
                                'jenis' => $kind,
                                'original' => basename((string)$file['name']),
                                'stored' => $storedName,
                                'mime' => $mime,
                                'size' => (int)$file['size'],
                            ]);
                            $pdo->commit();

                            // Hapus file lama hanya setelah metadata baru berhasil tersimpan.
                            if ($oldName && $oldName !== $storedName) {
                                $oldPath = $uploadDir . DIRECTORY_SEPARATOR . basename((string)$oldName);
                                if (is_file($oldPath)) {
                                    @unlink($oldPath);
                                }
                            }
                            flash('success', $types[$kind] . ' berhasil diunggah.');
                            redirect('dokumen.php');
                        } catch (Throwable $exception) {
                            if ($pdo->inTransaction()) {
                                $pdo->rollBack();
                            }
                            if ($moved && is_file($destination)) {
                                @unlink($destination);
                            }
                            error_log('PPDB upload error: ' . $exception->getMessage());
                            $errors[] = 'File gagal disimpan. Periksa konfigurasi database dan izin folder storage.';
                        }
                    }
                }
            }
        }
    }
}

$list = $pdo->prepare('SELECT * FROM dokumen_pendaftaran WHERE pendaftaran_id = :pid');
$list->execute(['pid' => $registration['id']]);
$documents = [];
foreach ($list->fetchAll() as $row) {
    $documents[$row['jenis_dokumen']] = $row;
}

student_header('Upload Dokumen', 'dokumen');
if ($message = flash('success')) {
    echo '<div class="alert alert-success">' . e($message) . '</div>';
}
if ($errors) {
    echo '<div class="alert alert-error">';
    foreach ($errors as $error) echo '<p>' . e($error) . '</p>';
    echo '</div>';
}
?>
<style>
.upload-card{border:1px solid #dce7f5;border-radius:14px;padding:18px;margin:16px 0;background:#fff}
.upload-help{font-size:13px;color:#64748b;line-height:1.6}
.upload-form{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:12px}
.upload-form input[type=file]{max-width:100%}
</style>
<h2>Dokumen Persyaratan</h2>
<p class="muted">Unggah dokumen persyaratan dalam format PDF, JPG, atau PNG. Maksimal 2 MB per file.</p>
<?php if ($registration['status'] !== 'draft'): ?>
    <div class="alert alert-info">Pendaftaran telah dikirim. Penggantian dokumen dinonaktifkan sampai admin membuka proses koreksi.</div>
<?php endif; ?>

<?php foreach ($types as $key => $label): $doc = $documents[$key] ?? null; ?>
<div class="upload-card">
    <h3 style="margin:0 0 12px;font-size:17px;color:#173b70"><?= e($label) ?></h3>
    <p class="upload-help"><?= $doc ? 'File: ' . e($doc['nama_file_asli']) : 'Belum diunggah.' ?></p>
    <?php if ($registration['status'] === 'draft'): ?>
    <form class="upload-form" method="post" enctype="multipart/form-data" action="dokumen.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="jenis_dokumen" value="<?= e($key) ?>">
        <input type="file" name="file_dokumen" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
        <button class="btn-secondary" type="submit"><?= $doc ? 'Ganti Dokumen' : 'Upload Dokumen' ?></button>
    </form>
    <?php endif; ?>
    <p class="upload-help">Status verifikasi: <b><?= e($doc['status_verifikasi'] ?? 'belum diunggah') ?></b></p>
</div>
<?php endforeach; ?>
<?php student_footer(); ?>
