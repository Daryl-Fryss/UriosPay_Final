<?php
declare(strict_types=1);

/**
 * scripts/test_schema.php
 * Proves that the database rules really refuse bad data.
 * Every test runs inside a transaction that is ROLLED BACK at the end,
 * so no test row is ever kept (important: the audit log cannot be cleaned).
 *
 * Run:  php scripts/test_schema.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found');
}

require_once __DIR__ . '/../php/db.php';

$pdo    = db();
$failed = 0;

/** Runs $action and expects the DATABASE to refuse it. */
function expect_refused(string $name, callable $action): void
{
    global $failed;
    try {
        $action();
        $failed++;
        echo "[FAIL]  {$name} - the database accepted it" . PHP_EOL;
    } catch (PDOException $e) {
        echo "[PASS]  {$name}" . PHP_EOL;
    }
}

/** Runs $action and expects it to work. */
function expect_ok(string $name, callable $action): void
{
    global $failed;
    try {
        $action();
        echo "[PASS]  {$name}" . PHP_EOL;
    } catch (PDOException $e) {
        $failed++;
        echo "[FAIL]  {$name} - " . $e->getMessage() . PHP_EOL;
    }
}

/** Inserts a test user. Passwords here are fake hash text, not real hashes. */
function insert_user(PDO $pdo, string $id, string $email, string $username, string $zip = '8000'): void
{
    $sql = 'INSERT INTO users
              (id_number, first_name, family_name, birthdate, street, barangay, city,
               province, country, zip_code, email, username, password_hash, privacy_consent_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())';
    $pdo->prepare($sql)->execute([
        $id, 'Test', 'User', '2000-01-01', 'Purok 1', 'Centro', 'Butuan',
        'Agusan Del Norte', 'Philippines', $zip, $email, $username, 'not-a-real-hash',
    ]);
}

echo 'UriosPay schema rule tests' . PHP_EOL . str_repeat('-', 48) . PHP_EOL;

$pdo->beginTransaction();
try {
    expect_ok('valid user is accepted',
        fn() => insert_user($pdo, '2024-0001', 'a@example.com', 'userone'));

    expect_refused('bad ID format is refused (CHECK)',
        fn() => insert_user($pdo, '1234-567', 'b@example.com', 'usertwo'));

    expect_refused('duplicate ID number is refused (PRIMARY KEY)',
        fn() => insert_user($pdo, '2024-0001', 'c@example.com', 'userthree'));

    expect_refused('duplicate email is refused (UNIQUE)',
        fn() => insert_user($pdo, '2024-0002', 'a@example.com', 'userfour'));

    expect_refused('duplicate username, different letter case, is refused (UNIQUE + case-insensitive)',
        fn() => insert_user($pdo, '2024-0003', 'd@example.com', 'USERONE'));

    expect_refused('uppercase email is refused (CHECK)',
        fn() => insert_user($pdo, '2024-0004', 'E@Example.com', 'userfive'));

    expect_refused('ZIP with letters is refused (CHECK)',
        fn() => insert_user($pdo, '2024-0005', 'f@example.com', 'usersix', '80A0'));

    expect_refused('answer for a user that does not exist is refused (FOREIGN KEY)',
        fn() => $pdo->prepare('INSERT INTO auth_answers (id_number, question_no, answer_hash) VALUES (?, ?, ?)')
                    ->execute(['9999-9999', 2, 'x']));

    expect_ok('answer for a real user is accepted',
        fn() => $pdo->prepare('INSERT INTO auth_answers (id_number, question_no, answer_hash) VALUES (?, ?, ?)')
                    ->execute(['2024-0001', 2, 'x']));

    expect_refused('same question twice for one user is refused (UNIQUE)',
        fn() => $pdo->prepare('INSERT INTO auth_answers (id_number, question_no, answer_hash) VALUES (?, ?, ?)')
                    ->execute(['2024-0001', 2, 'y']));

    expect_refused('question number 9 is refused (CHECK)',
        fn() => $pdo->prepare('INSERT INTO auth_answers (id_number, question_no, answer_hash) VALUES (?, ?, ?)')
                    ->execute(['2024-0001', 9, 'z']));

    expect_ok('log row for an UNKNOWN username is accepted (no foreign key)',
        fn() => $pdo->prepare('INSERT INTO activity_log (event_type, username_typed, ip_address) VALUES (?, ?, ?)')
                    ->execute(['LOGIN_FAILED', "<script>alert(1)</script>", '127.0.0.1']));

    expect_refused('UPDATE on the audit log is refused',
        fn() => $pdo->prepare("UPDATE activity_log SET details = ? WHERE event_type = ?")
                    ->execute(['tampered', 'LOGIN_FAILED']));

    expect_refused('DELETE on the audit log is refused',
        fn() => $pdo->prepare('DELETE FROM activity_log WHERE event_type = ?')
                    ->execute(['LOGIN_FAILED']));

    expect_ok('first monitoring flag is accepted',
        fn() => $pdo->prepare('INSERT INTO security_flags (pattern_code, pattern_name, target, flag_date) VALUES (?, ?, ?, ?)')
                    ->execute([1, 'IP over threshold', '10.0.0.5', '2026-11-16']));

    expect_refused('same flag, same target, same day is refused (UNIQUE)',
        fn() => $pdo->prepare('INSERT INTO security_flags (pattern_code, pattern_name, target, flag_date) VALUES (?, ?, ?, ?)')
                    ->execute([1, 'IP over threshold', '10.0.0.5', '2026-11-16']));

    expect_refused('pattern number 5 is refused (CHECK)',
        fn() => $pdo->prepare('INSERT INTO security_flags (pattern_code, pattern_name, target, flag_date) VALUES (?, ?, ?, ?)')
                    ->execute([5, 'Made up', 'x', '2026-11-16']));
} finally {
    $pdo->rollBack();   // nothing from these tests is kept
}

$left = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE id_number LIKE '2024-000%'")->fetchColumn();
($left === 0)
    ? print("[PASS]  rollback left no test rows behind" . PHP_EOL)
    : print("[FAIL]  test rows were left behind" . PHP_EOL);
if ($left !== 0) { $failed++; }

echo PHP_EOL . ($failed === 0 ? 'RESULT: all schema rules behave as expected.' : "RESULT: {$failed} test(s) failed.") . PHP_EOL;
exit($failed === 0 ? 0 : 1);
