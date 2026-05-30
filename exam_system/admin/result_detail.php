<?php
require_once '../includes/config.php';
requireAdmin();
$pageTitle = 'Result Detail';
$db = getDB();

$attempt_id = (int)($_GET['attempt_id']??0);
if (!$attempt_id) redirect(SITE_URL . '/admin/results.php');

$attempt = $db->query("
    SELECT ea.*, s.full_name, s.student_id as sid, s.department, s.semester,
    e.exam_title, e.total_marks as exam_total, e.pass_marks, e.duration_minutes,
    subj.subject_name, subj.subject_code
    FROM exam_attempts ea
    JOIN students s ON ea.student_id = s.id
    JOIN exams e ON ea.exam_id = e.id
    JOIN subjects subj ON e.subject_id = subj.id
    WHERE ea.id = $attempt_id
")->fetch_assoc();

if (!$attempt) redirect(SITE_URL . '/admin/results.php');

$answers = $db->query("
    SELECT sa.*, q.question_text, q.question_type, q.option_a, q.option_b, q.option_c, q.option_d, q.correct_answer, q.explanation, q.marks
    FROM student_answers sa
    JOIN questions q ON sa.question_id = q.id
    WHERE sa.attempt_id = $attempt_id
    ORDER BY q.id
")->fetch_all(MYSQLI_ASSOC);

[$grade, $gcolor] = getGrade($attempt['percentage']);
$isPassed = $attempt['total_marks_obtained'] >= $attempt['pass_marks'];

include '../includes/admin_header.php';
?>
<div class="page-header">
    <div>
        <div class="page-title">Detailed Result</div>
        <div class="page-subtitle"><?= htmlspecialchars($attempt['full_name']) ?> — <?= htmlspecialchars($attempt['exam_title']) ?></div>
    </div>
    <a href="results.php" class="btn btn-secondary">← Back to Results</a>
</div>

<div class="page-body">
    <!-- Result Summary -->
    <div class="card mb-20">
        <div class="grid-3" style="grid-template-columns:auto 1fr auto">
            <div style="text-align:center;padding:20px">
                <div class="score-circle" style="--score-deg:<?= ($attempt['percentage']/100)*360 ?>deg;width:120px;height:120px">
                    <div class="score-inner" style="z-index:1">
                        <div style="font-size:24px;font-weight:800;font-family:var(--font-display)"><?= $attempt['percentage'] ?>%</div>
                        <div style="font-size:16px;color:<?= $gcolor ?>;font-weight:700"><?= $grade ?></div>
                    </div>
                </div>
            </div>
            <div style="padding:20px">
                <div style="font-size:20px;font-weight:700;margin-bottom:16px"><?= htmlspecialchars($attempt['full_name']) ?></div>
                <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:12px;font-size:13px">
                    <div><span style="color:var(--text-muted)">Student ID:</span> <?= htmlspecialchars($attempt['sid']) ?></div>
                    <div><span style="color:var(--text-muted)">Department:</span> <?= htmlspecialchars($attempt['department']) ?></div>
                    <div><span style="color:var(--text-muted)">Subject:</span> <?= htmlspecialchars($attempt['subject_code']) ?> - <?= htmlspecialchars($attempt['subject_name']) ?></div>
                    <div><span style="color:var(--text-muted)">Score:</span> <strong><?= $attempt['total_marks_obtained'] ?> / <?= $attempt['exam_total'] ?></strong></div>
                    <div><span style="color:var(--text-muted)">Date:</span> <?= $attempt['end_time'] ? date('M d, Y H:i', strtotime($attempt['end_time'])) : '—' ?></div>
                    <div><span style="color:var(--text-muted)">Status:</span> 
                        <span style="color:<?= $isPassed?'var(--success)':'var(--danger)' ?>;font-weight:600">
                            <?= $isPassed ? '✅ PASSED' : '❌ FAILED' ?>
                        </span>
                    </div>
                </div>
            </div>
            <div style="padding:20px;text-align:right">
                <div style="font-size:48px;margin-bottom:8px"><?= $isPassed ? '🏆' : '📚' ?></div>
                <div style="font-size:13px;color:var(--text-muted)">Pass marks: <?= $attempt['pass_marks'] ?></div>
                <div style="font-size:13px;color:var(--text-muted)"><?= count($answers) ?> questions answered</div>
            </div>
        </div>
    </div>

    <!-- Answers Review -->
    <div class="card">
        <div class="card-title">📋 Question-by-Question Review</div>
        <?php foreach($answers as $i => $ans): ?>
        <div style="background:var(--bg-secondary);border:1px solid <?= $ans['is_correct'] ? 'rgba(16,185,129,0.3)' : 'rgba(239,68,68,0.3)' ?>;border-radius:12px;padding:20px;margin-bottom:14px">
            <div class="flex-between" style="margin-bottom:12px">
                <span class="badge badge-info">Q<?= $i+1 ?></span>
                <div class="flex gap-10">
                    <span class="badge badge-purple"><?= $ans['marks'] ?> mark<?= $ans['marks']>1?'s':'' ?></span>
                    <?php if ($ans['is_correct']): ?>
                    <span class="badge badge-success">✅ Correct</span>
                    <?php else: ?>
                    <span class="badge badge-danger">❌ Wrong</span>
                    <?php endif; ?>
                </div>
            </div>
            <div style="font-size:15px;font-weight:500;margin-bottom:16px"><?= htmlspecialchars($ans['question_text']) ?></div>
            <?php if ($ans['question_type'] === 'mcq'): ?>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <?php foreach(['A','B','C','D'] as $opt): 
                $key = 'option_' . strtolower($opt);
                if (empty($ans[$key])) continue;
                $isCorrect = $ans['correct_answer'] === $opt;
                $isSelected = $ans['selected_answer'] === $opt;
            ?>
            <div style="padding:10px 14px;border-radius:8px;font-size:13px;border:1px solid <?= $isCorrect ? 'rgba(16,185,129,0.5)' : ($isSelected && !$isCorrect ? 'rgba(239,68,68,0.5)' : 'var(--border)') ?>;background:<?= $isCorrect ? 'rgba(16,185,129,0.1)' : ($isSelected && !$isCorrect ? 'rgba(239,68,68,0.1)' : 'transparent') ?>">
                <strong><?= $opt ?>:</strong> <?= htmlspecialchars($ans[$key]) ?>
                <?= $isCorrect ? ' ✅' : '' ?>
                <?= ($isSelected && !$isCorrect) ? ' ← your answer' : '' ?>
            </div>
            <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div style="font-size:13px">
                <span style="color:var(--text-muted)">Your answer:</span> <strong><?= htmlspecialchars($ans['selected_answer']??'Not answered') ?></strong>
                &nbsp;|&nbsp;
                <span style="color:var(--success)">Correct:</span> <strong style="color:var(--success)"><?= htmlspecialchars($ans['correct_answer']) ?></strong>
            </div>
            <?php endif; ?>
            <?php if (!empty($ans['explanation'])): ?>
            <div style="margin-top:12px;padding:12px;background:rgba(79,142,247,0.08);border-radius:8px;border-left:3px solid var(--accent)">
                <div style="font-size:11px;color:var(--accent);text-transform:uppercase;letter-spacing:1px;margin-bottom:4px;font-family:var(--font-mono)">Explanation</div>
                <div style="font-size:13px;color:var(--text-secondary)"><?= htmlspecialchars($ans['explanation']) ?></div>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php include '../includes/admin_footer.php'; ?>
