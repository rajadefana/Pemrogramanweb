<?php

include "config.php";

if (!isset($_POST['simpan'])) {
    die("Akses dilarang...");
}

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false) {
    die("ID tidak valid...");
}

$nama = $_POST['nama'] ?? '';
$alamat = $_POST['alamat'] ?? '';
$jk = $_POST['jenis_kelamin'] ?? '';
$agama = $_POST['agama'] ?? '';
$sekolah = $_POST['sekolah_asal'] ?? '';

$sql = "UPDATE calon_siswa
        SET nama = ?, alamat = ?, jenis_kelamin = ?, agama = ?, sekolah_asal = ?
        WHERE id = ?";
$statement = mysqli_prepare($db, $sql);
mysqli_stmt_bind_param($statement, "sssssi", $nama, $alamat, $jk, $agama, $sekolah, $id);
$query = mysqli_stmt_execute($statement);
mysqli_stmt_close($statement);

if ($query) {
    header("Location: list-siswa.php");
} else {
    die("Gagal menyimpan perubahan...");
}
