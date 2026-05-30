<?php
require_once '../includes/config.php';
requireStudent();

header('Content-Type: application/json');
$db = getDB();

$data        = json_decode(file_get_contents('php://input'), true);
$attempt_id  = (int)($data['attempt_id'] ?? 0);
$event       = trim($data['event']       ?? '');
$count       = (int)($data['count']      ?? 0);

if (!$attempt_id || empty($event)) {
    echo json_encode(['ok' => false]);
    exit;
}

// Verify attempt belongs to this student
$attempt = $db->query(
    "SELECT id FROM exam_attempts WHERE id=$attempt_id AND student_id={$_SESSION['student_id']} LIMIT 1"
)->fetch_assoc();

if (!$attempt) {
    echo json_encode(['ok' => false]);
    exit;
}

// Update tab_switches count in attempt
if ($event === 'tab_switch') {
    $db->query("UPDATE exam_attempts SET tab_switches = $count WHERE id = $attempt_id");
}

// Insert log row
$detail = $db->real_escape_string("Student: {$_SESSION['student_name']} | Count: $count | Time: " . date('H:i:s'));
$eventEsc = $db->real_escape_string($event);
$db->query("INSERT INTO exam_logs (attempt_id, event_type, event_detail) VALUES ($attempt_id, '$eventEsc', '$detail')");

echo json_encode(['ok' => true]);
