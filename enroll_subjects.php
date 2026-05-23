<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
check_login(); check_role('admin');

$msg = '';
$student_id = (int)($_GET['student_id'] ?? 0);

$current_year = $pdo->query("SELECT academic_year FROM terms WHERE is_active=1 LIMIT 1")->fetchColumn() ?: date('Y');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = (int)$_POST['student_id'];
    $subjects = $_POST['subjects'] ?? [];
    // Normalize ints
    $subjects = array_map('intval', $subjects);
    // Replace enrollments for this student in current year
    $pdo->beginTransaction();
    $pdo->prepare("DELETE FROM student_subjects WHERE student_id=? AND academic_year=?")->execute([$student_id, $current_year]);
    $ins = $pdo->prepare("INSERT INTO student_subjects (student_id,subject_id,class_id,academic_year,enrolled_by) VALUES (?,?,?,?,?)");
    $stu = $pdo->prepare("SELECT class_id FROM students WHERE id=? LIMIT 1"); $stu->execute([$student_id]); $class_id = $stu->fetchColumn();
    foreach ($subjects as $subid) {
        $ins->execute([$student_id, $subid, $class_id, $current_year, $_SESSION['user_id']]);
    }
    $pdo->commit();
    $msg = "<p class='success'>&#9989; Enrollments updated.</p>";
}

if ($student_id) {
    $student = $pdo->prepare("SELECT s.*, c.class_name FROM students s LEFT JOIN classes c ON s.class_id=c.id WHERE s.id=? LIMIT 1");
    $student->execute([$student_id]); $student = $student->fetch();
    if (!$student) { header('Location: manage_students.php'); exit; }

    // Subjects for student's level
    $subjects = $pdo->prepare("SELECT * FROM subjects WHERE level=? ORDER BY is_compulsory DESC, subject_name");
    $subjects->execute([$student['level']]); $subjects = $subjects->fetchAll();

    $enrolled = $pdo->prepare("SELECT subject_id FROM student_subjects WHERE student_id=? AND academic_year=?");
    $enrolled->execute([$student_id, $current_year]); $enr = $enrolled->fetchAll();
    $enrolled_ids = array_column($enr, 'subject_id');
}

// List students if no student selected
$students = $pdo->query("SELECT s.*, c.class_name FROM students s LEFT JOIN classes c ON s.class_id=c.id ORDER BY c.class_name, s.student_name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Enroll Subjects — Bubulo LMS</title>
<link rel="stylesheet" href="../assets/css/style.css"></head>
<body>
<div class="layout">
    <?php include '../includes/sidebar_admin.php'; ?>
    <div class="main">
        <div class="content">
            <?php render_header('📖 Enroll Subjects', $pdo); ?>
            <?= $msg ?>
            <?php if (!$student_id): ?>
            <div class="card">
                <div class="card-header"><h3>Select Student</h3></div>
                <div class="card-body">
                    <table>
                        <tr><th>#</th><th>Name</th><th>Class</th><th>Level</th><th>Action</th></tr>
                        <?php foreach ($students as $i => $s): ?>
                        <tr>
                            <td><?= $i+1 ?></td>
                            <td><?= htmlspecialchars($s['student_name']) ?></td>
                            <td><?= htmlspecialchars($s['class_name']??'—') ?></td>
                            <td><?= $s['level'] ?></td>
                            <td><a href="enroll_subjects.php?student_id=<?= $s['id'] ?>" class="btn btn-sm">Manage</a></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            </div>
            <?php else: ?>
            <div class="card">
                <div class="card-header"><h3>Enroll: <?=htmlspecialchars($student['student_name'])?> — <?=htmlspecialchars($student['class_name'])?> (<?= $current_year ?>)</h3></div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="student_id" value="<?= $student_id ?>">
                        <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:8px;max-width:800px;">
                            <?php foreach ($subjects as $sub): ?>
                            <label style="display:flex;align-items:center;gap:8px;padding:6px;border:1px solid #eee;border-radius:6px;">
                                <input type="checkbox" name="subjects[]" value="<?= $sub['id'] ?>" <?= in_array($sub['id'],$enrolled_ids)?'checked':'' ?>>
                                <div>
                                    <strong><?=htmlspecialchars($sub['subject_name'])?></strong><br>
                                    <small style="color:#666"><?=htmlspecialchars($sub['subject_code'])?> — <?= $sub['is_compulsory']?'Compulsory':'Optional' ?></small>
                                </div>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        <div style="margin-top:12px;">
                            <button type="submit" class="btn btn-primary">Save Enrollments</button>
                            <a href="manage_students.php" class="btn">Back</a>
                        </div>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
