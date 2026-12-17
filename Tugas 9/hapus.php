<?php

include "config.php";

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false) {
    die("Akses dilarang...");
}

$sql = "DELETE FROM calon_siswa WHERE id = ?";
$statement = mysqli_prepare($db, $sql);
mysqli_stmt_bind_param($statement, "i", $id);
$query = mysqli_stmt_execute($statement);
mysqli_stmt_close($statement);

if ($query) {
    header("Location: list-siswa.php");
} else {
    die("Gagal menghapus...");
}
