<?php
require_once '../includes/config.php';
requireStudent();
$pageTitle = 'Exam Result';
$db = getDB();

$attempt_id = (int)($_GET['attempt_id'] ?? 0);
$sid        = $_SESSION['student_id'];

if (!$attempt_id) redirect(SITE_URL . '/student/my_results.php');

$attempt = $db->query("
    SELECT ea.*, e.exam_title, e.total_marks AS exam_total, e.pass_marks,
           e.duration_minutes, e.show_result_immediately,
           s.subject_name, s.subject_code
    FROM   exam_attempts ea
    JOIN   exams    e ON ea.exam_id    = e.id
    JOIN   subjects s ON e.subject_id  = s.id
    WHERE  ea.id = $attempt_id AND ea.student_id = $sid
    LIMIT  1
")->fetch_assoc();

if (!$attempt) redirect(SITE_URL . '/student/my_results.php');

[$grade, $gcolor] = getGrade($attempt['percentage']);
$isPassed      = (int)$attempt['total_marks_obtained'] >= (int)$attempt['pass_marks'];
$canSeeDetails = (bool)$attempt['show_result_immediately'];

// ── Fetch answers — one row per question (UNIQUE KEY guarantees this) ─────────
$answers = [];
$correctCount  = 0;
$wrongCount    = 0;
$answeredCount = 0;

if ($canSeeDetails) {
    // Join questions to get full details; UNIQUE KEY means 1 row per question
    $answers = $db->query("
        SELECT sa.selected_answer, sa.is_correct, sa.marks_obtained,
               q.id AS qid, q.question_text, q.question_type,
               q.option_a, q.option_b, q.option_c, q.option_d,
               q.correct_answer, q.explanation, q.marks
        FROM   student_answers sa
        JOIN   questions q ON sa.question_id = q.id
        WHERE  sa.attempt_id = $attempt_id
        ORDER  BY q.id ASC
    ")->fetch_all(MYSQLI_ASSOC);

    foreach ($answers as $a) {
        $answeredCount++;
        if ($a['is_correct']) $correctCount++;
        else                  $wrongCount++;
    }
} else {
    // Just count for stats even if not showing details
    $row = $db->query("
        SELECT COUNT(*) AS total,
               SUM(is_correct) AS correct
        FROM   student_answers
        WHERE  attempt_id = $attempt_id
    ")->fetch_assoc();
    $answeredCount = (int)$row['total'];
    $correctCount  = (int)$row['correct'];
    $wrongCount    = $answeredCount - $correctCount;
}

// Duration taken
$durationTaken = '—';
if ($attempt['end_time'] && $attempt['start_time']) {
    $secs = strtotime($attempt['end_time']) - strtotime($attempt['start_time']);
    $secs = max(0, $secs);
    $durationTaken = sprintf('%02d:%02d', floor($secs / 60), $secs % 60);
}

include '../includes/student_header.php';
?>
<div class="page-header">
    <div>
        <div class="page-title">Exam Result</div>
        <div class="page-subtitle"><?= htmlspecialchars($attempt['exam_title']) ?></div>
    </div>
    <div class="flex gap-10">
    <a href="download_pdf.php?attempt_id=<?= $attempt_id ?>" target="_blank" class="btn btn-primary">🖨️ Download PDF</a>
    <a href="my_results.php" class="btn btn-secondary">← All Results</a>
</div>

</div>

<div class="page-body">

    <!-- ── Result Hero ──────────────────────────────────────────────────── -->
    <div class="result-hero mb-20">
        <div style="position:relative;z-index:1">

            <!-- SVG score ring -->
            <?php
            $radius    = 70;
            $circ      = 2 * M_PI * $radius;
            $dashOffset = $circ * (1 - min(100, max(0, $attempt['percentage'])) / 100);
            ?>
            <div style="width:160px;height:160px;position:relative;display:flex;align-items:center;justify-content:center;margin:0 auto 24px">
                <svg width="160" height="160" style="position:absolute;top:0;left:0;transform:rotate(-90deg)">
                    <circle cx="80" cy="80" r="<?= $radius ?>" fill="none" stroke="var(--bg-secondary)" stroke-width="14"/>
                    <circle cx="80" cy="80" r="<?= $radius ?>" fill="none"
                            stroke="<?= $gcolor ?>" stroke-width="14"
                            stroke-dasharray="<?= number_format($circ, 4) ?>"
                            stroke-dashoffset="<?= number_format($dashOffset, 4) ?>"
                            stroke-linecap="round"
                            style="transition: stroke-dashoffset 1.5s ease"/>
                </svg>
                <div style="text-align:center;position:relative;z-index:1">
                    <div style="font-family:var(--font-display);font-size:30px;font-weight:800;line-height:1;color:var(--text-primary)">
                        <?= $attempt['percentage'] ?>%
                    </div>
                    <div style="font-size:18px;font-weight:700;color:<?= $gcolor ?>"><?= $grade ?></div>
                </div>
            </div>

            <div style="font-family:var(--font-display);font-size:26px;font-weight:800;margin-bottom:6px">
                <?= $isPassed ? '🎉 Congratulations! You Passed!' : '📚 Keep Studying — You Can Do It!' ?>
            </div>
            <div style="color:var(--text-muted);margin-bottom:28px"><?= htmlspecialchars($attempt['subject_name']) ?></div>

            <!-- Stats row -->
            <div style="display:flex;justify-content:center;gap:32px;flex-wrap:wrap">
                <div style="text-align:center">
                    <div style="font-size:26px;font-weight:800;font-family:var(--font-display)"><?= $attempt['total_marks_obtained'] ?></div>
                    <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px">Score</div>
                </div>
                <div style="text-align:center">
                    <div style="font-size:26px;font-weight:800;font-family:var(--font-display)"><?= $attempt['exam_total'] ?></div>
                    <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px">Total Marks</div>
                </div>
                <div style="text-align:center">
                    <div style="font-size:26px;font-weight:800;font-family:var(--font-display);color:var(--success)"><?= $correctCount ?></div>
                    <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px">Correct</div>
                </div>
                <div style="text-align:center">
                    <div style="font-size:26px;font-weight:800;font-family:var(--font-display);color:var(--danger)"><?= $wrongCount ?></div>
                    <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px">Wrong</div>
                </div>
                <div style="text-align:center">
                    <div style="font-size:26px;font-weight:800;font-family:var(--font-display)"><?= $answeredCount ?></div>
                    <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px">Answered</div>
                </div>
                <div style="text-align:center">
                    <div style="font-size:26px;font-weight:800;font-family:var(--font-display)"><?= $durationTaken ?></div>
                    <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px">Time Taken</div>
                </div>
                <div style="text-align:center">
                    <div style="font-size:26px;font-weight:800;font-family:var(--font-display);color:<?= $isPassed ? 'var(--success)' : 'var(--danger)' ?>">
                        <?= $isPassed ? 'PASS' : 'FAIL' ?>
                    </div>
                    <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px">Pass: <?= $attempt['pass_marks'] ?></div>
                </div>
            </div>

            <?php if ($attempt['status'] === 'timed_out'): ?>
            <div style="margin-top:16px;display:inline-block;padding:6px 14px;background:rgba(245,158,11,0.15);border:1px solid rgba(245,158,11,0.4);border-radius:8px;font-size:12px;color:#f59e0b">
                ⏰ This exam was auto-submitted when the timer expired
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ── Detailed Answer Review ─────────────────────────────────────────── -->
    <?php if ($canSeeDetails && !empty($answers)): ?>
    <div class="card">
        <div class="card-title">📋 Detailed Answer Review</div>
        <p style="color:var(--text-muted);font-size:13px;margin-bottom:20px">
            Each question appears once. Green border = correct, Red border = incorrect.
        </p>

        <?php foreach ($answers as $i => $ans): ?>
        <div style="
            background: var(--bg-secondary);
            border: 1px solid <?= $ans['is_correct'] ? 'rgba(16,185,129,0.35)' : 'rgba(239,68,68,0.35)' ?>;
            border-left: 4px solid <?= $ans['is_correct'] ? 'var(--success)' : 'var(--danger)' ?>;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 14px;
        ">
            <!-- Header -->
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;flex-wrap:wrap;gap:8px">
                <div style="display:flex;align-items:center;gap:8px">
                    <span class="badge badge-info">Q<?= $i + 1 ?></span>
                    <span class="badge badge-purple"><?= $ans['marks'] ?> mark<?= $ans['marks'] > 1 ? 's' : '' ?></span>
                    <span class="badge" style="background:rgba(100,100,200,0.15);color:#a0a0ff;font-family:var(--font-mono)">
                        <?= strtoupper($ans['question_type']) ?>
                    </span>
                </div>
                <?php if ($ans['is_correct']): ?>
                <span class="badge badge-success">✅ +<?= $ans['marks_obtained'] ?> mark<?= $ans['marks_obtained'] > 1 ? 's' : '' ?></span>
                <?php else: ?>
                <span class="badge badge-danger">❌ +0 marks</span>
                <?php endif; ?>
            </div>

            <!-- Question text -->
            <div style="font-size:15px;font-weight:500;color:var(--text-primary);line-height:1.6;margin-bottom:16px">
                <?= nl2br(htmlspecialchars($ans['question_text'])) ?>
            </div>

            <!-- Options for MCQ -->
            <?php if ($ans['question_type'] === 'mcq'): ?>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:14px">
                <?php foreach (['A','B','C','D'] as $opt):
                    $key = 'option_' . strtolower($opt);
                    if (empty($ans[$key])) continue;
                    $isCorrectOpt  = ($ans['correct_answer'] === $opt);
                    $isSelectedOpt = ($ans['selected_answer'] === $opt);

                    if ($isCorrectOpt) {
                        $bg     = 'rgba(16,185,129,0.12)';
                        $border = 'rgba(16,185,129,0.6)';
                    } elseif ($isSelectedOpt) {
                        $bg     = 'rgba(239,68,68,0.10)';
                        $border = 'rgba(239,68,68,0.55)';
                    } else {
                        $bg     = 'transparent';
                        $border = 'var(--border)';
                    }
                ?>
                <div style="padding:10px 14px;border-radius:8px;font-size:13px;line-height:1.4;border:1px solid <?= $border ?>;background:<?= $bg ?>">
                    <strong style="font-family:var(--font-mono)"><?= $opt ?>:</strong>
                    <?= htmlspecialchars($ans[$key]) ?>
                    <?php if ($isCorrectOpt && $isSelectedOpt): ?>
                        <span style="color:var(--success);font-weight:600"> ✓ Your answer (Correct!)</span>
                    <?php elseif ($isCorrectOpt): ?>
                        <span style="color:var(--success);font-weight:600"> ✓ Correct Answer</span>
                    <?php elseif ($isSelectedOpt): ?>
                        <span style="color:var(--danger);font-weight:600"> ✗ Your answer</span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>

            <?php elseif ($ans['question_type'] === 'true_false'): ?>
            <div style="display:flex;gap:12px;margin-bottom:14px">
                <?php foreach (['True','False'] as $tf):
                    $isCorrectOpt  = ($ans['correct_answer'] === $tf);
                    $isSelectedOpt = ($ans['selected_answer'] === $tf);
                    if ($isCorrectOpt)      { $bg='rgba(16,185,129,0.12)'; $border='rgba(16,185,129,0.6)'; }
                    elseif ($isSelectedOpt) { $bg='rgba(239,68,68,0.10)'; $border='rgba(239,68,68,0.55)'; }
                    else                    { $bg='transparent'; $border='var(--border)'; }
                ?>
                <div style="flex:1;padding:10px 14px;border-radius:8px;font-size:14px;text-align:center;border:1px solid <?= $border ?>;background:<?= $bg ?>;font-weight:600">
                    <?= $tf ?>
                    <?php if ($isCorrectOpt && $isSelectedOpt): ?> <span style="color:var(--success)">✓</span>
                    <?php elseif ($isCorrectOpt): ?>               <span style="color:var(--success)">✓ Correct</span>
                    <?php elseif ($isSelectedOpt): ?>              <span style="color:var(--danger)">✗</span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>

            <?php else: /* short answer */ ?>
            <div style="display:flex;flex-wrap:wrap;gap:16px;font-size:13px;margin-bottom:14px">
                <div style="padding:8px 14px;background:<?= $ans['is_correct']?'rgba(16,185,129,0.1)':'rgba(239,68,68,0.08)' ?>;border:1px solid <?= $ans['is_correct']?'rgba(16,185,129,0.4)':'rgba(239,68,68,0.4)' ?>;border-radius:8px">
                    <span style="color:var(--text-muted)">Your answer: </span>
                    <strong><?= htmlspecialchars($ans['selected_answer'] ?? '(not answered)') ?></strong>
                </div>
                <div style="padding:8px 14px;background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.4);border-radius:8px">
                    <span style="color:var(--text-muted)">Correct answer: </span>
                    <strong style="color:var(--success)"><?= htmlspecialchars($ans['correct_answer']) ?></strong>
                </div>
            </div>
            <?php endif; ?>

            <!-- Explanation -->
            <?php if (!empty($ans['explanation'])): ?>
            <div style="padding:12px 16px;background:rgba(79,142,247,0.07);border:1px solid rgba(79,142,247,0.2);border-left:3px solid var(--accent);border-radius:8px">
                <div style="font-size:11px;color:var(--accent);text-transform:uppercase;letter-spacing:1.5px;margin-bottom:5px;font-family:var(--font-mono)">💡 Explanation</div>
                <div style="font-size:13px;color:var(--text-secondary);line-height:1.6"><?= nl2br(htmlspecialchars($ans['explanation'])) ?></div>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>

    <?php elseif (!$canSeeDetails): ?>
    <div class="card">
        <div style="text-align:center;padding:48px 20px">
            <div style="font-size:48px;margin-bottom:16px">🔒</div>
            <div style="font-size:16px;font-weight:700;margin-bottom:8px">Detailed solutions not available</div>
            <div style="color:var(--text-muted);font-size:14px">The exam instructor has disabled immediate result display for this exam.</div>
        </div>
    </div>
    <?php endif; ?>

</div>
<?php include '../includes/student_footer.php'; ?>
