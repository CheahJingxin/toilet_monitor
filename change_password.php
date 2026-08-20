<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$error = '';
$success = '';
$forced = !empty($_SESSION['must_change_password']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $stmt = $conn->prepare("SELECT password_hash FROM users WHERE id = ?");
    $stmt->bind_param('i', $_SESSION['user_id']);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();

    if (!$row || !password_verify($current, $row['password_hash'])) {
        $error = 'Current password is incorrect.';
    } elseif (strlen($new) < 6) {
        $error = 'New password must be at least 6 characters.';
    } elseif ($new !== $confirm) {
        $error = 'New password and confirmation do not match.';
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?");
        $stmt->bind_param('si', $hash, $_SESSION['user_id']);
        $stmt->execute();
        $stmt->close();
        $_SESSION['must_change_password'] = false;
        set_flash('success', 'Password updated successfully.');
        redirect('/index.php');
    }
}

$pageTitle = 'Change Password';
require __DIR__ . '/includes/header.php';
?>
<div class="page-header"><h1>Change Password</h1></div>
<?php if ($forced): ?>
    <div class="alert alert-warning">This is your first login (or your password was reset). Please set a new password to continue.</div>
<?php endif; ?>
<div class="card card-narrow">
    <?php if ($error): ?><div class="alert alert-error"><?php echo e($error); ?></div><?php endif; ?>
    <form method="post">
        <label>Current Password
            <input type="password" name="current_password" required autofocus>
        </label>
        <label>New Password
            <input type="password" name="new_password" required minlength="6">
        </label>
        <label>Confirm New Password
            <input type="password" name="confirm_password" required minlength="6">
        </label>
        <button type="submit" class="btn btn-primary">Update Password</button>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
