<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
check_login();
check_role('admin');

$activeTerm = $pdo->query("SELECT id,term_name,academic_year FROM terms WHERE is_active=1 LIMIT 1")->fetch();
$tid = $activeTerm ? $activeTerm['id'] : 0;

$byClass = $pdo->query("SELECT c.class_name, c.level, c.stream, COUNT(s.id) as total
    FROM classes c LEFT JOIN students s ON s.class_id=c.id GROUP BY c.id ORDER BY c.level,c.class_name")->fetchAll();

$gradeDistrib = $pdo->prepare("SELECT grade, COUNT(*) as cnt FROM results WHERE term_id=? GROUP BY grade ORDER BY grade");
$gradeDistrib->execute([$tid]); $gradeDistrib=$gradeDistrib->fetchAll();

$avgBySubject = $pdo->prepare("SELECT sub.subject_name, ROUND(AVG(r.total),1) as avg, COUNT(r.id) as cnt
    FROM results r JOIN subjects sub ON r.subject_id=sub.id WHERE r.term_id=?
    GROUP BY sub.id ORDER BY avg DESC");
$avgBySubject->execute([$tid]); $avgBySubject=$avgBySubject->fetchAll();

$topStudents = $pdo->prepare("SELECT s.student_name, c.class_name, ROUND(AVG(r.total),1) as avg
    FROM results r JOIN students s ON r.student_id=s.id JOIN classes c ON s.class_id=c.id
    WHERE r.term_id=? GROUP BY s.id ORDER BY avg DESC LIMIT 10");
$topStudents->execute([$tid]); $topStudents=$topStudents->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics — Bubulo LMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="layout">
    <?php include '../includes/sidebar_admin.php'; ?>
    <div class="main">
        <div class="content">
            <?php render_header('📊 Analytics & Reports', $pdo); ?>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px; margin-bottom:24px;">
                <div class="card">
                    <div class="card-header">
                        <h3>&#128106; Students per Class</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="classChart" height="220"></canvas>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3>&#127942; Grade Distribution (Active Term)</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="gradeChart" height="220"></canvas>
                    </div>
                </div>
            </div>

            <?php if ($avgBySubject): ?>
            <div class="card" style="margin-bottom:24px;">
                <div class="card-header">
                    <h3>&#128218; Average Marks per Subject</h3>
                </div>
                <div class="card-body">
                    <canvas id="subjChart" height="100"></canvas>
                </div>
            </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h3>&#11088; Top 10 Students (Active Term)</h3>
                </div>
                <div class="card-body" style="padding:0;">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Student Name</th>
                                <th>Class</th>
                                <th>Average Mark</th>
                                <th>Performance Bar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topStudents as $i=>$s):
                                [$g] = get_grade($s['avg'],'O-Level'); 
                                $gc = grade_color($g);
                            ?>
                            <tr>
                                <td><?=$i+1?></td>
                                <td><strong><?=htmlspecialchars($s['student_name'])?></strong></td>
                                <td><?=htmlspecialchars($s['class_name'])?></td>
                                <td><strong><?=$s['avg']?>%</strong></td>
                                <td>
                                    <div style="background:var(--border-color); border-radius:10px; height:8px; width:100%; max-width:160px; overflow:hidden;">
                                        <div style="background:<?=$gc?>; height:8px; border-radius:10px; width:<?=min(100,$s['avg'])?>%;"></div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (!$topStudents): ?>
                            <tr>
                                <td colspan="5" style="text-align:center; color:var(--text-muted); padding:30px; font-weight:600;">No results recorded for the active term yet.</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
const blue = 'hsl(231, 68%, 45%)';
const green = 'hsl(142, 70%, 35%)';
const orange = 'hsl(35, 90%, 42%)';
const red = 'hsl(0, 75%, 45%)';

// Class chart
new Chart(document.getElementById('classChart'), {
    type: 'bar',
    data: {
        labels: <?=json_encode(array_map(fn($r)=>$r['class_name'].($r['stream']?' '.$r['stream']:''),$byClass))?>,
        datasets: [{
            label: 'Students',
            data: <?=json_encode(array_column($byClass,'total'))?>,
            backgroundColor: blue,
            borderRadius: 6
        }]
    },
    options: {
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
});

// Grade doughnut
const grades = <?=json_encode(array_column($gradeDistrib,'grade'))?>;
const gcounts = <?=json_encode(array_column($gradeDistrib,'cnt'))?>;
const gcolors = grades.map(g => ['D1','D2','A'].includes(g) ? blue : ['C3','C4','C5','C6','B','C'].includes(g) ? green : ['P7','P8','D','E'].includes(g) ? orange : red);

new Chart(document.getElementById('gradeChart'), {
    type: 'doughnut',
    data: {
        labels: grades,
        datasets: [{
            data: gcounts,
            backgroundColor: gcolors,
            borderWidth: 2,
            borderColor: '#ffffff'
        }]
    },
    options: {
        plugins: { legend: { position: 'right' } }
    }
});

// Subject chart
<?php if ($avgBySubject): ?>
new Chart(document.getElementById('subjChart'), {
    type: 'bar',
    data: {
        labels: <?=json_encode(array_column($avgBySubject,'subject_name'))?>,
        datasets: [{
            label: 'Avg Marks',
            data: <?=json_encode(array_column($avgBySubject,'avg'))?>,
            backgroundColor: blue,
            borderRadius: 6
        }]
    },
    options: {
        indexAxis: 'y',
        plugins: { legend: { display: false } },
        scales: { x: { beginAtZero: true, max: 100 } }
    }
});
<?php endif; ?>
</script>
</body>
</html>
