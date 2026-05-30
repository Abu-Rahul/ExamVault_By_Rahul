<?php
require_once '../includes/config.php';
requireStudent();
$pageTitle = 'My Results';
$db = getDB();

$sid = $_SESSION['student_id'];

$results = $db->query("
    SELECT ea.*, e.exam_title, e.total_marks as exam_total, e.pass_marks,
    s.subject_name, s.subject_code,
    (SELECT COUNT(*) FROM student_answers sa WHERE sa.attempt_id=ea.id AND sa.is_correct=1) as correct,
    (SELECT COUNT(*) FROM student_answers sa WHERE sa.attempt_id=ea.id) as total_answered
    FROM exam_attempts ea
    JOIN exams e ON ea.exam_id = e.id
    JOIN subjects s ON e.subject_id = s.id
    WHERE ea.student_id=$sid AND ea.status IN ('completed','timed_out')
    ORDER BY ea.end_time DESC
")->fetch_all(MYSQLI_ASSOC);

$avgScore = count($results) ? round(array_sum(array_column($results, 'percentage')) / count($results), 1) : 0;
$passed = count(array_filter($results, fn($r) => $r['total_marks_obtained'] >= $r['pass_marks']));

include '../includes/student_header.php';
?>
<div class="page-header">
    <div>
        <div class="page-title">My Results</div>
        <div class="page-subtitle">Your exam history and performance</div>
    </div>
</div>

<div class="page-body">
    <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:28px">
        <div class="stat-card blue"><div class="stat-icon">📊</div><div class="stat-value"><?= count($results) ?></div><div class="stat-label">Exams Taken</div></div>
        <div class="stat-card green"><div class="stat-icon">✅</div><div class="stat-value"><?= $passed ?></div><div class="stat-label">Passed</div></div>
        <div class="stat-card purple"><div class="stat-icon">📈</div><div class="stat-value"><?= $avgScore ?>%</div><div class="stat-label">Avg Score</div></div>
    </div>

    <?php if (empty($results)): ?>
    <div class="card">
        <div class="empty-state">
            <div class="empty-icon">🏆</div>
            <div class="empty-text">No exam results yet. Take an exam to see your results here.</div>
        </div>
    </div>
    <?php else: ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr><th>#</th><th>Exam</th><th>Subject</th><th>Score</th><th>Percentage</th><th>Grade</th><th>Status</th><th>Correct/Total</th><th>Date</th><th>Detail</th></tr>
            </thead>
            <tbody>
            <?php foreach($results as $i => $r):
                [$grade, $color] = getGrade($r['percentage']);
                $isPassed = $r['total_marks_obtained'] >= $r['pass_marks'];
            ?>
            <tr>
                <td style="color:var(--text-muted)"><?= $i+1 ?></td>
                <td style="font-weight:600"><?= htmlspecialchars($r['exam_title']) ?></td>
                <td><span class="badge badge-info"><?= htmlspecialchars($r['subject_code']) ?></span></td>
                <td><strong><?= $r['total_marks_obtained'] ?> / <?= $r['exam_total'] ?></strong></td>
                <td>
                    <div style="display:flex;align-items:center;gap:8px">
                        <div style="width:80px;height:6px;background:var(--bg-secondary);border-radius:3px;overflow:hidden">
                            <div style="width:<?= $r['percentage'] ?>%;height:100%;background:<?= $color ?>;border-radius:3px"></div>
                        </div>
                        <span style="font-size:12px;font-family:var(--font-mono)"><?= $r['percentage'] ?>%</span>
                    </div>
                </td>
                <td><span class="badge" style="background:<?= $color ?>22;color:<?= $color ?>"><?= $grade ?></span></td>
                <td>
                    <?php if ($isPassed): ?>
                    <span class="badge badge-success">Passed</span>
                    <?php else: ?>
                    <span class="badge badge-danger">Failed</span>
                    <?php endif; ?>
                    <?php if ($r['status']==='timed_out'): ?>
                    <span class="badge badge-warning" style="margin-left:4px">Timed Out</span>
                    <?php endif; ?>
                </td>
                <td style="font-family:var(--font-mono);font-size:13px"><?= $r['correct'] ?>/<?= $r['total_answered'] ?></td>
                <td style="font-size:12px;color:var(--text-muted)"><?= $r['end_time'] ? date('M d, Y', strtotime($r['end_time'])) : '—' ?></td>
                <td><a href="result.php?attempt_id=<?= $r['id'] ?>" class="btn btn-primary btn-sm">View →</a></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?php include '../includes/student_footer.php'; ?>
