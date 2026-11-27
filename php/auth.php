<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/activity.php';
require_once __DIR__ . '/seed_settings.php';

/**
 * auth.php
 * ---------------------------------------------------------------------
 * Secure sessions, log-in state, role checks and the idle timeout.
 * Every protected page calls require_login() (or require_admin()) on the
 * server before it prints anything (protection 6).
 * ---------------------------------------------------------------------
 */

/** Starts the session with hardened cookie settings. */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $cookiePath = '/';
    $basePath = parse_url(base_url(), PHP_URL_PATH);
    if (is_string($basePath) && $basePath !== '' && $basePath !== '/') {
        $cookiePath = rtrim($basePath, '/') . '/';
    }

    session_name('URIOSPAYSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => $cookiePath,
        'domain'   => '',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.gc_maxlifetime', '86400');

    session_start();

    if (empty($_SESSION['session_created_at'])) {
        $_SESSION['session_created_at'] = time();
    }
}

/** The logged-in user's row, or null. Reads from the database, not the cookie. */
function current_user(): ?array
{
    static $cached = null;
    static $loaded = false;
    if ($loaded) {
        return $cached;
    }
    $loaded = true;

    $id = $_SESSION['auth_id'] ?? null;
    if (!is_string($id) || $id === '') {
        return null;
    }

    try {
        $stmt = db()->prepare('SELECT * FROM users WHERE id_number = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();
    } catch (Throwable $e) {
        private_log('current_user query failed: ' . $e->getMessage());
        return null;
    }

    if (!$user || $user['status'] !== 'active') {
        destroy_session_data();
        return null;
    }

    $cached = $user;
    return $cached;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && $user['role'] === 'admin';
}

/** Changes the last_activity marker. Called only for real user actions. */
function touch_session_activity(): void
{
    if (is_logged_in()) {
        $_SESSION['last_activity'] = time();
    }
}

/**
 * Server-side idle timeout (protection 6). Runs on every request.
 * When $touch is true this request counts as user activity. Automatic
 * dashboard refreshes pass false, so they cannot keep a session alive.
 */
function enforce_idle_timeout(bool $touch = true): void
{
    if (empty($_SESSION['auth_id'])) {
        return;
    }

    $user = function_exists('current_user') ? current_user() : null;
    $timeout = idle_timeout_seconds($user);

    // A timeout of 0 means this account is exempt (used only when an
    // administrator deliberately sets "No automatic timeout").
    if ($timeout <= 0) {
        if ($touch) {
            $_SESSION['last_activity'] = time();
        }
        return;
    }

    $last = (int) ($_SESSION['last_activity'] ?? 0);

    if ($last > 0 && (time() - $last) > $timeout) {
        $userId = (string) ($_SESSION['auth_id'] ?? '');
        $message = idle_expired_message($user);
        activity_log('SESSION_EXPIRED', 'Idle timeout of ' . $timeout . ' seconds reached', null, $userId);
        destroy_session_data();

        if (wants_json()) {
            json_response([
                'ok' => false,
                'expired' => true,
                'message' => $message,
                'redirect' => url('login.php?expired=1&idle=' . $timeout),
            ], 401);
        }

        redirect('login.php?expired=1&idle=' . $timeout);
    }

    if ($touch) {
        $_SESSION['last_activity'] = time();
    }
}

/** Seconds left before the idle timeout. */
function session_seconds_remaining(): int
{
    if (!is_logged_in()) {
        return 0;
    }
    $last = (int) ($_SESSION['last_activity'] ?? time());
    return max(0, idle_timeout_seconds(current_user()) - (time() - $last));
}

/** Clears the session data and the cookie without redirecting. */
function destroy_session_data(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'],
            'domain'   => $params['domain'],
            'secure'   => (bool) $params['secure'],
            'httponly' => (bool) $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/** Called only after the password AND the e-mail OTP are both correct. */
function login_session(array $user): void
{
    session_regenerate_id(true);
    $_SESSION = [];
    $_SESSION['auth_id'] = $user['id_number'];
    $_SESSION['auth_role'] = $user['role'];
    $_SESSION['auth_name'] = trim(($user['first_name'] ?? '') . ' ' . ($user['family_name'] ?? ''));
    $_SESSION['session_created_at'] = time();
    $_SESSION['last_activity'] = time();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    activity_log(
        'LOGIN_SUCCESS',
        'Password and e-mail OTP verified; session created',
        (string) $user['username'],
        (string) $user['id_number']
    );
}

/** Logs out and destroys the session. */
function logout_user(string $reason = 'manual'): void
{
    $userId = $_SESSION['auth_id'] ?? null;
    if (is_string($userId) && $userId !== '') {
        activity_log('LOGOUT', 'Log-out: ' . $reason, null, $userId);
    }
    destroy_session_data();
}

/** Stops a visitor who is not logged in. */
function require_login(): void
{
    if (is_logged_in()) {
        return;
    }

    if (wants_json()) {
        json_response(['ok' => false, 'message' => 'Login required.', 'redirect' => url('login.php')], 401);
    }

    // login.php?required=1 already shows the message; do not also queue a
    // flash or the user sees the same notice twice.
    redirect('login.php?required=1');
}

/** Stops a logged-in user from opening the log-in or registration page again. */
function require_guest(): void
{
    if (is_logged_in()) {
        redirect('dashboard.php');
    }
}

/** Administrator-only access. The refusal is written to the audit log. */
function require_admin(): void
{
    require_login();
    $user = current_user();
    if ($user !== null && $user['role'] === 'admin') {
        return;
    }

    activity_log('ADMIN_ACCESS_DENIED', 'Non-administrator tried to open an administrator page', null, $user['id_number'] ?? null);

    if (wants_json()) {
        json_response(['ok' => false, 'message' => 'Access denied.'], 403);
    }

    http_response_code(403);
    abort_request(403, 'Access denied', 'This area is for administrators only. This attempt has been recorded in the security log.');
}

/** Teacher, staff or administrator (every active account). */
function require_staff(): void
{
    require_login();
    $user = current_user();
    if ($user === null) {
        redirect('login.php');
    }
    if (!in_array($user['role'], ['teacher', 'staff', 'admin'], true)) {
        http_response_code(403);
        abort_request(403, 'Access denied', 'Your account role does not allow this page.');
    }
}
