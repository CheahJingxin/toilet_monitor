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

// RULE: cannot check out unless there is an active check-in for this toilet by this user
$active = get_active_session($conn, current_user_id(), $toiletId);
if (!$active) {
    set_flash('error', 'You do not have an active check-in for this toilet, so you cannot check out.');
    redirect('/user/toilet.php?id=' . $toiletId);
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Re-verify the exact same session is still active (prevents double-submit / tampering)
    $sessionId = (int)$_POST['session_id'];
    $userId = current_user_id();

    $stmt = $conn->prepare("SELECT * FROM toilet_sessions WHERE id = ? AND user_id = ? AND toilet_id = ? AND status = 'active'");
    $stmt->bind_param('iii', $sessionId, $userId, $toiletId);
    $stmt->execute();
    $liveSession = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$liveSession) {
        set_flash('error', 'This check-in is no longer active. It may have already been checked out.');
        redirect('/user/toilet.php?id=' . $toiletId);
    }

    $comment = trim($_POST['comment'] ?? '');

    // Update only checkout-related fields; checkin fields remain untouched (historical integrity)
    $stmt = $conn->prepare("UPDATE toilet_sessions SET checkout_time = NOW(), checkout_comment = ?, status = 'completed' WHERE id = ? AND status = 'active'");
    $stmt->bind_param('si', $comment, $sessionId);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();

    if ($affected === 0) {
        set_flash('error', 'Could not complete check-out. It may have already been processed.');
        redirect('/user/toilet.php?id=' . $toiletId);
    }

    $uploadResult = save_session_photos($conn, $sessionId, 'checkout', 'photos');

    $msg = 'Check-out recorded successfully. This session is now saved to history.';
    if ($uploadResult['errors']) {
        $msg .= ' (Some photos had issues: ' . implode('; ', $uploadResult['errors']) . ')';
    }
    set_flash('success', $msg);
    redirect('/user/toilet.php?id=' . $toiletId);
}

$pageTitle = 'Check Out';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-header"><h1>Check Out — <?php echo e($toilet['code']); ?></h1></div>

<div class="card card-narrow">
    <p><strong>Checked in at:</strong> <?php echo format_dt($active['checkin_time']); ?></p>
    <?php if ($error): ?><div class="alert alert-error"><?php echo e($error); ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="toilet_id" value="<?php echo (int)$toiletId; ?>">
        <input type="hidden" name="session_id" value="<?php echo (int)$active['id']; ?>">
        <p><strong>Check-out Date/Time:</strong> Recorded automatically on submit.</p>
        <label>Photos of toilet condition (after) <span class="muted">you may select multiple</span>
            <input type="file" name="photos[]" accept="image/*" capture="environment" multiple>
        </label>
        <label>Comment <span class="muted">(optional)</span>
            <textarea name="comment" rows="4" placeholder="e.g. Floor cleaned and rubbish removed."></textarea>
        </label>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Submit Check Out</button>
            <a class="btn btn-plain" href="toilet.php?id=<?php echo (int)$toiletId; ?>">Cancel</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
