<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/functions.php';

if (!logout_token_valid('admin', $_GET['token'] ?? null)) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'This logout link is not valid. Open the admin panel and use Log out.';
    exit;
}

unset($_SESSION['admin_id'], $_SESSION['admin_logout_token']);
session_regenerate_id(true);

header('Location: login.php');
exit;
