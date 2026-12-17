<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
$id = (int) ($_GET['id'] ?? 0);
$student = fetch_one($conn, 'SELECT * FROM students WHERE student_id=?', [$id], 'i');
$message = flash('success');
?>
<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Pendaftaran Berhasil</title><link rel="stylesheet" href="assets/css/style.css"></head>
<body class="auth-page"><main class="auth-card"><div class="brand-mark">✓</div><h1>Pendaftaran Berhasil</h1><p><?= e($message ?? 'Pendaftaran telah dikirim.') ?></p><?php if($student):?><p>Nama: <strong><?=e($student['name'])?></strong><br>Status: <strong><?=e($student['status'])?></strong></p><?php endif;?><a class="btn primary full" href="index.php">Kembali ke Login</a></main></body>
</html>
