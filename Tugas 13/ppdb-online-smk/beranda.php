<?php
declare(strict_types=1);
require_once __DIR__ . '/koneksi.php';

$user = $_SESSION['user'] ?? null;
$dashboardUrl = $user ? role_home((string)($user['role'] ?? 'siswa')) : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Portal Penerimaan Peserta Didik Baru SMK Nusantara Tahun Ajaran <?= e(PPDB_TAHUN) ?>.">
  <title>PPDB Online | SMK Nusantara</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="site-header">
    <div class="nav-wrap">
      <a class="brand" href="index.php" aria-label="SMK Nusantara - Beranda">
        <span class="brand-mark" aria-hidden="true">
          <svg viewBox="0 0 48 48"><path d="M5 20 24 6l19 14v22H5z" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/><path d="M18 42V27h12v15M11 23h26M20 14h8" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"/><path d="M24 2v7m-5-4h10" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
        </span>
        <span class="brand-name">SMK<br>Nusantara</span>
      </a>
      <button class="menu-toggle" aria-label="Buka navigasi" aria-expanded="false">☰</button>
      <nav class="main-nav" aria-label="Navigasi utama">
        <a href="#beranda">Beranda</a>
        <a href="#informasi">Informasi</a>
        <a href="#panduan">Panduan</a>
        <a href="#kontak">Kontak</a>
        <?php if ($dashboardUrl): ?>
          <a class="nav-register" href="<?= e($dashboardUrl) ?>">Dashboard</a>
        <?php else: ?>
          <a class="nav-login" href="login.php">Login</a>
          <a class="nav-register" href="register.php">Daftar</a>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <main>
    <section class="hero" id="beranda">
      <div class="hero-copy">
        <span class="eyebrow">Penerimaan Peserta Didik Baru</span>
        <h1>PPDB Online<br>SMK Nusantara</h1>
        <p class="hero-subtitle">Penerimaan Peserta Didik Baru<br>Tahun Ajaran <strong><?= e(PPDB_TAHUN) ?></strong></p>
        <a class="button button-yellow" href="<?= e($dashboardUrl ?? 'register.php') ?>">
          <?= $dashboardUrl ? 'Buka Dashboard' : 'Daftar Sekarang' ?> <span aria-hidden="true">→</span>
        </a>
      </div>
      <div class="hero-art" aria-label="Ilustrasi siswa dan gedung sekolah">
        <div class="sun"></div>
        <div class="cloud cloud-one"></div><div class="cloud cloud-two"></div>
        <div class="school">
          <div class="school-roof"></div>
          <div class="school-sign">SMK NUSANTARA</div>
          <div class="school-body">
            <div class="school-window"></div><div class="school-window"></div><div class="school-door"></div>
          </div>
          <div class="school-steps"></div>
        </div>
        <div class="student student-one">
          <span class="student-head" aria-hidden="true">
            <svg width="1em" height="1em" viewBox="0 0 64 64" fill="none">
              <path d="M12 22 32 12l20 10-20 10-20-10Z" fill="#06377f"/>
              <path d="M20 26v7c0 4 5.4 7 12 7s12-3 12-7v-7" fill="#0868c8"/>
              <circle cx="32" cy="36" r="11" fill="#ffd9b3"/>
              <path d="M15 60c2-11 9-16 17-16s15 5 17 16" fill="#ffffff"/>
              <path d="M28 44l4 12 4-12" fill="#0868c8"/>
            </svg>
          </span>
          <span class="student-label">Calon Siswa</span>
        </div>
        <div class="student student-two">
          <span class="student-head" aria-hidden="true">
            <svg width="1em" height="1em" viewBox="0 0 64 64" fill="none">
              <path d="M12 22 32 12l20 10-20 10-20-10Z" fill="#06377f"/>
              <path d="M19 34c0-8 5.8-13 13-13s13 5 13 13v11H19V34Z" fill="#0a4a9e"/>
              <circle cx="32" cy="36" r="10.5" fill="#ffd9b3"/>
              <path d="M15 60c2-11 9-16 17-16s15 5 17 16" fill="#ffcf26"/>
            </svg>
          </span>
          <span class="student-label">Semangat Belajar</span>
        </div>
        <div class="leaf leaf-a"></div><div class="leaf leaf-b"></div>
      </div>
    </section>

    <section class="quick-links" aria-label="Akses cepat">
      <a class="quick-card" href="register.php">
        <span class="quick-icon icon-blue">✎</span><strong>Daftar Sekarang</strong><small>Buat akun dan lakukan<br>pendaftaran PPDB.</small>
      </a>
      <a class="quick-card" href="#informasi">
        <span class="quick-icon icon-cyan">▦</span><strong>Informasi PPDB</strong><small>Jadwal, syarat, dan<br>alur pendaftaran.</small>
      </a>
      <a class="quick-card" href="#panduan">
        <span class="quick-icon icon-sky">▤</span><strong>Panduan Pendaftaran</strong><small>Langkah-langkah<br>daftar secara online.</small>
      </a>
      <a class="quick-card" href="#kontak">
        <span class="quick-icon icon-blue">⌖</span><strong>Kontak Sekolah</strong><small>Hubungi kami untuk<br>informasi lebih lanjut.</small>
      </a>
    </section>

    <section class="about section-pad" id="informasi">
      <div class="about-visual">
        <div class="mini-school"><span>◈</span><b>SMK<br>NUSANTARA</b></div>
        <div class="about-students" aria-hidden="true">
          <svg width="1em" height="1em" viewBox="0 0 64 64" fill="none" style="vertical-align:bottom">
            <circle cx="32" cy="24" r="12" fill="#0759bd"/>
            <path d="M14 58c2-12 9-18 18-18s16 6 18 18" fill="#0874d8"/>
          </svg>
          <svg width="1em" height="1em" viewBox="0 0 64 64" fill="none" style="vertical-align:bottom">
            <circle cx="32" cy="24" r="12" fill="#063b88"/>
            <path d="M14 58c2-12 9-18 18-18s16 6 18 18" fill="#13a8e8"/>
          </svg>
        </div>
      </div>
      <div class="about-content">
        <p class="section-kicker">Selamat datang di sekolah kami</p>
        <h2>Tentang PPDB Online</h2>
        <p>PPDB Online SMK Nusantara adalah sistem penerimaan peserta didik baru secara daring yang memudahkan calon siswa melakukan pendaftaran, mengunggah berkas, dan memantau hasil seleksi secara transparan, cepat, dan akurat.</p>
        <div class="benefits">
          <div><span>✦</span><b>Mudah Daftar<br>Online</b></div>
          <div><span>♢</span><b>Aman &<br>Terpercaya</b></div>
          <div><span>◷</span><b>Proses<br>Cepat</b></div>
          <div><span>▥</span><b>Transparan &<br>Terukur</b></div>
        </div>
      </div>
    </section>

    <section class="schedule section-pad" id="informasi-jadwal">
      <div class="schedule-title"><span class="calendar-icon">▦</span><div><strong>Jadwal PPDB</strong><small>Tahun Ajaran <?= e(PPDB_TAHUN) ?></small></div></div>
      <div class="timeline">
        <div class="timeline-item"><i class="dot dot-blue"></i><b>Pendaftaran</b><small>1 – 20 Juni 2026</small></div>
        <div class="timeline-item"><i class="dot dot-green"></i><b>Verifikasi</b><small>1 – 22 Juni 2026</small></div>
        <div class="timeline-item"><i class="dot dot-orange"></i><b>Seleksi</b><small>23 – 25 Juni 2026</small></div>
        <div class="timeline-item"><i class="dot dot-blue"></i><b>Pengumuman</b><small>26 Juni 2026</small></div>
      </div>
    </section>

    <section class="details-grid section-pad">
      <article class="info-panel" id="panduan">
        <div class="panel-icon">▤</div>
        <div><p class="section-kicker">Langkah mudah</p><h2>Panduan Pendaftaran</h2>
          <ol class="steps">
            <li><span>1</span><div><b>Buat akun</b><small>Daftarkan email dan buat password.</small></div></li>
            <li><span>2</span><div><b>Isi biodata</b><small>Lengkapi identitas calon siswa.</small></div></li>
            <li><span>3</span><div><b>Unggah berkas</b><small>Siapkan dokumen persyaratan.</small></div></li>
            <li><span>4</span><div><b>Pilih jurusan</b><small>Tentukan program keahlian pilihan.</small></div></li>
            <li><span>5</span><div><b>Cek hasil</b><small>Pantau status pendaftaran dan seleksi.</small></div></li>
          </ol>
        </div>
      </article>
      <article class="info-panel contact-panel" id="kontak">
        <div class="panel-icon">⌖</div>
        <div><p class="section-kicker">Butuh bantuan?</p><h2>Kontak Sekolah</h2>
          <p class="contact-intro">Silakan hubungi SMK Nusantara untuk memperoleh informasi lebih lanjut mengenai PPDB.</p>
          <div class="contact-row"><span>⌖</span><div><b>Alamat</b><small>Jl. Pendidikan No. 10, Sidoarjo, Jawa Timur</small></div></div>
          <div class="contact-row"><span>+</span><div><b>Telepon</b><small>(031) 1234 5678</small></div></div>
          <div class="contact-row"><span>@</span><div><b>Email</b><small>ppdb@smknusantara.sch.id</small></div></div>
        </div>
      </article>
    </section>

    <section class="account-actions section-pad" id="daftar">
      <div class="account-card" id="login">
        <div class="account-icon" aria-hidden="true">
          <svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="#0759bd" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
        </div>
        <h2>Login Siswa</h2><p>Sudah memiliki akun PPDB?</p>
        <a class="button button-blue" href="login.php">Masuk ke Akun</a>
      </div>
      <div class="account-card">
        <div class="account-icon" aria-hidden="true">
          <svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="#0759bd" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
        </div>
        <h2>Registrasi Siswa</h2><p>Belum memiliki akun? Mulai pendaftaran sekarang.</p>
        <a class="button button-yellow" href="register.php">Daftar Akun</a>
      </div>
    </section>
  </main>

  <footer class="site-footer">
    <div class="footer-brand"><span class="footer-mark">⌂</span><b>SMK Nusantara</b></div>
    <p>PPDB Online SMK Nusantara · Tahun Ajaran <?= e(PPDB_TAHUN) ?></p>
    <small>Informasi jadwal dan kontak pada contoh ini dapat disesuaikan dengan data resmi sekolah.</small>
  </footer>
  <script>
    const toggle = document.querySelector('.menu-toggle');
    const nav = document.querySelector('.main-nav');
    toggle.addEventListener('click', () => {
      const opened = nav.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', String(opened));
    });
    nav.querySelectorAll('a').forEach(link => link.addEventListener('click', () => {
      nav.classList.remove('is-open');
      toggle.setAttribute('aria-expanded', 'false');
    }));
  </script>
</body>
</html>