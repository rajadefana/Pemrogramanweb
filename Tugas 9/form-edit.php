<?php

include "config.php";

if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    header("Location: list-siswa.php");
    exit;
}

$id = (int) $_GET['id'];
$sql = "SELECT * FROM calon_siswa WHERE id = ?";
$statement = mysqli_prepare($db, $sql);
mysqli_stmt_bind_param($statement, "i", $id);
mysqli_stmt_execute($statement);
$result = mysqli_stmt_get_result($statement);
$siswa = mysqli_fetch_assoc($result);
mysqli_stmt_close($statement);

if (!$siswa) {
    die("Data tidak ditemukan...");
}

$jk = $siswa['jenis_kelamin'];
$agama = $siswa['agama'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Formulir Edit Siswa | SMK Coding</title>
</head>
<body>
    <header>
        <h3>Formulir Edit Siswa</h3>
    </header>

    <form action="proses-edit.php" method="POST">
        <fieldset>
            <input type="hidden" name="id" value="<?php echo htmlspecialchars($siswa['id'], ENT_QUOTES, 'UTF-8'); ?>">

            <p>
                <label for="nama">Nama:</label>
                <input type="text" id="nama" name="nama" placeholder="nama lengkap" value="<?php echo htmlspecialchars($siswa['nama'], ENT_QUOTES, 'UTF-8'); ?>" required>
            </p>
            <p>
                <label for="alamat">Alamat:</label>
                <textarea id="alamat" name="alamat" required><?php echo htmlspecialchars($siswa['alamat'], ENT_QUOTES, 'UTF-8'); ?></textarea>
            </p>
            <p>
                <label>Jenis Kelamin:</label>
                <label><input type="radio" name="jenis_kelamin" value="laki-laki" <?php echo $jk === 'laki-laki' ? 'checked' : ''; ?> required> Laki-laki</label>
                <label><input type="radio" name="jenis_kelamin" value="perempuan" <?php echo $jk === 'perempuan' ? 'checked' : ''; ?>> Perempuan</label>
            </p>
            <p>
                <label for="agama">Agama:</label>
                <select id="agama" name="agama" required>
                    <?php
                    $agama_options = ['Islam', 'Kristen', 'Hindu', 'Budha', 'Atheis'];
                    foreach ($agama_options as $option) {
                        $selected = $agama === $option ? 'selected' : '';
                        echo "<option value=\"" . htmlspecialchars($option, ENT_QUOTES, 'UTF-8') . "\" $selected>" . htmlspecialchars($option, ENT_QUOTES, 'UTF-8') . "</option>";
                    }
                    ?>
                </select>
            </p>
            <p>
                <label for="sekolah_asal">Sekolah Asal:</label>
                <input type="text" id="sekolah_asal" name="sekolah_asal" placeholder="nama sekolah" value="<?php echo htmlspecialchars($siswa['sekolah_asal'], ENT_QUOTES, 'UTF-8'); ?>" required>
            </p>
            <p>
                <input type="submit" value="Simpan" name="simpan">
            </p>
        </fieldset>
    </form>
</body>
</html>
