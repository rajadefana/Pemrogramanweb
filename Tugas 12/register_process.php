<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
verify_csrf();

$required = ['full_name', 'birth_date', 'address', 'email', 'phone', 'class_id', 'branch_id'];
foreach ($required as $field) {
    if (trim((string) ($_POST[$field] ?? '')) === '') {
        flash('error', 'Semua data wajib diisi.');
        redirect('register.php');
    }
}

$name = trim((string) $_POST['full_name']);
$birthDate = (string) $_POST['birth_date'];
$address = trim((string) $_POST['address']);
$email = trim((string) $_POST['email']);
$phone = trim((string) $_POST['phone']);
$classId = (int) $_POST['class_id'];
$branchId = (int) $_POST['branch_id'];
$notes = trim((string) ($_POST['notes'] ?? ''));

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthDate)) {
    flash('error', 'Email atau tanggal lahir tidak valid.');
    redirect('register.php');
}

if (empty($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
    flash('error', 'Foto siswa wajib diunggah.');
    redirect('register.php');
}

$mime = mime_content_type($_FILES['photo']['tmp_name']);
if (!in_array($mime, ['image/jpeg', 'image/png'], true) || $_FILES['photo']['size'] > 2 * 1024 * 1024) {
    flash('error', 'Foto harus JPG/PNG dengan ukuran maksimal 2MB.');
    redirect('register.php');
}

$directory = __DIR__ . '/uploads/students';
if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
    flash('error', 'Folder upload tidak dapat dibuat.');
    redirect('register.php');
}
$extension = $mime === 'image/png' ? 'png' : 'jpg';
$photoName = time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;

try {
    if (!move_uploaded_file($_FILES['photo']['tmp_name'], $directory . '/' . $photoName)) {
        throw new RuntimeException('Foto gagal disimpan.');
    }
    $statement = $conn->prepare('INSERT INTO students (name,birth_date,address,email,phone,class_id,branch_id,photo,registration_date,status,notes)
        VALUES (?,?,?,?,?,?,?,?,NOW(),\'Menunggu\',?)');
    $statement->bind_param('sssssiiss', $name, $birthDate, $address, $email, $phone, $classId, $branchId, $photoName, $notes);
    $statement->execute();
    $id = $conn->insert_id;
    flash('success', 'Pendaftaran berhasil. Nomor registrasi Anda adalah BK-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT) . '.');
    redirect('registration_success.php?id=' . $id);
} catch (Throwable $exception) {
    @unlink($directory . '/' . $photoName);
    flash('error', 'Pendaftaran gagal. Email mungkin sudah terdaftar.');
    redirect('register.php');
}
