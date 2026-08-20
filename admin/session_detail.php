<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare("
    SELECT s.*, t.name AS toilet_name, t.code AS toilet_code, u.full_name AS user_name, u.username
    FROM toilet_sessions s
    JOIN toilets t ON t.id = s.toilet_id
    JOIN users u ON u.id = s.user_id
    WHERE s.id = ?
");
$stmt->bind_param('i', $id);
$stmt->execute();
$session = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$session) { redirect('/admin/history.php'); }

$photos = get_session_photos($conn, $id);

$pageTitle = 'Session Detail';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <h1><?php echo e($session['toilet_code'].' - '.$session['toilet_name']); ?></h1>
    <a class="btn btn-plain" href="history.php">&larr; Back to History</a>
</div>

<div class="session-detail">
    <div class="card">
        <h2>Session Summary</h2>
        <p><strong>Student:</strong> <?php echo e($session['user_name']); ?> (<?php echo e($session['username']); ?>)</p>
        <p><strong>Status:</strong> <span class="badge badge-<?php echo $session['status']==='active'?'warning':'success'; ?>"><?php echo e($session['status']); ?></span></p>
    </div>

    <div class="card">
        <h2>Check In</h2>
        <p><strong>Date/Time:</strong> <?php echo format_dt($session['checkin_time']); ?></p>
        <p><strong>Comment:</strong> <?php echo $session['checkin_comment'] ? nl2br(e($session['checkin_comment'])) : '<span class="muted">No comment</span>'; ?></p>
        <div class="photo-grid">
            <?php foreach ($photos['checkin'] as $p): ?>
                <a href="<?php echo BASE_URL . '/' . e($p['file_path']); ?>" target="_blank">
                    <img src="<?php echo BASE_URL . '/' . e($p['file_path']); ?>" alt="Check-in photo">
                </a>
            <?php endforeach; if (!$photos['checkin']): ?>
                <p class="muted">No photos uploaded.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <h2>Check Out</h2>
        <?php if ($session['status'] === 'active'): ?>
            <p class="muted">Not checked out yet.</p>
        <?php else: ?>
        <p><strong>Date/Time:</strong> <?php echo format_dt($session['checkout_time']); ?></p>
        <p><strong>Comment:</strong> <?php echo $session['checkout_comment'] ? nl2br(e($session['checkout_comment'])) : '<span class="muted">No comment</span>'; ?></p>
        <div class="photo-grid">
            <?php foreach ($photos['checkout'] as $p): ?>
                <a href="<?php echo BASE_URL . '/' . e($p['file_path']); ?>" target="_blank">
                    <img src="<?php echo BASE_URL . '/' . e($p['file_path']); ?>" alt="Check-out photo">
                </a>
            <?php endforeach; if (!$photos['checkout']): ?>
                <p class="muted">No photos uploaded.</p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
