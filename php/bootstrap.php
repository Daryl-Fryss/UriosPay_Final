<?php
declare(strict_types=1);

/**
 * bootstrap.php
 * ---------------------------------------------------------------------
 * Included first by every page and API endpoint. It:
 *   - sets the Philippine time zone;
 *   - hides technical errors from visitors and logs them privately;
 *   - sends the required security headers (protection 12);
 *   - starts a hardened session;
 *   - enforces the server-side idle timeout (protection 6).
 *
 * Two optional constants can be defined BEFORE including this file:
 *   URIOSPAY_SKIP_IDLE_ENFORCE  - do not run the idle check (rarely used)
 *   URIOSPAY_NO_ACTIVITY_TOUCH  - check the timeout but do not count this
 *                                 automatic request as user activity
 * ---------------------------------------------------------------------
 */

require_once __DIR__ . '/config_loader.php';
require_once __DIR__ . '/seed_settings.php';
require_once __DIR__ . '/error_logger.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/crypto.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/activity.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/captcha.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/otp_service.php';
require_once __DIR__ . '/lockout.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/notifications_service.php';
require_once __DIR__ . '/wallet_service.php';

date_default_timezone_set('Asia/Manila');

// Errors are for the private log only. Users never see a stack trace.
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');

try {
    $logDir = (string) config_value('app.log_dir');
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0750, true);
    }
    ini_set('error_log', $logDir . DIRECTORY_SEPARATOR . 'php-error.log');
} catch (Throwable $e) {
    // The private logger will report it.
}

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if ((error_reporting() & $severity) === 0) {
        return false;
    }
    private_log('PHP notice/warning: ' . $message . ' in ' . $file . ':' . $line);
    return true;
});

set_exception_handler(static function (Throwable $e): void {
    private_log('Uncaught ' . $e::class . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'ERROR: ' . $e->getMessage() . PHP_EOL);
        exit(1);
    }

    http_response_code(500);

    if (wants_json()) {
        json_response(['ok' => false, 'message' => 'The server could not complete this request.'], 500);
    }

    if (function_exists('abort_request')) {
        abort_request(500, 'Something went wrong', 'The server could not complete this request. Please try again. If the problem continues, contact the school administrator.');
    }

    header('Content-Type: text/html; charset=utf-8');
    echo 'Something went wrong. Please try again.';
});

// ---------------------------------------------------------------------
// Security headers (protection 12). They are compatible with the actual
// application: local scripts/styles only, no framing, no MIME sniffing.
// ---------------------------------------------------------------------
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('Content-Security-Policy: default-src \'self\'; script-src \'self\'; style-src \'self\'; style-src-attr \'unsafe-inline\'; style-src-elem \'self\'; img-src \'self\' data:; font-src \'self\'; connect-src \'self\'; frame-ancestors \'none\'; base-uri \'self\'; form-action \'self\'; object-src \'none\'');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=(), usb=()');
    header('Cross-Origin-Opener-Policy: same-origin');
    header('X-Permitted-Cross-Domain-Policies: none');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}

if (PHP_SAPI !== 'cli') {
    start_secure_session();

    if (!defined('URIOSPAY_SKIP_IDLE_ENFORCE')) {
        $touch = !defined('URIOSPAY_NO_ACTIVITY_TOUCH');
        enforce_idle_timeout($touch);
    }
}
