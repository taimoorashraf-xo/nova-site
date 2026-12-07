<?php

function e($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }

/**
 * Currency formatting that keeps paisa when a value actually has them.
 * Whole amounts stay "Rs 6,500" so the storefront design is unchanged.
 */
function money($n) {
    $value = round((float) $n, 2);
    $decimals = (floor($value) == $value) ? 0 : 2;
    return 'Rs ' . number_format($value, $decimals);
}

/** Round a line total once, so displayed and stored totals agree. */
function line_total($price, int $quantity): float {
    return round((float) $price * $quantity, 2);
}

/** The statuses the order workflow accepts. */
function order_statuses(): array {
    return ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
}

/** CSS class for a stored order status, falling back to pending. */
function order_status_class(string $status): string {
    return 'status-tag status-tag--'
        . (in_array($status, order_statuses(), true) ? $status : 'pending');
}

/** Human-readable label for a stored payment method code. */
function payment_label(?string $method): string {
    $method = trim((string) $method);
    if ($method === '') {
        return '—';
    }
    $labels = ['cod' => 'Cash on delivery'];
    return $labels[strtolower($method)] ?? ucfirst($method);
}

/** Store timestamps are UTC; visitors and administrators read local time. */
function app_timezone(): DateTimeZone {
    static $timezone;
    if (!$timezone) {
        $name = getenv('NOVA_TIMEZONE');
        if (!is_string($name) || trim($name) === '') {
            $name = 'Asia/Karachi';
        }
        try {
            $timezone = new DateTimeZone($name);
        } catch (Throwable $ex) {
            $timezone = new DateTimeZone('Asia/Karachi');
        }
    }
    return $timezone;
}

/**
 * Render a database timestamp (stored in UTC) in the configured local zone.
 * Unparseable values are returned untouched instead of being lost.
 */
function format_datetime(?string $utc, string $format = 'j M Y, g:i A'): string {
    if ($utc === null || trim($utc) === '') {
        return '—';
    }
    try {
        $date = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
    } catch (Throwable $ex) {
        return $utc;
    }
    return $date->setTimezone(app_timezone())->format($format);
}

function redirect($url) { header("Location: $url"); exit; }

// Thrown for validation/business errors whose message is safe to show to users.
class UserFacingException extends Exception {}

function text_length($s) {
    return function_exists('mb_strlen') ? mb_strlen((string) $s, 'UTF-8') : strlen((string) $s);
}

function first_letter($s) {
    $s = trim((string) $s);
    if ($s === '') return 'N';
    $c = function_exists('mb_substr') ? mb_substr($s, 0, 1, 'UTF-8') : substr($s, 0, 1);
    $c = function_exists('mb_strtoupper') ? mb_strtoupper($c, 'UTF-8') : strtoupper($c);
    return $c === '' ? 'N' : $c;
}

// ---------- CSRF ----------
function csrf_token() {
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify() {
    $sent = $_POST['csrf_token'] ?? '';
    $known = $_SESSION['csrf_token'] ?? '';
    if (!is_string($sent) || $sent === '' || !is_string($known) || $known === ''
        || !hash_equals($known, $sent)) {
        http_response_code(419);
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
            . '<title>Request expired | NOVA</title>'
            . '<style>body{margin:0;font-family:Arial,sans-serif;background:#f6f5f2;color:#111;'
            . 'display:grid;place-items:center;min-height:100vh;padding:24px}'
            . '.box{max-width:520px;background:#fff;border:1px solid #deddd8;padding:36px}'
            . 'h1{font-size:24px;margin:0 0 12px}p{color:#555;line-height:1.6;margin:0 0 16px}'
            . 'a,button{font:inherit;color:#111;font-weight:700;cursor:pointer}'
            . '</style></head><body><div class="box"><h1>Request expired</h1>'
            . '<p>Your session expired or this form could not be verified. '
            . 'Please go back, refresh the page and try again.</p>'
            . '<p><a href="index.php">Return to the store</a></p></div></body></html>';
        exit;
    }
}

// ---------- Logout links ----------
// Logging out changes state, so the link carries a per-session token that is
// verified before the session is cleared. Separate scopes keep a customer
// logout from invalidating an administrator's logout link in the same browser.
function logout_token(string $scope = 'customer'): string {
    $key = $scope === 'admin' ? 'admin_logout_token' : 'logout_token';
    if (empty($_SESSION[$key]) || !is_string($_SESSION[$key])) {
        $_SESSION[$key] = bin2hex(random_bytes(16));
    }
    return $_SESSION[$key];
}

function logout_token_valid(string $scope, $given): bool {
    $key = $scope === 'admin' ? 'admin_logout_token' : 'logout_token';
    $known = $_SESSION[$key] ?? '';
    return is_string($given) && $given !== ''
        && is_string($known) && $known !== ''
        && hash_equals($known, $given);
}

// ---------- Flash messages ----------
function set_flash($message, $type = 'success') {
    $_SESSION['flash'] = [
        'message' => (string) $message,
        'type' => $type === 'error' ? 'error' : 'success',
    ];
}

function take_flash() {
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

// ---------- Customer auth ----------
function current_customer(PDO $db) {
    static $cache = [];
    if (empty($_SESSION['customer_id'])) return null;
    $id = (int) $_SESSION['customer_id'];
    if (!array_key_exists($id, $cache)) {
        $stmt = $db->prepare("SELECT * FROM customers WHERE id = ?");
        $stmt->execute([$id]);
        $cache[$id] = $stmt->fetch() ?: null;
    }
    return $cache[$id];
}

function require_customer_login() {
    if (empty($_SESSION['customer_id'])) redirect('login.php');
}

/**
 * Validate the optional contact fields shared by signup, checkout and the
 * account page. Empty strings are allowed and stored as NULL.
 */
function customer_contact(array $source): array {
    $phone = trim((string) ($source['phone'] ?? ''));
    $address = trim((string) ($source['address'] ?? ''));
    $city = trim((string) ($source['city'] ?? ''));

    if (text_length($phone) > 40) {
        throw new UserFacingException('Phone number is too long (40 characters max).');
    }
    if (text_length($address) > 255) {
        throw new UserFacingException('Address is too long (255 characters max).');
    }
    if (text_length($city) > 120) {
        throw new UserFacingException('City is too long (120 characters max).');
    }

    return ['phone' => $phone, 'address' => $address, 'city' => $city];
}

/** Store contact details so the next checkout is pre-filled. */
function save_customer_contact(PDO $db, int $customerId, array $contact): void {
    $stmt = $db->prepare("UPDATE customers SET phone = ?, address = ?, city = ? WHERE id = ?");
    $stmt->execute([
        ($contact['phone'] ?? '') === '' ? null : $contact['phone'],
        ($contact['address'] ?? '') === '' ? null : $contact['address'],
        ($contact['city'] ?? '') === '' ? null : $contact['city'],
        $customerId,
    ]);
}

// ---------- Admin auth ----------
function current_admin(PDO $db) {
    static $cache = [];
    if (empty($_SESSION['admin_id'])) return null;
    $id = (int) $_SESSION['admin_id'];
    if (!array_key_exists($id, $cache)) {
        $stmt = $db->prepare("SELECT * FROM admins WHERE id = ?");
        $stmt->execute([$id]);
        $cache[$id] = $stmt->fetch() ?: null;
    }
    return $cache[$id];
}

function require_admin_login(?PDO $db = null) {
    if (empty($_SESSION['admin_id'])) redirect('login.php');
    if ($db instanceof PDO && !current_admin($db)) {
        unset($_SESSION['admin_id']);
        redirect('login.php');
    }
}

function admin_count(PDO $db) {
    return (int) $db->query("SELECT COUNT(*) FROM admins")->fetchColumn();
}

// ---------- Cart (session-based: product_id => quantity) ----------
function cart_items(PDO $db) {
    static $cache = [];

    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) return [];
    $ids = array_keys($_SESSION['cart']);
    if (!$ids) return [];

    // Reuse the lookup while the session cart is unchanged in this request.
    $cacheKey = md5(serialize($_SESSION['cart']));
    if (array_key_exists($cacheKey, $cache)) {
        return $cache[$cacheKey];
    }

    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $db->prepare("SELECT * FROM products WHERE id IN ($in)");
    $stmt->execute($ids);
    $products = $stmt->fetchAll();

    $items = [];
    foreach ($products as $p) {
        $qty = min((int) $_SESSION['cart'][$p['id']], (int) $p['stock']);
        if ($qty < 1) continue;
        $items[] = ['product' => $p, 'qty' => $qty, 'subtotal' => line_total($p['price'], $qty)];
    }
    return $cache[$cacheKey] = $items;
}

function cart_count(?PDO $db = null) {
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) return 0;
    if ($db instanceof PDO) {
        $count = 0;
        foreach (cart_items($db) as $item) {
            $count += (int) $item['qty'];
        }
        return $count;
    }
    $count = 0;
    foreach ($_SESSION['cart'] as $qty) {
        $count += max(0, (int) $qty);
    }
    return $count;
}

function cart_total(PDO $db) {
    $total = 0;
    foreach (cart_items($db) as $item) {
        $total += $item['subtotal'];
    }
    return $total;
}

/**
 * Drop cart lines that can no longer be bought and clamp quantities to the
 * stock on hand. Returns messages explaining every change, so the cart never
 * loses an item silently.
 *
 * @return string[]
 */
function cart_notices(PDO $db): array {
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return [];
    }

    $ids = array_map('intval', array_keys($_SESSION['cart']));
    if (!$ids) {
        return [];
    }
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $db->prepare("SELECT id, name, stock FROM products WHERE id IN ($in)");
    $stmt->execute($ids);
    $products = [];
    foreach ($stmt->fetchAll() as $p) {
        $products[(int) $p['id']] = $p;
    }

    $notices = [];
    foreach ($_SESSION['cart'] as $id => $quantity) {
        $id = (int) $id;
        $quantity = (int) $quantity;

        if (!isset($products[$id])) {
            $notices[] = 'An item in your cart is no longer available and was removed.';
            unset($_SESSION['cart'][$id]);
            continue;
        }
        if ($quantity < 1) {
            unset($_SESSION['cart'][$id]);
            continue;
        }

        $stock = (int) $products[$id]['stock'];
        if ($stock < 1) {
            $notices[] = $products[$id]['name'] . ' is sold out and was removed from your cart.';
            unset($_SESSION['cart'][$id]);
            continue;
        }
        if ($quantity > $stock) {
            $_SESSION['cart'][$id] = $stock;
            $notices[] = $products[$id]['name'] . ' has only ' . $stock
                . ' left in stock, so the quantity was adjusted.';
        }
    }

    return $notices;
}

// ---------- Product images ----------
/**
 * Validate one entry from $_FILES for a product image.
 * Returns the extension to store (jpg, png or webp) and throws
 * UserFacingException with a safe message for anything else.
 */
function product_image_extension(array $file, int $maxBytes = 2097152): string {
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        throw new UserFacingException('The image is larger than the 2 MB limit.');
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new UserFacingException('The image could not be uploaded. Please try again.');
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_file($tmp)) {
        throw new UserFacingException('The image could not be uploaded. Please try again.');
    }

    $size = (int) @filesize($tmp);
    if ($size < 1) {
        throw new UserFacingException('The image file is empty.');
    }
    if ($size > $maxBytes) {
        throw new UserFacingException('The image is larger than the 2 MB limit.');
    }

    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $info = @getimagesize($tmp);
    if (!is_array($info) || empty($info['mime']) || !isset($types[$info['mime']])) {
        throw new UserFacingException('Please upload a JPEG, PNG or WebP image.');
    }

    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detected = (string) $finfo->file($tmp);
        if (!isset($types[$detected])) {
            throw new UserFacingException('Please upload a JPEG, PNG or WebP image.');
        }
        return $types[$detected];
    }

    return $types[$info['mime']];
}

/** Move a validated upload into uploads/products and return its relative path. */
function store_product_image(array $file): string {
    $extension = product_image_extension($file);
    $relative = 'uploads/products';
    $directory = __DIR__ . '/../' . $relative;

    if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new UserFacingException('The image folder is not available.');
    }

    $name = bin2hex(random_bytes(16)) . '.' . $extension;
    if (!move_uploaded_file((string) $file['tmp_name'], $directory . '/' . $name)) {
        throw new UserFacingException('The image could not be saved. Please try again.');
    }

    return $relative . '/' . $name;
}

/**
 * True when a stored image value is a path this application owns:
 * curated demo photography in assets/products (tracked in git) or an
 * administrator upload in uploads/products (random name, runtime data).
 * Anything else, including traversal attempts, is rejected.
 */
function valid_product_image_path(?string $image): bool {
    $image = trim((string) $image);
    return (bool) preg_match('#^assets/products/[a-z0-9][a-z0-9-]{0,59}\.(jpg|jpeg|png|webp)$#', $image)
        || (bool) preg_match('#^uploads/products/[a-f0-9]{32}\.(jpg|png|webp)$#', $image);
}

/** Validate a stored image value and confirm the file still exists. */
function product_image_path(?string $image): ?string {
    $image = trim((string) $image);
    if (!valid_product_image_path($image)) {
        return null;
    }
    return is_file(__DIR__ . '/../' . $image) ? $image : null;
}

/** Delete a stored product image; ignores anything outside the two folders. */
function delete_product_image(?string $image): void {
    $image = trim((string) $image);
    if (!valid_product_image_path($image)) {
        return;
    }
    $path = __DIR__ . '/../' . $image;
    if (is_file($path)) {
        @unlink($path);
    }
}
// ---------- Admin pagination ----------
/**
 * Clamp a requested page and derive the values a list page needs.
 *
 * @return array{total:int, per_page:int, pages:int, page:int, offset:int, from:int, to:int, has_prev:bool, has_next:bool}
 */
function pagination(int $total, int $perPage, int $requestedPage): array {
    $perPage = max(1, $perPage);
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $requestedPage), $pages);
    $offset = ($page - 1) * $perPage;

    return [
        'total' => $total,
        'per_page' => $perPage,
        'pages' => $pages,
        'page' => $page,
        'offset' => $offset,
        'from' => $total === 0 ? 0 : $offset + 1,
        'to' => min($total, $offset + $perPage),
        'has_prev' => $page > 1,
        'has_next' => $page < $pages,
    ];
}

/** Clamp a positive integer query parameter. */
function query_int($value, int $default = 1): int {
    $value = is_scalar($value) ? (int) $value : 0;
    return $value > 0 ? $value : $default;
}