<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
$type = (string) ($_GET['type'] ?? '');
$id = (int) ($_GET['id'] ?? 0);

if ($type === 'material') {
    $row = fetch_one($conn, 'SELECT m.file_path,c.branch_id,c.teacher_id FROM materials m JOIN classes c ON c.class_id=m.class_id WHERE m.material_id=?', [$id], 'i');
    if (current_role() === 'student') {
        $student = fetch_one($conn, 'SELECT student_id FROM students WHERE user_id=?', [$_SESSION['user_id']], 'i');
        $enrolled = fetch_one($conn, 'SELECT 1 AS ok FROM enrollments e JOIN materials m ON m.class_id=e.class_id WHERE e.student_id=? AND m.material_id=?', [$student['student_id'] ?? 0, $id], 'ii');
        if (!$enrolled) {
            http_response_code(403);
            exit('Anda tidak terdaftar pada kelas materi ini.');
        }
    } elseif (current_role() === 'teacher') {
        $teacher = fetch_one($conn, 'SELECT teacher_id FROM teachers WHERE user_id=?', [$_SESSION['user_id']], 'i');
        if (($row['teacher_id'] ?? 0) !== (int) ($teacher['teacher_id'] ?? 0)) {
            http_response_code(403);
            exit('Anda tidak mengampu kelas materi ini.');
        }
    } elseif (current_role() === 'branch_manager' && ($row['branch_id'] ?? 0) !== (int) ($_SESSION['branch_id'] ?? 0)) {
        http_response_code(403);
        exit('Materi berada di luar cabang Anda.');
    }
    $path = __DIR__ . '/uploads/materials/' . ($row['file_path'] ?? '');
} elseif ($type === 'payment') {
    require_role(['admin', 'branch_manager', 'finance']);
    $row = fetch_one($conn, 'SELECT proof_file FROM payments WHERE payment_id=?', [$id], 'i');
    $path = __DIR__ . '/uploads/payments/' . ($row['proof_file'] ?? '');
} else {
    http_response_code(404);
    exit('Jenis file tidak valid.');
}

if (!$row || !is_file($path)) {
    http_response_code(404);
    exit('File tidak ditemukan.');
}
header('Content-Type: ' . (mime_content_type($path) ?: 'application/octet-stream'));
header('Content-Disposition: attachment; filename="' . basename($path) . '"');
readfile($path);
