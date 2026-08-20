<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('student');

$toilets = get_assigned_toilets($conn, current_user_id());

if (count($toilets) === 1) {
    redirect('/user/toilet.php?id=' . $toilets[0]['id']);
}

$pageTitle = 'My Toilets';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-header"><h1>My Assigned Toilets</h1></div>

<?php if (!$toilets): ?>
    <div class="card"><p class="muted">You have not been assigned to any toilet yet. Please contact your Admin.</p></div>
<?php else: ?>
<div class="toilet-grid">
    <?php foreach ($toilets as $t):
        $active = get_active_session($conn, current_user_id(), $t['id']);
    ?>
    <a class="toilet-card" href="toilet.php?id=<?php echo (int)$t['id']; ?>">
        <div class="toilet-code"><?php echo e($t['code']); ?></div>
        <div class="toilet-name"><?php echo e($t['name']); ?></div>
        <?php if ($t['location']): ?><div class="toilet-loc muted"><?php echo e($t['location']); ?></div><?php endif; ?>
        <?php if ($active): ?>
            <div class="badge badge-warning">Checked In</div>
        <?php else: ?>
            <div class="badge badge-muted">Not checked in</div>
        <?php endif; ?>
    </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
