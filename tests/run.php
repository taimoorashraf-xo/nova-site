<?php
// Test runner: starts the application on the PHP built-in server against a
// throwaway database, runs the unit and HTTP suites, then stops the server.
//
//   php tests/run.php
//
// Nothing outside .backups/tests is written and the real store database is
// never opened.

declare(strict_types=1);

const TEST_ROOT = __DIR__ . '/..';

$runId = date('Ymd-His');
$runDir = realpath(TEST_ROOT) . '/.backups/tests/' . $runId;
$sessions = $runDir . '/sessions';
if (!is_dir($sessions) && !mkdir($sessions, 0777, true) && !is_dir($sessions)) {
    fwrite(STDERR, 'Could not create test directory: ' . $runDir . PHP_EOL);
    exit(1);
}

$unitDb = $runDir . '/unit.sqlite';
$httpDb = $runDir . '/http.sqlite';
$log = $runDir . '/server.log';

putenv('NOVA_DB_PATH=' . $unitDb);
putenv('NOVA_DEBUG=0');

// ---------- start the built-in server ----------
$probe = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
if ($probe === false) {
    fwrite(STDERR, 'Could not allocate a local port: ' . $errstr . PHP_EOL);
    exit(1);
}
$address = stream_socket_get_name($probe, false);
fclose($probe);
$port = (int) substr((string) $address, (int) strrpos((string) $address, ':') + 1);

define('TEST_BASE', 'http://127.0.0.1:' . $port);
define('TEST_RUN_DIR', $runDir);
define('TEST_CUSTOMER_EMAIL', 'alice@example.test');
define('TEST_CUSTOMER2_EMAIL', 'bob@example.test');
define('TEST_CUSTOMER_PASSWORD', 'CustomerPass123');
define('TEST_ADMIN_EMAIL', 'admin@example.test');
define('TEST_ADMIN_PASSWORD', 'AdminPass123');

$serverEnv = getenv();
$serverEnv['NOVA_DB_PATH'] = $httpDb;
$serverEnv['NOVA_DEBUG'] = '0';

$command = [
    PHP_BINARY,
    '-d', 'session.save_path=' . $sessions,
    '-S', '127.0.0.1:' . $port,
    'router.php',
];
$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['file', $log, 'a'],
    2 => ['file', $log, 'a'],
];
$server = proc_open($command, $descriptors, $pipes, realpath(TEST_ROOT), $serverEnv);
if (!is_resource($server)) {
    fwrite(STDERR, 'Could not start the PHP development server.' . PHP_EOL);
    exit(1);
}
fclose($pipes[0]);

$ready = false;
$deadline = microtime(true) + 15;
while (microtime(true) < $deadline) {
    $ch = curl_init(TEST_BASE . '/');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 2]);
    curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if ($status > 0) {
        $ready = true;
        break;
    }
    usleep(200000);
}

if (!$ready) {
    fwrite(STDERR, 'The development server did not answer on ' . TEST_BASE . PHP_EOL);
    echo file_exists($log) ? file_get_contents($log) : '';
    proc_terminate($server);
    proc_close($server);
    exit(1);
}

// ---------- run the suites ----------
require __DIR__ . '/lib.php';

$runner = new Runner();
$unitOk = 0;

require __DIR__ . '/unit.php';
echo 'server log: ' . $log . PHP_EOL;
$unitOk = $runner->summary('unit');

$runner = new Runner();
require __DIR__ . '/http.php';
$httpOk = $runner->summary('http');

proc_terminate($server);
proc_close($server);

exit($unitOk === 0 && $httpOk === 0 ? 0 : 1);
