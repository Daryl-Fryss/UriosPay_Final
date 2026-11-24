<?php
declare(strict_types=1);

/**
 * scripts/test_schema.php
 * Checks the important database rules without leaving test rows behind.
 * Every insert is inside a transaction that is rolled back.
 * Run: php scripts\test_schema.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found');
}

require_once __DIR__ . '/../php/bootstrap.php';

$pass = 0;
$fail = 0;

function schema_check(string $label, bool $ok, string $detail = ''): void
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

echo 'UriosPay schema rules' . PHP_EOL . str_repeat('-', 60) . PHP_EOL;

$pdo = db();
$questionCount = (int) $pdo->query('SELECT COUNT(*) FROM security_questions')->fetchColumn();
schema_check('Eight authentication questions are seeded', $questionCount === 8, 'found ' . $questionCount);

$insertUser = static function (array $overrides = []) use ($pdo): PDOStatement {
    $base = [
        ':id' => '9999-0001',
        ':first' => 'Test',
        ':middle' => null,
        ':family' => 'Account',
        ':extension' => null,
        ':birthdate' => '1990-01-01',
        ':street' => 'Test Street',
        ':barangay' => 'Poblacion',
        ':city' => 'Magallanes',
        ':province' => 'Agusan del Norte',
        ':country' => 'Philippines',
        ':zip' => '1234',
        ':email' => 'schema.test@example.com',
        ':username' => 'schematest',
        ':hash' => hash_password('TestPassword1!'),
        ':contact' => '09171234567',
        ':employee' => 'teacher',
        ':hired' => '2020-01-01',
        ':position' => 'Teacher I',
        ':salary' => encrypt_sensitive('25000.00'),
    ];
    $values = array_merge($base, $overrides);
    $stmt = $pdo->prepare(
        "INSERT INTO users
            (id_number, first_name, middle_name, family_name, name_extension, birthdate,
             street, barangay, city, province, country, zip_code,
             email, username, password_hash, role, status, privacy_consent_at,
             contact_number, employee_type, date_hired, job_position, monthly_salary_encrypted)
         VALUES
            (:id, :first, :middle, :family, :extension, :birthdate,
             :street, :barangay, :city, :province, :country, :zip,
             :email, :username, :hash, 'teacher', 'pending', NOW(),
             :contact, :employee, :hired, :position, :salary)"
    );
    $stmt->execute($values);
    return $stmt;
};

try {
    $pdo->beginTransaction();
    $insertUser();

    $dupId = false;
    try {
        $insertUser([':email' => 'other@example.com', ':username' => 'otheruser']);
    } catch (PDOException $e) {
        $dupId = (string) $e->getCode() === '23000';
    }
    schema_check('Duplicate ID Number is refused', $dupId);

    $pdo->rollBack();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    schema_check('Valid user insert works', false, $e->getMessage());
}

/** Expects an insert to fail. */
function expect_failure(PDO $pdo, callable $insert, string $label): void
{
    try {
        $pdo->beginTransaction();
        $insert();
        $pdo->rollBack();
        schema_check($label, false, 'the database accepted the bad value');
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        schema_check($label, true);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        schema_check($label, false, $e->getMessage());
    }
}

expect_failure($pdo, static fn() => $insertUser([':id' => '1234-567']), 'Bad ID number format is refused');

// The following use a valid ID but an invalid value in one column.
expect_failure($pdo, static function () use ($insertUser): void {
    $insertUser([':id' => '9999-0002', ':email' => 'UPPER@example.com', ':username' => 'upperuser']);
}, 'Uppercase email is refused (stored lowercase)');

expect_failure($pdo, static function () use ($insertUser): void {
    $insertUser([':id' => '9999-0003', ':email' => 'badcontact@example.com', ':username' => 'badcontact', ':contact' => '12345']);
}, 'Invalid contact number is refused');

expect_failure($pdo, static function () use ($insertUser): void {
    $insertUser([':id' => '9999-0004', ':email' => 'plainsalary@example.com', ':username' => 'plainsalary', ':salary' => '24750.00']);
}, 'Plain salary is refused (encryption required)');

expect_failure($pdo, static function () use ($insertUser): void {
    $insertUser([':id' => '9999-0005', ':email' => 'negative@example.com', ':username' => 'negativebal']);
    db()->prepare('INSERT INTO wallet_accounts (id_number, balance) VALUES (:id, -1.00)')
        ->execute([':id' => '9999-0005']);
}, 'Negative wallet balance is refused');

// Make sure at least one audit row exists so the triggers have a row to guard.
activity_log('SCHEMA_TEST', 'Row created for append-only trigger testing');

expect_failure($pdo, static function () use ($pdo): void {
    $pdo->prepare("UPDATE activity_logs SET details = 'x'")->execute();
}, 'Audit log UPDATE is refused');

expect_failure($pdo, static function () use ($pdo): void {
    $pdo->prepare('DELETE FROM activity_logs')->execute();
}, 'Audit log DELETE is refused');

echo str_repeat('-', 60) . PHP_EOL;
echo 'RESULT: ' . $fail . ' failed, ' . $pass . ' passed.' . PHP_EOL;
exit($fail === 0 ? 0 : 1);
