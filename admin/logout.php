<?php
require __DIR__ . '/../inc/bootstrap.php';

unset($_SESSION['admin_id']);
session_regenerate_id(true);

header('Location: login.php');
exit;
