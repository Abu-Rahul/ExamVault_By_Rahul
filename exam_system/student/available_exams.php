<?php
require_once '../includes/config.php';
requireStudent();
$pageTitle = 'Available Exams';
$db = getDB();

$sid = $_SESSION['student_id'];

$exams = $db->query("
    SELECT e.*, s.subject_name, s.subject_code,
    (SELECT COUNT(*) FROM questions q WHERE q.exam_id=e.id) as qcount,
    (SELECT COUNT(*) FROM exam_attempts ea WHERE ea.student_id=$sid AND ea.exam_id=e.id AND ea.status='completed') as attempts_done
    FROM exams e
    JOIN subjects s ON e.subject_id=s.id
    JOIN enrollments en ON e.id=en.exam_id
    WHERE en.student_id=$sid AND e.is_published=1
    ORDER BY e.start_time DESC
")->fetch_all(MYSQLI_ASSOC);

include '../includes/student_header.php';
?>
<div class="page-header">
    <div>
        <div class="page-title">Available Exams</div>
        <div class="page-subtitle">Exams you are enrolled in</div>
    </div>
</div>

<div class="page-body">
    <?php if (empty($exams)): ?>
    <div class="card">
        <div class="empty-state">
            <div class="empty-icon">📝</div>
            <div class="empty-text">You haven't been enrolled in any exams yet.<br>Please contact your admin.</div>
        </div>
    </div>
    <?php else: ?>
    <?php
    $now = time();
    $liveExams = array_filter($exams, fn($e) => $now >= strtotime($e['start_time']) && $now <= strtotime($e['end_time']));
    $upcomingExams = array_filter($exams, fn($e) => $now < strtotime($e['start_time']));
    $endedExams = array_filter($exams, fn($e) => $now > strtotime($e['end_time']));
    ?>

    <?php if (!empty($liveExams)): ?>
    <div style="margin-bottom:8px">
        <h3 style="font-family:var(--font-display);color:var(--success);margin-bottom:12px">🟢 Live Now</h3>
    </div>
    <?php foreach($liveExams as $ex): ?>
    <?php include '_exam_card.php'; ?>
    <?php endforeach; ?>
    <?php endif; ?>

    <?php if (!empty($upcomingExams)): ?>
    <div style="margin:20px 0 8px">
        <h3 style="font-family:var(--font-display);color:var(--warning);margin-bottom:12px">🕐 Upcoming</h3>
    </div>
    <?php foreach($upcomingExams as $ex): ?>
    <?php include '_exam_card.php'; ?>
    <?php endforeach; ?>
    <?php endif; ?>

    <?php if (!empty($endedExams)): ?>
    <div style="margin:20px 0 8px">
        <h3 style="font-family:var(--font-display);color:var(--text-muted);margin-bottom:12px">⏹ Ended</h3>
    </div>
    <?php foreach($endedExams as $ex): ?>
    <?php include '_exam_card.php'; ?>
    <?php endforeach; ?>
    <?php endif; ?>

    <?php endif; ?>
</div>
<?php include '../includes/student_footer.php'; ?>
