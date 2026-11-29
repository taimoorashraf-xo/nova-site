<?php
// Router for the PHP built-in server (development only):
//   php -S localhost:8000 router.php
// It mirrors the .htaccess protections so sensitive paths are never served.

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$uri = is_string($uri) ? rawurldecode($uri) : '/';

$blocked = preg_match('#(^|/)\.git(/|$)#i', $uri)
    || preg_match('#^/(data|inc)(/|$)#i', $uri)
    || preg_match('#\.(sqlite3?|db|log)(-(journal|wal|shm))?$#i', $uri)
    // Uploaded files are images only; never execute code from uploads/.
    || (preg_match('#^/uploads(/|$)#i', $uri) && preg_match('#\.(php|phtml|phar|cgi|pl|py|sh)$#i', $uri));

if ($blocked) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Not found';
    return true;
}

$root = realpath(__DIR__);
$target = realpath(__DIR__ . $uri);
$rootPrefix = $root . DIRECTORY_SEPARATOR;

if ($target !== false && ($target === $root || strpos($target, $rootPrefix) === 0)) {
    if (is_file($target)) {
        return false; // Let the built-in server serve/execute the file.
    }
    if (is_dir($target)) {
        // Match Apache: directories get a trailing slash so relative links work.
        if (substr($uri, -1) !== '/') {
            header('Location: ' . $uri . '/', true, 301);
            return true;
        }
        if (is_file($target . '/index.php')) {
            require $target . '/index.php';
            return true;
        }
    }
}

http_response_code(404);
header('Content-Type: text/plain; charset=UTF-8');
echo 'Not found';
return true;
