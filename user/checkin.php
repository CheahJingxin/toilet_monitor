<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('student');

$toiletId = (int)($_GET['toilet_id'] ?? $_POST['toilet_id'] ?? 0);
if (!is_user_assigned($conn, current_user_id(), $toiletId)) {
    set_flash('error', 'You are not assigned to that toilet.');
    redirect('/user/dashboard.php');
}

$stmt = $conn->prepare("SELECT * FROM toilets WHERE id = ?");
$stmt->bind_param('i', $toiletId);
$stmt->execute();
$toilet = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$toilet) { redirect('/user/dashboard.php'); }

// Prevent duplicate active check-in
$active = get_active_session($conn, current_user_id(), $toiletId);
if ($active) {
    set_flash('error', 'You already have an active check-in for this toilet. Please check out first.');
    redirect('/user/toilet.php?id=' . $toiletId);
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Re-check race condition right before inserting
    $active = get_active_session($conn, current_user_id(), $toiletId);
    if ($active) {
        set_flash('error', 'You already have an active check-in for this toilet.');
        redirect('/user/toilet.php?id=' . $toiletId);
    }

    $comment = trim($_POST['comment'] ?? '');
    $userId = current_user_id();

    $stmt = $conn->prepare("INSERT INTO toilet_sessions (toilet_id, user_id, checkin_time, checkin_comment, status) VALUES (?, ?, NOW(), ?, 'active')");
    $stmt->bind_param('iis', $toiletId, $userId, $comment);
    $stmt->execute();
    $sessionId = $stmt->insert_id;
    $stmt->close();

    $uploadResult = save_session_photos($conn, $sessionId, 'checkin', 'photos');

    $msg = 'Check-in recorded successfully.';
    if ($uploadResult['errors']) {
        $msg .= ' (Some photos had issues: ' . implode('; ', $uploadResult['errors']) . ')';
    }
    set_flash('success', $msg);
    redirect('/user/toilet.php?id=' . $toiletId);
}

$pageTitle = 'Check In';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-header"><h1>Check In — <?php echo e($toilet['code']); ?></h1></div>

<div class="card card-narrow">
    <?php if ($error): ?><div class="alert alert-error"><?php echo e($error); ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="toilet_id" value="<?php echo (int)$toiletId; ?>">
        <p><strong>Date/Time:</strong> Recorded automatically on submit.</p>
        <label>Photos of toilet condition (before) <span class="muted">you may select multiple</span>
            <input type="file" name="photos[]" accept="image/*" capture="environment" multiple>
        </label>
        <label>Comment
            <textarea name="comment" rows="4" placeholder="e.g. Floor wet and rubbish bin full."></textarea>
        </label>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Submit Check In</button>
            <a class="btn btn-plain" href="toilet.php?id=<?php echo (int)$toiletId; ?>">Cancel</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
