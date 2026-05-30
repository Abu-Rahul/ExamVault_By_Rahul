<?php
require_once '../includes/config.php';
requireAdmin();
$pageTitle = 'Dashboard';

$db = getDB();

$totalStudents = $db->query("SELECT COUNT(*) FROM students WHERE is_active=1")->fetch_row()[0];
$totalExams = $db->query("SELECT COUNT(*) FROM exams")->fetch_row()[0];
$totalQuestions = $db->query("SELECT COUNT(*) FROM questions")->fetch_row()[0];
$totalAttempts = $db->query("SELECT COUNT(*) FROM exam_attempts WHERE status='completed'")->fetch_row()[0];

$recentAttempts = $db->query("
    SELECT ea.*, s.full_name as student_name, e.exam_title, subj.subject_name
    FROM exam_attempts ea
    JOIN students s ON ea.student_id = s.id
    JOIN exams e ON ea.exam_id = e.id
    JOIN subjects subj ON e.subject_id = subj.id
    WHERE ea.status = 'completed'
    ORDER BY ea.end_time DESC LIMIT 8
")->fetch_all(MYSQLI_ASSOC);

$upcomingExams = $db->query("
    SELECT e.*, s.subject_name,
    (SELECT COUNT(*) FROM questions q WHERE q.exam_id = e.id) as qcount
    FROM exams e
    JOIN subjects s ON e.subject_id = s.id
    WHERE e.start_time >= NOW()
    ORDER BY e.start_time ASC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

include '../includes/admin_header.php';
?>
<div class="page-header">
    <div>
        <div class="page-title">Dashboard</div>
        <div class="page-subtitle">Welcome back, <?= htmlspecialchars($_SESSION['admin_name']) ?></div>
    </div>
    <div class="flex gap-10">
        <a href="<?= SITE_URL ?>/admin/exam_add.php" class="btn btn-primary">+ New Exam</a>
        <a href="<?= SITE_URL ?>/admin/students.php" class="btn btn-secondary">+ Add Student</a>
    </div>
</div>

<div class="page-body">
    <div class="stats-grid">
        <div class="stat-card blue">
            <div class="stat-icon">👥</div>
            <div class="stat-value"><?= $totalStudents ?></div>
            <div class="stat-label">Active Students</div>
        </div>
        <div class="stat-card purple">
            <div class="stat-icon">📝</div>
            <div class="stat-value"><?= $totalExams ?></div>
            <div class="stat-label">Total Exams</div>
        </div>
        <div class="stat-card green">
            <div class="stat-icon">❓</div>
            <div class="stat-value"><?= $totalQuestions ?></div>
            <div class="stat-label">Questions</div>
        </div>
        <div class="stat-card amber">
            <div class="stat-icon">🏆</div>
            <div class="stat-value"><?= $totalAttempts ?></div>
            <div class="stat-label">Exams Completed</div>
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <div class="card-title">🕐 Recent Exam Attempts</div>
            <?php if (empty($recentAttempts)): ?>
            <div class="empty-state"><div class="empty-icon">📭</div><div class="empty-text">No exam attempts yet</div></div>
            <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>Student</th><th>Exam</th><th>Score</th><th>Grade</th><th>Time</th></tr></thead>
                    <tbody>
                    <?php foreach($recentAttempts as $a): 
                        [$grade, $color] = getGrade($a['percentage']);
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($a['student_name']) ?></td>
                        <td><small><?= htmlspecialchars($a['exam_title']) ?></small></td>
                        <td><?= $a['total_marks_obtained'] ?>/<?= $a['total_marks'] ?></td>
                        <td><span class="badge" style="background:<?= $color ?>22;color:<?= $color ?>"><?= $grade ?></span></td>
                        <td style="color:var(--text-muted);font-size:12px"><?= timeAgo($a['end_time']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-title">📅 Upcoming Exams</div>
            <?php if (empty($upcomingExams)): ?>
            <div class="empty-state"><div class="empty-icon">📅</div><div class="empty-text">No upcoming exams scheduled</div></div>
            <?php else: ?>
            <?php foreach($upcomingExams as $ex): ?>
            <div style="padding:14px;background:var(--bg-secondary);border-radius:10px;border:1px solid var(--border);margin-bottom:10px">
                <div class="flex-between">
                    <div>
                        <div style="font-size:14px;font-weight:600"><?= htmlspecialchars($ex['exam_title']) ?></div>
                        <div style="font-size:12px;color:var(--text-muted)"><?= htmlspecialchars($ex['subject_name']) ?> · <?= $ex['qcount'] ?> questions</div>
                    </div>
                    <div style="text-align:right">
                        <div style="font-size:12px;color:var(--accent)"><?= date('M d', strtotime($ex['start_time'])) ?></div>
                        <div style="font-size:11px;color:var(--text-muted)"><?= date('h:i A', strtotime($ex['start_time'])) ?></div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
            <a href="<?= SITE_URL ?>/admin/exams.php" class="btn btn-secondary w-full" style="margin-top:10px;justify-content:center">View All Exams →</a>
        </div>
    </div>
</div>
<?php include '../includes/admin_footer.php'; ?>
