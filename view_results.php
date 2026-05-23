<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
check_login(); check_role('teacher');

$terms   = $pdo->query("SELECT * FROM terms ORDER BY academic_year DESC, id")->fetchAll();
$classes = $pdo->query("SELECT * FROM classes ORDER BY level, class_name")->fetchAll();
$activeTerm = $pdo->query("SELECT id FROM terms WHERE is_active=1 LIMIT 1")->fetchColumn();

$sel_term  = (int)($_GET['term_id']  ?? $activeTerm ?? 0);
$sel_class = (int)($_GET['class_id'] ?? 0);

$students = [];
if ($sel_term && $sel_class) {
    $stmt = $pdo->prepare("SELECT s.id, s.student_name, s.reg_no, s.level,
        COUNT(r.id) as subjects_done,
        SUM(r.total) as total_marks,
        AVG(r.total) as avg_marks
        FROM students s
        LEFT JOIN results r ON r.student_id=s.id AND r.term_id=? AND (r.bot_marks IS NOT NULL OR r.integration IS NOT NULL OR r.eot_marks IS NOT NULL)
        WHERE s.class_id=?
        GROUP BY s.id ORDER BY s.student_name");
    $stmt->execute([$sel_term, $sel_class]);
    $students = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academic Reports — Teacher Portal</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="layout">
    <?php include '../includes/sidebar_teacher.php'; ?>
    <div class="main">
        <div class="topbar">
            <h1>🏆 Academic Reports</h1>
            <div class="topbar-right">
                <span>👨‍🏫 <?= htmlspecialchars($_SESSION['fullname']) ?></span>
                <a href="logout.php">Logout</a>
            </div>
        </div>
        <div class="content">
            <div class="card">
                <div class="card-header"><h3>&#128269; Select Class &amp; Term</h3></div>
                <div class="card-body">
                    <form method="GET" style="display:flex;gap:16px;align-items:flex-end;flex-wrap:wrap;">
                        <div class="form-group" style="margin:0;flex:1;min-width:160px;">
                            <label>Term</label>
                            <select name="term_id">
                                <option value="">-- Select Term --</option>
                                <?php foreach ($terms as $t): ?>
                                <option value="<?= $t['id'] ?>" <?= $sel_term==$t['id']?'selected':'' ?>>
                                    <?= htmlspecialchars($t['term_name'].' '.$t['academic_year']) ?><?= $t['is_active']?' (Active)':'' ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group" style="margin:0;flex:1;min-width:160px;">
                            <label>Class</label>
                            <select name="class_id">
                                <option value="">-- Select Class --</option>
                                <?php foreach ($classes as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= $sel_class==$c['id']?'selected':'' ?>>
                                    <?= htmlspecialchars($c['class_name'].($c['stream']?' '.$c['stream']:'').' ('.$c['level'].')') ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary" style="width:auto;padding:9px 22px;margin:0;">Load Reports</button>
                    </form>
                </div>
            </div>

            <?php if ($sel_term && $sel_class && $students): ?>
            <div class="card">
                <div class="card-header">
                    <h3>&#128106; Students — <?= count($students) ?> found</h3>
                    <a href="print_class_report.php?term_id=<?= $sel_term ?>&class_id=<?= $sel_class ?>" target="_blank" class="btn btn-sm btn-orange">&#128424; Print All Reports</a>
                </div>
                <div class="card-body" style="padding:0;">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Student Name</th>
                                <th>Reg No</th>
                                <th>Level</th>
                                <th>Subjects Done</th>
                                <th>Avg Marks</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $i => $s):
                                $avg = $s['avg_marks'] ? round($s['avg_marks'],1) : '—';
                            ?>
                            <tr>
                                <td><?= $i+1 ?></td>
                                <td><strong><?= htmlspecialchars($s['student_name']) ?></strong></td>
                                <td style="color:#888;"><?= htmlspecialchars($s['reg_no']) ?></td>
                                <td><span class="badge <?= $s['level']==='A-Level'?'badge-teacher':'badge-student' ?>"><?= $s['level'] ?></span></td>
                                <td><?= $s['subjects_done'] ?></td>
                                <td><strong><?= $avg ?><?=$avg !== '—'?'%':''?></strong></td>
                                <td>
                                    <div style="display:flex;gap:6px;">
                                        <a href="report_card.php?student_id=<?= $s['id'] ?>&term_id=<?= $sel_term ?>" class="btn btn-sm btn-primary">&#128196; View</a>
                                        <a href="report_card.php?student_id=<?= $s['id'] ?>&term_id=<?= $sel_term ?>&print=1" target="_blank" class="btn btn-sm btn-green">&#128424; Print</a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php elseif ($sel_term && $sel_class): ?>
                <p style="color:#888;padding:20px;">No students found for this class.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
