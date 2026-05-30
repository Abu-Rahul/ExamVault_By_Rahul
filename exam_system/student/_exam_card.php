<?php
// This is a partial template for exam cards
// Variables expected: $ex (exam data), $now (current timestamp), $sid (student ID)
$estart = strtotime($ex['start_time']);
$eend = strtotime($ex['end_time']);
$isLive = $now >= $estart && $now <= $eend;
$isUpcoming = $now < $estart;
$isEnded = $now > $eend;
$canRetake = $ex['attempts_done'] < $ex['allowed_attempts'];
?>
<div style="background:var(--bg-card);border:1px solid <?= $isLive?'rgba(16,185,129,0.35)':'var(--border)' ?>;border-radius:16px;padding:24px;margin-bottom:16px;transition:all 0.2s ease" class="card">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:20px">
        <div style="flex:1">
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px">
                <span class="badge badge-info"><?= htmlspecialchars($ex['subject_code']) ?></span>
                <?php if ($isLive): ?>
                <span class="badge badge-success">🟢 LIVE</span>
                <?php elseif ($isUpcoming): ?>
                <span class="badge badge-warning">🕐 Upcoming</span>
                <?php else: ?>
                <span class="badge" style="background:rgba(100,100,100,0.2);color:var(--text-muted)">⏹ Ended</span>
                <?php endif; ?>
                <?php if ($ex['attempts_done'] > 0): ?>
                <span class="badge badge-purple">Attempt <?= $ex['attempts_done'] ?>/<?= $ex['allowed_attempts']==99?'∞':$ex['allowed_attempts'] ?></span>
                <?php endif; ?>
            </div>
            <div style="font-size:18px;font-weight:700;margin-bottom:6px"><?= htmlspecialchars($ex['exam_title']) ?></div>
            <div style="font-size:13px;color:var(--text-muted);margin-bottom:12px"><?= htmlspecialchars($ex['subject_name']) ?></div>
            <?php if (!empty($ex['description'])): ?>
            <div style="font-size:13px;color:var(--text-secondary);margin-bottom:12px"><?= htmlspecialchars($ex['description']) ?></div>
            <?php endif; ?>
            <div style="display:flex;gap:16px;font-size:13px;color:var(--text-muted)">
                <span>⏱️ <?= $ex['duration_minutes'] ?> min</span>
                <span>❓ <?= $ex['qcount'] ?> questions</span>
                <span>📊 <?= $ex['total_marks'] ?> marks</span>
                <span>✅ Pass: <?= $ex['pass_marks'] ?></span>
                <span>🗓️ <?= date('M d, h:i A', $estart) ?> – <?= date('h:i A', $eend) ?></span>
            </div>
        </div>
        <div style="text-align:center;flex-shrink:0">
            <?php if ($isLive && $canRetake): ?>
            <a href="exam.php?exam_id=<?= $ex['id'] ?>" class="btn btn-success btn-lg" style="min-width:120px">
                🚀 Start Exam
            </a>
            <?php elseif ($isLive && !$canRetake): ?>
            <div class="btn btn-secondary" style="cursor:not-allowed;opacity:0.6">Max attempts reached</div>
            <?php elseif ($isUpcoming): ?>
            <div style="text-align:center">
                <div style="font-size:20px;margin-bottom:4px">⏳</div>
                <div style="font-size:12px;color:var(--warning)">Starts <?= date('M d', $estart) ?></div>
            </div>
            <?php elseif ($isEnded && $ex['attempts_done'] > 0): ?>
            <a href="my_results.php" class="btn btn-secondary">View Result</a>
            <?php else: ?>
            <div style="font-size:12px;color:var(--text-muted)">Exam ended</div>
            <?php endif; ?>
        </div>
    </div>
</div>
