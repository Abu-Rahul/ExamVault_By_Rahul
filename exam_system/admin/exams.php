<?php
require_once '../includes/config.php';
requireAdmin();
$pageTitle = 'Exams';
$db = getDB();

$msg = '';
if (isset($_GET['delete'])) {
    $db->query("DELETE FROM exams WHERE id=".(int)$_GET['delete']);
    $msg = 'Exam deleted.';
}

if (isset($_GET['toggle_publish'])) {
    $eid = (int)$_GET['toggle_publish'];
    $db->query("UPDATE exams SET is_published = NOT is_published WHERE id=$eid");
    $msg = 'Exam status updated.';
}

$exams = $db->query("
    SELECT e.*, s.subject_name, s.subject_code,
    (SELECT COUNT(*) FROM questions q WHERE q.exam_id = e.id) as qcount,
    (SELECT COUNT(*) FROM exam_attempts ea WHERE ea.exam_id = e.id AND ea.status='completed') as attempts
    FROM exams e
    JOIN subjects s ON e.subject_id = s.id
    ORDER BY e.created_at DESC
")->fetch_all(MYSQLI_ASSOC);

include '../includes/admin_header.php';
?>
<div class="page-header">
    <div>
        <div class="page-title">Exams</div>
        <div class="page-subtitle">Create and manage exams</div>
    </div>
    <a href="exam_add.php" class="btn btn-primary">+ Create Exam</a>
</div>

<div class="page-body">
    <?php if ($msg): ?><div class="alert alert-success">✅ <?= $msg ?></div><?php endif; ?>

    <?php if (empty($exams)): ?>
    <div class="card">
        <div class="empty-state">
            <div class="empty-icon">📝</div>
            <div class="empty-text">No exams created yet. <a href="exam_add.php" style="color:var(--accent)">Create your first exam →</a></div>
        </div>
    </div>
    <?php else: ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Exam Title</th>
                    <th>Subject</th>
                    <th>Duration</th>
                    <th>Questions</th>
                    <th>Marks</th>
                    <th>Schedule</th>
                    <th>Status</th>
                    <th>Attempts</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach($exams as $ex): 
                $now = time();
                $start = strtotime($ex['start_time']);
                $end = strtotime($ex['end_time']);
                if ($now < $start) $timeStatus = 'upcoming';
                elseif ($now > $end) $timeStatus = 'ended';
                else $timeStatus = 'live';
            ?>
            <tr>
                <td>
                    <div style="font-weight:600"><?= htmlspecialchars($ex['exam_title']) ?></div>
                    <?php if ($ex['qcount'] < 1): ?>
                    <small style="color:var(--warning)">⚠️ No questions added</small>
                    <?php endif; ?>
                </td>
                <td>
                    <span class="badge badge-info"><?= htmlspecialchars($ex['subject_code']) ?></span><br>
                    <small style="color:var(--text-muted)"><?= htmlspecialchars($ex['subject_name']) ?></small>
                </td>
                <td><?= $ex['duration_minutes'] ?> min</td>
                <td><?= $ex['qcount'] ?></td>
                <td><?= $ex['total_marks'] ?> / Pass: <?= $ex['pass_marks'] ?></td>
                <td style="font-size:12px">
                    <div style="color:var(--text-muted)"><?= date('M d, Y', strtotime($ex['start_time'])) ?></div>
                    <div style="color:var(--text-muted)"><?= date('h:i A', strtotime($ex['start_time'])) ?> – <?= date('h:i A', strtotime($ex['end_time'])) ?></div>
                </td>
                <td>
                    <?php if ($timeStatus === 'live'): ?>
                    <span class="badge badge-success">🟢 Live</span>
                    <?php elseif ($timeStatus === 'upcoming'): ?>
                    <span class="badge badge-warning">🕐 Upcoming</span>
                    <?php else: ?>
                    <span class="badge badge-danger">⏹ Ended</span>
                    <?php endif; ?>
                    <br>
                    <?php if ($ex['is_published']): ?>
                    <span class="badge badge-info" style="margin-top:4px">Published</span>
                    <?php else: ?>
                    <span class="badge" style="background:rgba(100,100,100,0.2);color:#666;margin-top:4px">Draft</span>
                    <?php endif; ?>
                </td>
                <td><?= $ex['attempts'] ?></td>
                <td>
                    <div class="flex gap-10">
                        <a href="exam_edit.php?id=<?= $ex['id'] ?>" class="btn btn-secondary btn-sm">✏️</a>
                        <a href="questions.php?exam_id=<?= $ex['id'] ?>" class="btn btn-secondary btn-sm">❓ Qs</a>
                        <a href="?toggle_publish=<?= $ex['id'] ?>" class="btn btn-warning btn-sm"><?= $ex['is_published'] ? '🔒' : '🌐' ?></a>
                        <a href="?delete=<?= $ex['id'] ?>" class="btn btn-danger btn-sm" data-confirm="Delete this exam? All questions and results will be lost.">🗑️</a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?php include '../includes/admin_footer.php'; ?>
