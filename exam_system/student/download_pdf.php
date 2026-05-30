<?php
require_once '../includes/config.php';
requireStudent();
$db = getDB();

$attempt_id = (int)($_GET['attempt_id'] ?? 0);
$sid        = $_SESSION['student_id'];

if (!$attempt_id) redirect(SITE_URL . '/student/my_results.php');

// Load attempt + exam + subject
$attempt = $db->query("
    SELECT ea.*, e.exam_title, e.total_marks AS exam_total, e.pass_marks,
           e.duration_minutes, e.show_result_immediately,
           s.subject_name, s.subject_code,
           st.full_name, st.student_id AS sid, st.department, st.semester
    FROM   exam_attempts ea
    JOIN   exams    e  ON ea.exam_id    = e.id
    JOIN   subjects s  ON e.subject_id  = s.id
    JOIN   students st ON ea.student_id = st.id
    WHERE  ea.id = $attempt_id AND ea.student_id = $sid
    LIMIT  1
")->fetch_assoc();

if (!$attempt) redirect(SITE_URL . '/student/my_results.php');

// Load answers
$answers = $db->query("
    SELECT sa.selected_answer, sa.is_correct, sa.marks_obtained,
           q.question_text, q.question_type,
           q.option_a, q.option_b, q.option_c, q.option_d,
           q.correct_answer, q.explanation, q.marks
    FROM   student_answers sa
    JOIN   questions q ON sa.question_id = q.id
    WHERE  sa.attempt_id = $attempt_id
    ORDER  BY q.id ASC
")->fetch_all(MYSQLI_ASSOC);

[$grade, $gcolor] = getGrade($attempt['percentage']);
$isPassed = (int)$attempt['total_marks_obtained'] >= (int)$attempt['pass_marks'];

$correctCount = count(array_filter($answers, fn($a) => $a['is_correct']));
$wrongCount   = count($answers) - $correctCount;

// Duration
$durationTaken = '—';
if ($attempt['end_time'] && $attempt['start_time']) {
    $secs = max(0, strtotime($attempt['end_time']) - strtotime($attempt['start_time']));
    $durationTaken = sprintf('%02d:%02d', floor($secs/60), $secs % 60);
}

$examDate = $attempt['end_time'] ? date('d M Y, h:i A', strtotime($attempt['end_time'])) : date('d M Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Answer Sheet — <?= htmlspecialchars($attempt['exam_title']) ?></title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap');

* { margin:0; padding:0; box-sizing:border-box; }

body {
    font-family: 'Inter', sans-serif;
    background: #f1f5f9;
    color: #1e293b;
}

.print-btn {
    position: fixed;
    top: 20px; right: 20px;
    background: #4f8ef7;
    color: white;
    border: none;
    padding: 12px 24px;
    border-radius: 10px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    z-index: 999;
    box-shadow: 0 4px 15px rgba(79,142,247,0.4);
    font-family: 'Inter', sans-serif;
}
.print-btn:hover { background: #3b7de8; }

.page {
    max-width: 800px;
    margin: 20px auto;
    background: white;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 30px rgba(0,0,0,0.1);
}

/* Header */
.header {
    background: linear-gradient(135deg, #0f1628, #1a2338);
    padding: 32px 36px;
    color: white;
}

.header-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 24px;
}

.site-name {
    font-size: 26px;
    font-weight: 800;
    background: linear-gradient(135deg, #4f8ef7, #7c3aed);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.site-owner {
    font-size: 11px;
    color: #8892b0;
    margin-top: 3px;
    font-family: 'JetBrains Mono', monospace;
}

.doc-label {
    background: rgba(79,142,247,0.2);
    border: 1px solid rgba(79,142,247,0.4);
    color: #4f8ef7;
    padding: 6px 14px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    font-family: 'JetBrains Mono', monospace;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.exam-title {
    font-size: 20px;
    font-weight: 700;
    margin-bottom: 6px;
}

.exam-sub {
    font-size: 13px;
    color: #8892b0;
}

/* Score section */
.score-section {
    padding: 24px 36px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}

.score-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 20px;
}

.score-box {
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 14px;
    text-align: center;
}

.score-val {
    font-size: 24px;
    font-weight: 800;
    font-family: 'JetBrains Mono', monospace;
    color: #1e293b;
}

.score-lbl {
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: #94a3b8;
    margin-top: 3px;
}

.student-info {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}

.info-row {
    display: flex;
    gap: 8px;
    font-size: 13px;
}

.info-label { color: #64748b; min-width: 100px; }
.info-value { font-weight: 600; color: #1e293b; }

.result-badge {
    display: inline-block;
    padding: 6px 18px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 16px;
}
.pass { background: #dcfce7; color: #166534; }
.fail { background: #fee2e2; color: #991b1b; }

/* Questions */
.questions-section { padding: 24px 36px; }

.section-title {
    font-size: 14px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    color: #64748b;
    margin-bottom: 16px;
    padding-bottom: 8px;
    border-bottom: 2px solid #e2e8f0;
    font-family: 'JetBrains Mono', monospace;
}

.question-block {
    margin-bottom: 16px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    overflow: hidden;
}

.question-block.correct { border-left: 4px solid #22c55e; }
.question-block.wrong   { border-left: 4px solid #ef4444; }

.q-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 16px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}

.q-num {
    font-size: 11px;
    font-weight: 700;
    font-family: 'JetBrains Mono', monospace;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.q-marks {
    font-size: 11px;
    font-family: 'JetBrains Mono', monospace;
    color: #64748b;
}

.q-result {
    font-size: 11px;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 10px;
}
.q-result.c { background: #dcfce7; color: #166534; }
.q-result.w { background: #fee2e2; color: #991b1b; }

.q-body { padding: 12px 16px; }

.q-text {
    font-size: 14px;
    font-weight: 500;
    color: #1e293b;
    line-height: 1.6;
    margin-bottom: 12px;
}

.options {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 6px;
    margin-bottom: 10px;
}

.opt {
    padding: 7px 12px;
    border-radius: 7px;
    font-size: 12px;
    border: 1px solid #e2e8f0;
    background: white;
    line-height: 1.4;
}
.opt.correct-opt  { background: #dcfce7; border-color: #86efac; color: #166534; }
.opt.wrong-opt    { background: #fee2e2; border-color: #fca5a5; color: #991b1b; }

.answer-row {
    display: flex;
    gap: 16px;
    font-size: 12px;
    margin-bottom: 8px;
    flex-wrap: wrap;
}

.your-ans  { color: #dc2626; font-weight: 600; }
.right-ans { color: #16a34a; font-weight: 600; }

.explanation {
    background: #eff6ff;
    border-left: 3px solid #3b82f6;
    border-radius: 0 6px 6px 0;
    padding: 8px 12px;
    font-size: 12px;
    color: #1d4ed8;
    line-height: 1.5;
    margin-top: 6px;
}
.explanation strong {
    display: block;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 3px;
    color: #3b82f6;
}

/* Footer */
.footer {
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
    padding: 16px 36px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 11px;
    color: #94a3b8;
}

/* Print styles */
@media print {
    body { background: white; }
    .print-btn { display: none !important; }
    .page {
        max-width: 100%;
        margin: 0;
        border-radius: 0;
        box-shadow: none;
    }
    .question-block { break-inside: avoid; }
}
</style>
</head>
<body>

<button class="print-btn" onclick="window.print()">🖨️ Download / Print PDF</button>

<div class="page">

    <!-- Header -->
    <div class="header">
        <div class="header-top">
            <div>
                <div class="site-name">🎓 ExamVault</div>
                <div class="site-owner">Abu Rahul Nafis · Dept. of ECE · RUET</div>
            </div>
            <div class="doc-label">Answer Sheet</div>
        </div>
        <div class="exam-title"><?= htmlspecialchars($attempt['exam_title']) ?></div>
        <div class="exam-sub"><?= htmlspecialchars($attempt['subject_code']) ?> — <?= htmlspecialchars($attempt['subject_name']) ?> &nbsp;·&nbsp; <?= $examDate ?></div>
    </div>

    <!-- Score + Student Info -->
    <div class="score-section">
        <div class="result-badge <?= $isPassed ? 'pass' : 'fail' ?>">
            <?= $isPassed ? '✅ PASSED' : '❌ FAILED' ?> &nbsp;·&nbsp; Grade: <?= $grade ?>
        </div>

        <div class="score-grid">
            <div class="score-box">
                <div class="score-val" style="color:#4f8ef7"><?= $attempt['total_marks_obtained'] ?>/<?= $attempt['exam_total'] ?></div>
                <div class="score-lbl">Score</div>
            </div>
            <div class="score-box">
                <div class="score-val" style="color:<?= $gcolor ?>"><?= $attempt['percentage'] ?>%</div>
                <div class="score-lbl">Percentage</div>
            </div>
            <div class="score-box">
                <div class="score-val" style="color:#22c55e"><?= $correctCount ?></div>
                <div class="score-lbl">Correct</div>
            </div>
            <div class="score-box">
                <div class="score-val" style="color:#ef4444"><?= $wrongCount ?></div>
                <div class="score-lbl">Wrong</div>
            </div>
        </div>

        <div class="student-info">
            <div class="info-row"><span class="info-label">Student Name</span><span class="info-value"><?= htmlspecialchars($attempt['full_name']) ?></span></div>
            <div class="info-row"><span class="info-label">Student ID</span><span class="info-value"><?= htmlspecialchars($attempt['sid']) ?></span></div>
            <div class="info-row"><span class="info-label">Department</span><span class="info-value"><?= htmlspecialchars($attempt['department']) ?></span></div>
            <div class="info-row"><span class="info-label">Semester</span><span class="info-value"><?= htmlspecialchars($attempt['semester'] ?: '—') ?></span></div>
            <div class="info-row"><span class="info-label">Time Taken</span><span class="info-value"><?= $durationTaken ?></span></div>
            <div class="info-row"><span class="info-label">Pass Marks</span><span class="info-value"><?= $attempt['pass_marks'] ?></span></div>
        </div>
    </div>

    <!-- Questions & Answers -->
    <?php if (!empty($answers) && $attempt['show_result_immediately']): ?>
    <div class="questions-section">
        <div class="section-title">📋 Question-wise Answer Review</div>

        <?php foreach ($answers as $i => $ans): ?>
        <div class="question-block <?= $ans['is_correct'] ? 'correct' : 'wrong' ?>">
            <div class="q-header">
                <span class="q-num">Question <?= $i+1 ?></span>
                <span class="q-marks"><?= $ans['marks'] ?> mark<?= $ans['marks']>1?'s':'' ?></span>
                <span class="q-result <?= $ans['is_correct'] ? 'c' : 'w' ?>">
                    <?= $ans['is_correct'] ? '✓ Correct' : '✗ Wrong' ?>
                </span>
            </div>
            <div class="q-body">
                <div class="q-text"><?= nl2br(htmlspecialchars($ans['question_text'])) ?></div>

                <?php if ($ans['question_type'] === 'mcq'): ?>
                <div class="options">
                    <?php foreach (['A','B','C','D'] as $opt):
                        $key = 'option_' . strtolower($opt);
                        if (empty($ans[$key])) continue;
                        $isCorrectOpt  = $ans['correct_answer'] === $opt;
                        $isSelectedOpt = $ans['selected_answer'] === $opt;
                        $cls = $isCorrectOpt ? 'correct-opt' : ($isSelectedOpt ? 'wrong-opt' : '');
                    ?>
                    <div class="opt <?= $cls ?>">
                        <strong><?= $opt ?>:</strong> <?= htmlspecialchars($ans[$key]) ?>
                        <?= $isCorrectOpt && $isSelectedOpt ? ' ✓' : ($isCorrectOpt ? ' ✓ Correct' : ($isSelectedOpt ? ' ✗ Your answer' : '')) ?>
                    </div>
                    <?php endforeach; ?>
                </div>

                <?php elseif ($ans['question_type'] === 'true_false'): ?>
                <div class="answer-row">
                    <span>Your answer: <span class="<?= $ans['is_correct'] ? 'right-ans' : 'your-ans' ?>"><?= htmlspecialchars($ans['selected_answer'] ?? '—') ?></span></span>
                    <span>Correct: <span class="right-ans"><?= htmlspecialchars($ans['correct_answer']) ?></span></span>
                </div>

                <?php else: ?>
                <div class="answer-row">
                    <span>Your answer: <span class="<?= $ans['is_correct'] ? 'right-ans' : 'your-ans' ?>"><?= htmlspecialchars($ans['selected_answer'] ?? '—') ?></span></span>
                    <span>Correct: <span class="right-ans"><?= htmlspecialchars($ans['correct_answer']) ?></span></span>
                </div>
                <?php endif; ?>

                <?php if (!empty($ans['explanation'])): ?>
                <div class="explanation">
                    <strong>💡 Explanation</strong>
                    <?= nl2br(htmlspecialchars($ans['explanation'])) ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div style="padding:40px;text-align:center;color:#64748b">
        <div style="font-size:36px;margin-bottom:12px">🔒</div>
        <div style="font-weight:600">Detailed solutions not available for this exam.</div>
    </div>
    <?php endif; ?>

    <!-- Footer -->
    <div class="footer">
        <span>Generated by ExamVault &nbsp;·&nbsp; Abu Rahul Nafis, ECE, RUET</span>
        <span><?= date('d M Y, h:i A') ?></span>
    </div>
</div>

</body>
</html>
