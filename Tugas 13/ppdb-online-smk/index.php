<?php
declare(strict_types=1);
require_once __DIR__ . '/koneksi.php';

if (!empty($_SESSION['user']['role'])) {
    redirect(role_home((string)$_SESSION['user']['role']));
}

$error = flash('error');
$success = flash('success');
$oldEmail = flash('old_email') ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Portal Login Multi-User | PPDB SMK Nusantara</title>
  <link rel="stylesheet" href="style.css">
</head>
<body class="portal-page">
  <header class="topbar portal-topbar">
    <a class="brand" href="index.php">
      <span class="brand-mark">SN</span>
      <span>SMK Nusantara<br><small style="font-weight:400;font-size:11px;opacity:.85">Sistem Informasi PPDB <?= e(PPDB_TAHUN) ?></small></span>
    </a>
    <div class="nav-right">
      <a class="btn-top" href="beranda.php">Beranda</a>
      <a class="btn-top" href="login.php">Portal Siswa</a>
    </div>
  </header>

  <main class="login-wrap portal-login-wrap">
    <section class="showcase portal-showcase">
      <span class="tag">AKSES TERPADU PPDB</span>
      <h1>Satu Pintu Masuk<br>Manajemen PPDB</h1>
      <p>Sistem autentikasi terpusat dengan pemisahan hak akses otomatis untuk pengelolaan operasional, verifikasi berkas, dan pemantauan kuota sekolah.</p>
      <div class="access-grid">
        <div class="access-item">
          <span class="access-code">01</span>
          <div>
            <b>Administrator (Admin)</b>
            <small>Kelola akun pengguna, kuota jurusan, dan penetapan kelulusan akhir.</small>
          </div>
        </div>
        <div class="access-item">
          <span class="access-code">02</span>
          <div>
            <b>Pegawai Verifikator</b>
            <small>Pemeriksaan kelengkapan dokumen dan validasi berkas calon siswa.</small>
          </div>
        </div>
        <div class="access-item">
          <span class="access-code">03</span>
          <div>
            <b>Pengurus Sekolah</b>
            <small>Monitoring statistik pendaftaran, keterisian kuota, dan log aktivitas.</small>
          </div>
        </div>
      </div>
    </section>

    <section class="auth-card portal-auth-card">
      <p class="eyebrow">OTENTIKASI PENGGUNA</p>
      <h2>Masuk ke Sistem</h2>
      <p class="sub">Gunakan email dan kata sandi terdaftar. Sistem akan mengarahkan Anda ke halaman sesuai level akses.</p>
      <div class="role-pills" aria-label="Peran pengguna yang tersedia">
        <span>Admin</span>
        <span>Pegawai</span>
        <span>Pengurus</span>
      </div>

      <?php if ($error): ?><div class="alert alert-err"><?= e($error) ?></div><?php endif; ?>
      <?php if ($success): ?><div class="alert alert-ok"><?= e($success) ?></div><?php endif; ?>

      <form action="cek_login.php" method="post" autocomplete="on">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="field">
          <label for="email">Alamat Email</label>
          <input id="email" name="email" type="email" placeholder="nama@smknusantara.sch.id" value="<?= e($oldEmail) ?>" required>
        </div>
        <div class="field">
          <label for="password">Password</label>
          <div class="input-group">
            <input id="password" name="password" type="password" placeholder="Masukkan password" required>
            <button class="toggle-pass" type="button" id="togglePass">Lihat</button>
          </div>
        </div>
        <button class="btn btn-full" type="submit">Masuk Sekarang</button>
      </form>

      <div class="auth-foot">
        <span>Calon peserta didik baru?</span>
        <a href="register.php">Registrasi Akun Siswa</a>
      </div>
    </section>
  </main>

  <script>
    const pwd = document.getElementById('password');
    document.getElementById('togglePass').addEventListener('click', function () {
      const hidden = pwd.type === 'password';
      pwd.type = hidden ? 'text' : 'password';
      this.textContent = hidden ? 'Sembunyi' : 'Lihat';
    });
  </script>
</body>
</html>