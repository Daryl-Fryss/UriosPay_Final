<?php
declare(strict_types=1);

/**
 * helpers.php
 * Small, shared functions used by every page: escaping, URLs, CSRF,
 * flash messages, dates and money formatting.
 */

/** Escape text for HTML output. Use this for EVERY value that came from a user. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** The configured base URL without a trailing slash. */
function base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    try {
        $configured = (string) config_value('app.base_url');
    } catch (Throwable $e) {
        $configured = '';
    }
    $base = rtrim($configured, '/');
    return $base;
}

/** Builds an absolute application URL: url('login.php'). */
function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return base_url() . ($path === '' ? '/' : '/' . $path);
}

/** Builds a URL for a CSS/JS/image file and adds a cache-busting version. */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
    $version = is_file($file) ? (string) filemtime($file) : '1';
    return url($path) . '?v=' . rawurlencode($version);
}

/** Sends a redirect and stops. Always use this after a successful POST. */
function redirect(string $path): never
{
    header('Location: ' . (preg_match('~^https?://~i', $path) ? $path : url($path)));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Reads a trimmed POST string. */
function post_str(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

/** Reads a trimmed GET string. */
function get_str(string $key, string $default = ''): string
{
    $value = $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

/** True when the browser asks for JSON (our fetch() calls send this header). */
function wants_json(): bool
{
    $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
    return str_contains($accept, 'application/json')
        || strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
}

/** Sends a JSON response and stops. Never include secrets in this payload. */
function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, max-age=0');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * The client IP address.
 * REMOTE_ADDR is the only value Apache sets from the real TCP connection.
 * Forwarded headers are NOT trusted because any visitor can type them.
 */
function client_ip(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

function client_user_agent(): string
{
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown');
    return mb_substr(str_replace(["\r", "\n"], ' ', $ua), 0, 255);
}

// ---------------------------------------------------------------------
// Flash messages (survive one redirect)
// ---------------------------------------------------------------------

function flash(string $type, string $message): void
{
    $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
}

/** Returns and clears all flash messages. */
function take_flashes(): array
{
    $messages = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return is_array($messages) ? $messages : [];
}

// ---------------------------------------------------------------------
// CSRF protection (protection 3)
// ---------------------------------------------------------------------

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** A hidden input for a POST form. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_is_valid(?string $token): bool
{
    $expected = $_SESSION['csrf_token'] ?? '';
    return is_string($token) && is_string($expected) && $expected !== ''
        && hash_equals($expected, $token);
}

/**
 * Stops a POST that has no valid token and records CSRF_REJECTED.
 * $context is a short, non-sensitive description for the log.
 */
function csrf_require(string $context = 'form'): void
{
    $token = $_POST['csrf_token'] ?? null;
    if (csrf_is_valid(is_string($token) ? $token : null)) {
        return;
    }

    activity_log('CSRF_REJECTED', 'Missing or invalid CSRF token on ' . $context);
    http_response_code(400);

    if (wants_json()) {
        json_response(['ok' => false, 'message' => 'Your form session expired. Please reload the page and try again.'], 400);
    }

    abort_request(400, 'Request rejected', 'Your form session expired or the security token was missing. Please go back, reload the page and try again.');
}

// ---------------------------------------------------------------------
// Output helpers
// ---------------------------------------------------------------------

/** Formats a timestamp in Philippine time. */
function pht(string $mysqlDateTime, string $format = 'M j, Y g:i A'): string
{
    try {
        $date = new DateTimeImmutable($mysqlDateTime, new DateTimeZone('Asia/Manila'));
        return $date->format($format);
    } catch (Throwable $e) {
        return $mysqlDateTime;
    }
}

function pht_date(string $mysqlDate, string $format = 'M j, Y'): string
{
    return pht($mysqlDate, $format);
}

/** Formats an amount as pesos using two decimals. */
function peso(float|string|null $amount): string
{
    return '₱' . number_format((float) $amount, 2, '.', ',');
}

/** Formats an amount without the currency sign. */
function money_plain(float|string|null $amount): string
{
    return number_format((float) $amount, 2, '.', '');
}

/** Converts pesos to integer cents so money arithmetic never uses floats. */
function to_cents(float|string|null $amount): int
{
    return (int) round(((float) $amount) * 100);
}

function from_cents(int $cents): string
{
    return number_format($cents / 100, 2, '.', '');
}

/** Hides most of an email address: d*****@gmail.com */
function mask_email(string $email): string
{
    $at = strpos($email, '@');
    if ($at === false || $at < 1) {
        return 'your registered email';
    }
    $name = substr($email, 0, $at);
    $domain = substr($email, $at);
    $keep = max(1, min(2, strlen($name) - 1));
    return substr($name, 0, $keep) . str_repeat('•', 5) . $domain;
}

/** Hides all but the last four digits of an account number. */
function mask_number(string $number): string
{
    $digits = preg_replace('/\D/', '', $number) ?? '';
    return str_repeat('•', max(0, strlen($digits) - 4)) . substr($digits, -4);
}

/** A random, human-readable reference such as UP-TRF-7F3A9C2D. */
function make_reference(string $kind): string
{
    return 'UP-' . strtoupper($kind) . '-' . strtoupper(bin2hex(random_bytes(4)));
}

/** A random token used to block duplicate form submissions. */
function make_client_token(): string
{
    return bin2hex(random_bytes(32));
}

/** Replaces control characters and trims text for logs and tables. */
function clean_text(string $text, int $max = 500): string
{
    $text = str_replace(["\r", "\n", "\t"], ' ', $text);
    return mb_substr(trim($text), 0, $max);
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

/** The user's role in readable form. */
function role_label(string $role): string
{
    return match ($role) {
        'admin' => 'Administrator',
        'staff' => 'School Staff',
        default => 'Teacher',
    };
}

/** Employee type in readable form. */
function employee_type_label(string $type): string
{
    return match ($type) {
        'faculty' => 'Faculty Member',
        'non_teaching' => 'Non-Teaching Staff',
        default => 'Teacher',
    };
}

/**
 * A last-resort styled error page. It is used before (or outside) the
 * normal layout, for example when a CSRF token is missing.
 */
function abort_request(int $status, string $title, string $message): never
{
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    $safeTitle = e($title);
    $safeMessage = e($message);
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . $safeTitle . ' · UriosPay</title>'
        . '<link rel="stylesheet" href="' . e(asset('css/style.css')) . '"></head>'
        . '<body class="error-page"><main class="error-card">'
        . '<p class="brand-mark">UriosPay</p>'
        . '<h1>' . $safeTitle . '</h1><p>' . $safeMessage . '</p>'
        . '<a class="btn btn-primary" href="' . e(url('index.php')) . '">Return to Home</a>'
        . '</main></body></html>';
    exit;
}

/** True when the given nav file is the page being shown. */
function nav_active(string $file): string
{
    $current = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    return $current === $file ? ' is-active' : '';
}
