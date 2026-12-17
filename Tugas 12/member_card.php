<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_role(['student', 'admin', 'branch_manager']);

$studentId = (int) ($_GET['student_id'] ?? 0);
if (current_role() === 'student') {
    $student = fetch_one($conn, 'SELECT student_id FROM students WHERE user_id=?', [$_SESSION['user_id']], 'i');
    $studentId = (int) ($student['student_id'] ?? 0);
}
$card = fetch_one($conn, 'SELECT mc.*,s.name,s.photo,s.registration_date,c.class_name,b.branch_name FROM member_cards mc JOIN students s ON s.student_id=mc.student_id LEFT JOIN classes c ON c.class_id=s.class_id LEFT JOIN branches b ON b.branch_id=s.branch_id WHERE mc.student_id=?', [$studentId], 'i');

require_once __DIR__ . '/includes/header.php';
if (!$card): ?>
    <div class="alert error">Kartu member belum tersedia. Pendaftaran harus diterima terlebih dahulu.</div>
<?php else: ?>
    <div class="page-heading"><div><p class="eyebrow">Identitas</p><h1>Kartu Member</h1></div><button class="btn primary" onclick="window.print()">Cetak Kartu</button></div>
    <section class="member-card">
        <div class="member-card-brand">BIMBINGKU</div>
        <?php if ($card['photo']): ?><img src="uploads/students/<?=e($card['photo'])?>" alt="Foto siswa"><?php endif; ?>
        <h2><?=e($card['name'])?></h2>
        <p>ID: <?=e($card['card_number'])?><br>Kelas: <?=e($card['class_name'])?><br>Cabang: <?=e($card['branch_name'])?><br>Bergabung: <?=e($card['registration_date'])?></p>
        <img class="qr" src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&amp;data=<?=rawurlencode($card['card_number'])?>" alt="QR Code">
    </section>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
