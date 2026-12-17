<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
verify_csrf();

$email = trim((string) ($_POST['email'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

if ($email === '' || $password === '') {
    flash('error', 'Email dan password wajib diisi.');
    redirect('index.php');
}

$user = fetch_one(
    $conn,
    'SELECT u.*, r.role_name FROM users u JOIN roles r ON r.role_id = u.role_id
     WHERE u.email = ? LIMIT 1',
    [$email],
    's'
);

if (!$user || $user['status'] !== 'aktif' || !password_verify($password, $user['password'])) {
    flash('error', 'Email atau password salah, atau akun tidak aktif.');
    redirect('index.php');
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user['user_id'];
$_SESSION['name'] = $user['name'];
$_SESSION['role'] = $user['role_name'];
$_SESSION['branch_id'] = $user['branch_id'] ? (int) $user['branch_id'] : null;
redirect('dashboard.php');
