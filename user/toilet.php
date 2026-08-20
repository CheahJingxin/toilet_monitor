<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('student');

$toiletId = (int)($_GET['id'] ?? 0);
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

$active = get_active_session($conn, current_user_id(), $toiletId);

$pageTitle = $toilet['code'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <h1><?php echo e($toilet['code'].' - '.$toilet['name']); ?></h1>
    <a class="btn btn-plain" href="dashboard.php">&larr; My Toilets</a>
</div>

<div class="card card-narrow">
    <?php if ($active): ?>
        <p class="badge badge-warning">You are currently checked in</p>
        <p><strong>Checked in:</strong> <?php echo format_dt($active['checkin_time']); ?></p>
        <?php if ($active['checkin_comment']): ?><p><strong>Your comment:</strong> <?php echo nl2br(e($active['checkin_comment'])); ?></p><?php endif; ?>
        <a class="btn btn-primary btn-block" href="checkout.php?toilet_id=<?php echo (int)$toiletId; ?>">Check Out</a>
    <?php else: ?>
        <p class="muted">You are not currently checked in to this toilet.</p>
        <a class="btn btn-primary btn-block" href="checkin.php?toilet_id=<?php echo (int)$toiletId; ?>">Check In</a>
    <?php endif; ?>
</div>

<div class="page-header" style="margin-top:2rem;">
    <h2>Shared History for this Toilet</h2>
    <a class="btn btn-plain" href="history.php?toilet_id=<?php echo (int)$toiletId; ?>">View Full History</a>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
