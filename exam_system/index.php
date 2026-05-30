<?php
require_once 'includes/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ExamVault — Secure Online Exam System</title>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
<style>
.hero {
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 60px 20px;
    position: relative;
}
.hero::before {
    content: '';
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background:
        radial-gradient(ellipse at 20% 30%, rgba(79,142,247,0.12) 0%, transparent 50%),
        radial-gradient(ellipse at 80% 70%, rgba(124,58,237,0.12) 0%, transparent 50%);
    pointer-events: none;
}
.grid-pattern {
    position: fixed; top: 0; left: 0; right: 0; bottom: 0;
    background-image: linear-gradient(rgba(79,142,247,0.04) 1px, transparent 1px),
        linear-gradient(90deg, rgba(79,142,247,0.04) 1px, transparent 1px);
    background-size: 60px 60px;
    pointer-events: none;
}
.feature-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 16px;
    max-width: 1000px;
    margin: 48px auto 0;
}
.feature-item {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 22px;
    transition: all 0.3s ease;
}
.feature-item:hover {
    border-color: var(--border-strong);
    transform: translateY(-4px);
    box-shadow: var(--shadow-glow);
}
</style>
</head>
<body>
<div class="grid-pattern"></div>
<div class="hero fade-in">
    <div style="position:relative;z-index:1;width:100%;max-width:1000px;margin:0 auto">
        <div style="font-size:56px;margin-bottom:16px">🎓</div>
        <h1 style="font-family:var(--font-display);font-size:54px;font-weight:800;background:linear-gradient(135deg,var(--accent),var(--accent-2));-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;margin-bottom:10px">
            ExamVault
        </h1>
        <p style="font-size:18px;color:var(--text-secondary);margin-bottom:6px">
            Secure Online Exam Management System
        </p>
        <p style="font-size:12px;color:var(--text-muted);margin-bottom:36px;font-family:var(--font-mono)">
            Abu Rahul Nafis &nbsp;·&nbsp; Dept. of ECE &nbsp;·&nbsp; RUET
        </p>

        <div style="display:flex;gap:16px;justify-content:center;flex-wrap:wrap">
            <a href="<?= SITE_URL ?>/admin/login.php" class="btn btn-secondary btn-lg">
                🛡️ Admin Login
            </a>
            <a href="<?= SITE_URL ?>/student/login.php" class="btn btn-primary btn-lg">
                🚀 Student Login
            </a>
        </div>

        <div class="feature-grid">
            <div class="feature-item"><div style="font-size:28px;margin-bottom:10px">📝</div><div style="font-weight:700;margin-bottom:4px">Question Builder</div><div style="font-size:12px;color:var(--text-muted)">MCQ, True/False, Short Answer with explanations</div></div>
            <div class="feature-item"><div style="font-size:28px;margin-bottom:10px">⏱️</div><div style="font-weight:700;margin-bottom:4px">Timed Exams</div><div style="font-size:12px;color:var(--text-muted)">Auto-submit when time expires. Real-time countdown.</div></div>
            <div class="feature-item"><div style="font-size:28px;margin-bottom:10px">🏆</div><div style="font-weight:700;margin-bottom:4px">Instant Results</div><div style="font-size:12px;color:var(--text-muted)">Scores, grades & solutions shown immediately</div></div>
            <div class="feature-item"><div style="font-size:28px;margin-bottom:10px">🔒</div><div style="font-weight:700;margin-bottom:4px">Secure</div><div style="font-size:12px;color:var(--text-muted)">Tab switch detection & copy prevention</div></div>
            <div class="feature-item"><div style="font-size:28px;margin-bottom:10px">📊</div><div style="font-weight:700;margin-bottom:4px">Analytics</div><div style="font-size:12px;color:var(--text-muted)">Detailed reports and performance stats</div></div>
            <div class="feature-item"><div style="font-size:28px;margin-bottom:10px">🔔</div><div style="font-weight:700;margin-bottom:4px">Notifications</div><div style="font-size:12px;color:var(--text-muted)">Send announcements to all or specific students</div></div>
        </div>

        <div style="margin-top:48px;font-size:12px;color:var(--text-muted)">
            Powered by PHP + MySQL (XAMPP) &nbsp;·&nbsp; 
            <span style="color:var(--accent)">ExamVault</span> v1.0
        </div>
    </div>
</div>
<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>
