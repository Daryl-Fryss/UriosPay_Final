<?php
declare(strict_types=1);

/**
 * scripts/test_db.php
 * Checks the database connection, required tables, prepared statements,
 * encryption round-trip and the append-only audit log.
 * Run: php scripts\test_db.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found');
}

require_once __DIR__ . '/../php/bootstrap.php';

$pass = 0;
$fail = 0;

function check(string $label, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo '[PASS] ' . $label . PHP_EOL;
    } else {
        $fail++;
        echo '[FAIL] ' . $label . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
    }
}

echo 'UriosPay database check' . PHP_EOL . str_repeat('-', 60) . PHP_EOL;

try {
    $pdo = db();
    check('PDO connection works', true);
} catch (Throwable $e) {
    check('PDO connection works', false, $e->getMessage());
    exit(1);
}

$required = [
    'users', 'security_questions', 'security_answers', 'otp_codes', 'login_attempts',
    'login_lockouts', 'ip_blocks', 'password_history', 'activity_logs', 'security_flags',
    'wallet_accounts', 'transactions', 'salary_history', 'linked_accounts',
    'withdrawal_requests', 'notifications',
];

foreach ($required as $table) {
    try {
        $pdo->query('SELECT 1 FROM `' . $table . '` LIMIT 1');
        check('Table exists: ' . $table, true);
    } catch (Throwable $e) {
        check('Table exists: ' . $table, false);
    }
}

try {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM security_questions WHERE id = :id');
    $stmt->execute([':id' => 1]);
    check('Prepared statement works', (int) $stmt->fetchColumn() === 1);
} catch (Throwable $e) {
    check('Prepared statement works', false, $e->getMessage());
}

try {
    $sample = '24750.00';
    $encrypted = encrypt_sensitive($sample);
    $decrypted = decrypt_sensitive($encrypted);
    check('AES-256-GCM round trip', $decrypted === $sample);
    check('Plain salary is not visible in ciphertext', !str_contains($encrypted, $sample));
    check('Ciphertext has IV + tag + data', strlen((string) base64_decode($encrypted, true)) > 28);
} catch (Throwable $e) {
    check('AES-256-GCM round trip', false, $e->getMessage());
}

try {
    $before = (int) $pdo->query('SELECT COUNT(*) FROM activity_logs')->fetchColumn();
    activity_log('SECURITY_TEST', 'Database self-test row');
    $after = (int) $pdo->query('SELECT COUNT(*) FROM activity_logs')->fetchColumn();
    check('Activity log accepts INSERT', $after === $before + 1);
} catch (Throwable $e) {
    check('Activity log accepts INSERT', false, $e->getMessage());
}

try {
    $row = $pdo->query('SELECT id FROM activity_logs ORDER BY id DESC LIMIT 1')->fetch();
    if ($row) {
        $pdo->prepare("UPDATE activity_logs SET details = 'tampered' WHERE id = :id")->execute([':id' => $row['id']]);
        check('Activity log rejects UPDATE', false, 'UPDATE succeeded');
    } else {
        check('Activity log rejects UPDATE', true, 'no row to update');
    }
} catch (Throwable $e) {
    check('Activity log rejects UPDATE', true);
}

try {
    $row = $pdo->query('SELECT id FROM activity_logs ORDER BY id DESC LIMIT 1')->fetch();
    if ($row) {
        $pdo->prepare('DELETE FROM activity_logs WHERE id = :id')->execute([':id' => $row['id']]);
        check('Activity log rejects DELETE', false, 'DELETE succeeded');
    } else {
        check('Activity log rejects DELETE', true, 'no row to delete');
    }
} catch (Throwable $e) {
    check('Activity log rejects DELETE', true);
}

$users = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
echo str_repeat('-', 60) . PHP_EOL;
echo 'Accounts currently in the database: ' . $users . PHP_EOL;
echo 'RESULT: ' . $fail . ' failed, ' . $pass . ' passed.' . PHP_EOL;
exit($fail === 0 ? 0 : 1);
