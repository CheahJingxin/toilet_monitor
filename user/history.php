<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('student');

$toiletId = (int)($_GET['toilet_id'] ?? 0);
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

$stmt = $conn->prepare("
    SELECT s.*, u.full_name AS user_name
    FROM toilet_sessions s
    JOIN users u ON u.id = s.user_id
    WHERE s.toilet_id = ?
    ORDER BY s.checkin_time DESC
    LIMIT 100
");
$stmt->bind_param('i', $toiletId);
$stmt->execute();
$sessions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'Toilet History';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <h1>History — <?php echo e($toilet['code'].' - '.$toilet['name']); ?></h1>
    <a class="btn btn-plain" href="toilet.php?id=<?php echo (int)$toiletId; ?>">&larr; Back</a>
</div>

<?php if (!$sessions): ?>
    <div class="card"><p class="muted">No check-in records yet for this toilet.</p></div>
<?php endif; ?>

<?php foreach ($sessions as $s):
    $photos = get_session_photos($conn, $s['id']);
?>
<div class="card history-entry">
    <div class="history-head">
        <strong><?php echo date('d M Y', strtotime($s['checkin_time'])); ?> — <?php echo e($toilet['code']); ?></strong>
        <span class="badge badge-<?php echo $s['status']==='active' ? 'warning' : 'success'; ?>"><?php echo e($s['status']); ?></span>
    </div>
    <p><strong>User:</strong> <?php echo e($s['user_name']); ?></p>

    <p><strong>Check In:</strong> <?php echo date('h:i A', strtotime($s['checkin_time'])); ?></p>
    <p><strong>Before Photos:</strong></p>
    <div class="photo-grid">
        <?php foreach ($photos['checkin'] as $p): ?>
            <a href="<?php echo BASE_URL . '/' . e($p['file_path']); ?>" target="_blank">
                <img src="<?php echo BASE_URL . '/' . e($p['file_path']); ?>" alt="Before photo">
            </a>
        <?php endforeach; if (!$photos['checkin']): ?>
            <span class="muted">None</span>
        <?php endif; ?>
    </div>
    <p><strong>Comment:</strong> <?php echo $s['checkin_comment'] ? nl2br(e($s['checkin_comment'])) : '<span class="muted">-</span>'; ?></p>

    <hr>

    <?php if ($s['status'] === 'active'): ?>
        <p class="muted">Not checked out yet.</p>
    <?php else: ?>
        <p><strong>Check Out:</strong> <?php echo date('h:i A', strtotime($s['checkout_time'])); ?></p>
        <p><strong>After Photos:</strong></p>
        <div class="photo-grid">
            <?php foreach ($photos['checkout'] as $p): ?>
                <a href="<?php echo BASE_URL . '/' . e($p['file_path']); ?>" target="_blank">
                    <img src="<?php echo BASE_URL . '/' . e($p['file_path']); ?>" alt="After photo">
                </a>
            <?php endforeach; if (!$photos['checkout']): ?>
                <span class="muted">None</span>
            <?php endif; ?>
        </div>
        <p><strong>Comment:</strong> <?php echo $s['checkout_comment'] ? nl2br(e($s['checkout_comment'])) : '<span class="muted">-</span>'; ?></p>
    <?php endif; ?>
</div>
<?php endforeach; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
