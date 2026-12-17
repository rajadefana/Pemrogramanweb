<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/config.php';

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }

    $value = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $value;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        exit('Token keamanan tidak valid.');
    }
}

function current_role(): ?string
{
    return $_SESSION['role'] ?? null;
}

function require_login(): void
{
    if (empty($_SESSION['user_id'])) {
        redirect('index.php');
    }
}

function require_role(array $roles): void
{
    require_login();
    if (!in_array(current_role(), $roles, true)) {
        http_response_code(403);
        exit('Anda tidak memiliki hak akses untuk halaman ini.');
    }
}

function role_label(string $role): string
{
    return match ($role) {
        'admin' => 'Admin Pusat',
        'branch_manager' => 'Admin Cabang',
        'teacher' => 'Pengajar',
        'student' => 'Siswa',
        'finance' => 'Keuangan',
        default => ucfirst($role),
    };
}

function first_value(array $row, array $keys, mixed $default = ''): mixed
{
    foreach ($keys as $key) {
        if (isset($row[$key])) {
            return $row[$key];
        }
    }
    return $default;
}

function fetch_all(mysqli $db, string $sql, array $params = [], string $types = ''): array
{
    $statement = $db->prepare($sql);
    if ($params !== []) {
        $references = [];
        foreach ($params as $index => $value) {
            $references[$index] = &$params[$index];
        }
        $statement->bind_param($types, ...$references);
    }
    $statement->execute();
    return $statement->get_result()->fetch_all(MYSQLI_ASSOC);
}

function fetch_one(mysqli $db, string $sql, array $params = [], string $types = ''): ?array
{
    $statement = $db->prepare($sql);
    if ($params !== []) {
        $references = [];
        foreach ($params as $index => $value) {
            $references[$index] = &$params[$index];
        }
        $statement->bind_param($types, ...$references);
    }
    $statement->execute();
    $row = $statement->get_result()->fetch_assoc();
    return $row ?: null;
}
