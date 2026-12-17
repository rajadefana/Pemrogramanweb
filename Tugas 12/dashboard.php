<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/includes/header.php';

$role = current_role();
$branchId = $_SESSION['branch_id'] ?? null;
$branchClause = $branchId ? ' WHERE branch_id = ?' : '';
$branchTypes = $branchId ? 'i' : '';
$branchParams = $branchId ? [$branchId] : [];

function metric(mysqli $db, string $sql, array $params = [], string $types = ''): int
{
    $row = fetch_one($db, $sql, $params, $types);
    return (int) ($row['total'] ?? 0);
}

$stats = [];
if ($role === 'admin') {
    $stats = [
        'Cabang' => metric($conn, 'SELECT COUNT(*) total FROM branches'),
        'Siswa' => metric($conn, 'SELECT COUNT(*) total FROM students'),
        'Kelas Aktif' => metric($conn, "SELECT COUNT(*) total FROM classes WHERE status='aktif'"),
        'Pembayaran Diverifikasi' => metric($conn, "SELECT COUNT(*) total FROM payments WHERE status='Verified'"),
    ];
} elseif ($role === 'branch_manager') {
    $stats = [
        'Kelas Aktif' => metric($conn, "SELECT COUNT(*) total FROM classes WHERE status='aktif'" . ($branchId ? ' AND branch_id=?' : ''), $branchParams, $branchTypes),
        'Siswa' => metric($conn, 'SELECT COUNT(*) total FROM students WHERE branch_id=?', $branchParams, $branchTypes),
        'Pengajar' => metric($conn, 'SELECT COUNT(*) total FROM teachers t JOIN users u ON u.user_id=t.user_id WHERE u.branch_id=?', $branchParams, $branchTypes),
        'Pembayaran Menunggu' => metric($conn, "SELECT COUNT(*) total FROM payments p JOIN students s ON s.student_id=p.student_id WHERE p.status='Pending'" . ($branchId ? ' AND s.branch_id=?' : ''), $branchParams, $branchTypes),
    ];
} elseif ($role === 'teacher') {
    $stats = [
        'Kelas Diampu' => metric($conn, 'SELECT COUNT(*) total FROM classes c JOIN teachers t ON t.teacher_id=c.teacher_id WHERE t.user_id=?', [$_SESSION['user_id']], 'i'),
        'Siswa' => metric($conn, 'SELECT COUNT(DISTINCT e.student_id) total FROM enrollments e JOIN classes c ON c.class_id=e.class_id JOIN teachers t ON t.teacher_id=c.teacher_id WHERE t.user_id=?', [$_SESSION['user_id']], 'i'),
        'Nilai Rata-rata' => metric($conn, 'SELECT COALESCE(ROUND(AVG(g.final_score),1),0) total FROM grades g JOIN classes c ON c.class_id=g.class_id JOIN teachers t ON t.teacher_id=c.teacher_id WHERE t.user_id=?', [$_SESSION['user_id']], 'i'),
        'Materi' => metric($conn, 'SELECT COUNT(*) total FROM materials m JOIN classes c ON c.class_id=m.class_id JOIN teachers t ON t.teacher_id=c.teacher_id WHERE t.user_id=?', [$_SESSION['user_id']], 'i'),
    ];
} elseif ($role === 'student') {
    $student = fetch_one($conn, 'SELECT student_id FROM students WHERE user_id=?', [$_SESSION['user_id']], 'i');
    $studentId = (int) ($student['student_id'] ?? 0);
    $stats = [
        'Kelas Aktif' => metric($conn, "SELECT COUNT(*) total FROM enrollments WHERE student_id=? AND status='aktif'", [$studentId], 'i'),
        'Kehadiran' => metric($conn, "SELECT COALESCE(ROUND(100*SUM(status='Hadir')/NULLIF(COUNT(*),0),0),0) total FROM attendance WHERE student_id=?", [$studentId], 'i'),
        'Nilai Rata-rata' => metric($conn, 'SELECT COALESCE(ROUND(AVG(final_score),1),0) total FROM grades WHERE student_id=?', [$studentId], 'i'),
        'Pembayaran Terverifikasi' => metric($conn, "SELECT COUNT(*) total FROM payments WHERE student_id=? AND status='Verified'", [$studentId], 'i'),
    ];
} else {
    $stats = [
        'Pembayaran Menunggu' => metric($conn, "SELECT COUNT(*) total FROM payments WHERE status='Pending'"),
        'Pembayaran Diverifikasi' => metric($conn, "SELECT COUNT(*) total FROM payments WHERE status='Verified'"),
        'Total Transaksi' => metric($conn, 'SELECT COALESCE(SUM(amount),0) total FROM payments'),
    ];
}
?>
<div class="page-heading">
    <div>
        <p class="eyebrow">Dashboard</p>
        <h1>Selamat datang, <?= e($_SESSION['name']) ?></h1>
        <p class="muted">Ringkasan aktivitas <?= e(role_label($role)) ?>.</p>
    </div>
</div>
<div class="stats-grid">
    <?php foreach ($stats as $label => $value): ?>
        <article class="stat-card">
            <span><?= e($label) ?></span>
            <strong><?= e($value) ?></strong>
        </article>
    <?php endforeach; ?>
</div>
<section class="card">
    <h2>Akses Cepat</h2>
    <div class="quick-links">
        <?php if (in_array($role, ['admin', 'branch_manager'], true)): ?>
            <a href="modules.php?module=students">Kelola Siswa</a>
            <a href="modules.php?module=payments">Verifikasi Pembayaran</a>
        <?php endif; ?>
        <?php if (in_array($role, ['admin', 'branch_manager', 'teacher'], true)): ?>
            <a href="modules.php?module=classes">Kelola Kelas</a>
            <a href="modules.php?module=reports">Lihat Laporan</a>
        <?php endif; ?>
        <?php if ($role === 'teacher'): ?>
            <a href="modules.php?module=attendance">Input Presensi</a>
            <a href="modules.php?module=grades">Input Nilai</a>
            <a href="modules.php?module=materials">Upload Materi</a>
        <?php endif; ?>
        <?php if ($role === 'student'): ?>
            <a href="modules.php?module=grades">Nilai Saya</a>
            <a href="modules.php?module=materials">Materi Kelas</a>
            <a href="member_card.php">Kartu Member</a>
        <?php endif; ?>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
