<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
check_login(); check_role('teacher');

$activeTerm = $pdo->query("SELECT id FROM terms WHERE is_active=1 LIMIT 1")->fetchColumn() ?: 0;
$classes = $pdo->query("SELECT * FROM classes ORDER BY level, class_name")->fetchAll();

$filter_class = (int)($_GET['class_id'] ?? 0);
if ($filter_class) {
    $stmt = $pdo->prepare("SELECT s.*, c.class_name, c.level, c.stream FROM students s LEFT JOIN classes c ON s.class_id=c.id WHERE s.class_id=? ORDER BY s.student_name");
    $stmt->execute([$filter_class]);
    $students = $stmt->fetchAll();
} else {
    $students = $pdo->query("SELECT s.*, c.class_name, c.level, c.stream FROM students s LEFT JOIN classes c ON s.class_id=c.id ORDER BY c.class_name, s.student_name")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Students &mdash; Bubulo LMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="layout">
    <?php include '../includes/sidebar_teacher.php'; ?>
    <div class="main">
        <div class="topbar">
            <h1>&#128106; Students</h1>
            <div class="topbar-right">
                <span>&#128100; <?= htmlspecialchars($_SESSION['fullname']) ?></span>
                <a href="logout.php">Logout</a>
            </div>
        </div>
        <div class="content">

            <!-- Filter -->
            <form method="GET" style="display:flex;gap:10px;align-items:center;margin-bottom:16px;flex-wrap:wrap;">
                <label style="font-size:13px;font-weight:600;">Filter by Class:</label>
                <select name="class_id" onchange="this.form.submit()" style="padding:7px 12px;border:1px solid #ccc;border-radius:6px;font-size:13px;">
                    <option value="">All Classes</option>
                    <?php foreach($classes as $c): ?>
                    <option value="<?=$c['id']?>" <?=$filter_class==$c['id']?'selected':''?>>
                        <?=htmlspecialchars($c['class_name'].($c['stream']?' '.$c['stream']:'').' ('.$c['level'].')')?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <span style="font-size:13px;color:#666;"><?=count($students)?> student(s)</span>
            </form>

            <div class="card">
                <div class="card-header"><h3>All Students (<?=count($students)?>)</h3></div>
                <div class="card-body" style="padding:0;">
                    <table>
                        <thead>
                            <tr><th>#</th><th>Name</th><th>Reg No</th><th>Class</th><th>Level</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach($students as $i=>$s): ?>
                        <tr>
                            <td><?=$i+1?></td>
                            <td><strong><?=htmlspecialchars($s['student_name'])?></strong></td>
                            <td style="color:#888;"><?=htmlspecialchars($s['reg_no'])?></td>
                            <td><?=htmlspecialchars($s['class_name']??'&mdash;')?></td>
                            <td><span class="badge <?=$s['level']==='A-Level'?'badge-teacher':'badge-student'?>"><?=$s['level']?></span></td>
                            <td style="display:flex;gap:6px;">
                                <a href="enter_results.php?class_id=<?=$s['class_id']?>&term_id=<?=$activeTerm?>" class="btn btn-sm btn-primary">&#9999; Enter Results</a>
                                <?php if($activeTerm): ?>
                                <a href="../admin/report_card.php?student_id=<?=$s['id']?>&term_id=<?=$activeTerm?>" class="btn btn-sm btn-green" target="_blank">&#128196; Report</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(!$students): ?>
                        <tr><td colspan="6" style="text-align:center;color:#888;padding:20px;">No students found.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
