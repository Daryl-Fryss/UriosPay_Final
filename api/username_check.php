<?php
declare(strict_types=1);

require_once __DIR__ . '/../php/bootstrap.php';

/**
 * GET api/username_check.php?username=...
 * Live availability check for the registration form. It only reveals
 * whether a username is free; it never reveals an email or any account
 * detail. The server repeats the unique check when the form is saved.
 */

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['ok' => false, 'message' => 'Method not allowed.'], 405);
}

// Small session-based rate limit so this endpoint cannot be used to scan
// thousands of usernames quickly.
$now = time();
$window = $_SESSION['username_check_window'] ?? ['start' => $now, 'count' => 0];
if (!is_array($window) || ($now - (int) $window['start']) > 60) {
    $window = ['start' => $now, 'count' => 0];
}
$window['count'] = (int) $window['count'] + 1;
$_SESSION['username_check_window'] = $window;
if ($window['count'] > 40) {
    json_response(['ok' => false, 'message' => 'Too many checks. Please wait a moment.'], 429);
}

$username = get_str('username');
$error = validate_username($username);
if ($error !== null) {
    json_response(['ok' => true, 'available' => false, 'reason' => $error]);
}

$stmt = db()->prepare('SELECT 1 FROM users WHERE username = :username LIMIT 1');
$stmt->execute([':username' => $username]);

json_response([
    'ok' => true,
    'available' => $stmt->fetchColumn() === false,
]);
