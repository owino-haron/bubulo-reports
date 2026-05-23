<?php
session_start();
require_once 'db.php';
require_once 'functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please login.']);
    exit();
}

$role = $_SESSION['role'];
if ($role !== 'admin' && $role !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Access denied.']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid request data.']);
    exit();
}

$student_id = (int)($input['student_id'] ?? 0);
$subject_id = (int)($input['subject_id'] ?? 0);
$term_id    = (int)($input['term_id']    ?? 0);
$class_id   = (int)($input['class_id']   ?? 0);

if (!$student_id || !$subject_id || !$term_id || !$class_id) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields.']);
    exit();
}

// Get student level
$stmt = $pdo->prepare("SELECT level FROM students WHERE id=?");
$stmt->execute([$student_id]);
$level = $stmt->fetchColumn() ?: 'O-Level';

// Load teacher_id if user is a teacher
$teacher_id = null;
if ($role === 'teacher') {
    $stmt = $pdo->prepare("SELECT id FROM teachers WHERE user_id=?");
    $stmt->execute([$_SESSION['user_id']]);
    $teacher_id = $stmt->fetchColumn() ?: null;
}

// Filter and constrain marks (support NULL)
$bot   = ($input['bot']   === '' || $input['bot']   === null) ? null : min(20, max(0, (float)$input['bot']));
$integ = ($input['integ'] === '' || $input['integ'] === null) ? null : min(20, max(0, (float)$input['integ']));
$eot   = ($input['eot']   === '' || $input['eot']   === null) ? null : min(60, max(0, (float)$input['eot']));
$fa1   = 0;
$fa2   = 0;
$summ  = 0;

if ($bot === null && $integ === null && $eot === null) {
    try {
        $stmt = $pdo->prepare("DELETE FROM results WHERE student_id=? AND subject_id=? AND term_id=?");
        $stmt->execute([$student_id, $subject_id, $term_id]);
        echo json_encode([
            'success' => true,
            'data' => [
                'total' => '-',
                'grade' => '-',
                'color' => '#333',
                'remark' => '',
            ]
        ]);
        exit();
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        exit();
    }
}

// Calculate Totals (treat nulls as 0 for sum)
$total = round(($bot ?? 0) + ($integ ?? 0) + ($eot ?? 0), 1);

[$grade, $remark] = get_grade($total, $level);
$sub_remark = subject_remark($total);

try {
    if ($role === 'teacher') {
        $stmt = $pdo->prepare("INSERT INTO results 
            (student_id, subject_id, teacher_id, term_id, class_id, bot_marks, fa1, fa2, integration, eot_marks, summative, total, grade, remark, subject_remark)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
            bot_marks=VALUES(bot_marks), fa1=VALUES(fa1), fa2=VALUES(fa2), 
            integration=VALUES(integration), eot_marks=VALUES(eot_marks), 
            summative=VALUES(summative), total=VALUES(total), 
            grade=VALUES(grade), remark=VALUES(remark), 
            subject_remark=VALUES(subject_remark), teacher_id=VALUES(teacher_id), updated_at=NOW()");
        $stmt->execute([$student_id, $subject_id, $teacher_id, $term_id, $class_id, $bot, $fa1, $fa2, $integ, $eot, $summ, $total, $grade, $remark, $sub_remark]);
    } else {
        $stmt = $pdo->prepare("SELECT teacher_id FROM results WHERE student_id=? AND subject_id=? AND term_id=?");
        $stmt->execute([$student_id, $subject_id, $term_id]);
        $existing_tid = $stmt->fetchColumn() ?: null;
        
        $stmt = $pdo->prepare("INSERT INTO results 
            (student_id, subject_id, teacher_id, term_id, class_id, bot_marks, fa1, fa2, integration, eot_marks, summative, total, grade, remark, subject_remark)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
            bot_marks=VALUES(bot_marks), fa1=VALUES(fa1), fa2=VALUES(fa2), 
            integration=VALUES(integration), eot_marks=VALUES(eot_marks), 
            summative=VALUES(summative), total=VALUES(total), 
            grade=VALUES(grade), remark=VALUES(remark), 
            subject_remark=VALUES(subject_remark), updated_at=NOW()");
        $stmt->execute([$student_id, $subject_id, $existing_tid, $term_id, $class_id, $bot, $fa1, $fa2, $integ, $eot, $summ, $total, $grade, $remark, $sub_remark]);
    }

    echo json_encode([
        'success' => true,
        'data' => [
            'total' => number_format($total, 1),
            'grade' => $grade,
            'color' => grade_color($grade),
            'remark' => $sub_remark,
        ]
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
