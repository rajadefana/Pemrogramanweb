<?php

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect(string $path, string $status = 'sukses', string $pesan = ''): never
{
    $query = [];
    if ($status !== '') {
        $query['status'] = $status;
    }
    if ($pesan !== '') {
        $query['pesan'] = $pesan;
    }

    $url = $path;
    if ($query) {
        $url .= '?' . http_build_query($query);
    }

    header('Location: ' . $url);
    exit;
}

function flash(string $key, ?string $value = null): ?string
{
    if ($value !== null) {
        $_SESSION['flash'][$key] = $value;
        return null;
    }

    $result = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $result;
}

function validate_required(array $fields): array
{
    $errors = [];
    foreach ($fields as $name => $label) {
        if (trim((string) ($_POST[$name] ?? '')) === '') {
            $errors[] = $label . ' wajib diisi.';
        }
    }
    return $errors;
}

function format_rupiah(float|int|string $amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function format_tanggal(?string $date): string
{
    if (!$date) {
        return '-';
    }

    $timestamp = strtotime($date);
    return $timestamp ? date('d-m-Y', $timestamp) : '-';
}

function get_query(string $key, string $default = ''): string
{
    return trim((string) ($_GET[$key] ?? $default));
}

function get_post(string $key, string $default = ''): string
{
    return trim((string) ($_POST[$key] ?? $default));
}

