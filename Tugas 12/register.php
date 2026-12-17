<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
$branches = fetch_all($conn, 'SELECT * FROM branches ORDER BY branch_name');
$classes = fetch_all($conn, 'SELECT class_id,class_name FROM classes WHERE status=\'aktif\' ORDER BY class_name');
$error = flash('error');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pendaftaran Siswa - BIMBINGKU</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="registration-page">
<main class="registration-layout">
    <section class="registration-intro">
        <a class="brand" href="index.php"><span>B</span> BIMBINGKU</a>
        <h1>Daftar Kursus Sekarang</h1>
        <p>Isi data diri, pilih cabang dan kelas, lalu unggah foto terbaru. Tim kami akan memverifikasi pendaftaran.</p>
        <ul><li>Foto JPG/PNG maksimal 2 MB</li><li>Semua bidang wajib diisi</li><li>Status dapat dipantau setelah diterima</li></ul>
    </section>
    <section class="card registration-form">
        <h2>Pendaftaran Siswa Baru</h2>
        <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
        <form method="post" action="register_process.php" enctype="multipart/form-data" id="registerForm">
            <?= csrf_field() ?>
            <div class="form-grid">
                <label>Nama Lengkap<input name="full_name" required></label>
                <label>Tanggal Lahir<input type="date" name="birth_date" required></label>
                <label>Email<input type="email" name="email" required></label>
                <label>Nomor HP<input type="tel" name="phone" required></label>
                <label>Cabang<select name="branch_id" required><option value="">Pilih cabang</option><?php foreach ($branches as $branch): ?><option value="<?= e($branch['branch_id']) ?>"><?= e($branch['branch_name']) ?></option><?php endforeach; ?></select></label>
                <label>Kelas<select name="class_id" required><option value="">Pilih kelas</option><?php foreach ($classes as $class): ?><option value="<?= e($class['class_id']) ?>"><?= e($class['class_name']) ?></option><?php endforeach; ?></select></label>
                <label class="full">Alamat<textarea name="address" required></textarea></label>
                <label>Foto Siswa<input type="file" name="photo" accept="image/jpeg,image/png" required></label>
                <label>Catatan<textarea name="notes"></textarea></label>
            </div>
            <button class="btn primary" type="submit">Kirim Pendaftaran</button>
        </form>
    </section>
</main>
<script src="assets/js/app.js"></script>
</body>
</html>
