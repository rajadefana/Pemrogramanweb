<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_role(['student']);
require_once __DIR__ . '/includes/header.php';

$student = fetch_one($conn, 'SELECT student_id FROM students WHERE user_id=?', [$_SESSION['user_id']], 'i');
$studentId = (int) ($student['student_id'] ?? 0);
$classes = fetch_all($conn, 'SELECT c.* FROM classes c JOIN enrollments e ON e.class_id=c.class_id WHERE e.student_id=? AND e.status=\'aktif\'', [$studentId], 'i');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $classId = (int) ($_POST['class_id'] ?? 0);
    $amount = (float) ($_POST['amount'] ?? 0);
    if (!$classId || $amount <= 0 || empty($_FILES['proof']['name'])) {
        flash('error', 'Kelas, jumlah, dan bukti wajib diisi.');
        redirect('payment_upload.php');
    }
    $mime = mime_content_type($_FILES['proof']['tmp_name']);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'application/pdf'], true) || $_FILES['proof']['size'] > 3 * 1024 * 1024) {
        flash('error', 'Bukti harus JPG/PNG/PDF maksimal 3MB.');
        redirect('payment_upload.php');
    }
    $directory = __DIR__ . '/uploads/payments';
    if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
        flash('error', 'Folder upload tidak dapat dibuat.');
        redirect('payment_upload.php');
    }
    $extension = pathinfo($_FILES['proof']['name'], PATHINFO_EXTENSION);
    $fileName = time() . '_' . bin2hex(random_bytes(6)) . '.' . strtolower($extension);
    if (!move_uploaded_file($_FILES['proof']['tmp_name'], $directory . '/' . $fileName)) {
        flash('error', 'Bukti gagal disimpan.');
        redirect('payment_upload.php');
    }
    $statement = $conn->prepare('INSERT INTO payments (student_id,class_id,amount,payment_date,proof_file,status) VALUES (?,?,?,NOW(),?,\'Pending\')');
    $statement->bind_param('iids', $studentId, $classId, $amount, $fileName);
    $statement->execute();
    flash('success', 'Bukti pembayaran berhasil dikirim.');
    redirect('modules.php?module=payments');
}
?>
<div class="page-heading"><div><p class="eyebrow">Pembayaran</p><h1>Unggah Bukti</h1></div></div>
<section class="card"><form method="post" enctype="multipart/form-data" class="form-grid"><?= csrf_field() ?><label>Kelas<select name="class_id" required><option value="">Pilih kelas</option><?php foreach($classes as$c):?><option value="<?=e($c['class_id'])?>"><?=e($c['class_name'])?></option><?php endforeach;?></select></label><label>Jumlah (Rp)<input type="number" min="1" name="amount" required></label><label>Bukti<input type="file" name="proof" accept="image/jpeg,image/png,application/pdf" required></label><button class="btn primary">Kirim Bukti</button></form></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
