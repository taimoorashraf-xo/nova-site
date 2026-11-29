<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/functions.php';
$db = get_db();

if (!empty($_SESSION['admin_id']) && current_admin($db)) {
    redirect('dashboard.php');
}
redirect('login.php');
