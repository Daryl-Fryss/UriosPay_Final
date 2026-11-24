<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/error_logger.php';

/**
 * activity_log()
 * ---------------------------------------------------------------------
 * Records one security/application event in the append-only audit log.
 * The function never stops the request: if logging fails, the technical
 * reason goes to the private error log instead.
 *
 * NEVER pass passwords, authentication answers, OTP codes or encryption
 * keys here. Only short, non-sensitive descriptions belong in $details.
 * ---------------------------------------------------------------------
 */
function activity_log(
    string $eventType,
    ?string $details = null,
    ?string $usernameTyped = null,
    ?string $userId = null
): void {
    try {
        $stmt = db()->prepare(
            'INSERT INTO activity_logs
                (event_type, username_typed, user_id, ip_address, user_agent, details, created_at)
             VALUES (:event, :username, :user_id, :ip, :agent, :details, NOW())'
        );
        $stmt->execute([
            ':event'    => mb_substr($eventType, 0, 40),
            ':username' => $usernameTyped === null ? null : mb_substr($usernameTyped, 0, 255),
            ':user_id'  => $userId,
            ':ip'       => client_ip(),
            ':agent'    => client_user_agent(),
            ':details'  => $details === null ? null : clean_text($details, 500),
        ]);
    } catch (Throwable $e) {
        private_log('activity_log failed for event ' . $eventType . ': ' . $e->getMessage());
    }
}

/** Records a successful or failed password attempt for IP counting. */
function record_login_attempt(
    string $usernameTyped,
    ?string $userId,
    bool $successful,
    ?string $reason = null
): void {
    try {
        $stmt = db()->prepare(
            'INSERT INTO login_attempts
                (username_typed, user_id, ip_address, user_agent, successful, failure_reason, created_at)
             VALUES (:username, :user_id, :ip, :agent, :success, :reason, NOW())'
        );
        $stmt->execute([
            ':username' => mb_substr($usernameTyped, 0, 255),
            ':user_id'  => $userId,
            ':ip'       => client_ip(),
            ':agent'    => client_user_agent(),
            ':success'  => $successful ? 1 : 0,
            ':reason'   => $reason === null ? null : mb_substr($reason, 0, 40),
        ]);
    } catch (Throwable $e) {
        private_log('record_login_attempt failed: ' . $e->getMessage());
    }
}
