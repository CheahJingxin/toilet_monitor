<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$action = $_GET['action'] ?? 'list';
$error = '';

// ---- DELETE ----
if ($action === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'student'");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    set_flash('success', 'Student account deleted.');
    redirect('/admin/users.php');
}

// ---- ADD / EDIT form handling ----
$editUser = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND role = 'student'");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $editUser = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$editUser) { redirect('/admin/users.php'); }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($action, ['add', 'edit'], true)) {
    $username = trim($_POST['username'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
    $password = $_POST['password'] ?? '';

    if ($username === '' || $full_name === '') {
        $error = 'Username and full name are required.';
    } else {
        if ($action === 'add') {
            if ($password === '') { $password = 'Passw0rd'; } // default temp password
            $chk = $conn->prepare("SELECT id FROM users WHERE username = ?");
            $chk->bind_param('s', $username);
            $chk->execute();
            $chk->store_result();
            if ($chk->num_rows > 0) {
                $error = 'That username is already taken.';
            }
            $chk->close();

            if (!$error) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (username, password_hash, full_name, role, must_change_password, status) VALUES (?, ?, ?, 'student', 1, ?)");
                $stmt->bind_param('ssss', $username, $hash, $full_name, $status);
                $stmt->execute();
                $stmt->close();
                set_flash('success', "Student account created. Temporary password: $password");
                redirect('/admin/users.php');
            }
        } else { // edit
            $id = (int)$_POST['id'];
            $chk = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
            $chk->bind_param('si', $username, $id);
            $chk->execute();
            $chk->store_result();
            if ($chk->num_rows > 0) {
                $error = 'That username is already taken.';
            }
            $chk->close();

            if (!$error) {
                if (!empty($_POST['reset_password'])) {
                    $newpass = $password !== '' ? $password : 'Passw0rd';
                    $hash = password_hash($newpass, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE users SET username=?, full_name=?, status=?, password_hash=?, must_change_password=1 WHERE id=? AND role='student'");
                    $stmt->bind_param('ssssi', $username, $full_name, $status, $hash, $id);
                    $stmt->execute();
                    $stmt->close();
                    set_flash('success', "Student updated. New temporary password: $newpass");
                } else {
                    $stmt = $conn->prepare("UPDATE users SET username=?, full_name=?, status=? WHERE id=? AND role='student'");
                    $stmt->bind_param('sssi', $username, $full_name, $status, $id);
                    $stmt->execute();
                    $stmt->close();
                    set_flash('success', 'Student updated.');
                }
                redirect('/admin/users.php');
            }
        }
    }
    // repopulate for re-display on error
    if ($action === 'edit') {
        $editUser = ['id' => $_POST['id'], 'username' => $username, 'full_name' => $full_name, 'status' => $status];
    }
}

$students = $conn->query("SELECT * FROM users WHERE role = 'student' ORDER BY full_name")->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Manage Students';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <h1>Manage Students</h1>
    <?php if ($action === 'list'): ?><a class="btn btn-primary" href="?action=add">+ Add Student</a><?php endif; ?>
</div>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="card card-narrow">
    <h2><?php echo $action === 'add' ? 'Add Student' : 'Edit Student'; ?></h2>
    <?php if ($error): ?><div class="alert alert-error"><?php echo e($error); ?></div><?php endif; ?>
    <form method="post" action="?action=<?php echo $action; ?><?php echo $action==='edit' ? '&id='.(int)$editUser['id'] : ''; ?>">
        <?php if ($action === 'edit'): ?><input type="hidden" name="id" value="<?php echo (int)$editUser['id']; ?>"><?php endif; ?>
        <label>Username
            <input type="text" name="username" required value="<?php echo e($editUser['username'] ?? ''); ?>">
        </label>
        <label>Full Name
            <input type="text" name="full_name" required value="<?php echo e($editUser['full_name'] ?? ''); ?>">
        </label>
        <label>Status
            <select name="status">
                <option value="active" <?php echo (($editUser['status'] ?? 'active')==='active')?'selected':''; ?>>Active</option>
                <option value="inactive" <?php echo (($editUser['status'] ?? '')==='inactive')?'selected':''; ?>>Inactive</option>
            </select>
        </label>
        <?php if ($action === 'add'): ?>
        <label>Temporary Password <span class="muted">(leave blank to use default: Passw0rd)</span>
            <input type="text" name="password" placeholder="Passw0rd">
        </label>
        <p class="muted small">The student will be required to set their own password on first login.</p>
        <?php else: ?>
        <label class="checkbox-label">
            <input type="checkbox" name="reset_password" value="1" onclick="document.getElementById('rp').style.display=this.checked?'block':'none'">
            Reset password
        </label>
        <div id="rp" style="display:none">
            <label>New Temporary Password <span class="muted">(leave blank to use default: Passw0rd)</span>
                <input type="text" name="password" placeholder="Passw0rd">
            </label>
        </div>
        <?php endif; ?>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?php echo $action === 'add' ? 'Create Student' : 'Save Changes'; ?></button>
            <a class="btn btn-plain" href="users.php">Cancel</a>
        </div>
    </form>
</div>
<?php else: ?>
<div class="table-wrap">
<table class="table">
<thead><tr><th>Username</th><th>Full Name</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($students as $s): ?>
<tr>
    <td><?php echo e($s['username']); ?></td>
    <td><?php echo e($s['full_name']); ?></td>
    <td><span class="badge badge-<?php echo $s['status']==='active'?'success':'muted'; ?>"><?php echo e($s['status']); ?></span></td>
    <td><?php echo format_dt($s['created_at']); ?></td>
    <td class="actions">
        <a href="?action=edit&id=<?php echo (int)$s['id']; ?>">Edit</a>
        <a href="assign.php?user_id=<?php echo (int)$s['id']; ?>">Assign Toilets</a>
        <a href="?action=delete&id=<?php echo (int)$s['id']; ?>" onclick="return confirm('Delete this student account? This cannot be undone.');" class="danger">Delete</a>
    </td>
</tr>
<?php endforeach; if (!$students): ?>
<tr><td colspan="5" class="muted">No students yet.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
