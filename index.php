<?php
require_once __DIR__ . '/includes/functions.php';

if (empty($_SESSION['user_id'])) {
    redirect('/login.php');
}
if ($_SESSION['role'] === 'admin') {
    redirect('/admin/dashboard.php');
} else {
    redirect('/user/dashboard.php');
}
