<?php
declare(strict_types=1);
require_once __DIR__ . '/../auth.php';
$role = current_role();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>BIMBINGKU</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="dashboard.php"><span>B</span> BIMBINGKU</a>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <?php if (in_array($role, ['admin', 'branch_manager'], true)): ?>
                <a href="modules.php?module=branches">Cabang</a>
                <a href="modules.php?module=users">Pengguna</a>
                <a href="modules.php?module=students">Siswa</a>
            <?php endif; ?>
            <?php if (in_array($role, ['admin', 'branch_manager', 'teacher', 'student'], true)): ?>
                <a href="modules.php?module=classes">Kelas</a>
            <?php endif; ?>
            <?php if (in_array($role, ['admin', 'branch_manager', 'teacher', 'student'], true)): ?>
                <a href="modules.php?module=attendance">Presensi</a>
                <a href="modules.php?module=grades">Nilai</a>
            <?php endif; ?>
            <?php if (in_array($role, ['admin', 'branch_manager', 'teacher', 'student'], true)): ?>
                <a href="modules.php?module=materials">Materi</a>
            <?php endif; ?>
            <?php if (in_array($role, ['admin', 'branch_manager', 'finance', 'student'], true)): ?>
                <a href="modules.php?module=payments">Pembayaran</a>
            <?php endif; ?>
            <a href="modules.php?module=announcements">Pengumuman</a>
            <?php if (in_array($role, ['admin', 'branch_manager', 'teacher'], true)): ?>
                <a href="modules.php?module=reports">Laporan</a>
            <?php endif; ?>
            <?php if ($role === 'student'): ?>
                <a href="member_card.php">Kartu Member</a>
            <?php endif; ?>
        </nav>
        <a class="logout" href="logout.php">Keluar</a>
    </aside>
    <main class="main-content">
        <header class="topbar">
            <button class="menu-toggle" type="button" aria-label="Buka menu">☰</button>
            <div>
                <strong><?= e($_SESSION['name'] ?? '') ?></strong>
                <small><?= e(role_label($role ?? '')) ?></small>
            </div>
        </header>
        <section class="page-content">
