<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$action = $_GET['action'] ?? 'list';
$error = '';

if ($action === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare("DELETE FROM toilets WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    set_flash('success', 'Toilet deleted.');
    redirect('/admin/toilets.php');
}

$editToilet = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM toilets WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $editToilet = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$editToilet) { redirect('/admin/toilets.php'); }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($action, ['add', 'edit'], true)) {
    $code = trim($_POST['code'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

    if ($code === '' || $name === '') {
        $error = 'Toilet code and name are required.';
    } else {
        if ($action === 'add') {
            $chk = $conn->prepare("SELECT id FROM toilets WHERE code = ?");
            $chk->bind_param('s', $code);
            $chk->execute();
            $chk->store_result();
            if ($chk->num_rows > 0) { $error = 'That toilet code already exists.'; }
            $chk->close();

            if (!$error) {
                $stmt = $conn->prepare("INSERT INTO toilets (code, name, location, status) VALUES (?, ?, ?, ?)");
                $stmt->bind_param('ssss', $code, $name, $location, $status);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Toilet added.');
                redirect('/admin/toilets.php');
            }
        } else {
            $id = (int)$_POST['id'];
            $chk = $conn->prepare("SELECT id FROM toilets WHERE code = ? AND id != ?");
            $chk->bind_param('si', $code, $id);
            $chk->execute();
            $chk->store_result();
            if ($chk->num_rows > 0) { $error = 'That toilet code already exists.'; }
            $chk->close();

            if (!$error) {
                $stmt = $conn->prepare("UPDATE toilets SET code=?, name=?, location=?, status=? WHERE id=?");
                $stmt->bind_param('ssssi', $code, $name, $location, $status, $id);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Toilet updated.');
                redirect('/admin/toilets.php');
            }
        }
    }
    if ($action === 'edit') {
        $editToilet = ['id' => $_POST['id'], 'code' => $code, 'name' => $name, 'location' => $location, 'status' => $status];
    }
}

$toilets = $conn->query("SELECT * FROM toilets ORDER BY code")->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Manage Toilets';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <h1>Manage Toilets</h1>
    <?php if ($action === 'list'): ?><a class="btn btn-primary" href="?action=add">+ Add Toilet</a><?php endif; ?>
</div>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="card card-narrow">
    <h2><?php echo $action === 'add' ? 'Add Toilet' : 'Edit Toilet'; ?></h2>
    <?php if ($error): ?><div class="alert alert-error"><?php echo e($error); ?></div><?php endif; ?>
    <form method="post" action="?action=<?php echo $action; ?><?php echo $action==='edit' ? '&id='.(int)$editToilet['id'] : ''; ?>">
        <?php if ($action === 'edit'): ?><input type="hidden" name="id" value="<?php echo (int)$editToilet['id']; ?>"><?php endif; ?>
        <label>Toilet Code / Number <span class="muted">e.g. T01</span>
            <input type="text" name="code" required value="<?php echo e($editToilet['code'] ?? ''); ?>">
        </label>
        <label>Name / Description
            <input type="text" name="name" required value="<?php echo e($editToilet['name'] ?? ''); ?>" placeholder="e.g. Block A Level 2 Male Toilet">
        </label>
        <label>Location <span class="muted">(optional)</span>
            <input type="text" name="location" value="<?php echo e($editToilet['location'] ?? ''); ?>">
        </label>
        <label>Status
            <select name="status">
                <option value="active" <?php echo (($editToilet['status'] ?? 'active')==='active')?'selected':''; ?>>Active</option>
                <option value="inactive" <?php echo (($editToilet['status'] ?? '')==='inactive')?'selected':''; ?>>Inactive</option>
            </select>
        </label>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?php echo $action === 'add' ? 'Create Toilet' : 'Save Changes'; ?></button>
            <a class="btn btn-plain" href="toilets.php">Cancel</a>
        </div>
    </form>
</div>
<?php else: ?>
<div class="table-wrap">
<table class="table">
<thead><tr><th>Code</th><th>Name</th><th>Location</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($toilets as $t): ?>
<tr>
    <td><?php echo e($t['code']); ?></td>
    <td><?php echo e($t['name']); ?></td>
    <td><?php echo e($t['location']); ?></td>
    <td><span class="badge badge-<?php echo $t['status']==='active'?'success':'muted'; ?>"><?php echo e($t['status']); ?></span></td>
    <td class="actions">
        <a href="?action=edit&id=<?php echo (int)$t['id']; ?>">Edit</a>
        <a href="?action=delete&id=<?php echo (int)$t['id']; ?>" onclick="return confirm('Delete this toilet? This cannot be undone.');" class="danger">Delete</a>
    </td>
</tr>
<?php endforeach; if (!$toilets): ?>
<tr><td colspan="5" class="muted">No toilets yet.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
