<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/seed_settings.php';

/**
 * admin_data.php
 * ---------------------------------------------------------------------
 * READ-ONLY queries for the administrator security centre.
 * Nothing in this file updates or deletes an audit row. The database
 * account does not even have UPDATE or DELETE permission on activity_logs.
 * ---------------------------------------------------------------------
 */

/** The event names the dashboard may filter by. */
function admin_event_types(): array
{
    return [
        'LOGIN_SUCCESS', 'LOGIN_FAILED', 'LOGOUT', 'SESSION_EXPIRED',
        'REGISTERED', 'ACCOUNT_VERIFIED', 'RESET_REQUESTED', 'PASSWORD_CHANGED',
        'OTP_SENT', 'OTP_FAILED', 'OTP_VERIFIED', 'OTP_SEND_FAILED',
        'LOCKOUT_TIER_1', 'LOCKOUT_TIER_2', 'LOCKOUT_TIER_3',
        'IP_BLOCKED', 'ALERT_EMAIL_SENT', 'CAPTCHA_FAILED', 'CSRF_REJECTED',
        'ADMIN_VIEWED_DASHBOARD', 'ADMIN_ACCESS_DENIED', 'ADMIN_CREATED', 'HONEYPOT_TRIGGERED',
        'ADMIN_VIEWED_PAYROLL', 'SALARY_UPDATED', 'SALARY_CREDITED',
        'WITHDRAWAL_APPROVED', 'WITHDRAWAL_COMPLETED', 'WITHDRAWAL_REJECTED', 'WITHDRAWAL_CANCELLED',
        'PASSWORD_RESET_BY_ADMIN', 'ACCOUNT_UNLOCKED', 'ACCOUNT_SUSPENDED', 'ACCOUNT_ACTIVATED', 'ACCOUNT_DELETED',
        'EMAIL_CHANGED', 'SECURITY_QUESTIONS_UPDATED',
        'PROFILE_UPDATED', 'SETTINGS_UPDATED', 'GCASH_LINKED', 'GCASH_UNLINKED',
        'LOGIN_BLOCKED_IP',
    ];
}

/** Reads and sanitises the dashboard filters from GET. */
function admin_filters_from(array $source): array
{
    $from = is_string($source['from'] ?? null) ? trim($source['from']) : '';
    $to = is_string($source['to'] ?? null) ? trim($source['to']) : '';
    $event = is_string($source['event_type'] ?? null) ? trim($source['event_type']) : '';
    $username = is_string($source['username'] ?? null) ? trim($source['username']) : '';
    $ip = is_string($source['ip'] ?? null) ? trim($source['ip']) : '';

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $from = ''; }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) { $to = ''; }
    if (!in_array($event, admin_event_types(), true)) { $event = ''; }

    return [
        'from' => $from,
        'to' => $to,
        'event_type' => $event,
        'username' => mb_substr($username, 0, 100),
        'ip' => mb_substr($ip, 0, 45),
    ];
}

/** Summary cards. */
function admin_summary(): array
{
    $pdo = db();
    $one = static function (string $sql) use ($pdo): int {
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    };

    return [
        'success_today' => $one("SELECT COUNT(*) FROM activity_logs WHERE event_type = 'LOGIN_SUCCESS' AND created_at >= CURDATE()"),
        'failed_today' => $one("SELECT COUNT(*) FROM activity_logs WHERE event_type = 'LOGIN_FAILED' AND created_at >= CURDATE()"),
        'locked_now' => $one('SELECT COUNT(*) FROM login_lockouts WHERE locked_until IS NOT NULL AND locked_until > NOW()'),
        'blocked_now' => $one('SELECT COUNT(DISTINCT ip_address) FROM ip_blocks WHERE blocked_until > NOW()'),
        'otp_sent_today' => $one("SELECT COUNT(*) FROM activity_logs WHERE event_type = 'OTP_SENT' AND created_at >= CURDATE()"),
        'otp_failed_today' => $one("SELECT COUNT(*) FROM activity_logs WHERE event_type = 'OTP_FAILED' AND created_at >= CURDATE()"),
        'alerts_today' => $one("SELECT COUNT(*) FROM activity_logs WHERE event_type = 'ALERT_EMAIL_SENT' AND created_at >= CURDATE()"),
        'open_flags' => $one("SELECT COUNT(*) FROM security_flags WHERE status = 'open'"),
    ];
}

/** Failed log-ins per hour for the last 24 hours (Philippine time). */
function admin_failed_chart(): array
{
    $stmt = db()->prepare(
        "SELECT DATE_FORMAT(created_at, '%Y-%m-%d %H:00:00') AS hour_key, COUNT(*) AS total
         FROM activity_logs
         WHERE event_type = 'LOGIN_FAILED' AND created_at >= (NOW() - INTERVAL 24 HOUR)
         GROUP BY hour_key"
    );
    $stmt->execute();
    $counts = [];
    foreach ($stmt->fetchAll() as $row) {
        $counts[(string) $row['hour_key']] = (int) $row['total'];
    }

    $labels = [];
    $values = [];
    $start = new DateTimeImmutable('-23 hours', new DateTimeZone('Asia/Manila'));
    $start = $start->setTime((int) $start->format('G'), 0, 0);
    for ($i = 0; $i < 24; $i++) {
        $slot = $start->modify('+' . $i . ' hours');
        $key = $slot->format('Y-m-d H:00:00');
        $labels[] = $slot->format('g A');
        $values[] = $counts[$key] ?? 0;
    }

    return ['labels' => $labels, 'values' => $values];
}

/** Five IP addresses with the most failures in the last 24 hours. */
function admin_top_ips(): array
{
    $stmt = db()->prepare(
        "SELECT ip_address, COUNT(*) AS failures, COUNT(DISTINCT username_typed) AS usernames
         FROM login_attempts
         WHERE successful = 0 AND created_at >= (NOW() - INTERVAL 24 HOUR)
         GROUP BY ip_address
         ORDER BY failures DESC, ip_address ASC
         LIMIT 5"
    );
    $stmt->execute();
    $rows = $stmt->fetchAll();

    $blockedStmt = db()->prepare('SELECT 1 FROM ip_blocks WHERE ip_address = :ip AND blocked_until > NOW() LIMIT 1');
    foreach ($rows as &$row) {
        $blockedStmt->execute([':ip' => $row['ip_address']]);
        $row['blocked'] = $blockedStmt->fetchColumn() !== false;
    }
    unset($row);
    return $rows;
}

/** Active blocks, so the administrator can review them directly. */
function admin_active_blocks(int $limit = 10): array
{
    $limit = max(1, min(50, $limit));
    $stmt = db()->prepare(
        'SELECT ip_address, failure_count, blocked_at, blocked_until, reason
         FROM ip_blocks
         WHERE blocked_until > NOW()
         ORDER BY blocked_at DESC
         LIMIT ' . $limit
    );
    $stmt->execute();
    return $stmt->fetchAll();
}

/** Latest security flags written by scripts/monitor.php. */
function admin_flags(int $limit = 20): array
{
    $limit = max(1, min(100, $limit));
    $stmt = db()->prepare('SELECT * FROM security_flags ORDER BY created_at DESC, id DESC LIMIT ' . $limit);
    $stmt->execute();
    return $stmt->fetchAll();
}

/** Latest events with the current filters. */
function admin_events(array $filters, int $limit = 50): array
{
    $where = [];
    $params = [];

    if ($filters['from'] !== '') {
        $where[] = 'created_at >= :from_date';
        $params[':from_date'] = $filters['from'] . ' 00:00:00';
    }
    if ($filters['to'] !== '') {
        $where[] = 'created_at <= :to_date';
        $params[':to_date'] = $filters['to'] . ' 23:59:59';
    }
    if ($filters['event_type'] !== '') {
        $where[] = 'event_type = :event_type';
        $params[':event_type'] = $filters['event_type'];
    }
    if ($filters['username'] !== '') {
        $where[] = 'username_typed LIKE :username';
        $params[':username'] = '%' . $filters['username'] . '%';
    }
    if ($filters['ip'] !== '') {
        $where[] = 'ip_address LIKE :ip';
        $params[':ip'] = '%' . $filters['ip'] . '%';
    }

    $sql = 'SELECT * FROM activity_logs';
    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY created_at DESC, id DESC LIMIT ' . max(1, min(200, $limit));

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** A readable status for one event row. */
function admin_event_status(string $eventType): array
{
    if (preg_match('/FAILED|REJECTED|DENIED|BLOCKED|TIER_|EXPIRED|HONEYPOT/', $eventType)) {
        return ['label' => 'Alert', 'class' => 'failed'];
    }
    if (preg_match('/SUCCESS|VERIFIED|SENT|CHANGED|VIEWED/', $eventType)) {
        return ['label' => 'Recorded', 'class' => 'completed'];
    }
    return ['label' => 'Info', 'class' => 'pending'];
}

/** Everything the page and the JSON endpoint need. */
function admin_dashboard_payload(array $filters): array
{
    return [
        'summary' => admin_summary(),
        'chart' => admin_failed_chart(),
        'top_ips' => admin_top_ips(),
        'active_blocks' => array_map(static function (array $block): array {
            return [
                'ip_address' => (string) $block['ip_address'],
                'failure_count' => (int) $block['failure_count'],
                'blocked_at' => pht((string) $block['blocked_at'], 'M j, g:i A'),
                'blocked_until' => pht((string) $block['blocked_until'], 'M j, g:i A'),
                'remaining' => max(0, strtotime((string) $block['blocked_until']) - time()),
            ];
        }, admin_active_blocks(10)),
        'flags' => array_map(static function (array $flag): array {
            return [
                'id' => (int) $flag['id'],
                'pattern_code' => (int) $flag['pattern_code'],
                'pattern_name' => (string) $flag['pattern_name'],
                'severity' => (string) $flag['severity'],
                'target' => (string) $flag['target'],
                'details' => (string) ($flag['details'] ?? ''),
                'status' => (string) $flag['status'],
                'flagged_at' => pht((string) $flag['created_at'], 'M j, Y g:i A'),
            ];
        }, admin_flags(20)),
        'events' => array_map(static function (array $row): array {
            $status = admin_event_status((string) $row['event_type']);
            return [
                'id' => (int) $row['id'],
                'event_type' => (string) $row['event_type'],
                'username_typed' => (string) ($row['username_typed'] ?? ''),
                'user_id' => (string) ($row['user_id'] ?? ''),
                'ip_address' => (string) $row['ip_address'],
                'details' => (string) ($row['details'] ?? ''),
                'created_at' => pht((string) $row['created_at'], 'M j, Y g:i:s A'),
                'status' => $status['label'],
                'status_class' => $status['class'],
            ];
        }, admin_events($filters, DASHBOARD_EVENT_LIMIT)),
        'generated_at' => pht(date('Y-m-d H:i:s'), 'M j, Y g:i:s A'),
    ];
}
