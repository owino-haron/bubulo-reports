<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
check_login(); check_role('teacher');

$uid = $_SESSION['user_id'];
$teacher = $pdo->prepare("SELECT * FROM teachers WHERE user_id=?");
$teacher->execute([$uid]);
$teacher = $teacher->fetch();
$tid = $teacher ? $teacher['id'] : 0;

$activeTerm = $pdo->query("SELECT * FROM terms WHERE is_active=1 LIMIT 1")->fetch();

// My assigned classes
$myClasses = $pdo->prepare("SELECT DISTINCT c.id, c.class_name, c.level, c.stream,
    COUNT(DISTINCT s.id) as student_count
    FROM teacher_subjects ts
    JOIN classes c ON ts.class_id=c.id
    LEFT JOIN students s ON s.class_id=c.id
    WHERE ts.teacher_id=?
    GROUP BY c.id");
$myClasses->execute([$tid]);
$myClasses = $myClasses->fetchAll();

// Results entered by this teacher
$resultsCount = $pdo->prepare("SELECT COUNT(*) FROM results WHERE teacher_id=?");
$resultsCount->execute([$tid]);
$resultsCount = $resultsCount->fetchColumn();

// All classes (if no assignments yet, show all)
$allClasses = $pdo->query("SELECT c.*, COUNT(s.id) as student_count FROM classes c LEFT JOIN students s ON s.class_id=c.id GROUP BY c.id ORDER BY c.level, c.class_name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard — Bubulo Report Card System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="layout">
    <?php include '../includes/sidebar_teacher.php'; ?>
    <div class="main">
        <div class="content">
            <?php render_header('👨‍🏫 Teacher Dashboard', $pdo); ?>
            <div class="curriculum-note">
                &#127979; <strong>New Curriculum:</strong> BOT /20 + AI /20 + EOT /60 = Total /100
            </div>

            <div class="stats-grid">
                <div class="stat-card stat-blue"><div class="icon">&#127979;</div><h4>My Classes</h4><p><?= count($myClasses) ?: count($allClasses) ?></p></div>
                <div class="stat-card stat-green"><div class="icon">&#9999;</div><h4>Results Entered</h4><p><?= $resultsCount ?></p></div>
                <div class="stat-card stat-orange"><div class="icon">&#128197;</div><h4>Active Term</h4><p style="font-size:14px;"><?= $activeTerm ? htmlspecialchars($activeTerm['term_name']) : 'None' ?></p></div>
            </div>

            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header"><h3>&#9889; Quick Actions</h3></div>
                <div class="card-body" style="display:grid; grid-template-columns:repeat(auto-fill,minmax(200px,1fr)); gap:16px;">
                    <a href="enter_results.php" style="display:block; background:var(--secondary); border-radius:var(--radius-sm); padding:18px 14px; text-decoration:none; border-left:4px solid var(--primary); transition:var(--transition); box-shadow:var(--shadow-sm);">
                        <div style="font-size:26px; margin-bottom:8px;">&#9999;</div>
                        <div style="font-size:13px; font-weight:700; color:var(--primary);">Enter Results</div>
                        <div style="font-size:11px; color:var(--text-muted); margin-top:4px;">Input BOT, AI &amp; EOT marks</div>
                    </a>
                    <a href="view_results.php" style="display:block; background:var(--secondary); border-radius:var(--radius-sm); padding:18px 14px; text-decoration:none; border-left:4px solid var(--success); transition:var(--transition); box-shadow:var(--shadow-sm);">
                        <div style="font-size:26px; margin-bottom:8px;">&#128196;</div>
                        <div style="font-size:13px; font-weight:700; color:var(--primary);">View Reports</div>
                        <div style="font-size:11px; color:var(--text-muted); margin-top:4px;">Review student performance</div>
                    </a>
                </div>
            </div>

            <!-- Classes -->
            <div class="card">
                <div class="card-header"><h3>&#127979; Classes</h3></div>
                <div class="card-body" style="padding:0;">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Class Name</th>
                                <th>Level</th>
                                <th>Stream</th>
                                <th>Students Count</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $list = $myClasses ?: $allClasses; ?>
                            <?php foreach ($list as $i => $c): ?>
                            <tr>
                                <td><?= $i+1 ?></td>
                                <td><strong><?= htmlspecialchars($c['class_name']) ?></strong></td>
                                <td><span class="badge <?= $c['level']==='A-Level'?'badge-teacher':'badge-student' ?>"><?= $c['level'] ?></span></td>
                                <td><?= htmlspecialchars($c['stream'] ?: '—') ?></td>
                                <td><?= $c['student_count'] ?></td>
                                <td>
                                    <a href="enter_results.php?class_id=<?= $c['id'] ?>&term_id=<?= $activeTerm['id'] ?? '' ?>" class="btn btn-sm btn-primary">Enter Results</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (!$list): ?>
                            <tr>
                                <td colspan="6" style="text-align:center; color:var(--text-muted); padding:30px; font-weight:600;">No classes assigned or found.</td>
                            </tr>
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
