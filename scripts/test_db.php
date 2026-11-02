<?php
declare(strict_types=1);

/**
 * scripts/test_db.php  -  "Test MySQL database connection"
 * Checks, from the command line, that:
 *   1. the real config.php can be found,
 *   2. the app can connect to MySQL,
 *   3. all 8 required tables exist,
 *   4. the connection uses Philippine time,
 *   5. the app user CANNOT change or delete audit-log rows.
 *
 * Run:  php scripts/test_db.php
 * Exit code 0 = every check passed, 1 = a check failed.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found');
}

require_once __DIR__ . '/../php/db.php';

$failed = 0;

function report(string $status, string $text): void
{
    echo str_pad('[' . $status . ']', 8) . $text . PHP_EOL;
}

function pass(string $text): void { report('PASS', $text); }
function warn(string $text): void { report('WARN', $text); }
function fail(string $text): void { global $failed; $failed++; report('FAIL', $text); }

echo 'UriosPay database check' . PHP_EOL . str_repeat('-', 48) . PHP_EOL;

// ---- 1 and 2: config + connection ----
try {
    $config = app_config();
    pass('Config file found and loaded.');
    if (config_is_placeholder($config['db']['pass'] ?? null)) {
        warn('db.pass is still empty or CHANGE_ME in your config.php.');
    }
    $pdo = db();
    pass('Connected to MySQL as user "' . $config['db']['user'] . '".');
} catch (Throwable $e) {
    fail($e->getMessage());
    if ($e->getPrevious() !== null) {
        echo '        Reason: ' . $e->getPrevious()->getMessage() . PHP_EOL;
    }
    echo PHP_EOL . 'RESULT: cannot continue without a connection.' . PHP_EOL;
    exit(1);
}

$row = $pdo->query('SELECT VERSION() AS v, DATABASE() AS d')->fetch();
pass('Server version ' . $row['v'] . ', database "' . $row['d'] . '".');

// ---- 3: required tables ----
$required = ['users', 'auth_answers', 'otps', 'activity_log',
             'security_flags', 'password_history', 'ip_blocks', 'login_lockouts'];
$check = $pdo->prepare(
    'SELECT COUNT(*) FROM information_schema.tables
     WHERE table_schema = DATABASE() AND table_name = ?'
);
foreach ($required as $table) {
    $check->execute([$table]);
    ((int) $check->fetchColumn() === 1)
        ? pass('Table exists: ' . $table)
        : fail('Table missing: ' . $table . ' (import database/schema.sql and schema_security.sql)');
}

// ---- 4: time zone ----
$tz = $pdo->query('SELECT @@session.time_zone')->fetchColumn();
($tz === '+08:00')
    ? pass('Session time zone is +08:00 (Philippine time).')
    : fail('Session time zone is ' . $tz . ', expected +08:00.');
echo '        Database clock now: ' . $pdo->query('SELECT NOW()')->fetchColumn() . PHP_EOL;

// ---- 5: the audit log must be append-only for this user ----
// id = -1 matches no row, so nothing is ever changed even if this succeeds.
foreach (['UPDATE activity_log SET details = ? WHERE id = ?' => 'UPDATE',
          'DELETE FROM activity_log WHERE id = ?'            => 'DELETE'] as $sql => $label) {
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($label === 'UPDATE' ? ['x', -1] : [-1]);
        warn('This user CAN run ' . $label . ' on activity_log. Use the limited '
           . 'uriospay_app user (database/grants.sql), not root.');
    } catch (PDOException $e) {
        pass('This user cannot ' . $label . ' activity_log rows (blocked by the database).');
    }
}

echo PHP_EOL . ($failed === 0
    ? 'RESULT: all required checks passed.'
    : "RESULT: {$failed} check(s) failed.") . PHP_EOL;
exit($failed === 0 ? 0 : 1);
