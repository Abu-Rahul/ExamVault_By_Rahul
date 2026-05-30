<?php
require_once '../includes/config.php';
requireStudent();
$pageTitle = 'Dashboard';
$db = getDB();

$sid = $_SESSION['student_id'];

$completedExams = $db->query("SELECT COUNT(*) FROM exam_attempts WHERE student_id=$sid AND status='completed'")->fetch_row()[0];
$availableExams = $db->query("
    SELECT COUNT(*) FROM exams e
    JOIN enrollments en ON e.id = en.exam_id
    WHERE en.student_id=$sid AND e.is_published=1 AND e.start_time <= NOW() AND e.end_time >= NOW()
")->fetch_row()[0];
$avgScore = $db->query("SELECT AVG(percentage) FROM exam_attempts WHERE student_id=$sid AND status='completed'")->fetch_row()[0];
$avgScore = $avgScore ? round($avgScore, 1) : 0;

$recentResults = $db->query("
    SELECT ea.*, e.exam_title, subj.subject_name
    FROM exam_attempts ea
    JOIN exams e ON ea.exam_id = e.id
    JOIN subjects subj ON e.subject_id = subj.id
    WHERE ea.student_id=$sid AND ea.status='completed'
    ORDER BY ea.end_time DESC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

$upcoming = $db->query("
    SELECT e.*, s.subject_name,
    (SELECT COUNT(*) FROM questions q WHERE q.exam_id=e.id) as qcount
    FROM exams e
    JOIN subjects s ON e.subject_id=s.id
    JOIN enrollments en ON e.id=en.exam_id
    WHERE en.student_id=$sid AND e.is_published=1 AND e.end_time >= NOW()
    ORDER BY e.start_time ASC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

$notifications = $db->query("
    SELECT * FROM notifications
    WHERE target='all' OR (target='specific' AND target_student_id=$sid)
    ORDER BY created_at DESC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

include '../includes/student_header.php';
?>
<div class="page-header">
    <div>
        <div class="page-title">Welcome, <?= htmlspecialchars($_SESSION['student_name']) ?> 👋</div>
        <div class="page-subtitle">ID: <?= htmlspecialchars($_SESSION['student_sid']) ?> · <?= htmlspecialchars($_SESSION['student_dept']) ?></div>
    </div>
    <a href="available_exams.php" class="btn btn-primary">📝 Take an Exam</a>
</div>

<div class="page-body">
    <div class="stats-grid">
        <div class="stat-card blue">
            <div class="stat-icon">📝</div>
            <div class="stat-value"><?= $completedExams ?></div>
            <div class="stat-label">Exams Taken</div>
        </div>
        <div class="stat-card green">
            <div class="stat-icon">🟢</div>
            <div class="stat-value"><?= $availableExams ?></div>
            <div class="stat-label">Available Now</div>
        </div>
        <div class="stat-card purple">
            <div class="stat-icon">📈</div>
            <div class="stat-value"><?= $avgScore ?>%</div>
            <div class="stat-label">Avg Score</div>
        </div>
    </div>

    <div class="grid-2">
        <div>
            <!-- Recent Results -->
            <div class="card mb-20">
                <div class="card-title">🏆 Recent Results</div>
                <?php if (empty($recentResults)): ?>
                <div class="empty-state"><div class="empty-icon">🏆</div><div class="empty-text">No exams taken yet</div></div>
                <?php else: ?>
                <?php foreach($recentResults as $r):
                    [$grade, $color] = getGrade($r['percentage']);
                    $passed = $r['total_marks_obtained'] >= $db->query("SELECT pass_marks FROM exams WHERE id=".$r['exam_id'])->fetch_row()[0];
                ?>
                <div style="display:flex;align-items:center;justify-content:space-between;padding:12px;background:var(--bg-secondary);border-radius:10px;border:1px solid var(--border);margin-bottom:10px">
                    <div>
                        <div style="font-size:14px;font-weight:600"><?= htmlspecialchars($r['exam_title']) ?></div>
                        <div style="font-size:12px;color:var(--text-muted)"><?= htmlspecialchars($r['subject_name']) ?></div>
                    </div>
                    <div style="text-align:right">
                        <div style="font-family:var(--font-mono);font-weight:700;color:<?= $color ?>"><?= $r['percentage'] ?>%</div>
                        <span class="badge" style="background:<?= $color ?>22;color:<?= $color ?>"><?= $grade ?></span>
                    </div>
                    <a href="result.php?attempt_id=<?= $r['id'] ?>" class="btn btn-secondary btn-sm">View</a>
                </div>
                <?php endforeach; ?>
                <a href="my_results.php" class="btn btn-secondary w-full" style="justify-content:center;margin-top:10px">View All Results →</a>
                <?php endif; ?>
            </div>

            <!-- Upcoming Exams -->
            <div class="card">
                <div class="card-title">📅 Your Enrolled Exams</div>
                <?php if (empty($upcoming)): ?>
                <div class="empty-state"><div class="empty-icon">📅</div><div class="empty-text">No exams enrolled</div></div>
                <?php else: ?>
                <?php foreach($upcoming as $ex):
                    $now = time();
                    $start = strtotime($ex['start_time']);
                    $end = strtotime($ex['end_time']);
                    $isLive = $now >= $start && $now <= $end;
                    $isUpcoming = $now < $start;
                ?>
                <div style="padding:14px;background:var(--bg-secondary);border-radius:10px;border:1px solid <?= $isLive?'rgba(16,185,129,0.3)':'var(--border)' ?>;margin-bottom:10px">
                    <div class="flex-between">
                        <div>
                            <div style="font-size:14px;font-weight:600"><?= htmlspecialchars($ex['exam_title']) ?></div>
                            <div style="font-size:12px;color:var(--text-muted)"><?= htmlspecialchars($ex['subject_name']) ?> · <?= $ex['qcount'] ?> questions · <?= $ex['duration_minutes'] ?>min</div>
                        </div>
                        <?php if ($isLive): ?>
                        <a href="exam.php?exam_id=<?= $ex['id'] ?>" class="btn btn-success btn-sm">Start Now →</a>
                        <?php elseif ($isUpcoming): ?>
                        <span style="font-size:12px;color:var(--warning)"><?= date('M d, h:i A', $start) ?></span>
                        <?php else: ?>
                        <span class="badge badge-danger">Ended</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Notifications -->
        <div class="card">
            <div class="card-title">🔔 Announcements</div>
            <?php if (empty($notifications)): ?>
            <div class="empty-state"><div class="empty-icon">🔔</div><div class="empty-text">No announcements</div></div>
            <?php else: ?>
            <?php foreach($notifications as $n): ?>
            <div style="padding:14px;background:var(--bg-secondary);border-radius:10px;border:1px solid var(--border);margin-bottom:10px;border-left:3px solid var(--accent)">
                <div style="font-size:14px;font-weight:600;margin-bottom:6px"><?= htmlspecialchars($n['title']) ?></div>
                <div style="font-size:13px;color:var(--text-secondary)"><?= htmlspecialchars($n['message']) ?></div>
                <div style="font-size:11px;color:var(--text-muted);margin-top:8px"><?= timeAgo($n['created_at']) ?></div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include '../includes/student_footer.php'; ?>
