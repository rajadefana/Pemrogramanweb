<?php

include "config.php";

if (!isset($_POST['daftar'])) {
    die("Akses dilarang...");
}

$nama = $_POST['nama'] ?? '';
$alamat = $_POST['alamat'] ?? '';
$jk = $_POST['jenis_kelamin'] ?? '';
$agama = $_POST['agama'] ?? '';
$sekolah = $_POST['sekolah_asal'] ?? '';

$sql = "INSERT INTO calon_siswa (nama, alamat, jenis_kelamin, agama, sekolah_asal)
        VALUES (?, ?, ?, ?, ?)";
$statement = mysqli_prepare($db, $sql);
mysqli_stmt_bind_param($statement, "sssss", $nama, $alamat, $jk, $agama, $sekolah);
$query = mysqli_stmt_execute($statement);
mysqli_stmt_close($statement);

if ($query) {
    header("Location: index.php?status=sukses");
} else {
    header("Location: index.php?status=gagal");
}

exit;
