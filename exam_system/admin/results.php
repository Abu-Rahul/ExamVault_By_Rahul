<?php
require_once '../includes/config.php';
requireAdmin();
$pageTitle = 'Results & Reports';
$db = getDB();

$exam_filter = (int)($_GET['exam_id']??0);
$where = $exam_filter ? "WHERE ea.exam_id=$exam_filter" : '';

$results = $db->query("
    SELECT ea.*, s.full_name, s.student_id as sid, s.department,
    e.exam_title, e.total_marks as exam_total, e.pass_marks,
    subj.subject_name,
    (SELECT COUNT(*) FROM student_answers sa WHERE sa.attempt_id=ea.id AND sa.is_correct=1) as correct_answers,
    (SELECT COUNT(*) FROM student_answers sa WHERE sa.attempt_id=ea.id) as answered_count
    FROM exam_attempts ea
    JOIN students s ON ea.student_id = s.id
    JOIN exams e ON ea.exam_id = e.id
    JOIN subjects subj ON e.subject_id = subj.id
    $where
    ORDER BY ea.end_time DESC
")->fetch_all(MYSQLI_ASSOC);

$exams = $db->query("SELECT id, exam_title FROM exams ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);

// Stats
$passed = count(array_filter($results, fn($r) => $r['total_marks_obtained'] >= $r['pass_marks']));
$failed = count($results) - $passed;
$avgScore = count($results) ? round(array_sum(array_column($results, 'percentage')) / count($results), 1) : 0;

include '../includes/admin_header.php';
?>
<div class="page-header">
    <div>
        <div class="page-title">Results & Reports</div>
        <div class="page-subtitle">View and analyze exam performance</div>
    </div>
</div>

<div class="page-body">
    <!-- Filter -->
    <div class="card mb-20">
        <form method="GET" class="flex gap-10" style="align-items:flex-end">
            <div style="flex:1">
                <label class="form-label">Filter by Exam</label>
                <select name="exam_id" class="form-control">
                    <option value="">— All Exams —</option>
                    <?php foreach($exams as $ex): ?>
                    <option value="<?= $ex['id'] ?>" <?= $exam_filter==$ex['id']?'selected':'' ?>><?= htmlspecialchars($ex['exam_title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Filter</button>
            <?php if ($exam_filter): ?><a href="results.php" class="btn btn-secondary">Clear</a><?php endif; ?>
        </form>
    </div>

    <!-- Summary Stats -->
    <div class="stats-grid" style="grid-template-columns:repeat(4,1fr)">
        <div class="stat-card blue"><div class="stat-icon">📊</div><div class="stat-value"><?= count($results) ?></div><div class="stat-label">Total Attempts</div></div>
        <div class="stat-card green"><div class="stat-icon">✅</div><div class="stat-value"><?= $passed ?></div><div class="stat-label">Passed</div></div>
        <div class="stat-card amber"><div class="stat-icon">❌</div><div class="stat-value"><?= $failed ?></div><div class="stat-label">Failed</div></div>
        <div class="stat-card purple"><div class="stat-icon">📈</div><div class="stat-value"><?= $avgScore ?>%</div><div class="stat-label">Avg Score</div></div>
    </div>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr><th>#</th><th>Student</th><th>Exam</th><th>Score</th><th>Percentage</th><th>Grade</th><th>Status</th><th>Correct/Total</th><th>Date</th><th>Detail</th></tr>
            </thead>
            <tbody>
            <?php if (empty($results)): ?>
            <tr><td colspan="10" style="text-align:center;padding:40px;color:var(--text-muted)">No results found</td></tr>
            <?php else: ?>
            <?php foreach($results as $i => $r):
                [$grade, $color] = getGrade($r['percentage']);
                $isPassed = $r['total_marks_obtained'] >= $r['pass_marks'];
            ?>
            <tr>
                <td style="color:var(--text-muted)"><?= $i+1 ?></td>
                <td>
                    <div style="font-weight:600"><?= htmlspecialchars($r['full_name']) ?></div>
                    <div style="font-size:11px;color:var(--text-muted)"><?= htmlspecialchars($r['sid']) ?> · <?= htmlspecialchars($r['department']) ?></div>
                </td>
                <td>
                    <div style="font-size:13px"><?= htmlspecialchars($r['exam_title']) ?></div>
                    <div style="font-size:11px;color:var(--text-muted)"><?= htmlspecialchars($r['subject_name']) ?></div>
                </td>
                <td style="font-weight:700"><?= $r['total_marks_obtained'] ?> / <?= $r['exam_total'] ?></td>
                <td>
                    <div style="display:flex;align-items:center;gap:8px">
                        <div style="flex:1;height:6px;background:var(--bg-secondary);border-radius:3px;overflow:hidden">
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
                </td>
                <td style="font-family:var(--font-mono);font-size:13px"><?= $r['correct_answers'] ?> / <?= $r['answered_count'] ?></td>
                <td style="font-size:12px;color:var(--text-muted)"><?= $r['end_time'] ? date('M d, Y H:i', strtotime($r['end_time'])) : '—' ?></td>
                <td><a href="result_detail.php?attempt_id=<?= $r['id'] ?>" class="btn btn-secondary btn-sm">View →</a></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include '../includes/admin_footer.php'; ?>
