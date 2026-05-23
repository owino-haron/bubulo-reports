<?php
function check_login() {
    if (!isset($_SESSION['user_id'])) { header('Location: ../index.php'); exit(); }
}
function check_role($role) {
    if ($_SESSION['role'] !== $role) { header('Location: ../index.php'); exit(); }
}

// New Uganda curriculum grading (O-Level)
function get_grade_olevel($total) {
    if ($total >= 80) return ['D1', 'Distinction'];
    if ($total >= 75) return ['D2', 'Distinction'];
    if ($total >= 70) return ['C3', 'Credit'];
    if ($total >= 65) return ['C4', 'Credit'];
    if ($total >= 60) return ['C5', 'Credit'];
    if ($total >= 55) return ['C6', 'Credit'];
    if ($total >= 45) return ['P7', 'Pass'];
    if ($total >= 40) return ['P8', 'Pass'];
    return ['F9', 'Fail'];
}

// A-Level grading
function get_grade_alevel($total) {
    if ($total >= 80) return ['A',  'Distinction'];
    if ($total >= 70) return ['B',  'Credit'];
    if ($total >= 60) return ['C',  'Credit'];
    if ($total >= 50) return ['D',  'Pass'];
    if ($total >= 40) return ['E',  'Pass'];
    if ($total >= 35) return ['O',  'Subsidiary'];
    return ['F', 'Fail'];
}

function get_grade($total, $level) {
    return $level === 'A-Level' ? get_grade_alevel($total) : get_grade_olevel($total);
}

// O-Level points (for aggregate)
function grade_to_points_olevel($grade) {
    $map = ['D1'=>1,'D2'=>2,'C3'=>3,'C4'=>4,'C5'=>5,'C6'=>6,'P7'=>7,'P8'=>8,'F9'=>9];
    return $map[$grade] ?? 9;
}

function grade_color($grade) {
    if (in_array($grade, ['D1','D2','A']))    return '#1565c0';
    if (in_array($grade, ['C3','C4','C5','C6','B','C'])) return '#2e7d32';
    if (in_array($grade, ['P7','P8','D','E','O'])) return '#e65100';
    return '#c62828';
}

// Subject remark based on total score — New Uganda Curriculum standard
function subject_remark($total) {
    if ($total >= 80) return 'Excellent';
    if ($total >= 70) return 'Very Good';
    if ($total >= 60) return 'Good';
    if ($total >= 50) return 'Fair';
    return 'Below Expectations';
}

// Full teacher remark description
function subject_remark_full($total) {
    if ($total >= 80) return 'Excellent performance. Demonstrates outstanding understanding and application of competencies.';
    if ($total >= 70) return 'Very good work. Shows strong understanding and good application of skills and knowledge.';
    if ($total >= 60) return 'Good performance. Demonstrates satisfactory understanding of the required competencies.';
    if ($total >= 50) return 'Fair attempt. Needs more practice and improvement in some competencies.';
    return 'Below expectations. Requires close guidance and extra effort to improve.';
}

// Competency level
function competency_level($total) {
    if ($total >= 80) return 'EE';
    if ($total >= 60) return 'ME';
    if ($total >= 50) return 'AE';
    return 'BE';
}

function competency_label($total) {
    if ($total >= 80) return 'Exceeding Expectations';
    if ($total >= 60) return 'Meeting Expectations';
    if ($total >= 50) return 'Approaching Expectations';
    return 'Below Expectations';
}

// Remark color
function remark_color($remark) {
    $map = [
        'Excellent'          => '#1565c0',
        'Very Good'          => '#2e7d32',
        'Good'               => '#2e7d32',
        'Fair'               => '#e65100',
        'Below Expectations' => '#c62828',
    ];
    return $map[$remark] ?? '#333';
}

function render_header($title, $pdo) {
    $activeTerm = $pdo->query("SELECT term_name, academic_year FROM terms WHERE is_active=1 LIMIT 1")->fetch();
    $termText = $activeTerm ? htmlspecialchars($activeTerm['term_name'].' '.$activeTerm['academic_year']) : 'No Active Term';
    echo '
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; padding-bottom: 15px; border-bottom: 1px solid #eee;">
        <h1 style="margin:0;">' . $title . '</h1>
        <div style="text-align: right;">
            <span style="display:block; font-weight:700; color:var(--primary);">&#128100; ' . htmlspecialchars($_SESSION['fullname']) . '</span>
            <small style="color:var(--text-muted);">' . $termText . '</small>
        </div>
    </div>';
}
