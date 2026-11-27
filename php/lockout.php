<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/activity.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/seed_settings.php';

/**
 * lockout.php
 * ---------------------------------------------------------------------
 * Progressive, SERVER-SIDE account lockout and global per-IP blocking.
 *
 * Lockout tiers (consecutive failures):
 *   3 -> 15 seconds, 6 -> 30 seconds, 9 -> 60 seconds.
 * A successful log-in resets the counter. Reloading, clearing cookies or
 * editing the button with browser tools does not help: the state is in
 * the database and checked on every POST.
 *
 * IP rule: 10 failed password attempts from one IP in 10 minutes,
 * across ANY accounts, blocks that IP for 10 minutes.
 * ---------------------------------------------------------------------
 */

/** The normalised key used for a username in login_lockouts. */
function lockout_key(string $username): string
{
    return mb_substr(mb_strtolower(trim($username), 'UTF-8'), 0, 64);
}

/** The lockout row for a username, with safe defaults when missing. */
function lockout_get(string $username): array
{
    $key = lockout_key($username);
    try {
        $stmt = db()->prepare('SELECT * FROM login_lockouts WHERE username_key = :key LIMIT 1');
        $stmt->execute([':key' => $key]);
        $row = $stmt->fetch();
    } catch (Throwable $e) {
        private_log('lockout_get failed: ' . $e->getMessage());
        $row = null;
    }

    if (!$row) {
        return [
            'username_key' => $key,
            'consecutive_failures' => 0,
            'locked_until' => null,
            'last_tier_alerted' => 0,
        ];
    }
    return $row;
}

/** Seconds left on the lockout (0 when not locked). */
function lockout_remaining(string $username): int
{
    $row = lockout_get($username);
    if (empty($row['locked_until'])) {
        return 0;
    }
    return max(0, strtotime((string) $row['locked_until']) - time());
}

/**
 * The next lockout threshold for a failure count.
 *
 * @return array{next_at:int, remaining:int, seconds:int, tier:int}
 */
function lockout_next_step(int $failures): array
{
    if ($failures < LOCKOUT_TIER1_AT) {
        return [
            'next_at' => LOCKOUT_TIER1_AT,
            'remaining' => LOCKOUT_TIER1_AT - $failures,
            'seconds' => LOCKOUT_TIER1_SECONDS,
            'tier' => 1,
        ];
    }
    if ($failures < LOCKOUT_TIER2_AT) {
        return [
            'next_at' => LOCKOUT_TIER2_AT,
            'remaining' => LOCKOUT_TIER2_AT - $failures,
            'seconds' => LOCKOUT_TIER2_SECONDS,
            'tier' => 2,
        ];
    }

    $next = (int) (ceil($failures / LOCKOUT_TIER1_AT) * LOCKOUT_TIER1_AT);
    if ($next <= $failures) {
        $next += LOCKOUT_TIER1_AT;
    }
    if ($next < LOCKOUT_TIER3_AT) {
        $next = LOCKOUT_TIER3_AT;
    }

    return [
        'next_at' => $next,
        'remaining' => $next - $failures,
        'seconds' => LOCKOUT_TIER3_SECONDS,
        'tier' => 3,
    ];
}

/** The tier and seconds that correspond to an active lockout. */
function lockout_tier_for_failures(int $failures): array
{
    if ($failures >= LOCKOUT_TIER3_AT) {
        return [3, LOCKOUT_TIER3_SECONDS];
    }
    if ($failures >= LOCKOUT_TIER2_AT) {
        return [2, LOCKOUT_TIER2_SECONDS];
    }
    if ($failures >= LOCKOUT_TIER1_AT) {
        return [1, LOCKOUT_TIER1_SECONDS];
    }
    return [0, 0];
}

/**
 * Records one failed password/answer check and applies the next tier.
 *
 * @return array{tier:int, seconds:int, locked_until:?string, failures:int}
 */
function lockout_apply_failure(string $username, ?array $user = null): array
{
    $key = lockout_key($username);
    $tier = 0;
    $seconds = 0;
    $lockedUntil = null;
    $failures = 0;
    $alertTier = 0;

    try {
        $pdo = db();
        $pdo->beginTransaction();

        $insert = $pdo->prepare(
            'INSERT INTO login_lockouts (username_key, consecutive_failures, locked_until, last_tier_alerted)
             VALUES (:key, 0, NULL, 0)
             ON DUPLICATE KEY UPDATE username_key = VALUES(username_key)'
        );
        $insert->execute([':key' => $key]);

        $select = $pdo->prepare('SELECT * FROM login_lockouts WHERE username_key = :key FOR UPDATE');
        $select->execute([':key' => $key]);
        $row = $select->fetch() ?: [];

        $failures = (int) ($row['consecutive_failures'] ?? 0) + 1;
        $existingLockedUntil = (string) ($row['locked_until'] ?? '');
        $stillLocked = $existingLockedUntil !== '' && strtotime($existingLockedUntil) > time();

        if ($failures === LOCKOUT_TIER1_AT) {
            $tier = 1;
            $seconds = LOCKOUT_TIER1_SECONDS;
        } elseif ($failures === LOCKOUT_TIER2_AT) {
            $tier = 2;
            $seconds = LOCKOUT_TIER2_SECONDS;
        } elseif ($failures >= LOCKOUT_TIER3_AT && $failures % LOCKOUT_TIER1_AT === 0) {
            $tier = 3;
            $seconds = LOCKOUT_TIER3_SECONDS;
        }

        if ($tier > 0) {
            $lockedUntil = date('Y-m-d H:i:s', time() + $seconds);
        } elseif ($stillLocked) {
            // Never remove a lockout that is still running just because a
            // concurrent/duplicate failure was recorded.
            $lockedUntil = $existingLockedUntil;
        }

        $update = $pdo->prepare(
            'UPDATE login_lockouts
             SET consecutive_failures = :failures,
                 locked_until = :locked_until
             WHERE username_key = :key'
        );
        $update->execute([
            ':failures'     => $failures,
            ':locked_until' => $lockedUntil,
            ':key'          => $key,
        ]);

        $lastAlerted = (int) ($row['last_tier_alerted'] ?? 0);
        if ($tier > $lastAlerted) {
            $alertTier = $tier;
            $alert = $pdo->prepare('UPDATE login_lockouts SET last_tier_alerted = :tier WHERE username_key = :key');
            $alert->execute([':tier' => $tier, ':key' => $key]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        try {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
        } catch (Throwable $ignored) {
        }
        private_log('lockout_apply_failure failed: ' . $e->getMessage());
        return ['tier' => 0, 'seconds' => 0, 'locked_until' => null, 'failures' => $failures];
    }

    if ($tier > 0) {
        activity_log(
            'LOCKOUT_TIER_' . $tier,
            'Consecutive failures: ' . $failures . '; locked for ' . $seconds . ' seconds',
            $username,
            $user['id_number'] ?? null
        );

        // Alerts only for real accounts, and only once per tier.
        if ($alertTier > 0 && $user !== null) {
            $sent = send_lockout_alert_email($user, $failures, $tier, $seconds);
            if (!$sent) {
                private_log('Lockout alert was not sent for user ' . $user['id_number'] . ' (tier ' . $tier . ').');
            }
        }

        // SMTP can take several seconds. Restart the lockout after the alert
        // so the user actually receives the full 15/30/60 seconds on screen.
        $lockedUntil = date('Y-m-d H:i:s', time() + $seconds);
        try {
            db()->prepare('UPDATE login_lockouts SET locked_until = :until WHERE username_key = :key')
                ->execute([':until' => $lockedUntil, ':key' => $key]);
        } catch (Throwable $e) {
            private_log('Could not extend lockout after alert e-mail: ' . $e->getMessage());
        }
    }

    return [
        'tier' => $tier,
        'seconds' => $seconds,
        'locked_until' => $lockedUntil,
        'failures' => $failures,
    ];
}

/** Clears the failure counter after a successful log-in or password reset. */
function lockout_clear(string $username): void
{
    try {
        $stmt = db()->prepare('DELETE FROM login_lockouts WHERE username_key = :key');
        $stmt->execute([':key' => lockout_key($username)]);
    } catch (Throwable $e) {
        private_log('lockout_clear failed: ' . $e->getMessage());
    }
}

// ---------------------------------------------------------------------
// IP blocking
// ---------------------------------------------------------------------

/** The active block for an IP address, or null. */
function ip_active_block(string $ip): ?array
{
    try {
        $stmt = db()->prepare(
            'SELECT * FROM ip_blocks
             WHERE ip_address = :ip AND blocked_until > NOW()
             ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([':ip' => $ip]);
        $row = $stmt->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        private_log('ip_active_block failed: ' . $e->getMessage());
        return null;
    }
}

function ip_block_remaining(string $ip): int
{
    $block = ip_active_block($ip);
    return $block === null ? 0 : max(0, strtotime((string) $block['blocked_until']) - time());
}

/**
 * Records the failure count for this IP and blocks it when the global
 * threshold is reached. Returns the new/active block row, or null.
 */
function ip_register_failure(string $ip): ?array
{
    $active = ip_active_block($ip);
    if ($active !== null) {
        return $active;
    }

    try {
        $stmt = db()->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE ip_address = :ip AND successful = 0
               AND created_at >= (NOW() - INTERVAL ' . (int) IP_BLOCK_WINDOW_MIN . ' MINUTE)'
        );
        $stmt->execute([':ip' => $ip]);
        $failures = (int) $stmt->fetchColumn();

        if ($failures < IP_BLOCK_THRESHOLD) {
            return null;
        }

        $until = date('Y-m-d H:i:s', time() + (IP_BLOCK_DURATION_MIN * 60));
        $insert = db()->prepare(
            'INSERT INTO ip_blocks (ip_address, failure_count, reason, blocked_at, blocked_until)
             VALUES (:ip, :count, :reason, NOW(), :until)'
        );
        $insert->execute([
            ':ip'     => $ip,
            ':count'  => $failures,
            ':reason' => IP_BLOCK_THRESHOLD . ' failed attempts within ' . IP_BLOCK_WINDOW_MIN . ' minutes across any account',
            ':until'  => $until,
        ]);

        activity_log(
            'IP_BLOCKED',
            'Blocked for ' . IP_BLOCK_DURATION_MIN . ' minutes after ' . $failures . ' failures in ' . IP_BLOCK_WINDOW_MIN . ' minutes'
        );

        return [
            'ip_address' => $ip,
            'failure_count' => $failures,
            'blocked_until' => $until,
        ];
    } catch (Throwable $e) {
        private_log('ip_register_failure failed: ' . $e->getMessage());
        return null;
    }
}
