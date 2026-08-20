<?php
/**
 * Shared header. Include after require_login()/require_role() has been called
 * (or before, for public pages like login.php where $pageTitle should still be set).
 */
if (!isset($pageTitle)) { $pageTitle = 'Toilet Cleanliness Monitor'; }
$role = $_SESSION['role'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo e($pageTitle); ?> · Toilet Cleanliness Monitor</title>
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/style.css">
</head>
<body>
<?php if (!empty($_SESSION['user_id'])): ?>
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="<?php echo BASE_URL; ?>/index.php">🚻 Toilet Monitor</a>
        <nav class="nav">
            <?php if ($role === 'admin'): ?>
                <a href="<?php echo BASE_URL; ?>/admin/dashboard.php">Dashboard</a>
                <a href="<?php echo BASE_URL; ?>/admin/users.php">Users</a>
                <a href="<?php echo BASE_URL; ?>/admin/toilets.php">Toilets</a>
                <a href="<?php echo BASE_URL; ?>/admin/assign.php">Assign Toilets</a>
                <a href="<?php echo BASE_URL; ?>/admin/history.php">History</a>
            <?php elseif ($role === 'student'): ?>
                <a href="<?php echo BASE_URL; ?>/user/dashboard.php">My Toilets</a>
            <?php endif; ?>
        </nav>
        <div class="user-menu">
            <span class="username">👤 <?php echo e($_SESSION['full_name'] ?? ''); ?></span>
            <a href="<?php echo BASE_URL; ?>/change_password.php">Password</a>
            <a href="<?php echo BASE_URL; ?>/logout.php">Logout</a>
        </div>
    </div>
</header>
<?php endif; ?>
<main class="container">
<?php $flash = get_flash(); if ($flash): ?>
    <div class="alert alert-<?php echo e($flash['type']); ?>"><?php echo e($flash['message']); ?></div>
<?php endif; ?>
