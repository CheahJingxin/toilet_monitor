<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$toilets = $conn->query("SELECT * FROM toilets ORDER BY code")->fetch_all(MYSQLI_ASSOC);
$students = $conn->query("SELECT * FROM users WHERE role='student' ORDER BY full_name")->fetch_all(MYSQLI_ASSOC);

$toiletFilter = isset($_GET['toilet_id']) ? (int)$_GET['toilet_id'] : 0;
$userFilter = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');

$where = [];
$params = [];
$types = '';

if ($toiletFilter) { $where[] = 's.toilet_id = ?'; $params[] = $toiletFilter; $types .= 'i'; }
if ($userFilter) { $where[] = 's.user_id = ?'; $params[] = $userFilter; $types .= 'i'; }
if ($dateFrom !== '') { $where[] = 'DATE(s.checkin_time) >= ?'; $params[] = $dateFrom; $types .= 's'; }
if ($dateTo !== '') { $where[] = 'DATE(s.checkin_time) <= ?'; $params[] = $dateTo; $types .= 's'; }

$sql = "
    SELECT s.*, t.name AS toilet_name, t.code AS toilet_code, u.full_name AS user_name
    FROM toilet_sessions s
    JOIN toilets t ON t.id = s.toilet_id
    JOIN users u ON u.id = s.user_id
";
if ($where) { $sql .= ' WHERE ' . implode(' AND ', $where); }
$sql .= ' ORDER BY s.id DESC LIMIT 300';

$stmt = $conn->prepare($sql);
if ($params) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$sessions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'Toilet Usage & Cleanliness History';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-header"><h1>Usage &amp; Cleanliness History</h1></div>

<div class="card filter-card">
    <form method="get" class="filter-form">
        <label>Toilet
            <select name="toilet_id">
                <option value="">All Toilets</option>
                <?php foreach ($toilets as $t): ?>
                <option value="<?php echo (int)$t['id']; ?>" <?php echo $toiletFilter===(int)$t['id']?'selected':''; ?>><?php echo e($t['code'].' - '.$t['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Student
            <select name="user_id">
                <option value="">All Students</option>
                <?php foreach ($students as $s): ?>
                <option value="<?php echo (int)$s['id']; ?>" <?php echo $userFilter===(int)$s['id']?'selected':''; ?>><?php echo e($s['full_name']); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>From
            <input type="date" name="date_from" value="<?php echo e($dateFrom); ?>">
        </label>
        <label>To
            <input type="date" name="date_to" value="<?php echo e($dateTo); ?>">
        </label>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Filter</button>
            <a class="btn btn-plain" href="history.php">Reset</a>
        </div>
    </form>
</div>

<div class="table-wrap">
<table class="table">
<thead><tr><th>Toilet</th><th>Student</th><th>Check In</th><th>Check Out</th><th>Status</th><th></th></tr></thead>
<tbody>
<?php foreach ($sessions as $r): ?>
<tr>
    <td><?php echo e($r['toilet_code'].' - '.$r['toilet_name']); ?></td>
    <td><?php echo e($r['user_name']); ?></td>
    <td><?php echo format_dt($r['checkin_time']); ?></td>
    <td><?php echo format_dt($r['checkout_time']); ?></td>
    <td><span class="badge badge-<?php echo $r['status']==='active' ? 'warning' : 'success'; ?>"><?php echo e($r['status']); ?></span></td>
    <td><a href="session_detail.php?id=<?php echo (int)$r['id']; ?>">View Details</a></td>
</tr>
<?php endforeach; if (!$sessions): ?>
<tr><td colspan="6" class="muted">No records match your filters.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
