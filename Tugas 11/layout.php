<?php

declare(strict_types=1);

function render_header(string $title, string $active = ''): void
{
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> | LaundryCrafty</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="dashboard.php"><span>LC</span> LaundryCrafty</a>
        <nav>
            <a class="<?= $active === 'dashboard' ? 'active' : '' ?>" href="dashboard.php">Dashboard</a>
            <a class="<?= $active === 'pelanggan' ? 'active' : '' ?>" href="pelanggan.php">Pelanggan</a>
            <a class="<?= $active === 'layanan' ? 'active' : '' ?>" href="layanan.php">Layanan</a>
            <a class="<?= $active === 'transaksi' ? 'active' : '' ?>" href="transaksi.php">Transaksi</a>
            <a class="<?= $active === 'laporan' ? 'active' : '' ?>" href="laporan.php">Laporan</a>
        </nav>
        <div class="sidebar-user">
            <strong><?= e($_SESSION['username'] ?? '') ?></strong>
            <span><?= e($_SESSION['role'] ?? '') ?></span>
            <a href="logout.php">Logout</a>
        </div>
    </aside>
    <main class="content">
        <header class="topbar">
            <button class="menu-toggle" type="button" aria-label="Buka menu">Menu</button>
            <h1><?= e($title) ?></h1>
        </header>
        <?php if ($message = flash('message')): ?>
            <div class="alert success"><?= e($message) ?></div>
        <?php endif; ?>
        <?php if ($error = flash('error')): ?>
            <div class="alert error"><?= e($error) ?></div>
        <?php endif; ?>
    <?php
}

function render_footer(): void
{
    ?>
    </main>
</div>
<script src="assets/app.js"></script>
</body>
</html>
    <?php
}

