<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

function role_home(string $role): string
{
    return in_array($role, ['admin', 'pengurus', 'pegawai'], true)
        ? 'dashboard_staf.php'
        : 'dashboard.php';
}

function role_label(string $role): string
{
    return match ($role) {
        'admin'    => 'Admin',
        'pengurus' => 'Panitia',
        'pegawai'  => 'Verifikator',
        default    => 'Siswa',
    };
}

function require_roles(array $allowedRoles): array
{
    $user = $_SESSION['user'] ?? null;
    $role = (string)($user['role'] ?? '');
    if (!$user || !in_array($role, $allowedRoles, true)) {
        flash('error', 'Akses ditolak. Anda tidak memiliki izin membuka halaman tersebut.');
        redirect(!empty($user['role']) ? role_home($role) : 'login.php');
    }
    return $user;
}

function staff_header(string $title, string $active, array $user): void
{
    $role = (string)$user['role'];
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <title><?= e($title) ?> | PPDB SMK Nusantara</title>
      <link rel="stylesheet" href="style.css">
      <style>
        .subnav{background:#fff;border-bottom:1px solid var(--line);padding:0 max(4vw,20px);display:flex;gap:8px;overflow-x:auto}
        .subnav a{padding:12px 14px;font-size:12px;font-weight:800;color:var(--muted);border-bottom:2px solid transparent;white-space:nowrap}
        .subnav a:hover{color:var(--blue)}
        .subnav a.active{color:var(--blue);border-bottom-color:var(--blue)}
        @media print{.subnav{display:none!important}}
      </style>
    </head>
    <body>
      <header class="topbar">
        <a class="brand" href="dashboard_staf.php">
          <span class="brand-mark">SN</span>
          <span>SMK Nusantara<br><small style="font-weight:400;font-size:11px;opacity:.85">Portal Staf PPDB · <?= e(PPDB_TAHUN) ?></small></span>
        </a>
        <div class="nav-right">
          <span class="role-chip"><?= e(role_label($role)) ?>: <?= e($user['nama_lengkap']) ?></span>
          <a class="btn-top" href="logout.php">Keluar</a>
        </div>
      </header>
      <nav class="subnav">
        <a class="<?= $active === 'dashboard' ? 'active' : '' ?>" href="dashboard_staf.php">Dashboard Staf</a>
        <?php if ($role === 'admin'): ?>
          <a class="<?= $active === 'admin' ? 'active' : '' ?>" href="halaman_admin.php">Pengguna, Log & Jurusan</a>
        <?php endif; ?>
        <?php if (in_array($role, ['admin', 'pegawai'], true)): ?>
          <a class="<?= $active === 'verifikasi' ? 'active' : '' ?>" href="halaman_pegawai.php">Verifikasi & Berkas</a>
        <?php endif; ?>
        <?php if (in_array($role, ['admin', 'pengurus'], true)): ?>
          <a class="<?= $active === 'laporan' ? 'active' : '' ?>" href="halaman_pengurus.php">Laporan</a>
        <?php endif; ?>
      </nav>
      <main class="shell">
    <?php
}

function staff_footer(): void
{
    echo '</main></body></html>';
}