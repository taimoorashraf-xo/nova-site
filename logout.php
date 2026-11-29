<?php
require __DIR__ . '/inc/bootstrap.php';

unset($_SESSION['customer_id']);
session_regenerate_id(true);

header('Location: index.php');
exit;
