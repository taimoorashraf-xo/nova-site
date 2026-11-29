<?php
// Unit suite: pure helpers plus database primitives, against an isolated
// throwaway database created by tests/run.php (NOVA_DB_PATH is pre-set).

declare(strict_types=1);

require_once TEST_ROOT . '/inc/functions.php';
require_once TEST_ROOT . '/inc/db.php';

$db = get_db();

// ---------- escaping and formatting ----------
$runner->same('&lt;b&gt;&quot;x&quot;&lt;/b&gt;', e('<b>"x"</b>'), 'e() escapes tags and quotes');
$runner->same('', e(null), 'e() renders null as an empty string');
$runner->same('Rs 6,500', money(6500), 'money() formats a whole amount');
$runner->same('Rs 0', money(0), 'money() formats zero');
$runner->same('Rs 12,345', money(12345), 'money() groups thousands');

$runner->same(3, text_length('abc'), 'text_length() counts ASCII');
$runner->same(1, text_length('é'), 'text_length() counts multibyte characters');
$runner->same('O', first_letter('orbit hoodie'), 'first_letter() uppercases the first character');
$runner->same('N', first_letter(''), 'first_letter() falls back for empty input');
$runner->same('N', first_letter('   '), 'first_letter() falls back for whitespace');

// ---------- schema and seed ----------
$tables = $db->query("SELECT name FROM sqlite_master WHERE type = 'table'")->fetchAll(PDO::FETCH_COLUMN);
foreach (['categories', 'products', 'customers', 'admins', 'orders', 'order_items'] as $table) {
    $runner->check(in_array($table, $tables, true), 'schema creates table ' . $table);
}

$runner->same('wal', strtolower((string) $db->query('PRAGMA journal_mode')->fetchColumn()), 'database uses WAL journaling');
$runner->same(1, (int) $db->query('PRAGMA foreign_keys')->fetchColumn(), 'foreign keys are enabled');
$runner->same([], $db->query('PRAGMA foreign_key_check')->fetchAll(), 'database has no foreign key violations');

$runner->same(8, (int) $db->query('SELECT COUNT(*) FROM products')->fetchColumn(), 'seed catalog has 8 products');
$runner->same(4, (int) $db->query('SELECT COUNT(*) FROM categories')->fetchColumn(), 'seed catalog has 4 categories');
$runner->same(0, (int) $db->query('SELECT COUNT(*) FROM admins')->fetchColumn(), 'no administrator is seeded');
$runner->same(0, (int) $db->query('SELECT COUNT(*) FROM customers')->fetchColumn(), 'no customer is seeded');

// ---------- guarded stock updates ----------
$before = (int) $db->query('SELECT stock FROM products WHERE id = 1')->fetchColumn();
$guard = $db->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
$guard->execute([$before + 1, 1, $before + 1]);
$runner->same(0, $guard->rowCount(), 'stock guard refuses to oversell');
$runner->same($before, (int) $db->query('SELECT stock FROM products WHERE id = 1')->fetchColumn(), 'refused update leaves stock unchanged');

$guard->execute([1, 1, 1]);
$runner->same(1, $guard->rowCount(), 'stock guard allows an affordable deduction');
$runner->same($before - 1, (int) $db->query('SELECT stock FROM products WHERE id = 1')->fetchColumn(), 'allowed update deducts stock');

// ---------- cart helpers ----------
$_SESSION['cart'] = [1 => 2, 2 => 1];
$items = cart_items($db);
$runner->same(2, count($items), 'cart_items() returns every available line');
$runner->same(3, cart_count($db), 'cart_count() sums quantities');
$runner->same(6500.0 * 2 + 3200.0, (float) cart_total($db), 'cart_total() sums line subtotals');

$_SESSION['cart'] = [1 => 999];
$clamped = cart_items($db);
$runner->same((int) $db->query('SELECT stock FROM products WHERE id = 1')->fetchColumn(), $clamped[0]['qty'], 'cart_items() clamps a line to available stock');
unset($_SESSION['cart']);

// ---------- admin password hashing ----------
$hash = password_hash('TestPassword123', PASSWORD_DEFAULT);
$runner->check(password_verify('TestPassword123', $hash), 'password hashing round-trips');
$runner->check(!password_verify('wrong', $hash), 'password verification rejects a wrong password');
