<?php
declare(strict_types=1);

/**
 * api/activity_ping.php
 * Called by js/session-timer.js only when the user really interacts with
 * the page. It checks the session (including the idle timeout) and then
 * deliberately marks the session as active.
 *
 * URIOSPAY_NO_ACTIVITY_TOUCH stops bootstrap from counting this request
 * before the CSRF check has passed.
 */
define('URIOSPAY_NO_ACTIVITY_TOUCH', true);
require_once __DIR__ . '/../php/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    json_response(['ok' => false, 'message' => 'Method not allowed.'], 405);
}

if (!is_logged_in()) {
    json_response([
        'ok' => false,
        'expired' => true,
        'message' => idle_expired_message(),
        'redirect' => url('login.php?expired=1'),
    ], 401);
}

csrf_require('activity ping');

touch_session_activity();

json_response([
    'ok' => true,
    'remaining' => session_seconds_remaining(),
    'idle_seconds' => idle_timeout_seconds(),
]);
