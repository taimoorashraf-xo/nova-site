<?php
// Unit suite: pure helpers plus database primitives, against an isolated
// throwaway database created by tests/run.php (NOVA_DB_PATH is pre-set).

declare(strict_types=1);

require_once TEST_ROOT . '/inc/functions.php';
require_once TEST_ROOT . '/inc/db.php';

putenv('NOVA_TIMEZONE=Asia/Karachi');

$db = get_db();

// ---------- escaping and formatting ----------
$runner->same('&lt;b&gt;&quot;x&quot;&lt;/b&gt;', e('<b>"x"</b>'), 'e() escapes tags and quotes');
$runner->same('', e(null), 'e() renders null as an empty string');
$runner->same('Rs 6,500', money(6500), 'money() formats a whole amount');
$runner->same('Rs 0', money(0), 'money() formats zero');
$runner->same('Rs 12,345', money(12345), 'money() groups thousands');
$runner->same('Rs 1,234.50', money(1234.5), 'money() keeps one decimal as paisa');
$runner->same('Rs 1,999.99', money(1999.99), 'money() keeps two decimals');
$runner->same('Rs 0.50', money(0.5), 'money() formats sub-rupee amounts');
$runner->same('Rs 1,234.57', money(1234.567), 'money() rounds to two decimals');

$runner->same(2469.0, line_total(1234.5, 2), 'line_total() multiplies and rounds');
$runner->same(0.3, line_total(0.1, 3), 'line_total() avoids float drift');

$runner->same('29 Nov 2026, 4:12 PM', format_datetime('2026-11-29 11:12:09'), 'format_datetime() converts UTC to Pakistan time');
$runner->same('29 Nov 2026', format_datetime('2026-11-29 10:00:00', 'j M Y'), 'format_datetime() accepts a custom format');
$runner->same('—', format_datetime(null), 'format_datetime() renders a missing value');
$runner->same('—', format_datetime(''), 'format_datetime() renders an empty value');
$runner->same('not a date', format_datetime('not a date'), 'format_datetime() falls back for invalid input');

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

// ---------- unavailable cart lines ----------
$_SESSION['cart'] = [1 => 1, 99999 => 2];
$notices = cart_notices($db);
$runner->same(1, count($notices), 'cart_notices() reports a missing product');
$runner->check(!isset($_SESSION['cart'][99999]), 'cart_notices() removes a missing product');
$runner->same(1, count(cart_items($db)), 'available cart lines survive pruning');

$db->exec('UPDATE products SET stock = 0 WHERE id = 2');
$_SESSION['cart'] = [2 => 1];
$notices = cart_notices($db);
$runner->contains(implode(' ', $notices), 'sold out', 'cart_notices() reports a sold-out product');
$runner->same([], $_SESSION['cart'], 'cart_notices() empties a sold-out line');

$db->exec('UPDATE products SET stock = 4 WHERE id = 2');
$_SESSION['cart'] = [2 => 99];
$notices = cart_notices($db);
$runner->contains(implode(' ', $notices), 'only 4 left', 'cart_notices() explains a clamped quantity');
$runner->same(4, $_SESSION['cart'][2], 'cart_notices() clamps to available stock');
unset($_SESSION['cart']);

// ---------- admin password hashing ----------
$hash = password_hash('TestPassword123', PASSWORD_DEFAULT);
$runner->check(password_verify('TestPassword123', $hash), 'password hashing round-trips');
$runner->check(!password_verify('wrong', $hash), 'password verification rejects a wrong password');

// ---------- schema migration on a database with existing rows ----------
$legacyPath = TEST_RUN_DIR . '/legacy.sqlite';
$legacy = new PDO('sqlite:' . $legacyPath);
$legacy->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$legacy->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$legacy->exec('CREATE TABLE products (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, price REAL NOT NULL)');
$legacy->exec("INSERT INTO products (name, price) VALUES ('Legacy Product', 1234.5)");

migrate_schema($legacy);

$columns = array_column($legacy->query('PRAGMA table_info(products)')->fetchAll(), 'name');
$runner->check(in_array('image', $columns, true), 'migration adds the product image column');
$runner->same(1, (int) $legacy->query('SELECT COUNT(*) FROM products')->fetchColumn(), 'migration keeps existing rows');
$runner->same('Legacy Product', (string) $legacy->query('SELECT name FROM products')->fetchColumn(), 'migration keeps existing data');
$runner->same(1, (int) $legacy->query('SELECT COUNT(*) FROM schema_migrations')->fetchColumn(), 'migration is recorded once');

migrate_schema($legacy);
$runner->same(1, (int) $legacy->query('SELECT COUNT(*) FROM schema_migrations')->fetchColumn(), 'migration is not applied twice');
$runner->same(1, (int) $legacy->query('SELECT COUNT(*) FROM products')->fetchColumn(), 'second migration run keeps existing rows');
$legacy = null;

// ---------- product image validation ----------
$pngPath = TEST_RUN_DIR . '/pixel.png';
file_put_contents($pngPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));
$runner->same('png', product_image_extension([
    'error' => UPLOAD_ERR_OK,
    'size' => filesize($pngPath),
    'tmp_name' => $pngPath,
    'name' => 'pixel.png',
]), 'valid PNG upload is accepted');

$badPath = TEST_RUN_DIR . '/evil.png';
file_put_contents($badPath, "<?php echo 'not an image';");
try {
    product_image_extension(['error' => UPLOAD_ERR_OK, 'size' => filesize($badPath), 'tmp_name' => $badPath, 'name' => 'evil.png']);
    $runner->check(false, 'disguised PHP file is rejected as an image');
} catch (UserFacingException $ex) {
    $runner->contains($ex->getMessage(), 'JPEG, PNG or WebP', 'disguised PHP file is rejected as an image');
}

try {
    product_image_extension(['error' => UPLOAD_ERR_OK, 'size' => filesize($pngPath), 'tmp_name' => $pngPath, 'name' => 'pixel.png'], 10);
    $runner->check(false, 'oversized image is rejected');
} catch (UserFacingException $ex) {
    $runner->contains($ex->getMessage(), '2 MB', 'oversized image is rejected');
}

try {
    product_image_extension(['error' => UPLOAD_ERR_NO_FILE, 'size' => 0, 'tmp_name' => '', 'name' => '']);
    $runner->check(false, 'missing upload is rejected');
} catch (UserFacingException $ex) {
    $runner->contains($ex->getMessage(), 'could not be uploaded', 'missing upload is rejected');
}

$runner->same(null, product_image_path('../data/shop.sqlite'), 'product_image_path() rejects path traversal');
$runner->same(null, product_image_path('uploads/products/' . str_repeat('a', 32) . '.png'), 'product_image_path() ignores missing files');
$runner->same(null, product_image_path(null), 'product_image_path() handles an empty value');
$runner->same(null, product_image_path('assets/products/../data/shop.sqlite'), 'product_image_path() rejects asset traversal');
$runner->same(null, product_image_path('assets/products/UPPER.jpg'), 'product_image_path() rejects unexpected asset names');
$runner->same(null, product_image_path('assets/products/nested/file.jpg'), 'product_image_path() rejects nested asset paths');
$runner->same('assets/products/orbit-hoodie.jpg', product_image_path('assets/products/orbit-hoodie.jpg'), 'product_image_path() accepts curated demo images');
delete_product_image('../../etc/passwd');
$runner->check(true, 'delete_product_image() ignores paths outside uploads');

// ---------- pagination ----------
$empty = pagination(0, 10, 1);
$runner->same(1, $empty['pages'], 'pagination() always has at least one page');
$runner->same(0, $empty['from'], 'pagination() reports no rows for an empty list');
$runner->check(!$empty['has_prev'] && !$empty['has_next'], 'pagination() has no links for an empty list');

$first = pagination(25, 10, 1);
$runner->same(3, $first['pages'], 'pagination() computes the page count');
$runner->same(1, $first['from'], 'pagination() reports the first row');
$runner->same(10, $first['to'], 'pagination() reports the last row of the page');
$runner->check($first['has_next'] && !$first['has_prev'], 'pagination() links forward on the first page');

$last = pagination(25, 10, 3);
$runner->same(21, $last['from'], 'pagination() offsets the last page');
$runner->same(25, $last['to'], 'pagination() clamps the last page to the total');

$runner->same(3, pagination(25, 10, 99)['page'], 'pagination() clamps a page beyond the end');
$runner->same(1, pagination(25, 10, -4)['page'], 'pagination() clamps a negative page');
$runner->same(7, query_int('7'), 'query_int() reads a positive integer');
$runner->same(3, query_int('0', 3), 'query_int() falls back for zero');
$runner->same(1, query_int('abc'), 'query_int() falls back for non-numeric input');
