<?php
declare(strict_types=1);
require_once __DIR__ . '/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

if (!verify_csrf()) {
    flash('error', 'Token keamanan tidak valid. Muat ulang halaman.');
    redirect('index.php');
}

$email = strtolower(trim((string)($_POST['email'] ?? '')));
$password = (string)($_POST['password'] ?? '');
flash('old_email', $email);

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    flash('error', 'Email dan password wajib diisi dengan benar.');
    redirect('index.php');
}

try {
    $stmt = db()->prepare(
        'SELECT id, nama_lengkap, email, password_hash, role
         FROM users
         WHERE email = :email
         LIMIT 1'
    );
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string)$user['password_hash'])) {
        flash('error', 'Email atau password tidak sesuai.');
        redirect('index.php');
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'           => (int)$user['id'],
        'nama_lengkap' => (string)$user['nama_lengkap'],
        'email'        => (string)$user['email'],
        'role'         => (string)$user['role'],
    ];
    unset($_SESSION['csrf_token'], $_SESSION['_flash']['old_email']);

    redirect(role_home((string)$user['role']));
} catch (Throwable $ex) {
    error_log($ex->getMessage());
    flash('error', 'Gagal terhubung ke database.');
    redirect('index.php');
}