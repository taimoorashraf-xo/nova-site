<?php
// Deployment preflight check. Upload this file, open it in a browser, then
// DELETE it. It reports only capability status, never credentials.
header('Content-Type: text/plain; charset=UTF-8');

$checks = [];
$checks['PHP 8.0 or newer'] = version_compare(PHP_VERSION, '8.0.0', '>=');
$checks['PDO extension'] = extension_loaded('pdo');
$checks['pdo_sqlite driver'] = extension_loaded('pdo_sqlite') && in_array('sqlite', PDO::getAvailableDrivers(), true);
$checks['mbstring extension'] = extension_loaded('mbstring');
$checks['fileinfo extension'] = extension_loaded('fileinfo');
$checks['data/ writable'] = is_dir(__DIR__ . '/data') && is_writable(__DIR__ . '/data');
$checks['uploads/products/ writable'] = is_dir(__DIR__ . '/uploads/products') && is_writable(__DIR__ . '/uploads/products');
$https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
    || (($_SERVER['SERVER_PORT'] ?? '') == 443)
    || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');

$database = null;
$products = 0;
$error = '';
if ($checks['pdo_sqlite driver']) {
    try {
        $database = new PDO('sqlite:' . __DIR__ . '/data/shop.sqlite');
        $database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $products = (int) $database->query('SELECT COUNT(*) FROM products')->fetchColumn();
    } catch (Throwable $ex) {
        $error = $ex->getMessage();
    }
}
$checks['demo database readable'] = $database !== null && $products > 0;

echo "NOVA preflight\n=============\n";
printf("PHP version: %s\n\n", PHP_VERSION);
$failed = 0;
foreach ($checks as $label => $ok) {
    printf("%-32s %s\n", $label, $ok ? 'OK' : 'FAILED');
    if (!$ok) {
        $failed++;
    }
}
if ($products > 0) {
    printf("\nProducts in demo database: %d\n", $products);
}
if ($error !== '') {
    printf("\nDatabase error: %s\n", $error);
}
printf("HTTPS request: %s\n", $https ? 'yes' : 'no (fine for local testing; use HTTPS online)');
printf("\nResult: %s\n", $failed === 0 ? 'ready to use' : $failed . ' check(s) failed');
echo "\nDelete this file (preflight.php) after setup.\n";
