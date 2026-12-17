<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
if (!empty($_SESSION['user_id'])) {
    redirect('dashboard.php');
}
$error = flash('error');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - BIMBINGKU</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
<main class="auth-card">
    <div class="brand-mark">B</div>
    <h1>BIMBINGKU</h1>
    <p class="muted">Sistem Manajemen Kursus &amp; Bimbingan Belajar</p>
    <?php if ($error): ?>
        <div class="alert error"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" action="login_process.php">
        <?= csrf_field() ?>
        <label>Email</label>
        <input type="email" name="email" autocomplete="username" required>
        <label>Password</label>
        <input type="password" name="password" autocomplete="current-password" required>
        <button class="btn primary full" type="submit">Masuk</button>
    </form>
    <div class="auth-links">
        <a href="register.php">Daftar sebagai siswa baru</a>
    </div>
</main>
</body>
</html>
