<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$module = (string) ($_GET['module'] ?? 'classes');
$allowedModules = ['branches', 'users', 'students', 'classes', 'attendance', 'grades', 'payments', 'materials', 'announcements', 'reports'];
if (!in_array($module, $allowedModules, true)) {
    http_response_code(404);
    exit('Modul tidak ditemukan.');
}

$role = current_role();
$branchId = $_SESSION['branch_id'] ?? null;
$student = null;
$teacher = null;

if ($role === 'student') {
    $student = fetch_one($conn, 'SELECT student_id FROM students WHERE user_id=?', [$_SESSION['user_id']], 'i');
}
if ($role === 'teacher') {
    $teacher = fetch_one($conn, 'SELECT teacher_id FROM teachers WHERE user_id=?', [$_SESSION['user_id']], 'i');
}

function module_access(string $module, string $role): bool
{
    $matrix = [
        'branches' => ['admin'],
        'users' => ['admin'],
        'students' => ['admin', 'branch_manager'],
        'classes' => ['admin', 'branch_manager', 'teacher', 'student'],
        'attendance' => ['admin', 'branch_manager', 'teacher', 'student'],
        'grades' => ['admin', 'branch_manager', 'teacher', 'student'],
        'payments' => ['admin', 'branch_manager', 'finance', 'student'],
        'materials' => ['admin', 'branch_manager', 'teacher', 'student'],
        'announcements' => ['admin', 'branch_manager', 'teacher', 'student', 'finance'],
        'reports' => ['admin', 'branch_manager', 'teacher'],
    ];
    return in_array($role, $matrix[$module] ?? [], true);
}

if (!module_access($module, $role ?? '')) {
    http_response_code(403);
    exit('Anda tidak memiliki hak akses untuk modul ini.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($module === 'branches' && $action === 'save') {
            $id = (int) ($_POST['branch_id'] ?? 0);
            $name = trim((string) ($_POST['branch_name'] ?? ''));
            $address = trim((string) ($_POST['address'] ?? ''));
            $phone = trim((string) ($_POST['phone'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));
            if ($name === '') {
                throw new RuntimeException('Nama cabang wajib diisi.');
            }
            if ($id) {
                $statement = $conn->prepare('UPDATE branches SET branch_name=?, address=?, phone=?, email=? WHERE branch_id=?');
                $statement->bind_param('ssssi', $name, $address, $phone, $email, $id);
            } else {
                $statement = $conn->prepare('INSERT INTO branches (branch_name,address,phone,email) VALUES (?,?,?,?)');
                $statement->bind_param('ssss', $name, $address, $phone, $email);
            }
            $statement->execute();
            flash('success', 'Data cabang berhasil disimpan.');
        } elseif ($module === 'branches' && $action === 'delete') {
            $statement = $conn->prepare('DELETE FROM branches WHERE branch_id=?');
            $id = (int) $_POST['branch_id'];
            $statement->bind_param('i', $id);
            $statement->execute();
            flash('success', 'Cabang berhasil dihapus.');
        } elseif ($module === 'users' && $action === 'save') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));
            $roleId = (int) ($_POST['role_id'] ?? 0);
            $branch = $_POST['branch_id'] !== '' ? (int) $_POST['branch_id'] : null;
            $password = (string) ($_POST['password'] ?? '');
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$roleId || $password === '') {
                throw new RuntimeException('Nama, email, role, dan password wajib valid.');
            }
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $statement = $conn->prepare('INSERT INTO users (name,email,password,role_id,branch_id,status) VALUES (?,?,?,?,?,\'aktif\')');
            $statement->bind_param('sssii', $name, $email, $hash, $roleId, $branch);
            $statement->execute();
            flash('success', 'Pengguna berhasil ditambahkan.');
        } elseif ($module === 'students' && $action === 'status') {
            $id = (int) ($_POST['student_id'] ?? 0);
            $status = (string) ($_POST['status'] ?? '');
            if (!in_array($status, ['Menunggu', 'Diterima', 'Ditolak'], true)) {
                throw new RuntimeException('Status pendaftaran tidak valid.');
            }
            $statement = $conn->prepare('UPDATE students SET status=? WHERE student_id=?');
            $statement->bind_param('si', $status, $id);
            $statement->execute();
            if ($status === 'Diterima') {
                $studentRow = fetch_one($conn, 'SELECT student_id FROM students WHERE student_id=?', [$id], 'i');
                if ($studentRow) {
                    $cardNumber = 'BK-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
                    $statement = $conn->prepare('INSERT IGNORE INTO member_cards (student_id,card_number,issue_date) VALUES (?, ?, CURDATE())');
                    $statement->bind_param('is', $id, $cardNumber);
                    $statement->execute();
                }
            }
            flash('success', 'Status pendaftaran diperbarui.');
        } elseif ($module === 'classes' && $action === 'save') {
            $id = (int) ($_POST['class_id'] ?? 0);
            $name = trim((string) ($_POST['class_name'] ?? ''));
            $branch = (int) ($_POST['branch_id'] ?? 0);
            $teacher = (int) ($_POST['teacher_id'] ?? 0);
            $day = trim((string) ($_POST['schedule_day'] ?? ''));
            $time = trim((string) ($_POST['schedule_time'] ?? ''));
            $status = (string) ($_POST['status'] ?? 'aktif');
            if ($name === '' || !$branch || !$teacher || $day === '' || $time === '') {
                throw new RuntimeException('Semua data kelas wajib diisi.');
            }
            if ($id) {
                $statement = $conn->prepare('UPDATE classes SET class_name=?,branch_id=?,teacher_id=?,schedule_day=?,schedule_time=?,status=? WHERE class_id=?');
                $statement->bind_param('siisssi', $name, $branch, $teacher, $day, $time, $status, $id);
            } else {
                $statement = $conn->prepare('INSERT INTO classes (class_name,branch_id,teacher_id,schedule_day,schedule_time,status) VALUES (?,?,?,?,?,?)');
                $statement->bind_param('siisss', $name, $branch, $teacher, $day, $time, $status);
            }
            $statement->execute();
            flash('success', 'Data kelas berhasil disimpan.');
        } elseif ($module === 'classes' && $action === 'delete') {
            $statement = $conn->prepare('DELETE FROM classes WHERE class_id=?');
            $id = (int) $_POST['class_id'];
            $statement->bind_param('i', $id);
            $statement->execute();
            flash('success', 'Kelas berhasil dihapus.');
        } elseif ($module === 'attendance' && $action === 'save') {
            $classId = (int) ($_POST['class_id'] ?? 0);
            $studentId = (int) ($_POST['student_id'] ?? 0);
            $date = (string) ($_POST['date'] ?? '');
            $status = (string) ($_POST['status'] ?? '');
            if (!$classId || !$studentId || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !in_array($status, ['Hadir', 'Izin', 'Alfa'], true)) {
                throw new RuntimeException('Data presensi tidak valid.');
            }
            $statement = $conn->prepare('INSERT INTO attendance (class_id,student_id,date,status) VALUES (?,?,?,?)
                ON DUPLICATE KEY UPDATE status=VALUES(status)');
            $statement->bind_param('iiss', $classId, $studentId, $date, $status);
            $statement->execute();
            flash('success', 'Presensi berhasil disimpan.');
        } elseif ($module === 'grades' && $action === 'save') {
            $classId = (int) ($_POST['class_id'] ?? 0);
            $studentId = (int) ($_POST['student_id'] ?? 0);
            $assignment = (float) ($_POST['assignment_score'] ?? 0);
            $quiz = (float) ($_POST['quiz_score'] ?? 0);
            $exam = (float) ($_POST['exam_score'] ?? 0);
            $remark = trim((string) ($_POST['remark'] ?? ''));
            $final = round($assignment * .3 + $quiz * .3 + $exam * .4, 2);
            if (!$classId || !$studentId || min($assignment, $quiz, $exam) < 0 || max($assignment, $quiz, $exam) > 100) {
                throw new RuntimeException('Nilai harus berada antara 0 dan 100.');
            }
            $statement = $conn->prepare('INSERT INTO grades (class_id,student_id,assignment_score,quiz_score,exam_score,final_score,remark)
                VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE assignment_score=VALUES(assignment_score),
                quiz_score=VALUES(quiz_score), exam_score=VALUES(exam_score), final_score=VALUES(final_score), remark=VALUES(remark)');
            $statement->bind_param('iidddds', $classId, $studentId, $assignment, $quiz, $exam, $final, $remark);
            $statement->execute();
            flash('success', 'Nilai berhasil disimpan.');
        } elseif ($module === 'payments' && $action === 'status') {
            $id = (int) ($_POST['payment_id'] ?? 0);
            $status = (string) ($_POST['status'] ?? '');
            if (!in_array($status, ['Verified', 'Rejected'], true)) {
                throw new RuntimeException('Status pembayaran tidak valid.');
            }
            $statement = $conn->prepare('UPDATE payments SET status=?, verified_by=? WHERE payment_id=?');
            $userId = (int) $_SESSION['user_id'];
            $statement->bind_param('sii', $status, $userId, $id);
            $statement->execute();
            flash('success', 'Status pembayaran diperbarui.');
        } elseif ($module === 'materials' && $action === 'upload') {
            $classId = (int) ($_POST['class_id'] ?? 0);
            $title = trim((string) ($_POST['title'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            if (!$classId || $title === '' || empty($_FILES['file']['name'])) {
                throw new RuntimeException('Kelas, judul, dan file wajib diisi.');
            }
            $allowed = ['application/pdf', 'image/jpeg', 'image/png', 'video/mp4', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
            $mime = mime_content_type($_FILES['file']['tmp_name']);
            if (!in_array($mime, $allowed, true) || $_FILES['file']['size'] > 10 * 1024 * 1024) {
                throw new RuntimeException('File harus PDF, JPG, PNG, MP4, atau DOCX maksimal 10MB.');
            }
            $directory = __DIR__ . '/uploads/materials';
            if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
                throw new RuntimeException('Folder upload tidak dapat dibuat.');
            }
            $fileName = time() . '_' . bin2hex(random_bytes(6)) . '.' . strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
            if (!move_uploaded_file($_FILES['file']['tmp_name'], $directory . '/' . $fileName)) {
                throw new RuntimeException('File gagal disimpan.');
            }
            $statement = $conn->prepare('INSERT INTO materials (class_id,title,description,file_path,upload_date) VALUES (?,?,?,?,NOW())');
            $statement->bind_param('isss', $classId, $title, $description, $fileName);
            $statement->execute();
            flash('success', 'Materi berhasil diunggah.');
        } elseif ($module === 'announcements' && $action === 'save') {
            $title = trim((string) ($_POST['title'] ?? ''));
            $content = trim((string) ($_POST['content'] ?? ''));
            $target = (string) ($_POST['target_role'] ?? 'Semua');
            if ($title === '' || $content === '' || !in_array($target, ['Siswa', 'Pengajar', 'Semua'], true)) {
                throw new RuntimeException('Judul, isi, dan target pengumuman wajib valid.');
            }
            $statement = $conn->prepare('INSERT INTO announcements (title,content,target_role,created_by,created_at) VALUES (?,?,?,?,NOW())');
            $userId = (int) $_SESSION['user_id'];
            $statement->bind_param('sssi', $title, $content, $target, $userId);
            $statement->execute();
            flash('success', 'Pengumuman berhasil dipublikasikan.');
        } else {
            throw new RuntimeException('Aksi tidak dikenali.');
        }
    } catch (Throwable $exception) {
        flash('error', $exception->getMessage());
    }
    redirect('modules.php?module=' . urlencode($module));
}

if ($module === 'reports' && ($_GET['export'] ?? '') === 'csv') {
    $report = (string) ($_GET['report'] ?? 'attendance');
    $sql = match ($report) {
        'grades' => 'SELECT c.class_name,s.name AS student_name,g.final_score FROM grades g JOIN classes c ON c.class_id=g.class_id JOIN students s ON s.student_id=g.student_id',
        'payments' => 'SELECT s.name AS student_name,c.class_name,p.amount,p.status,p.payment_date FROM payments p JOIN students s ON s.student_id=p.student_id JOIN classes c ON c.class_id=p.class_id',
        default => 'SELECT c.class_name,s.name AS student_name,a.date,a.status FROM attendance a JOIN classes c ON c.class_id=a.class_id JOIN students s ON s.student_id=a.student_id',
    };
    $rows = fetch_all($conn, $sql . ' ORDER BY 1');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $report . '.csv"');
    $output = fopen('php://output', 'w');
    if ($rows !== []) {
        fputcsv($output, array_keys($rows[0]));
        foreach ($rows as $row) {
            fputcsv($output, $row);
        }
    }
    fclose($output);
    exit;
}

require_once __DIR__ . '/includes/header.php';
$success = flash('success');
$error = flash('error');
?>
<?php if ($success): ?><div class="alert success"><?= e($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

<?php if ($module === 'branches'): ?>
    <?php
    $branches = fetch_all($conn, 'SELECT * FROM branches ORDER BY branch_name');
    ?>
    <div class="page-heading"><div><p class="eyebrow">Manajemen</p><h1>Cabang</h1></div></div>
    <section class="card">
        <h2>Tambah / Edit Cabang</h2>
        <form method="post" class="form-grid">
            <?= csrf_field() ?><input type="hidden" name="action" value="save">
            <input type="hidden" name="branch_id" id="branch_id">
            <label>Nama Cabang<input name="branch_name" id="branch_name" required></label>
            <label>Alamat<textarea name="address" id="address"></textarea></label>
            <label>Telepon<input name="phone" id="phone"></label>
            <label>Email<input type="email" name="email" id="email"></label>
            <button class="btn primary" type="submit">Simpan Cabang</button>
        </form>
    </section>
    <section class="card table-card">
        <table><thead><tr><th>Nama</th><th>Kontak</th><th>Aksi</th></tr></thead><tbody>
        <?php foreach ($branches as $row): ?>
            <tr><td><?= e($row['branch_name']) ?></td><td><?= e($row['phone']) ?> · <?= e($row['email']) ?></td>
            <td><button class="btn small" type="button" data-edit='<?= e(json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>Edit</button>
            <form method="post" class="inline" onsubmit="return confirm('Hapus cabang ini?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="branch_id" value="<?= e($row['branch_id']) ?>"><button class="btn danger small">Hapus</button></form></td></tr>
        <?php endforeach; ?>
        </tbody></table>
    </section>

<?php elseif ($module === 'users'): ?>
    <?php
    $users = fetch_all($conn, 'SELECT u.*,r.role_name,b.branch_name FROM users u JOIN roles r ON r.role_id=u.role_id LEFT JOIN branches b ON b.branch_id=u.branch_id ORDER BY u.name');
    $roles = fetch_all($conn, 'SELECT * FROM roles ORDER BY role_id');
    $branches = fetch_all($conn, 'SELECT * FROM branches ORDER BY branch_name');
    ?>
    <div class="page-heading"><div><p class="eyebrow">Manajemen</p><h1>Pengguna</h1></div></div>
    <section class="card">
        <h2>Tambah Pengguna</h2>
        <form method="post" class="form-grid">
            <?= csrf_field() ?><input type="hidden" name="action" value="save">
            <label>Nama<input name="name" required></label>
            <label>Email<input type="email" name="email" required></label>
            <label>Password<input type="password" name="password" minlength="8" required></label>
            <label>Role<select name="role_id" required><option value="">Pilih role</option><?php foreach ($roles as $r): ?><option value="<?= e($r['role_id']) ?>"><?= e(role_label($r['role_name'])) ?></option><?php endforeach; ?></select></label>
            <label>Cabang<select name="branch_id"><option value="">Tidak ada</option><?php foreach ($branches as $b): ?><option value="<?= e($b['branch_id']) ?>"><?= e($b['branch_name']) ?></option><?php endforeach; ?></select></label>
            <button class="btn primary" type="submit">Tambah Pengguna</button>
        </form>
    </section>
    <section class="card table-card"><table><thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Cabang</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($users as $row): ?><tr><td><?= e($row['name']) ?></td><td><?= e($row['email']) ?></td><td><?= e(role_label($row['role_name'])) ?></td><td><?= e($row['branch_name'] ?? '-') ?></td><td><?= e($row['status']) ?></td></tr><?php endforeach; ?>
    </tbody></table></section>

<?php elseif ($module === 'students'): ?>
    <?php
    $sql = 'SELECT s.*,b.branch_name,c.class_name FROM students s LEFT JOIN branches b ON b.branch_id=s.branch_id LEFT JOIN classes c ON c.class_id=s.class_id';
    $params = [];
    $types = '';
    if ($role === 'branch_manager' && $branchId) {
        $sql .= ' WHERE s.branch_id=?';
        $params = [$branchId];
        $types = 'i';
    }
    $sql .= ' ORDER BY s.registration_date DESC';
    $students = fetch_all($conn, $sql, $params, $types);
    ?>
    <div class="page-heading"><div><p class="eyebrow">Pendaftaran</p><h1>Siswa</h1></div></div>
    <section class="card table-card"><table><thead><tr><th>Nama</th><th>Kontak</th><th>Cabang / Kelas</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    <?php foreach ($students as $row): ?><tr><td><?= e($row['name']) ?></td><td><?= e($row['email']) ?> · <?= e($row['phone']) ?></td><td><?= e($row['branch_name']) ?> · <?= e($row['class_name']) ?></td><td><span class="badge"><?= e($row['status']) ?></span></td>
    <td><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="student_id" value="<?= e($row['student_id']) ?>"><input type="hidden" name="status" value="Diterima"><button class="btn success small">Terima</button></form>
    <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="student_id" value="<?= e($row['student_id']) ?>"><input type="hidden" name="status" value="Ditolak"><button class="btn danger small">Tolak</button></form></td></tr><?php endforeach; ?>
    </tbody></table></section>

<?php elseif ($module === 'classes'): ?>
    <?php
    $sql = 'SELECT c.*,b.branch_name,t.teacher_id,u.name AS teacher_name FROM classes c JOIN branches b ON b.branch_id=c.branch_id JOIN teachers t ON t.teacher_id=c.teacher_id JOIN users u ON u.user_id=t.user_id';
    $params = [];
    $types = '';
    if ($role === 'branch_manager' && $branchId) {
        $sql .= ' WHERE c.branch_id=?';
        $params = [$branchId]; $types = 'i';
    } elseif ($role === 'teacher' && $teacher) {
        $sql .= ' WHERE c.teacher_id=?';
        $params = [$teacher['teacher_id']]; $types = 'i';
    } elseif ($role === 'student' && $student) {
        $sql .= ' JOIN enrollments e ON e.class_id=c.class_id WHERE e.student_id=?';
        $params = [$student['student_id']]; $types = 'i';
    }
    $sql .= ' ORDER BY c.class_name';
    $classes = fetch_all($conn, $sql, $params, $types);
    $branches = fetch_all($conn, 'SELECT * FROM branches ORDER BY branch_name');
    $teachers = fetch_all($conn, 'SELECT t.teacher_id,u.name FROM teachers t JOIN users u ON u.user_id=t.user_id ORDER BY u.name');
    ?>
    <div class="page-heading"><div><p class="eyebrow">Manajemen</p><h1>Kelas</h1></div></div>
    <?php if (in_array($role, ['admin', 'branch_manager'], true)): ?>
    <section class="card"><h2>Tambah / Edit Kelas</h2><form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="class_id" id="class_id">
    <label>Nama Kelas<input name="class_name" id="class_name" required></label>
    <label>Cabang<select name="branch_id" id="class_branch" required><option value="">Pilih</option><?php foreach ($branches as $b): ?><option value="<?= e($b['branch_id']) ?>"><?= e($b['branch_name']) ?></option><?php endforeach; ?></select></label>
    <label>Pengajar<select name="teacher_id" id="class_teacher" required><option value="">Pilih</option><?php foreach ($teachers as $t): ?><option value="<?= e($t['teacher_id']) ?>"><?= e($t['name']) ?></option><?php endforeach; ?></select></label>
    <label>Hari<input name="schedule_day" id="schedule_day" required></label><label>Jam<input type="time" name="schedule_time" id="schedule_time" required></label>
    <label>Status<select name="status" id="class_status"><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select></label><button class="btn primary">Simpan Kelas</button></form></section>
    <?php endif; ?>
    <section class="card table-card"><table><thead><tr><th>Kelas</th><th>Cabang</th><th>Pengajar</th><th>Jadwal</th><th>Status</th><?php if (in_array($role, ['admin', 'branch_manager'], true)): ?><th>Aksi</th><?php endif; ?></tr></thead><tbody>
    <?php foreach ($classes as $row): ?><tr><td><?= e($row['class_name']) ?></td><td><?= e($row['branch_name']) ?></td><td><?= e($row['teacher_name']) ?></td><td><?= e($row['schedule_day']) ?> <?= e(substr($row['schedule_time'],0,5)) ?></td><td><?= e($row['status']) ?></td>
    <?php if (in_array($role, ['admin', 'branch_manager'], true)): ?><td><button class="btn small" type="button" data-edit='<?= e(json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>Edit</button><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="class_id" value="<?= e($row['class_id']) ?>"><button class="btn danger small">Hapus</button></form></td><?php endif; ?></tr><?php endforeach; ?>
    </tbody></table></section>

<?php elseif ($module === 'attendance'): ?>
    <?php
    $sql = 'SELECT a.*,c.class_name,s.name AS student_name FROM attendance a JOIN classes c ON c.class_id=a.class_id JOIN students s ON s.student_id=a.student_id';
    $params=[];$types='';
    if ($role==='teacher' && $teacher) {$sql .= ' WHERE c.teacher_id=?';$params=[$teacher['teacher_id']];$types='i';}
    elseif ($role==='student' && $student) {$sql .= ' WHERE a.student_id=?';$params=[$student['student_id']];$types='i';}
    elseif ($role==='branch_manager' && $branchId) {$sql .= ' WHERE c.branch_id=?';$params=[$branchId];$types='i';}
    $sql .= ' ORDER BY a.date DESC';
    $rows=fetch_all($conn,$sql,$params,$types);
    $classRows=fetch_all($conn,'SELECT class_id,class_name FROM classes ORDER BY class_name');
    $studentRows=fetch_all($conn,'SELECT student_id,name FROM students WHERE status=\'Diterima\' ORDER BY name');
    ?>
    <div class="page-heading"><div><p class="eyebrow">Kehadiran</p><h1>Presensi</h1></div></div>
    <?php if ($role==='teacher'): ?><section class="card"><h2>Input Presensi</h2><form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="save">
    <label>Kelas<select name="class_id" required><option value="">Pilih</option><?php foreach($classRows as $c): ?><option value="<?=e($c['class_id'])?>"><?=e($c['class_name'])?></option><?php endforeach;?></select></label>
    <label>Siswa<select name="student_id" required><option value="">Pilih</option><?php foreach($studentRows as $s): ?><option value="<?=e($s['student_id'])?>"><?=e($s['name'])?></option><?php endforeach;?></select></label>
    <label>Tanggal<input type="date" name="date" value="<?=date('Y-m-d')?>" required></label><label>Status<select name="status"><option>Hadir</option><option>Izin</option><option>Alfa</option></select></label><button class="btn primary">Simpan Presensi</button></form></section><?php endif; ?>
    <section class="card table-card"><table><thead><tr><th>Tanggal</th><th>Kelas</th><th>Siswa</th><th>Status</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?=e($r['date'])?></td><td><?=e($r['class_name'])?></td><td><?=e($r['student_name'])?></td><td><?=e($r['status'])?></td></tr><?php endforeach;?></tbody></table></section>

<?php elseif ($module === 'grades'): ?>
    <?php
    $sql='SELECT g.*,c.class_name,s.name AS student_name FROM grades g JOIN classes c ON c.class_id=g.class_id JOIN students s ON s.student_id=g.student_id';
    $params=[];$types='';
    if($role==='teacher'&&$teacher){$sql.=' WHERE c.teacher_id=?';$params=[$teacher['teacher_id']];$types='i';}
    elseif($role==='student'&&$student){$sql.=' WHERE g.student_id=?';$params=[$student['student_id']];$types='i';}
    elseif($role==='branch_manager'&&$branchId){$sql.=' WHERE c.branch_id=?';$params=[$branchId];$types='i';}
    $sql.=' ORDER BY c.class_name,s.name';
    $rows=fetch_all($conn,$sql,$params,$types);
    $classRows=fetch_all($conn,'SELECT class_id,class_name FROM classes ORDER BY class_name');
    $studentRows=fetch_all($conn,'SELECT student_id,name FROM students WHERE status=\'Diterima\' ORDER BY name');
    ?>
    <div class="page-heading"><div><p class="eyebrow">Penilaian</p><h1>Nilai Siswa</h1></div></div>
    <?php if($role==='teacher'): ?><section class="card"><h2>Input Nilai</h2><form method="post" class="form-grid"><?=csrf_field()?> <input type="hidden" name="action" value="save">
    <label>Kelas<select name="class_id" required><option value="">Pilih</option><?php foreach($classRows as$c):?><option value="<?=e($c['class_id'])?>"><?=e($c['class_name'])?></option><?php endforeach;?></select></label>
    <label>Siswa<select name="student_id" required><option value="">Pilih</option><?php foreach($studentRows as$s):?><option value="<?=e($s['student_id'])?>"><?=e($s['name'])?></option><?php endforeach;?></select></label>
    <label>Tugas<input type="number" min="0" max="100" step=".01" name="assignment_score" required></label><label>Kuis<input type="number" min="0" max="100" step=".01" name="quiz_score" required></label><label>Ujian<input type="number" min="0" max="100" step=".01" name="exam_score" required></label><label>Catatan<input name="remark"></label><button class="btn primary">Simpan Nilai</button></form></section><?php endif;?>
    <section class="card table-card"><table><thead><tr><th>Kelas</th><th>Siswa</th><th>Tugas</th><th>Kuis</th><th>Ujian</th><th>Nilai Akhir</th><th>Catatan</th></tr></thead><tbody><?php foreach($rows as$r):?><tr><td><?=e($r['class_name'])?></td><td><?=e($r['student_name'])?></td><td><?=e($r['assignment_score'])?></td><td><?=e($r['quiz_score'])?></td><td><?=e($r['exam_score'])?></td><td><strong><?=e($r['final_score'])?></strong></td><td><?=e($r['remark'])?></td></tr><?php endforeach;?></tbody></table></section>

<?php elseif ($module === 'payments'): ?>
    <?php
    $sql='SELECT p.*,s.name AS student_name,c.class_name FROM payments p JOIN students s ON s.student_id=p.student_id JOIN classes c ON c.class_id=p.class_id';
    $params=[];$types='';
    if($role==='student'&&$student){$sql.=' WHERE p.student_id=?';$params=[$student['student_id']];$types='i';}
    elseif($role==='branch_manager'&&$branchId){$sql.=' WHERE s.branch_id=?';$params=[$branchId];$types='i';}
    $sql.=' ORDER BY p.payment_date DESC';
    $rows=fetch_all($conn,$sql,$params,$types);
    ?>
    <div class="page-heading"><div><p class="eyebrow">Keuangan</p><h1>Pembayaran</h1></div></div>
    <?php if($role==='student'): ?><a class="btn primary" href="payment_upload.php">Unggah Bukti Pembayaran</a><?php endif;?>
    <section class="card table-card"><table><thead><tr><th>Tanggal</th><th>Siswa</th><th>Kelas</th><th>Jumlah</th><th>Status</th><th>Aksi</th></tr></thead><tbody><?php foreach($rows as$r):?><tr><td><?=e($r['payment_date'])?></td><td><?=e($r['student_name'])?></td><td><?=e($r['class_name'])?></td><td>Rp <?=number_format((float)$r['amount'],0,",",".")?></td><td><span class="badge"><?=e($r['status'])?></span></td><td><?php if(in_array($role,['admin','branch_manager','finance'],true)&&$r['status']==='Pending'):?><form method="post" class="inline"><?=csrf_field()?> <input type="hidden" name="action" value="status"><input type="hidden" name="payment_id" value="<?=e($r['payment_id'])?>"><input type="hidden" name="status" value="Verified"><button class="btn success small">Terima</button></form><form method="post" class="inline"><?=csrf_field()?> <input type="hidden" name="action" value="status"><input type="hidden" name="payment_id" value="<?=e($r['payment_id'])?>"><input type="hidden" name="status" value="Rejected"><button class="btn danger small">Tolak</button></form><?php endif;?></td></tr><?php endforeach;?></tbody></table></section>

<?php elseif ($module === 'materials'): ?>
    <?php
    $sql='SELECT m.*,c.class_name FROM materials m JOIN classes c ON c.class_id=m.class_id';
    $params=[];$types='';
    if($role==='teacher'&&$teacher){$sql.=' WHERE c.teacher_id=?';$params=[$teacher['teacher_id']];$types='i';}
    elseif($role==='student'&&$student){$sql.=' JOIN enrollments e ON e.class_id=c.class_id WHERE e.student_id=?';$params=[$student['student_id']];$types='i';}
    elseif($role==='branch_manager'&&$branchId){$sql.=' WHERE c.branch_id=?';$params=[$branchId];$types='i';}
    $sql.=' ORDER BY m.upload_date DESC';
    $rows=fetch_all($conn,$sql,$params,$types);
    $classRows=fetch_all($conn,'SELECT class_id,class_name FROM classes ORDER BY class_name');
    ?>
    <div class="page-heading"><div><p class="eyebrow">Pembelajaran</p><h1>Materi</h1></div></div>
    <?php if($role==='teacher'):?><section class="card"><h2>Upload Materi</h2><form method="post" enctype="multipart/form-data" class="form-grid"><?=csrf_field()?> <input type="hidden" name="action" value="upload"><label>Kelas<select name="class_id" required><option value="">Pilih</option><?php foreach($classRows as$c):?><option value="<?=e($c['class_id'])?>"><?=e($c['class_name'])?></option><?php endforeach;?></select></label><label>Judul<input name="title" required></label><label>Deskripsi<textarea name="description"></textarea></label><label>File<input type="file" name="file" required></label><button class="btn primary">Unggah</button></form></section><?php endif;?>
    <section class="card table-card"><table><thead><tr><th>Judul</th><th>Kelas</th><th>Deskripsi</th><th>Tanggal</th><th>Aksi</th></tr></thead><tbody><?php foreach($rows as$r):?><tr><td><?=e($r['title'])?></td><td><?=e($r['class_name'])?></td><td><?=e($r['description'])?></td><td><?=e($r['upload_date'])?></td><td><a class="btn small" href="download.php?type=material&id=<?=e($r['material_id'])?>">Unduh</a></td></tr><?php endforeach;?></tbody></table></section>

<?php elseif ($module === 'announcements'): ?>
    <?php
    $roleTarget = $role==='teacher'?'Pengajar':($role==='student'?'Siswa':'Semua');
    $rows=fetch_all($conn,"SELECT a.*,u.name AS creator FROM announcements a JOIN users u ON u.user_id=a.created_by WHERE target_role='Semua' OR target_role=? OR target_role='Pengajar' ORDER BY created_at DESC",[$roleTarget],'s');
    ?>
    <div class="page-heading"><div><p class="eyebrow">Informasi</p><h1>Pengumuman</h1></div></div>
    <?php if(in_array($role,['admin','branch_manager','teacher'],true)):?><section class="card"><h2>Buat Pengumuman</h2><form method="post" class="form-grid"><?=csrf_field()?> <input type="hidden" name="action" value="save"><label>Judul<input name="title" required></label><label>Isi<textarea name="content" required></textarea></label><label>Target<select name="target_role"><option>Semua</option><option>Siswa</option><option>Pengajar</option></select></label><button class="btn primary">Publikasikan</button></form></section><?php endif;?>
    <?php foreach($rows as$r):?><article class="card announcement"><h2><?=e($r['title'])?></h2><p><?=nl2br(e($r['content']))?></p><small><?=e($r['creator'])?> · <?=e($r['created_at'])?></small></article><?php endforeach;?>

<?php elseif ($module === 'reports'): ?>
    <?php
    $report=(string)($_GET['report']??'attendance');
    $sql='';
    if($report==='grades'){$sql='SELECT c.class_name,s.name AS student_name,g.final_score FROM grades g JOIN classes c ON c.class_id=g.class_id JOIN students s ON s.student_id=g.student_id';}
    elseif($report==='payments'){$sql='SELECT s.name AS student_name,c.class_name,p.amount,p.status,p.payment_date FROM payments p JOIN students s ON s.student_id=p.student_id JOIN classes c ON c.class_id=p.class_id';}
    else{$sql='SELECT c.class_name,s.name AS student_name,a.date,a.status FROM attendance a JOIN classes c ON c.class_id=a.class_id JOIN students s ON s.student_id=a.student_id';}
    $rows=fetch_all($conn,$sql.' ORDER BY 1');
    ?>
    <div class="page-heading"><div><p class="eyebrow">Analitik</p><h1>Laporan</h1></div></div>
    <section class="card"><div class="quick-links"><a href="modules.php?module=reports&amp;report=attendance">Presensi</a><a href="modules.php?module=reports&amp;report=grades">Nilai</a><a href="modules.php?module=reports&amp;report=payments">Pembayaran</a><a href="modules.php?module=reports&amp;report=<?=$report?>&amp;export=csv">Ekspor CSV</a></div></section>
    <section class="card table-card"><table><thead><tr><?php if($rows):?><?php foreach(array_keys($rows[0]) as$h):?><th><?=e($h)?></th><?php endforeach;?><?php endif;?></tr></thead><tbody><?php foreach($rows as$r):?><tr><?php foreach($r as$v):?><td><?=e($v)?></td><?php endforeach;?></tr><?php endforeach;?></tbody></table></section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
