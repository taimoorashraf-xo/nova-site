<?php
// Application bootstrap.
// Every entry point must require this file before producing output.
// It configures production-safe error handling and starts a hardened session.

if (!defined('NOVA_BOOTSTRAPPED')) {
    define('NOVA_BOOTSTRAPPED', true);

    $novaDebug = getenv('NOVA_DEBUG') === '1';

    ini_set('display_errors', $novaDebug ? '1' : '0');
    ini_set('display_startup_errors', $novaDebug ? '1' : '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL);

    // Security headers for every response. Inline style attributes are used
    // throughout the design, so style-src allows them; scripts are restricted
    // to same-origin files and fonts to the stylesheet's Google Fonts hosts.
    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header(
            "Content-Security-Policy: default-src 'self'; img-src 'self' data:; "
            . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
            . "font-src 'self' https://fonts.gstatic.com; script-src 'self'; "
            . "base-uri 'self'; form-action 'self'; frame-ancestors 'self'"
        );
        // Session-bound forms (CSRF tokens, carts, admin data) must never be
        // served from a stale browser cache.
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }

    // Last-resort handler: never expose SQL, paths or traces to visitors.
    set_exception_handler(function (Throwable $e) use ($novaDebug) {
        error_log('[NOVA] Uncaught ' . get_class($e) . ': ' . $e->getMessage()
            . ' in ' . $e->getFile() . ':' . $e->getLine());

        if (!headers_sent()) {
            http_response_code(500);
        }

        if ($novaDebug) {
            echo '<pre style="white-space:pre-wrap;padding:20px">'
                . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8')
                . '</pre>';
            return;
        }

        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
            . '<title>Something went wrong | NOVA</title>'
            . '<style>body{margin:0;font-family:Arial,sans-serif;background:#f6f5f2;color:#111;'
            . 'display:grid;place-items:center;min-height:100vh;padding:24px}'
            . '.box{max-width:520px;background:#fff;border:1px solid #deddd8;padding:36px}'
            . 'h1{font-family:Arial,sans-serif;font-size:26px;margin:0 0 12px}'
            . 'p{color:#555;line-height:1.6;margin:0 0 18px}a{color:#111;font-weight:700}'
            . '</style></head><body><div class="box"><h1>Something went wrong</h1>'
            . '<p>We could not complete your request. Please try again in a moment.</p>'
            . '<p><a href="index.php">Return to the store</a></p></div></body></html>';
    });

    if (session_status() === PHP_SESSION_NONE) {
        $https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') == 443)
            || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        ini_set('session.cookie_secure', $https ? '1' : '0');
        ini_set('session.gc_maxlifetime', '7200');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'secure' => $https,
            'samesite' => 'Lax',
        ]);

        session_start();

        // Idle timeout: drop authentication and cart after two hours of inactivity.
        $novaTimeout = 7200;
        if (!empty($_SESSION['last_activity'])
            && (time() - (int) $_SESSION['last_activity']) > $novaTimeout) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        $_SESSION['last_activity'] = time();
    }
}
