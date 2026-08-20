<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$students = $conn->query("SELECT * FROM users WHERE role='student' ORDER BY full_name")->fetch_all(MYSQLI_ASSOC);
$toilets = $conn->query("SELECT * FROM toilets ORDER BY code")->fetch_all(MYSQLI_ASSOC);

$selectedUserId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : (isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $selectedUserId) {
    $conn->begin_transaction();
    try {
        $del = $conn->prepare("DELETE FROM user_toilets WHERE user_id = ?");
        $del->bind_param('i', $selectedUserId);
        $del->execute();
        $del->close();

        $toiletIds = $_POST['toilet_ids'] ?? [];
        if (is_array($toiletIds) && count($toiletIds)) {
            $ins = $conn->prepare("INSERT INTO user_toilets (user_id, toilet_id) VALUES (?, ?)");
            foreach ($toiletIds as $tid) {
                $tid = (int)$tid;
                $ins->bind_param('ii', $selectedUserId, $tid);
                $ins->execute();
            }
            $ins->close();
        }
        $conn->commit();
        set_flash('success', 'Toilet assignments updated.');
    } catch (Exception $ex) {
        $conn->rollback();
        set_flash('error', 'Could not update assignments.');
    }
    redirect('/admin/assign.php?user_id=' . $selectedUserId);
}

$assignedIds = [];
if ($selectedUserId) {
    $stmt = $conn->prepare("SELECT toilet_id FROM user_toilets WHERE user_id = ?");
    $stmt->bind_param('i', $selectedUserId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) { $assignedIds[] = (int)$row['toilet_id']; }
    $stmt->close();
}

$pageTitle = 'Assign Toilets';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-header"><h1>Assign Toilets to Students</h1></div>

<div class="card card-narrow">
    <form method="get">
        <label>Select Student
            <select name="user_id" onchange="this.form.submit()">
                <option value="">-- Choose a student --</option>
                <?php foreach ($students as $s): ?>
                <option value="<?php echo (int)$s['id']; ?>" <?php echo $selectedUserId===(int)$s['id']?'selected':''; ?>>
                    <?php echo e($s['full_name'] . ' (' . $s['username'] . ')'); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </label>
    </form>
</div>

<?php if ($selectedUserId): ?>
<div class="card card-narrow">
    <h2>Assign Toilets</h2>
    <form method="post">
        <input type="hidden" name="user_id" value="<?php echo (int)$selectedUserId; ?>">
        <div class="checkbox-grid">
        <?php foreach ($toilets as $t): ?>
            <label class="checkbox-label">
                <input type="checkbox" name="toilet_ids[]" value="<?php echo (int)$t['id']; ?>"
                    <?php echo in_array((int)$t['id'], $assignedIds, true) ? 'checked' : ''; ?>>
                <?php echo e($t['code'] . ' - ' . $t['name']); ?>
            </label>
        <?php endforeach; if (!$toilets): ?>
            <p class="muted">No toilets available. Please add toilets first.</p>
        <?php endif; ?>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Assignments</button>
        </div>
    </form>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
