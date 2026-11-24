<?php
declare(strict_types=1);

/**
 * scripts/monitor.php
 * ---------------------------------------------------------------------
 * Command-line security monitor. Detects four patterns in activity_logs:
 *   1. One IP at or above the failure threshold (10) in 24 hours.
 *   2. One account targeted from three or more IP addresses.
 *   3. Five or more OTP_FAILED events for one account within 10 minutes.
 *   4. A successful log-in between 12:00 AM and 5:00 AM Philippine time.
 *
 * Findings are written to security_flags with one flag per pattern,
 * target and day (enforced by a UNIQUE key). The script never modifies
 * or deletes an audit row.
 *
 * Run:  php scripts\monitor.php
 * Schedule every 15 minutes with Windows Task Scheduler (see docs).
 * ---------------------------------------------------------------------
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found');
}

require_once __DIR__ . '/../php/bootstrap.php';

/**
 * Writes one flag with INSERT IGNORE. Returns true when a new row was saved.
 */
function monitor_write_flag(
    int $pattern,
    string $name,
    string $severity,
    string $target,
    string $details,
    array $eventIds
): bool {
    $ids = array_slice(array_values(array_unique(array_map('intval', $eventIds))), 0, 30);
    $refs = implode(',', $ids);
    $stmt = db()->prepare(
        'INSERT IGNORE INTO security_flags
            (pattern_code, pattern_name, severity, target, details, event_refs, flag_date, created_at)
         VALUES (:pattern, :name, :severity, :target, :details, :refs, :flag_date, NOW())'
    );
    $stmt->execute([
        ':pattern' => $pattern,
        ':name' => $name,
        ':severity' => $severity,
        ':target' => mb_substr($target, 0, 255),
        ':details' => clean_text($details, 500),
        ':refs' => $refs,
        ':flag_date' => date('Y-m-d'),
    ]);
    return $stmt->rowCount() > 0;
}

$report = [];
$newFlags = 0;
$existingFlags = 0;
$scanned = 0;

try {
    $stmt = db()->prepare('SELECT COUNT(*) FROM activity_logs WHERE created_at >= (NOW() - INTERVAL ' . MONITOR_WINDOW_HOURS . ' HOUR)');
    $stmt->execute();
    $scanned = (int) $stmt->fetchColumn();

    // ---------------- Pattern 1: IP over threshold ----------------
    $stmt = db()->prepare(
        "SELECT ip_address, COUNT(*) AS failures, COUNT(DISTINCT username_typed) AS usernames,
                GROUP_CONCAT(id ORDER BY id) AS event_ids
         FROM activity_logs
         WHERE event_type = 'LOGIN_FAILED' AND created_at >= (NOW() - INTERVAL " . MONITOR_WINDOW_HOURS . " HOUR)
         GROUP BY ip_address
         HAVING COUNT(*) >= :threshold
         ORDER BY failures DESC"
    );
    $stmt->execute([':threshold' => IP_BLOCK_THRESHOLD]);
    foreach ($stmt->fetchAll() as $row) {
        $ids = explode(',', (string) $row['event_ids']);
        $details = $row['failures'] . ' failures from ' . $row['usernames'] . ' username(s) in the last ' . MONITOR_WINDOW_HOURS . ' hours';
        if (monitor_write_flag(1, 'IP over threshold', 'high', (string) $row['ip_address'], $details, $ids)) {
            $newFlags++;
        } else {
            $existingFlags++;
        }
        $report[] = sprintf('[HIGH] %-20s %-16s %s', 'IP over threshold', $row['ip_address'], $details);
    }

    // ---------------- Pattern 2: account targeted ----------------
    $stmt = db()->prepare(
        "SELECT username_typed, COUNT(DISTINCT ip_address) AS ip_count, COUNT(*) AS failures,
                GROUP_CONCAT(id ORDER BY id) AS event_ids
         FROM activity_logs
         WHERE event_type = 'LOGIN_FAILED' AND created_at >= (NOW() - INTERVAL " . MONITOR_WINDOW_HOURS . " HOUR)
           AND username_typed IS NOT NULL AND username_typed <> ''
         GROUP BY username_typed
         HAVING COUNT(DISTINCT ip_address) >= :ip_count
         ORDER BY ip_count DESC, failures DESC"
    );
    $stmt->execute([':ip_count' => MONITOR_ACCOUNT_IP_COUNT]);
    foreach ($stmt->fetchAll() as $row) {
        $ids = explode(',', (string) $row['event_ids']);
        $details = $row['failures'] . ' failures from ' . $row['ip_count'] . ' different IP addresses';
        if (monitor_write_flag(2, 'Account targeted', 'medium', (string) $row['username_typed'], $details, $ids)) {
            $newFlags++;
        } else {
            $existingFlags++;
        }
        $report[] = sprintf('[MED ] %-20s %-16s %s', 'Account targeted', $row['username_typed'], $details);
    }

    // ---------------- Pattern 3: OTP guessing ----------------
    $stmt = db()->prepare(
        "SELECT id, COALESCE(NULLIF(username_typed, ''), user_id, 'unknown') AS target, created_at
         FROM activity_logs
         WHERE event_type = 'OTP_FAILED' AND created_at >= (NOW() - INTERVAL " . MONITOR_WINDOW_HOURS . " HOUR)
         ORDER BY target, created_at"
    );
    $stmt->execute();
    $otpRows = $stmt->fetchAll();
    $grouped = [];
    foreach ($otpRows as $row) {
        $grouped[(string) $row['target']][] = $row;
    }
    foreach ($grouped as $target => $rows) {
        $window = [];
        $found = false;
        foreach ($rows as $row) {
            $time = strtotime((string) $row['created_at']);
            $window[] = ['id' => (int) $row['id'], 'time' => $time];
            $window = array_values(array_filter($window, static fn(array $item): bool => $item['time'] >= $time - (MONITOR_OTP_WINDOW_MIN * 60)));
            if (count($window) >= MONITOR_OTP_THRESHOLD) {
                $found = true;
                break;
            }
        }
        if ($found) {
            $details = count($window) . ' wrong OTP entries within ' . MONITOR_OTP_WINDOW_MIN . ' minutes';
            $ids = array_column($window, 'id');
            if (monitor_write_flag(3, 'OTP guessing', 'high', $target, $details, $ids)) {
                $newFlags++;
            } else {
                $existingFlags++;
            }
            $report[] = sprintf('[HIGH] %-20s %-16s %s', 'OTP guessing', $target, $details);
        }
    }

    // ---------------- Pattern 4: off-hours log-in ----------------
    $stmt = db()->prepare(
        "SELECT id, username_typed, user_id, ip_address, created_at
         FROM activity_logs
         WHERE event_type = 'LOGIN_SUCCESS'
           AND created_at >= (NOW() - INTERVAL " . MONITOR_WINDOW_HOURS . " HOUR)
           AND HOUR(created_at) >= :start_hour AND HOUR(created_at) < :end_hour
         ORDER BY created_at DESC"
    );
    $stmt->execute([':start_hour' => OFF_HOURS_START, ':end_hour' => OFF_HOURS_END]);
    foreach ($stmt->fetchAll() as $row) {
        $target = (string) ($row['username_typed'] !== '' ? $row['username_typed'] : ($row['user_id'] ?? 'unknown'));
        $details = 'Successful log-in at ' . pht((string) $row['created_at'], 'g:i A') . ' from ' . $row['ip_address'];
        if (monitor_write_flag(4, 'Off-hours log-in', 'low', $target, $details, [(int) $row['id']])) {
            $newFlags++;
        } else {
            $existingFlags++;
        }
        $report[] = sprintf('[LOW ] %-20s %-16s %s', 'Off-hours log-in', $target, $details . ' (day already flagged if repeated)');
    }
} catch (Throwable $e) {
    private_log('monitor.php failed: ' . $e->getMessage());
    fwrite(STDERR, "Monitoring failed: " . $e->getMessage() . PHP_EOL);
    exit(1);
}

$now = pht(date('Y-m-d H:i:s'), 'Y-m-d H:i');
echo PHP_EOL;
echo 'IT 107 Monitoring Report  -  ' . $now . ' PHT' . PHP_EOL;
echo 'Scanned: ' . number_format($scanned) . ' events (last ' . MONITOR_WINDOW_HOURS . ' hours)' . PHP_EOL;
if ($report === []) {
    echo 'No suspicious patterns detected.' . PHP_EOL;
} else {
    foreach ($report as $line) {
        echo $line . PHP_EOL;
    }
}
echo 'New flags written: ' . $newFlags . '      Already flagged today: ' . $existingFlags . PHP_EOL;
echo PHP_EOL;

exit(0);
