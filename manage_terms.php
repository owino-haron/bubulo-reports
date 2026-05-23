<?php
session_start(); require_once '../includes/db.php'; require_once '../includes/functions.php';
check_login(); check_role('admin');

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add'])) {
        if ($_POST['is_active'] ?? 0) $pdo->exec("UPDATE terms SET is_active=0");
        $pdo->prepare("INSERT INTO terms (term_name,academic_year,is_active,term_begins_on,term_ends_on,term_closes_on,next_term_begins_on) VALUES (?,?,?,?,?,?,?)")
            ->execute([trim($_POST['term_name']), trim($_POST['academic_year']),
                       isset($_POST['is_active']) ? 1 : 0,
                       $_POST['term_begins_on'] ?: null, $_POST['term_ends_on'] ?: null,
                       $_POST['term_closes_on'] ?: null, $_POST['next_term_begins_on'] ?: null]);
        $msg = "<p class='success'>&#9989; Term added successfully.</p>";

    } elseif (isset($_POST['set_active'])) {
        $pdo->exec("UPDATE terms SET is_active=0");
        $pdo->prepare("UPDATE terms SET is_active=1 WHERE id=?")->execute([(int)$_POST['tid']]);
        $msg = "<p class='success'>&#9989; Active term updated.</p>";

    } elseif (isset($_POST['update_term'])) {
        $pdo->prepare("UPDATE terms SET term_name=?, academic_year=?, term_begins_on=?, term_ends_on=?, term_closes_on=?, next_term_begins_on=? WHERE id=?")
            ->execute([trim($_POST['term_name']), trim($_POST['academic_year']),
                       $_POST['term_begins_on'] ?: null, $_POST['term_ends_on'] ?: null,
                       $_POST['term_closes_on'] ?: null, $_POST['next_term_begins_on'] ?: null,
                       (int)$_POST['tid']]);
        $msg = "<p class='success'>&#9989; Term updated.</p>";

    } elseif (isset($_POST['delete'])) {
        $pdo->prepare("DELETE FROM terms WHERE id=?")->execute([(int)$_POST['tid']]);
        $msg = "<p class='success'>Term deleted.</p>";
    }
}

$terms = $pdo->query("SELECT * FROM terms ORDER BY academic_year DESC, id")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Terms &mdash; Bubulo Report Card System</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
.edit-panel { display:none; background:#f5f7ff; border:1px solid #e8eaf6; border-radius:8px; padding:16px; margin-top:10px; }
.edit-panel.open { display:block; }
.date-grid { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-bottom:10px; }
.date-grid .form-group { margin:0; }
.date-grid label { font-size:11px; }
.date-grid input { padding:5px 8px; font-size:12px; }
.term-row td { vertical-align:top; }
.active-badge { display:inline-flex; align-items:center; gap:5px; background:#e8f5e9; color:#2e7d32; font-size:12px; font-weight:700; padding:4px 10px; border-radius:20px; border:1px solid #a5d6a7; }
.inactive-badge { display:inline-flex; align-items:center; gap:5px; background:#f5f5f5; color:#888; font-size:12px; font-weight:600; padding:4px 10px; border-radius:20px; border:1px solid #ddd; }
.date-info { font-size:11px; color:#666; line-height:1.8; }
.date-info span { display:block; }
.date-info strong { color:#3949ab; }
</style>
</head>
<body>
<div class="layout">
<?php include '../includes/sidebar_admin.php'; ?>
<div class="main">
    <div class="topbar">
        <h1>&#128197; Manage Terms</h1>
        <div class="topbar-right">
            <span>&#128100; <?= htmlspecialchars($_SESSION['fullname']) ?></span>
            <a href="logout.php">Logout</a>
        </div>
    </div>
    <div class="content">
        <?= $msg ?>

        <!-- Add Term -->
        <div class="card">
            <div class="card-header"><h3>&#43; Add New Term</h3></div>
            <div class="card-body">
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Term Name</label>
                            <input type="text" name="term_name" placeholder="e.g. Term 1" required>
                        </div>
                        <div class="form-group">
                            <label>Academic Year</label>
                            <input type="text" name="academic_year" placeholder="e.g. 2025" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Term Begins On</label>
                            <input type="date" name="term_begins_on">
                        </div>
                        <div class="form-group">
                            <label>Term Ends On</label>
                            <input type="date" name="term_ends_on">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Term Closes On</label>
                            <input type="date" name="term_closes_on">
                        </div>
                        <div class="form-group">
                            <label>Next Term Begins On</label>
                            <input type="date" name="next_term_begins_on">
                        </div>
                    </div>
                    <div class="form-group" style="display:flex;align-items:center;gap:8px;margin-top:4px;">
                        <input type="checkbox" name="is_active" id="act" style="width:auto;">
                        <label for="act" style="margin:0;font-weight:600;font-size:13px;">Set as Active Term</label>
                    </div>
                    <div class="form-actions">
                        <button type="submit" name="add" class="btn btn-primary" style="width:auto;">&#43; Add Term</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Terms Table -->
        <div class="card">
            <div class="card-header">
                <h3>&#128197; All Terms (<?= count($terms) ?>)</h3>
                <span style="font-size:12px;color:var(--text-muted);">Click <strong>Edit</strong> to update term details</span>
            </div>
            <div class="card-body" style="padding:0;">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Term</th>
                            <th>Year</th>
                            <th>Status</th>
                            <th>Dates</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($terms as $i => $t): ?>
                    <tr class="term-row">
                        <td><?= $i + 1 ?></td>
                        <td><strong><?= htmlspecialchars($t['term_name']) ?></strong></td>
                        <td><?= htmlspecialchars($t['academic_year']) ?></td>
                        <td>
                            <?php if ($t['is_active']): ?>
                                <span class="active-badge">&#9989; Active</span>
                            <?php else: ?>
                                <span class="inactive-badge">&#9679; Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="date-info">
                                <?php if ($t['term_begins_on']): ?>
                                <span><strong>Begins:</strong> <?= date('d M Y', strtotime($t['term_begins_on'])) ?></span>
                                <?php endif; ?>
                                <?php if ($t['term_ends_on']): ?>
                                <span><strong>Ends:</strong> <?= date('d M Y', strtotime($t['term_ends_on'])) ?></span>
                                <?php endif; ?>
                                <?php if ($t['term_closes_on']): ?>
                                <span><strong>Closes:</strong> <?= date('d M Y', strtotime($t['term_closes_on'])) ?></span>
                                <?php endif; ?>
                                <?php if ($t['next_term_begins_on']): ?>
                                <span><strong>Next Term:</strong> <?= date('d M Y', strtotime($t['next_term_begins_on'])) ?></span>
                                <?php endif; ?>
                                <?php if (!$t['term_begins_on'] && !$t['term_ends_on']): ?>
                                <span style="color:#bbb;">No dates set</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                                <!-- Edit toggle -->
                                <button type="button" onclick="toggleEdit(<?= $t['id'] ?>)" class="btn btn-sm" style="background:#3949ab;color:white;">&#9998; Edit</button>

                                <!-- Set Active -->
                                <?php if (!$t['is_active']): ?>
                                <form method="POST" style="display:inline;margin:0;">
                                    <input type="hidden" name="tid" value="<?= $t['id'] ?>">
                                    <button type="submit" name="set_active" class="btn btn-sm btn-green">&#9989; Set Active</button>
                                </form>
                                <?php endif; ?>

                                <!-- Delete -->
                                <form method="POST" style="display:inline;margin:0;" onsubmit="return confirm('Delete this term and all its results?')">
                                    <input type="hidden" name="tid" value="<?= $t['id'] ?>">
                                    <button type="submit" name="delete" class="btn btn-sm btn-red">&#128465; Delete</button>
                                </form>
                            </div>

                            <!-- Inline Edit Panel -->
                            <div class="edit-panel" id="edit-<?= $t['id'] ?>">
                                <form method="POST">
                                    <input type="hidden" name="tid" value="<?= $t['id'] ?>">
                                    <div class="date-grid" style="grid-template-columns:1fr 1fr;margin-bottom:8px;">
                                        <div class="form-group" style="margin:0;">
                                            <label>Term Name</label>
                                            <input type="text" name="term_name" value="<?= htmlspecialchars($t['term_name']) ?>" required>
                                        </div>
                                        <div class="form-group" style="margin:0;">
                                            <label>Academic Year</label>
                                            <input type="text" name="academic_year" value="<?= htmlspecialchars($t['academic_year']) ?>" required>
                                        </div>
                                    </div>
                                    <div class="date-grid">
                                        <div class="form-group" style="margin:0;">
                                            <label>Term Begins On</label>
                                            <input type="date" name="term_begins_on" value="<?= htmlspecialchars($t['term_begins_on'] ?? '') ?>">
                                        </div>
                                        <div class="form-group" style="margin:0;">
                                            <label>Term Ends On</label>
                                            <input type="date" name="term_ends_on" value="<?= htmlspecialchars($t['term_ends_on'] ?? '') ?>">
                                        </div>
                                        <div class="form-group" style="margin:0;">
                                            <label>Term Closes On</label>
                                            <input type="date" name="term_closes_on" value="<?= htmlspecialchars($t['term_closes_on'] ?? '') ?>">
                                        </div>
                                        <div class="form-group" style="margin:0;">
                                            <label>Next Term Begins</label>
                                            <input type="date" name="next_term_begins_on" value="<?= htmlspecialchars($t['next_term_begins_on'] ?? '') ?>">
                                        </div>
                                    </div>
                                    <div style="display:flex;gap:8px;margin-top:10px;">
                                        <button type="submit" name="update_term" class="btn btn-sm btn-green">&#128190; Save Changes</button>
                                        <button type="button" onclick="toggleEdit(<?= $t['id'] ?>)" class="btn btn-sm" style="background:#888;color:white;">Cancel</button>
                                    </div>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$terms): ?>
                    <tr><td colspan="6" style="text-align:center;color:#888;padding:30px;">No terms found. Add one above.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>
</div>
<script>
function toggleEdit(id) {
    const panel = document.getElementById('edit-' + id);
    panel.classList.toggle('open');
}
</script>
</body>
</html>
