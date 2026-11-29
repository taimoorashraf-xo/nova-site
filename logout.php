<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/functions.php';

// Logging out is a state change: the link carries a per-session token so a
// third-party page cannot sign the visitor out with a forged link.
if (!logout_token_valid('customer', $_GET['token'] ?? null)) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'This logout link is not valid. Open the store and use the Logout link.';
    exit;
}

unset($_SESSION['customer_id'], $_SESSION['logout_token']);
session_regenerate_id(true);

header('Location: index.php');
exit;
