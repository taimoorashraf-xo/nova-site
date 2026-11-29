<?php
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function money($n) { return 'Rs ' . number_format((float)$n); }
function redirect($url) { header("Location: $url"); exit; }

// ---------- Customer auth ----------
function current_customer(PDO $db) {
    if (empty($_SESSION['customer_id'])) return null;
    $stmt = $db->prepare("SELECT * FROM customers WHERE id = ?");
    $stmt->execute([$_SESSION['customer_id']]);
    return $stmt->fetch() ?: null;
}
function require_customer_login() {
    if (empty($_SESSION['customer_id'])) redirect('login.php');
}

// ---------- Admin auth ----------
function current_admin(PDO $db) {
    if (empty($_SESSION['admin_id'])) return null;
    $stmt = $db->prepare("SELECT * FROM admins WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    return $stmt->fetch() ?: null;
}
function require_admin_login() {
    if (empty($_SESSION['admin_id'])) redirect('login.php');
}

// ---------- Cart (session-based: product_id => quantity) ----------
function cart_items(PDO $db) {
    if (empty($_SESSION['cart'])) return [];
    $ids = array_keys($_SESSION['cart']);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $db->prepare("SELECT * FROM products WHERE id IN ($in)");
    $stmt->execute($ids);
    $products = $stmt->fetchAll();

    $items = [];
    foreach ($products as $p) {
        $qty = min($_SESSION['cart'][$p['id']], $p['stock']);
        if ($qty < 1) continue;
        $items[] = ['product' => $p, 'qty' => $qty, 'subtotal' => $qty * $p['price']];
    }
    return $items;
}
function cart_count() {
    if (empty($_SESSION['cart'])) return 0;
    return array_sum($_SESSION['cart']);
}
function cart_total(PDO $db) {
    $total = 0;
    foreach (cart_items($db) as $it) $total += $it['subtotal'];
    return $total;
}
