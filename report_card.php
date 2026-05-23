<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
check_login(); check_role('teacher');

$student_id = (int)($_GET['student_id'] ?? 0);
$term_id    = (int)($_GET['term_id']    ?? 0);
$print      = isset($_GET['print']);

if (!$student_id || !$term_id) { echo "Missing parameters."; exit(); }

$student = $pdo->prepare("SELECT s.*, c.class_name, c.stream, c.level as class_level FROM students s LEFT JOIN classes c ON s.class_id=c.id WHERE s.id=?");
$student->execute([$student_id]); $student = $student->fetch();
if (!$student) { echo "Student not found."; exit(); }

$term = $pdo->prepare("SELECT * FROM terms WHERE id=?");
$term->execute([$term_id]); $term = $term->fetch();

$results = $pdo->prepare("SELECT r.*, sub.subject_name, sub.subject_code, sub.is_compulsory
    FROM results r JOIN subjects sub ON r.subject_id=sub.id
    WHERE r.student_id=? AND r.term_id=? AND (r.bot_marks IS NOT NULL OR r.integration IS NOT NULL OR r.eot_marks IS NOT NULL)
    ORDER BY sub.is_compulsory DESC, sub.subject_name");
$results->execute([$student_id, $term_id]); $results = $results->fetchAll();

// Fees — safe query
$fees = null;
try {
    $fs = $pdo->prepare("SELECT * FROM fees_payments WHERE student_id=? AND term_id=? ORDER BY created_at DESC LIMIT 1");
    $fs->execute([$student_id, $term_id]); $fees = $fs->fetch();
} catch (Exception $e) {}

// Totals & position
$totalMarks = 0; $count = 0; $points = [];
foreach ($results as $r) {
    $totalMarks += $r['total']; $count++;
    if ($student['level'] === 'O-Level') {
        [$g] = get_grade($r['total'], 'O-Level');
        $points[] = grade_to_points_olevel($g);
    }
}
$average = $count > 0 ? round($totalMarks / $count, 1) : 0;
sort($points);
$aggregate = array_sum(array_slice($points, 0, 8));

$cr = $pdo->prepare("SELECT student_id, AVG(total) as avg FROM results WHERE term_id=? AND class_id=? GROUP BY student_id ORDER BY avg DESC");
$cr->execute([$term_id, $student['class_id']]); $cr = $cr->fetchAll();
$position = 1;
foreach ($cr as $row) { if ($row['student_id'] == $student_id) break; $position++; }
$classSize = count($cr);

[$overallGrade] = get_grade($average, $student['level']);
$feesBalance  = $fees ? $fees['balance']      : ($student['fees_balance'] ?? 0);
$feesPaid     = $fees ? $fees['amount_paid']  : ($student['fees_paid']    ?? 0);
$feesTotal    = $fees ? $fees['total_fees']   : ($student['total_fees']   ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Report Card — <?= htmlspecialchars($student['student_name']) ?></title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap');

:root {
    --primary: hsl(231, 68%, 45%);
    --primary-light: hsl(231, 68%, 96%);
    --secondary: hsl(225, 20%, 96%);
    --bg-main: hsl(225, 25%, 95%);
    --text-main: hsl(231, 40%, 15%);
    --text-muted: hsl(231, 12%, 48%);
    --border-color: hsl(225, 20%, 85%);
    --success: hsl(142, 70%, 35%);
    --success-light: hsl(142, 70%, 95%);
    --warning: hsl(35, 90%, 42%);
    --warning-light: hsl(35, 90%, 95%);
    --danger: hsl(0, 75%, 45%);
    --danger-light: hsl(0, 75%, 95%);
    
    --radius-sm: 6px;
    --radius-md: 10px;
}

* { 
    margin: 0; 
    padding: 0; 
    box-sizing: border-box; 
}

body { 
    font-family: 'Plus Jakarta Sans', -apple-system, sans-serif; 
    background: var(--bg-main); 
    color: var(--text-main);
    line-height: 1.4;
    -webkit-font-smoothing: antialiased;
}

.wrap { 
    max-width: 800px; 
    margin: 30px auto; 
    padding: 0 15px;
}

.no-print { 
    display: flex; 
    gap: 12px; 
    margin-bottom: 20px; 
}

.btn { 
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 22px; 
    border: none; 
    border-radius: var(--radius-sm); 
    font-size: 13px; 
    font-weight: 700; 
    cursor: pointer; 
    text-decoration: none; 
    transition: all 0.2s;
}

.btn-blue  { background: var(--primary); color: white; }
.btn-blue:hover { background: hsl(231, 68%, 38%); }
.btn-green { background: var(--success); color: white; }
.btn-green:hover { background: hsl(142, 70%, 28%); }

/* Report Card container (A4 Ratio-optimized) */
.rc { 
    background: white; 
    padding: 40px; 
    border: 1px solid var(--border-color); 
    border-radius: var(--radius-md); 
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05); 
}

/* Header */
.hdr { 
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    border-bottom: 3px double var(--primary); 
    padding-bottom: 20px; 
    margin-bottom: 20px;
    gap: 10px;
}

.hdr img { 
    width: 90px; 
    height: 90px; 
    border-radius: 50%; 
    object-fit: contain; 
    border: 3px solid var(--primary); 
    background: white; 
    box-shadow: 0 4px 12px rgba(26, 35, 126, 0.15); 
    display: block;
}

.hdr-text h2 { 
    color: var(--primary); 
    font-size: 22px; 
    font-weight: 900;
    text-transform: uppercase; 
    letter-spacing: 1.5px;
    margin-top: 2px;
}

.hdr-text h3 { 
    font-size: 13px; 
    color: var(--text-muted); 
    margin: 4px 0 2px; 
    font-weight: 700; 
    text-transform: uppercase; 
    letter-spacing: 0.5px; 
}

.hdr-text p { 
    font-size: 11px; 
    color: var(--text-muted); 
}

/* Term banner */
.term-banner { 
    background: linear-gradient(135deg, var(--primary), hsl(231, 60%, 55%)); 
    color: white; 
    padding: 10px 18px; 
    font-size: 12px; 
    font-weight: 700; 
    margin-bottom: 20px; 
    border-radius: var(--radius-sm); 
    display: flex; 
    justify-content: space-between; 
    flex-wrap: wrap; 
    gap: 12px;
}

.term-banner span { 
    display: inline-flex; 
    align-items: center; 
    gap: 6px; 
}

/* Student info grid */
.info-grid { 
    display: grid; 
    grid-template-columns: 1fr 1fr; 
    border: 1.5px solid var(--border-color); 
    border-radius: var(--radius-sm); 
    margin-bottom: 20px; 
    overflow: hidden; 
}

.info-cell { 
    padding: 10px 16px; 
    font-size: 12px; 
    border-bottom: 1px solid var(--border-color); 
    background: white;
}

.info-cell:nth-child(odd) { 
    border-right: 1px solid var(--border-color); 
    background: var(--secondary); 
}

.info-cell:nth-last-child(-n+2) { 
    border-bottom: none; 
}

.info-cell strong { 
    color: var(--primary); 
    display: inline-block; 
    min-width: 120px; 
    font-size: 11px; 
    text-transform: uppercase; 
    letter-spacing: 0.5px;
}

/* Results table */
.rt { 
    width: 100%; 
    border-collapse: collapse; 
    font-size: 11px; 
    margin-bottom: 6px; 
    border: 1.5px solid var(--border-color);
}

.rt thead th { 
    background: var(--primary); 
    color: white; 
    padding: 10px 8px; 
    text-align: center; 
    border: 1px solid hsl(231, 68%, 38%); 
    font-weight: 700;
}

.rt thead th.subj-col { 
    text-align: left; 
    padding-left: 12px; 
}

.rt tbody td { 
    padding: 8px; 
    border: 1px solid var(--border-color); 
    text-align: center; 
    vertical-align: middle; 
}

.rt tbody td.subj-col { 
    text-align: left; 
    font-weight: 600;
    padding-left: 12px; 
}

.rt tbody tr:nth-child(even) td { 
    background: var(--secondary); 
}

.rt tbody tr.compulsory td { 
    background: hsl(231, 50%, 98%);
}

.rt tfoot td { 
    background: var(--primary-light); 
    color: var(--primary); 
    font-weight: 800; 
    padding: 10px 8px; 
    border: 1.5px solid var(--border-color); 
}

.rt tfoot td.subj-col { 
    text-align: left; 
    padding-left: 12px; 
}

/* Summary boxes */
.sum-row { 
    display: grid; 
    grid-template-columns: repeat(4, 1fr); 
    gap: 12px; 
    margin: 20px 0; 
}

.sum-box { 
    border: 1.5px solid var(--border-color); 
    border-radius: var(--radius-sm); 
    padding: 12px 8px; 
    text-align: center; 
    background: var(--secondary);
}

.sum-box .lbl { 
    font-size: 10px; 
    color: var(--text-muted); 
    text-transform: uppercase; 
    margin-bottom: 6px; 
    letter-spacing: 0.5px;
    font-weight: 700;
}

.sum-box .val { 
    font-size: 22px; 
    font-weight: 800; 
    color: var(--primary); 
}

/* Fees */
.fees-section { 
    border: 1.5px solid var(--border-color); 
    border-radius: var(--radius-sm); 
    padding: 16px 20px; 
    margin: 20px 0; 
    background: hsl(225, 20%, 98%); 
}

.fees-title { 
    font-size: 13px; 
    font-weight: 800; 
    color: var(--primary); 
    margin-bottom: 12px; 
    border-bottom: 1px solid var(--border-color); 
    padding-bottom: 6px; 
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.fees-row { 
    display: grid; 
    grid-template-columns: 1fr 1fr 1fr; 
    gap: 12px; 
}

.fees-box { 
    text-align: center; 
    padding: 10px 8px; 
    background: white; 
    border-radius: var(--radius-sm); 
    border: 1px solid var(--border-color); 
}

.fees-box .fl { 
    font-size: 10px; 
    color: var(--text-muted); 
    margin-bottom: 4px; 
    font-weight: 600;
}

.fees-box .fv { 
    font-size: 15px; 
    font-weight: 800; 
}

/* Grading key */
.gkey { 
    border: 1.5px solid var(--border-color); 
    border-radius: var(--radius-sm); 
    padding: 16px 20px; 
    margin: 20px 0; 
    font-size: 11px; 
    background: hsl(225, 20%, 98%); 
}

.gkey-title { 
    font-weight: 800; 
    color: var(--primary); 
    margin-bottom: 10px; 
    font-size: 12px; 
    text-transform: uppercase; 
    letter-spacing: 0.5px; 
}

.gkey-table { 
    width: 100%; 
    border-collapse: collapse; 
    font-size: 10px; 
}

.gkey-table th { 
    background: var(--primary); 
    color: white; 
    padding: 6px 8px; 
    text-align: center; 
    border: 1px solid hsl(231, 68%, 38%); 
}

.gkey-table td { 
    padding: 6px 8px; 
    border: 1px solid var(--border-color); 
    text-align: center; 
}

.gkey-table tr:nth-child(even) td { 
    background: var(--secondary); 
}

.remark-key { 
    margin-top: 12px; 
    color: var(--text-muted); 
    font-size: 10.5px; 
    line-height: 1.6; 
}

/* Remarks */
.remarks-section { 
    margin: 20px 0; 
    display: grid; 
    grid-template-columns: 1fr 1fr; 
    gap: 16px; 
}

.remark-box { 
    border: 1.5px solid var(--border-color); 
    border-radius: var(--radius-sm); 
    padding: 16px 20px; 
    font-size: 12px; 
    background: white; 
}

.remark-box .remark-label { 
    color: var(--primary); 
    font-weight: 800; 
    font-size: 11px; 
    text-transform: uppercase; 
    letter-spacing: 0.5px; 
    margin-bottom: 12px; 
    display: block; 
    border-bottom: 1px solid var(--border-color); 
    padding-bottom: 6px; 
}

.remark-line { 
    border-bottom: 1.5px dashed var(--border-color); 
    min-height: 24px; 
    margin-bottom: 8px; 
}

/* Competency Reference Table */
.comp-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 10px;
    margin: 20px 0;
    border: 1.5px solid var(--border-color);
}
.comp-table th {
    background: var(--primary);
    color: white;
    padding: 8px;
    text-align: left;
    border: 1px solid hsl(231, 68%, 38%);
}
.comp-table td {
    padding: 8px;
    border: 1px solid var(--border-color);
}

/* Signatures */
.sign-row { 
    display: grid; 
    grid-template-columns: 1fr 1fr; 
    gap: 40px; 
    margin-top: 30px; 
}

.sign-box { 
    text-align: center; 
    font-size: 11px; 
}

.sign-line { 
    border-top: 1.5px solid var(--primary); 
    margin-top: 36px; 
    padding-top: 8px; 
    color: var(--primary); 
    font-weight: 700; 
    text-transform: uppercase;
    font-size: 11px; 
}

.footer-note {
    margin-top: 40px;
    border-top: 1px solid var(--border-color);
    padding-top: 12px;
    font-size: 10px;
    color: var(--text-muted);
    text-align: center;
}

@media print {
    body { background: white; color: black; }
    .no-print { display: none !important; }
    .wrap { margin: 0; max-width: 100%; padding: 0; width: 100%; }
    .rc { border: none; padding: 0; box-shadow: none; }
    .rt thead th, .gkey-table th, .comp-table th { background: #1a237e !important; color: white !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .rt tbody tr:nth-child(even) td, .gkey-table tr:nth-child(even) td { background: #f5f7ff !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .rt tfoot td { background: #e8eaf6 !important; color: #1a237e !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .sum-box { background: #f5f7ff !important; border: 1px solid #c5cae9 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .fees-section, .gkey, .remark-box { background: #f9faff !important; border: 1.5px solid #c5cae9 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    @page { size: A4 portrait; margin: 12mm 15mm; }
}
</style>
</head>
<body>
<div class="wrap">

<?php if (!$print): ?>
<div class="no-print">
    <button onclick="window.print()" class="btn btn-blue">&#128424; Print Report Card</button>
    <a href="view_results.php?term_id=<?= $term_id ?>&class_id=<?= $student['class_id'] ?>" class="btn btn-green">&#8592; Back to List</a>
</div>
<?php endif; ?>

<div class="rc">

    <!-- ① SCHOOL HEADER -->
    <div class="hdr">
        <img src="../assets/images/LOGO.png" alt="Logo" onerror="this.style.display='none'">
        <div class="hdr-text">
            <h2>Bubulo Secondary School</h2>
            <h3>Student Progress Report Card</h3>
            <p>P.O. Box 280, Bubulo, Manafwa District, Eastern Uganda &nbsp;|&nbsp; Email: info@bubulo.ac.ug</p>
        </div>
    </div>

    <!-- ② TERM BANNER -->
    <div class="term-banner">
        <span>&#128197; <?= htmlspecialchars($term['term_name'] . ' ' . $term['academic_year']) ?></span>
        <?php if (!empty($term['term_begins_on'])): ?>
        <span>&#128198; Begins: <?= date('d M Y', strtotime($term['term_begins_on'])) ?></span>
        <?php endif; ?>
        <?php if (!empty($term['term_closes_on'])): ?>
        <span>&#128198; Closes: <?= date('d M Y', strtotime($term['term_closes_on'])) ?></span>
        <?php endif; ?>
        <?php if (!empty($term['next_term_begins_on'])): ?>
        <span>&#127381; Next Term: <?= date('d M Y', strtotime($term['next_term_begins_on'])) ?></span>
        <?php endif; ?>
    </div>

    <!-- ③ STUDENT INFO -->
    <div class="info-grid">
        <div class="info-cell"><strong>Student Name:</strong> <?= htmlspecialchars($student['student_name']) ?></div>
        <div class="info-cell"><strong>Reg No:</strong> <?= htmlspecialchars($student['reg_no'] ?: '—') ?></div>
        <div class="info-cell"><strong>Class:</strong> <?= htmlspecialchars($student['class_name'] . ($student['stream'] ? ' ' . $student['stream'] : '')) ?></div>
        <div class="info-cell"><strong>Level:</strong> <?= htmlspecialchars($student['level']) ?></div>
        <div class="info-cell"><strong>Class Position:</strong> <?= $position ?> out of <?= $classSize ?></div>
        <div class="info-cell"><strong>Academic Year:</strong> <?= htmlspecialchars($term['academic_year'] ?? '') ?></div>
    </div>

    <!-- ④ RESULTS TABLE -->
    <table class="rt">
        <thead>
            <tr>
                <th class="subj-col" style="width:28px;">#</th>
                <th class="subj-col" style="min-width:140px;">Subject</th>
                <th>BOT<br>/20</th>
                <th>AI<br>/20</th>
                <th>EOT<br>/60</th>
                <th>Total<br>/100</th>
                <th>Grade</th>
                <th>Level</th>
                <th>Remark</th>
            </tr>
        </thead>
        <tbody>
        <?php
        $totBOT=$totINT=$totEOT=0;
        foreach ($results as $i => $r):
            [$grade] = get_grade($r['total'], $student['level']);
            $gc  = grade_color($grade);
            
            $bot_v  = $r['bot_marks'] !== null ? number_format((float)$r['bot_marks'], 1) : '—';
            $int_v  = $r['integration'] !== null ? number_format((float)$r['integration'], 1) : '—';
            $eot_v  = $r['eot_marks'] !== null ? number_format((float)$r['eot_marks'], 1) : '—';
            
            $totBOT  += ($r['bot_marks'] !== null ? (float)$r['bot_marks'] : 0);
            $totINT  += ($r['integration'] !== null ? (float)$r['integration'] : 0);
            $totEOT  += ($r['eot_marks'] !== null ? (float)$r['eot_marks'] : 0);
            
            $comp_level = competency_level($r['total']);
            $comp_color = ['EE'=>'#1565c0','ME'=>'#2e7d32','AE'=>'#e65100','BE'=>'#c62828'][$comp_level] ?? '#333';
        ?>
        <tr class="<?= $r['is_compulsory'] ? 'compulsory' : '' ?>">
            <td><?= $i + 1 ?></td>
            <td class="subj-col"><?= htmlspecialchars($r['subject_name']) ?><?= $r['is_compulsory'] ? ' *' : '' ?></td>
            <td><?= $bot_v ?></td>
            <td><?= $int_v ?></td>
            <td><?= $eot_v ?></td>
            <td><strong><?= number_format($r['total'], 1) ?></strong></td>
            <td><strong style="color:<?= $gc ?>"><?= $grade ?></strong></td>
            <td><strong style="color:<?= $comp_color ?>"><?= $comp_level ?></strong></td>
            <td style="color:<?= $comp_color ?>;font-size:9.5px;font-weight:600;text-align:left;padding-left:8px;">
                <?= $comp_level ?>: <?= subject_remark_full($r['total']) ?>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$results): ?>
        <tr><td colspan="9" style="text-align:center;color:#888;padding:20px;font-size:12px;">No results entered yet for this term.</td></tr>
        <?php endif; ?>
        </tbody>
        <?php if ($results): ?>
        <tfoot>
            <tr>
                <td colspan="2" class="subj-col">TOTAL</td>
                <td><?= round($totBOT, 1) ?></td>
                <td><?= round($totINT, 1) ?></td>
                <td><?= round($totEOT, 1) ?></td>
                <td colspan="4"></td>
            </tr>
        </tfoot>
        <?php endif; ?>
    </table>
    
    <p style="font-size:10px;color:var(--text-muted);margin-bottom:12px;">
        * Core &nbsp;|&nbsp; BOT=Beginning of Term /20 &nbsp;|&nbsp; AI=Activity of Integration /20 &nbsp;|&nbsp; EOT=End of Term /60
    </p>

    <!-- ⑤ SUMMARY BOXES -->
    <div class="sum-row">
        <div class="sum-box"><div class="lbl">Subjects Sat</div><div class="val"><?= count($results) ?></div></div>
        <div class="sum-box"><div class="lbl">Average</div><div class="val"><?= $average ?></div></div>
        <div class="sum-box"><div class="lbl">Overall Grade</div><div class="val" style="color:<?= grade_color($overallGrade) ?>"><?= $overallGrade ?></div></div>
        <?php if ($student['level'] === 'O-Level'): ?>
        <div class="sum-box"><div class="lbl">Aggregate (Best 8)</div><div class="val"><?= $aggregate ?></div></div>
        <?php else: ?>
        <div class="sum-box"><div class="lbl">Position</div><div class="val"><?= $position ?>/<?= $classSize ?></div></div>
        <?php endif; ?>
    </div>

    <!-- ⑥ FEES STATUS -->
    <div class="fees-section">
        <div class="fees-title">&#128181; School Fees Status — <?= htmlspecialchars($term['term_name'] . ' ' . ($term['academic_year'] ?? '')) ?></div>
        <div class="fees-row">
            <div class="fees-box">
                <div class="fl">Total School Fees</div>
                <div class="fv" style="color:var(--primary);">UGX <?= number_format($feesTotal) ?></div>
            </div>
            <div class="fees-box">
                <div class="fl">Amount Paid</div>
                <div class="fv" style="color:var(--success);">UGX <?= number_format($feesPaid) ?></div>
            </div>
            <div class="fees-box">
                <div class="fl">Balance Remaining</div>
                <div class="fv" style="color:<?= $feesBalance > 0 ? 'var(--danger)' : 'var(--success)' ?>;">
                    <?= $feesBalance > 0 ? 'UGX ' . number_format($feesBalance) : '&#9989; Cleared' ?>
                </div>
            </div>
        </div>
        <?php if ($fees && !empty($fees['notes'])): ?>
        <p style="font-size:11px;color:var(--text-muted);margin-top:8px;">Note: <?= htmlspecialchars($fees['notes']) ?></p>
        <?php endif; ?>
    </div>

    <!-- ⑦ GRADING KEY -->
    <div class="gkey">
        <div class="gkey-title">Grading Scale — <?= $student['level'] ?></div>
        <?php if ($student['level'] === 'O-Level'): ?>
        <table class="gkey-table">
            <thead>
                <tr><th>Grade</th><th>Marks</th><th>Remark</th><th>Grade</th><th>Marks</th><th>Remark</th><th>Grade</th><th>Marks</th><th>Remark</th></tr>
            </thead>
            <tbody>
                <tr><td><strong>D1</strong></td><td>80–100</td><td>Distinction</td><td><strong>C5</strong></td><td>60–64</td><td>Credit</td><td><strong>P8</strong></td><td>40–44</td><td>Pass</td></tr>
                <tr><td><strong>D2</strong></td><td>75–79</td><td>Distinction</td><td><strong>C6</strong></td><td>55–59</td><td>Credit</td><td><strong>F9</strong></td><td>0–39</td><td>Fail</td></tr>
                <tr><td><strong>C3</strong></td><td>70–74</td><td>Credit</td><td><strong>P7</strong></td><td>45–54</td><td>Pass</td><td></td><td></td><td></td></tr>
                <tr><td><strong>C4</strong></td><td>65–69</td><td>Credit</td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
            </tbody>
        </table>
        <?php else: ?>
        <table class="gkey-table">
            <thead>
                <tr><th>Grade</th><th>Marks</th><th>Remark</th><th>Grade</th><th>Marks</th><th>Remark</th><th>Grade</th><th>Marks</th><th>Remark</th></tr>
            </thead>
            <tbody>
                <tr><td><strong>A</strong></td><td>80–100</td><td>Distinction</td><td><strong>D</strong></td><td>50–59</td><td>Pass</td><td><strong>F</strong></td><td>0–34</td><td>Fail</td></tr>
                <tr><td><strong>B</strong></td><td>70–79</td><td>Credit</td><td><strong>E</strong></td><td>40–49</td><td>Pass</td><td></td><td></td><td></td></tr>
                <tr><td><strong>C</strong></td><td>60–69</td><td>Credit</td><td><strong>O</strong></td><td>35–39</td><td>Subsidiary</td><td></td><td></td><td></td></tr>
            </tbody>
        </table>
        <?php endif; ?>
        <div class="remark-key">
            <strong>Competency Levels:</strong><br>
            <span style="color:#1565c0; font-weight:700;">EE</span> Exceeding Expectations (80–100%) &nbsp;|&nbsp;
            <span style="color:#2e7d32; font-weight:700;">ME</span> Meeting Expectations (60–79%) &nbsp;|&nbsp;
            <span style="color:#e65100; font-weight:700;">AE</span> Approaching Expectations (50–59%) &nbsp;|&nbsp;
            <span style="color:#c62828; font-weight:700;">BE</span> Below Expectations (0–49%)
        </div>
    </div>

    <!-- ⑧ REMARKS -->
    <div class="remarks-section">
        <div class="remark-box">
            <span class="remark-label">Class Teacher's Remarks</span>
            <div class="remark-line"></div>
            <div class="remark-line"></div>
        </div>
        <div class="remark-box">
            <span class="remark-label">Head Teacher's Remarks</span>
            <div class="remark-line"></div>
            <div class="remark-line"></div>
        </div>
    </div>

    <!-- Competency Reference -->
    <table class="comp-table">
        <thead>
            <tr>
                <th style="width: 250px;">Level</th>
                <th>Remark / Descriptor</th>
            </tr>
        </thead>
        <tbody>
            <tr><td style="font-weight:700;color:#1565c0;">Exceeding Expectations (EE)</td><td>Learner consistently demonstrates excellent mastery of competencies.</td></tr>
            <tr><td style="font-weight:700;color:#2e7d32;">Meeting Expectations (ME)</td><td>Learner adequately demonstrates the required competencies.</td></tr>
            <tr><td style="font-weight:700;color:#e65100;">Approaching Expectations (AE)</td><td>Learner is developing competencies but needs more support and practice.</td></tr>
            <tr><td style="font-weight:700;color:#c62828;">Below Expectations (BE)</td><td>Learner has not yet achieved the expected competencies and requires remedial support.</td></tr>
        </tbody>
    </table>

    <!-- ⑨ SIGNATURES -->
    <div class="sign-row">
        <div class="sign-box"><div class="sign-line">Class Teacher &amp; Date</div></div>
        <div class="sign-box"><div class="sign-line">Head Teacher / Principal &amp; Date</div></div>
    </div>

    <div class="footer-note">
        Generated: <?= date('d M Y, H:i') ?> &mdash; Bubulo Report Card System
    </div>

</div><!-- .rc -->
</div><!-- .wrap -->
<?php if ($print): ?><script>window.onload = () => window.print();</script><?php endif; ?>
</body>
</html>
