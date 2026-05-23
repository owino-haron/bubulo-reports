<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
check_login(); check_role('teacher');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

$uid = $_SESSION['user_id'];
$teacher = $pdo->prepare("SELECT id FROM teachers WHERE user_id=?");
$teacher->execute([$uid]); $teacher=$teacher->fetch(); $tid=$teacher?$teacher['id']:0;

$msg = '';
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_results'])) {
    $term_id    = (int)$_POST['term_id'];
    $class_id   = (int)$_POST['class_id'];
    $subject_id = (int)$_POST['subject_id'];
    $saved = 0;
    
    foreach ($_POST['results'] as $student_id => $m) {
        $bot   = ($m['bot']   === '' || $m['bot']   === null) ? null : min(20, max(0, (float)$m['bot']));
        $integ = ($m['integ'] === '' || $m['integ'] === null) ? null : min(20, max(0, (float)$m['integ']));
        $eot   = ($m['eot']   === '' || $m['eot']   === null) ? null : min(60, max(0, (float)$m['eot']));
        $fa1   = 0;
        $fa2   = 0;
        $summ  = 0;
        
        if ($bot === null && $integ === null && $eot === null) {
            $pdo->prepare("DELETE FROM results WHERE student_id=? AND subject_id=? AND term_id=?")->execute([$student_id, $subject_id, $term_id]);
            continue;
        }
        
        $lvl = $pdo->prepare("SELECT level FROM students WHERE id=?");
        $lvl->execute([$student_id]); $level = $lvl->fetchColumn() ?: 'O-Level';
        $total = round(($bot ?? 0) + ($integ ?? 0) + ($eot ?? 0), 1);
        [$grade, $remark] = get_grade($total, $level);
        $sub_remark = subject_remark($total);
        
        $pdo->prepare("INSERT INTO results
            (student_id,subject_id,teacher_id,term_id,class_id,bot_marks,fa1,fa2,integration,eot_marks,summative,total,grade,remark,subject_remark)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE
            bot_marks=VALUES(bot_marks),fa1=VALUES(fa1),fa2=VALUES(fa2),
            integration=VALUES(integration),eot_marks=VALUES(eot_marks),
            summative=VALUES(summative),total=VALUES(total),
            grade=VALUES(grade),remark=VALUES(remark),
            subject_remark=VALUES(subject_remark),
            teacher_id=VALUES(teacher_id),updated_at=NOW()")
            ->execute([$student_id,$subject_id,$tid,$term_id,$class_id,
                       $bot,$fa1,$fa2,$integ,$eot,$summ,$total,$grade,$remark,$sub_remark]);
        $saved++;
    }
    $msg = "<p class='success'>&#9989; $saved result(s) saved.</p>";
}

$terms   = $pdo->query("SELECT * FROM terms ORDER BY academic_year DESC, id")->fetchAll();
$classes = $pdo->query("SELECT * FROM classes ORDER BY level, class_name")->fetchAll();
$activeTerm = $pdo->query("SELECT id FROM terms WHERE is_active=1 LIMIT 1")->fetchColumn();

$sel_term  = (int)($_POST['term_id']  ?? $_GET['term_id']  ?? $activeTerm ?? 0);
$sel_class = (int)($_POST['class_id'] ?? $_GET['class_id'] ?? 0);
$sel_subject = (int)($_POST['subject_id'] ?? $_GET['subject_id'] ?? 0);

$my_subjects = [];
$classLevel = '';
$subjectName = '';

if ($sel_class) {
    $classLevel = $pdo->prepare("SELECT level FROM classes WHERE id=?");
    $classLevel->execute([$sel_class]); $classLevel=$classLevel->fetchColumn();
    
    // Fetch subjects assigned to this teacher in this class
    $stmt = $pdo->prepare("SELECT s.* FROM teacher_subjects ts JOIN subjects s ON ts.subject_id=s.id WHERE ts.teacher_id=? AND ts.class_id=? ORDER BY s.subject_name");
    $stmt->execute([$tid, $sel_class]);
    $my_subjects = $stmt->fetchAll();
    
    // Fallback: if teacher has NO assignments in the system at all, allow selecting any subject for this class level
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM teacher_subjects WHERE teacher_id=?");
    $stmt->execute([$tid]);
    $hasAnyAssignments = $stmt->fetchColumn() > 0;
    if (!$hasAnyAssignments) {
        $stmt = $pdo->prepare("SELECT * FROM subjects WHERE level=? ORDER BY subject_name");
        $stmt->execute([$classLevel]);
        $my_subjects = $stmt->fetchAll();
    }
}

if ($sel_subject) {
    $subjectName = $pdo->prepare("SELECT subject_name FROM subjects WHERE id=?");
    $subjectName->execute([$sel_subject]); $subjectName=$subjectName->fetchColumn();
}

$students = $existing = [];
if ($sel_term && $sel_class && $sel_subject) {
    $students = $pdo->prepare("SELECT s.id, s.student_name, s.reg_no, s.level FROM students s WHERE s.class_id=? ORDER BY s.student_name");
    $students->execute([$sel_class]); $students=$students->fetchAll();
    if ($students) {
        $sids = array_column($students,'id');
        $in_s = implode(',', array_fill(0,count($sids),'?'));
        $rows = $pdo->prepare("SELECT * FROM results WHERE term_id=? AND subject_id=? AND student_id IN ($in_s)");
        $rows->execute(array_merge([$sel_term, $sel_subject], $sids));
        foreach ($rows->fetchAll() as $r) {
            $existing[$r['student_id']] = $r;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Enter Results — Teacher Portal</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
.filter-bar { background:white; padding:16px 20px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.07); margin-bottom:20px; display:flex; gap:14px; flex-wrap:wrap; align-items:flex-end; }
.filter-bar .form-group { margin:0; flex:1; min-width:160px; }
.filter-bar button { width:auto; padding:9px 22px; margin:0; }
.results-table input { width:80px; padding:6px; border:1px solid #ccc; border-radius:5px; text-align:center; font-weight:600; }
.results-table input:focus { border-color:#3949ab; outline:none; }
.save-status { font-weight:700; font-size:11px; }
.save-bar { position:sticky; bottom:0; background:white; border-top:2px solid #e8eaf6; padding:12px 20px; display:flex; justify-content:flex-end; gap:12px; z-index:10; box-shadow:0 -2px 8px rgba(0,0,0,0.07); }
</style>
</head>
<body>
<div class="layout">
<?php include '../includes/sidebar_teacher.php'; ?>
<div class="main">
    <div class="topbar">
        <h1>📚 Enter Results</h1>
        <div class="topbar-right">
            <span>👨‍🏫 <?= htmlspecialchars($_SESSION['fullname']) ?></span>
            <a href="logout.php">Logout</a>
        </div>
    </div>
    <div class="content">
        <?= $msg ?>

        <div class="curriculum-note">
            &#127979; <strong>New Curriculum Standard:</strong> BOT /20 &nbsp;+&nbsp; Integration Activity (AI) /20 &nbsp;+&nbsp; End of Term Exam (EOT) /60 &nbsp;=&nbsp; <strong>Total /100</strong>
        </div>

        <form method="GET" class="filter-bar">
            <div class="form-group">
                <label>Term</label>
                <select name="term_id" required>
                    <option value="">-- Select Term --</option>
                    <?php foreach ($terms as $t): ?>
                    <option value="<?=$t['id']?>" <?=$sel_term==$t['id']?'selected':''?>>
                        <?=htmlspecialchars($t['term_name'].' '.$t['academic_year'])?>
                        <?=$t['is_active']?' (Active) ✅':''?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Class</label>
                <select name="class_id" onchange="this.form.submit()" required>
                    <option value="">-- Select Class --</option>
                    <?php foreach ($classes as $c): ?>
                    <option value="<?=$c['id']?>" <?=$sel_class==$c['id']?'selected':''?>>
                        <?=htmlspecialchars($c['class_name'].($c['stream']?' '.$c['stream']:'').' ('.$c['level'].')')?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Subject</label>
                <select name="subject_id" required>
                    <option value="">-- Select Subject --</option>
                    <?php foreach ($my_subjects as $s): ?>
                    <option value="<?=$s['id']?>" <?=$sel_subject==$s['id']?'selected':''?>>
                        <?=htmlspecialchars($s['subject_name'].' ('.$s['level'].')')?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">&#128269; Load Mark Sheet</button>
        </form>

        <?php if ($sel_term && $sel_class && $sel_subject && $students): ?>
        <form method="POST">
            <input type="hidden" name="term_id"  value="<?=$sel_term?>">
            <input type="hidden" name="class_id" value="<?=$sel_class?>">
            <input type="hidden" name="subject_id" value="<?=$sel_subject?>">

            <div class="card">
                <div class="card-header">
                    <h3>&#128106; Students List — <?= htmlspecialchars($subjectName) ?></h3>
                </div>
                <div class="card-body" style="padding:0;">
                    <table class="results-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Student Name</th>
                                <th>Reg No</th>
                                <th>BOT /20</th>
                                <th>AI /20</th>
                                <th>EOT /60</th>
                                <th>Total /100</th>
                                <th>Grade</th>
                                <th>Remark</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $i => $st):
                                $ex  = $existing[$st['id']] ?? null;
                                $key = $st['id'].'-'.$sel_subject;
                            ?>
                            <tr>
                                <td><?=$i+1?></td>
                                <td><strong><?=htmlspecialchars($st['student_name'])?></strong></td>
                                <td style="color:#888; font-size:12px;"><?=htmlspecialchars($st['reg_no'])?></td>
                                <td>
                                    <input type="number" name="results[<?=$st['id']?>][bot]"
                                        value="<?=$ex && $ex['bot_marks']!==null?$ex['bot_marks']:''?>" min="0" max="20" step="0.5"
                                        oninput="if(+this.value>20)this.value=20; calc('<?=$key?>')" 
                                        onblur="autosave('<?=$key?>', <?=$st['id']?>, <?=$sel_subject?>, <?=$sel_term?>, <?=$sel_class?>)"
                                        class="f-bot-<?=$key?>">
                                </td>
                                <td>
                                    <input type="number" name="results[<?=$st['id']?>][integ]"
                                        value="<?=$ex && $ex['integration']!==null?$ex['integration']:''?>" min="0" max="20" step="0.5"
                                        oninput="if(+this.value>20)this.value=20; calc('<?=$key?>')" 
                                        onblur="autosave('<?=$key?>', <?=$st['id']?>, <?=$sel_subject?>, <?=$sel_term?>, <?=$sel_class?>)"
                                        class="f-int-<?=$key?>">
                                </td>
                                <td>
                                    <input type="number" name="results[<?=$st['id']?>][eot]"
                                        value="<?=$ex && $ex['eot_marks']!==null?$ex['eot_marks']:''?>" min="0" max="60" step="0.5"
                                        oninput="if(+this.value>60)this.value=60; calc('<?=$key?>')" 
                                        onblur="autosave('<?=$key?>', <?=$st['id']?>, <?=$sel_subject?>, <?=$sel_term?>, <?=$sel_class?>)"
                                        class="f-eot-<?=$key?>">
                                </td>
                                <td><strong id="tot-<?=$key?>"><?=$ex && $ex['total']!==null?$ex['total']:'-'?></strong></td>
                                <td>
                                    <span class="badge" id="grd-<?=$key?>" style="background:var(--primary-light); color:<?=grade_color($ex?$ex['grade']:'')?>; font-weight:700;">
                                        <?=$ex?$ex['grade']:'-'?>
                                    </span>
                                </td>
                                <td><span id="rmk-<?=$key?>" style="color:<?=remark_color($ex?$ex['subject_remark']:'')?>; font-weight:600; font-size:12px;"><?=$ex?$ex['subject_remark']:'-'?></span></td>
                                <td><span class="save-status" id="status-<?=$key?>"></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="save-bar">
                <button type="submit" name="save_results" class="btn btn-green">&#128190; Save All Results</button>
            </div>
        </form>
        <?php elseif ($sel_term && $sel_class && $sel_subject): ?>
            <p style="color:#888;padding:20px;">No students found for this class.</p>
        <?php elseif ($sel_class && !$sel_subject): ?>
            <p style="color:#888;padding:20px;">Please select a Subject above to load the mark sheet.</p>
        <?php else: ?>
            <p style="color:#888;padding:20px;">Please select Term and Class above to load the subjects list.</p>
        <?php endif; ?>
    </div>
</div>
</div>
<script>
const isOLevel = <?= json_encode($classLevel === 'O-Level') ?>;
const gradeColors = {
    'D1':'var(--primary)','D2':'var(--primary)','A':'var(--primary)',
    'C3':'var(--success)','C4':'var(--success)','C5':'var(--success)','C6':'var(--success)','B':'var(--success)','C':'var(--success)',
    'P7':'var(--warning)','P8':'var(--warning)','D':'var(--warning)','E':'var(--warning)','O':'var(--warning)',
    'F9':'var(--danger)','F':'var(--danger)'
};
const remarkColors = {
    'Excellent':'#1565c0', 'Very Good':'#2e7d32', 'Good':'#2e7d32', 'Fair':'#e65100', 'Below Expectations':'#c62828'
};

function v(cls){
    const val = document.querySelector('.'+cls)?.value;
    return (val === '' || val === undefined) ? null : parseFloat(val);
}

function calc(k){
    const bot=v('f-bot-'+k), int_=v('f-int-'+k), eot=v('f-eot-'+k);
    if (bot === null && int_ === null && eot === null) {
        document.getElementById('tot-'+k).textContent = '-';
        document.getElementById('grd-'+k).textContent = '-';
        document.getElementById('grd-'+k).style.color = '#333';
        document.getElementById('rmk-'+k).textContent = '-';
        document.getElementById('rmk-'+k).style.color = '#333';
        return;
    }
    const tot = Math.round(((bot ?? 0) + (int_ ?? 0) + (eot ?? 0)) * 10) / 10;
    document.getElementById('tot-'+k).textContent = tot.toFixed(1);
    let g = isOLevel ? 'F9' : 'F';
    if (isOLevel) {
        if(tot>=80)g='D1'; else if(tot>=75)g='D2'; else if(tot>=70)g='C3';
        else if(tot>=65)g='C4'; else if(tot>=60)g='C5'; else if(tot>=55)g='C6';
        else if(tot>=45)g='P7'; else if(tot>=40)g='P8';
    } else {
        if(tot>=80)g='A'; else if(tot>=70)g='B'; else if(tot>=60)g='C';
        else if(tot>=50)g='D'; else if(tot>=40)g='E'; else if(tot>=35)g='O';
    }
    const gEl=document.getElementById('grd-'+k);
    gEl.textContent=g; gEl.style.color=gradeColors[g]||'#333';
    let r='Below Expectations';
    if(tot>=80)r='Excellent'; else if(tot>=70)r='Very Good';
    else if(tot>=60)r='Good'; else if(tot>=50)r='Fair';
    
    const rEl = document.getElementById('rmk-'+k);
    rEl.textContent=r;
    rEl.style.color=remarkColors[r]||'#333';
}

function autosave(k, studentId, subjectId, termId, classId) {
    const statusEl = document.getElementById('status-'+k);
    statusEl.innerHTML = '<span style="color:var(--primary); font-weight:700; font-size:11px;">Saving...</span>';
    
    const bot   = document.querySelector('.f-bot-'+k).value;
    const integ = document.querySelector('.f-int-'+k).value;
    const eot   = document.querySelector('.f-eot-'+k).value;

    const payload = {
        student_id: studentId,
        subject_id: subjectId,
        term_id: termId,
        class_id: classId,
        bot: bot === '' ? null : parseFloat(bot),
        integ: integ === '' ? null : parseFloat(integ),
        eot: eot === '' ? null : parseFloat(eot)
    };

    fetch('../includes/save_result_ajax.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(res => {
        if (res.success) {
            statusEl.innerHTML = '<span style="color:var(--success); font-weight:700; font-size:11px;">Saved ✅</span>';
            if (res.data.total === '-') {
                document.getElementById('tot-'+k).textContent = '-';
                document.getElementById('grd-'+k).textContent = '-';
                document.getElementById('grd-'+k).style.color = '#333';
                document.getElementById('rmk-'+k).textContent = '-';
                document.getElementById('rmk-'+k).style.color = '#333';
            } else {
                document.getElementById('tot-'+k).textContent = res.data.total;
                const gEl = document.getElementById('grd-'+k);
                gEl.textContent = res.data.grade;
                gEl.style.color = gradeColors[res.data.grade] || '#333';
                const rEl = document.getElementById('rmk-'+k);
                rEl.textContent = res.data.remark;
                rEl.style.color = remarkColors[res.data.remark] || '#333';
            }
            
            setTimeout(() => {
                if (statusEl.innerHTML.includes('Saved')) {
                    statusEl.innerHTML = '';
                }
            }, 2000);
        } else {
            statusEl.innerHTML = `<span style="color:var(--danger); font-weight:700; font-size:11px;">Error ❌</span>`;
            console.error('Save failed:', res.message);
        }
    })
    .catch(err => {
        statusEl.innerHTML = '<span style="color:var(--danger); font-weight:700; font-size:11px;">Offline ❌</span>';
        console.error('Fetch error:', err);
    });
}
</script>
</body>
</html>
