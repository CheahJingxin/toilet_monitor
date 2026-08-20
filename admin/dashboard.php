<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$counts = [];
$counts['users'] = $conn->query("SELECT COUNT(*) c FROM users WHERE role='student'")->fetch_assoc()['c'];
$counts['toilets'] = $conn->query("SELECT COUNT(*) c FROM toilets")->fetch_assoc()['c'];
$counts['active'] = $conn->query("SELECT COUNT(*) c FROM toilet_sessions WHERE status='active'")->fetch_assoc()['c'];
$counts['total_sessions'] = $conn->query("SELECT COUNT(*) c FROM toilet_sessions")->fetch_assoc()['c'];

$recent = $conn->query("
    SELECT s.*, t.name AS toilet_name, t.code AS toilet_code, u.full_name AS user_name
    FROM toilet_sessions s
    JOIN toilets t ON t.id = s.toilet_id
    JOIN users u ON u.id = s.user_id
    ORDER BY s.id DESC LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Admin Dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-header"><h1>Admin Dashboard</h1></div>

<div class="stat-grid">
    <div class="stat-card"><div class="stat-num"><?php echo $counts['users']; ?></div><div class="stat-label">Students</div></div>
    <div class="stat-card"><div class="stat-num"><?php echo $counts['toilets']; ?></div><div class="stat-label">Toilets</div></div>
    <div class="stat-card"><div class="stat-num"><?php echo $counts['active']; ?></div><div class="stat-label">Active Check-ins</div></div>
    <div class="stat-card"><div class="stat-num"><?php echo $counts['total_sessions']; ?></div><div class="stat-label">Total Sessions</div></div>
</div>

<div class="quick-links">
    <a class="btn btn-secondary" href="<?php echo BASE_URL; ?>/admin/users.php?action=add">+ Add Student</a>
    <a class="btn btn-secondary" href="<?php echo BASE_URL; ?>/admin/toilets.php?action=add">+ Add Toilet</a>
    <a class="btn btn-secondary" href="<?php echo BASE_URL; ?>/admin/assign.php">Assign Toilets</a>
</div>

<h2>Recent Activity</h2>
<div class="table-wrap">
<table class="table">
<thead><tr><th>Toilet</th><th>Student</th><th>Check In</th><th>Check Out</th><th>Status</th><th></th></tr></thead>
<tbody>
<?php foreach ($recent as $r): ?>
<tr>
    <td><?php echo e($r['toilet_code'] . ' - ' . $r['toilet_name']); ?></td>
    <td><?php echo e($r['user_name']); ?></td>
    <td><?php echo format_dt($r['checkin_time']); ?></td>
    <td><?php echo format_dt($r['checkout_time']); ?></td>
    <td><span class="badge badge-<?php echo $r['status']==='active' ? 'warning' : 'success'; ?>"><?php echo e($r['status']); ?></span></td>
    <td><a href="<?php echo BASE_URL; ?>/admin/session_detail.php?id=<?php echo (int)$r['id']; ?>">View</a></td>
</tr>
<?php endforeach; if (!$recent): ?>
<tr><td colspan="6" class="muted">No sessions yet.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
