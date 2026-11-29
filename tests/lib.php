<?php
// Minimal test helpers shared by the unit and HTTP suites.
// No external dependencies: this file only needs the PHP CLI.

declare(strict_types=1);

final class Runner
{
    public int $passed = 0;
    public int $failed = 0;
    /** @var string[] */
    public array $failures = [];

    public function check(bool $condition, string $name, string $detail = ''): void
    {
        if ($condition) {
            $this->passed++;
            return;
        }
        $this->failed++;
        $this->failures[] = $name . ($detail !== '' ? ' — ' . $detail : '');
    }

    public function same(mixed $expected, mixed $actual, string $name): void
    {
        $this->check(
            $expected === $actual,
            $name,
            'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true)
        );
    }

    public function contains(string $haystack, string $needle, string $name): void
    {
        $this->check(str_contains($haystack, $needle), $name, 'missing: ' . $needle);
    }

    public function missing(string $haystack, string $needle, string $name): void
    {
        $this->check(!str_contains($haystack, $needle), $name, 'unexpectedly present: ' . $needle);
    }

    public function summary(string $label): int
    {
        echo PHP_EOL . $label . ': ' . $this->passed . ' passed, ' . $this->failed . ' failed' . PHP_EOL;
        foreach ($this->failures as $failure) {
            echo '  FAIL ' . $failure . PHP_EOL;
        }
        return $this->failed === 0 ? 0 : 1;
    }
}

/**
 * Tiny cookie-aware HTTP client built on ext/curl.
 * Each instance keeps its own cookie jar, which is how the tests
 * act as separate visitors (guest, two customers, administrator).
 */
final class Http
{
    private string $base;
    private string $jar;

    public function __construct(string $baseUrl, string $jarPath)
    {
        $this->base = rtrim($baseUrl, '/');
        $this->jar = $jarPath;
        if (!is_file($this->jar)) {
            touch($this->jar);
        }
    }

    /** @return array{status:int, body:string, location:string, url:string, headers:array<string,string>} */
    public function request(string $method, string $path, ?array $fields = null, bool $follow = true): array
    {
        $ch = curl_init($this->base . $path);
        $headers = [];
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => false,
            CURLOPT_FOLLOWLOCATION => $follow,
            CURLOPT_MAXREDIRS => 8,
            CURLOPT_COOKIEJAR => $this->jar,
            CURLOPT_COOKIEFILE => $this->jar,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HEADERFUNCTION => static function ($ch, string $line) use (&$headers): int {
                $trimmed = trim($line);
                if ($trimmed !== '' && str_contains($trimmed, ':')) {
                    [$name, $value] = explode(':', $trimmed, 2);
                    $headers[strtolower(trim($name))] = trim($value);
                }
                return strlen($line);
            },
        ];
        if ($fields !== null) {
            $multipart = false;
            foreach ($fields as $value) {
                if ($value instanceof CURLFile) {
                    $multipart = true;
                    break;
                }
            }
            $options[CURLOPT_POSTFIELDS] = $multipart ? $fields : http_build_query($fields);
        }
        curl_setopt_array($ch, $options);

        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $location = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
        $effective = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        $error = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            $body = 'CURL ERROR: ' . $error;
            if ($status === 0) {
                $status = -1;
            }
        }

        return ['status' => $status, 'body' => (string) $body, 'location' => $location, 'url' => $effective, 'headers' => $headers];
    }

    /** @return array{status:int, body:string, location:string, url:string, headers:array<string,string>} */
    public function get(string $path, bool $follow = true): array
    {
        return $this->request('GET', $path, null, $follow);
    }

    /** @return array{status:int, body:string, location:string, url:string, headers:array<string,string>} */
    public function post(string $path, array $fields = [], bool $follow = true): array
    {
        return $this->request('POST', $path, $fields, $follow);
    }

    /** Pull the hidden CSRF field value out of a rendered form. */
    public static function csrf(string $html): string
    {
        return preg_match('/name="csrf_token"\s+value="([^"]+)"/', $html, $m) === 1 ? $m[1] : '';
    }
}

/** Absolute filesystem path helper for the test runner. */
function test_path(string $relative): string
{
    return TEST_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
}
