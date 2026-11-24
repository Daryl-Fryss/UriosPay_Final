<?php
declare(strict_types=1);

/**
 * scripts/create_admin.php
 * ---------------------------------------------------------------------
 * Creates ONE administrator account through the command line. There is
 * deliberately no public administrator registration.
 *
 * Run:  php scripts\create_admin.php
 *
 * The password is never printed, never written to a file and never
 * stored in clear text. The account is created as active and verified.
 * ---------------------------------------------------------------------
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found');
}

require_once __DIR__ . '/../php/bootstrap.php';

function cli_line(string $prompt): string
{
    echo $prompt;
    $line = fgets(STDIN);
    if ($line === false) {
        fwrite(STDERR, PHP_EOL . 'Input ended. Administrator setup cancelled.' . PHP_EOL);
        exit(1);
    }
    return trim($line);
}

/**
 * Reads a password from the terminal.
 *
 * Windows PHP cannot reliably disable terminal echo through shell_exec, and a
 * broken hidden attempt caused the old "password too long" loop. The prompt is
 * explicit that the password is visible; run this setup in a private terminal.
 */
function cli_password(string $prompt): string
{
    echo $prompt . '(typing will be visible) ';
    $line = fgets(STDIN);
    if ($line === false) {
        fwrite(STDERR, PHP_EOL . 'Input ended. Administrator setup cancelled.' . PHP_EOL);
        exit(1);
    }
    echo PHP_EOL;
    return rtrim($line, "\r\n");
}

function cli_ask(string $label, callable $validator): string
{
    while (true) {
        $value = cli_line($label);
        $error = $validator($value);
        if ($error === null) {
            return $value;
        }
        echo '  ! ' . $error . PHP_EOL;
    }
}

echo '=====================================================' . PHP_EOL;
echo ' UriosPay - create administrator account' . PHP_EOL;
echo ' No public registration is used for administrators.' . PHP_EOL;
echo '=====================================================' . PHP_EOL;

try {
    db()->query('SELECT 1 FROM users LIMIT 1');
} catch (Throwable $e) {
    fwrite(STDERR, 'The database is not ready. Import database/schema.sql first.' . PHP_EOL);
    exit(1);
}

$idNumber = cli_ask('ID Number (xxxx-xxxx): ', 'validate_id_number');
$firstName = cli_ask('First Name: ', static fn(string $v): ?string => validate_name($v, 'First Name', true));
$middleName = cli_ask('Middle Name (optional): ', static fn(string $v): ?string => validate_name($v, 'Middle Name', false));
$familyName = cli_ask('Family Name: ', static fn(string $v): ?string => validate_name($v, 'Family Name', true));
$extensionChoice = cli_ask('Name Extension (blank, Jr., Sr. or Other): ', static function (string $v): ?string {
    if ($v === '') { return null; }
    return in_array($v, ['Jr.', 'Sr.', 'Other'], true) ? null : 'Type blank, Jr., Sr. or Other.';
});
$extension = '';
if ($extensionChoice === 'Other') {
    $extension = cli_ask('Type the extension: ', static fn(string $v): ?string => validate_name_extension('Other', $v));
} elseif ($extensionChoice !== '') {
    $extension = $extensionChoice;
}

$birthdate = '';
while (true) {
    $birthdate = cli_line('Birthdate (YYYY-MM-DD): ');
    [$error, $age] = validate_birthdate($birthdate);
    if ($error === null) {
        break;
    }
    echo '  ! ' . $error . PHP_EOL;
}

$street = cli_ask('Purok / Street: ', 'validate_street');
$barangay = cli_ask('Barangay: ', static fn(string $v): ?string => validate_place($v, 'Barangay'));
$city = cli_ask('Municipality / City: ', static fn(string $v): ?string => validate_place($v, 'Municipality / City'));
$province = cli_ask('Province: ', static fn(string $v): ?string => validate_place($v, 'Province'));
$country = cli_ask('Country: ', static fn(string $v): ?string => validate_place($v, 'Country', 2, 60));
$zip = cli_ask('ZIP Code: ', 'validate_zip');

$email = strtolower(cli_ask('Email Address: ', 'validate_email'));
$username = cli_ask('Username: ', 'validate_username');
$contact = cli_ask('Contact Number: ', 'validate_contact_number');

$employee = '';
while (true) {
    $choice = cli_line('Employee type (1 = Teacher, 2 = Faculty Member, 3 = Non-Teaching Staff): ');
    $map = ['1' => 'teacher', '2' => 'faculty', '3' => 'non_teaching'];
    if (isset($map[$choice])) {
        $employee = $map[$choice];
        break;
    }
    echo '  ! Choose 1, 2 or 3.' . PHP_EOL;
}

while (true) {
    $dateHired = cli_line('Date Hired (YYYY-MM-DD): ');
    $error = validate_date_hired($dateHired, $birthdate);
    if ($error === null) {
        break;
    }
    echo '  ! ' . $error . PHP_EOL;
}

$position = cli_ask('Position: ', 'validate_position');

// Administrators do not receive a payroll salary. Their own salary field is
// stored as an encrypted zero; only teachers and staff are managed on Payroll.
$salary = '0.00';

$password = '';
$passwordConfirm = '';
while (true) {
    $password = cli_password('Password: ');
    $passwordConfirm = cli_password('Re-enter password: ');
    if ($password !== $passwordConfirm) {
        echo '  ! Passwords do not match.' . PHP_EOL;
        continue;
    }
    $error = validate_password($password, $username, $firstName, $familyName);
    if ($error === null) {
        break;
    }
    echo '  ! ' . $error . PHP_EOL;
}

// Three different authentication questions, so the administrator can also recover an account.
echo PHP_EOL;
echo 'Choose three different authentication questions from the question bank:' . PHP_EOL;
foreach (QUESTION_BANK as $number => $text) {
    echo '  Q' . $number . '. ' . $text . PHP_EOL;
}

$questions = [];
$answers = [];
for ($i = 0; $i < 3; $i++) {
    while (true) {
        $choice = (int) cli_line('Question ' . ($i + 1) . ' number: ');
        if (isset(QUESTION_BANK[$choice]) && !in_array($choice, $questions, true)) {
            $questions[] = $choice;
            break;
        }
        echo '  ! Choose a question from the list that has not been used.' . PHP_EOL;
    }
    $answers[] = cli_ask('Answer ' . ($i + 1) . ': ', static fn(string $v): ?string => validate_answer($v, 'Answer'));
}

// Duplicate checks after all values are known.
$check = db()->prepare('SELECT id_number, email, username FROM users WHERE id_number = :id OR email = :email OR username = :username LIMIT 1');
$check->execute([':id' => $idNumber, ':email' => $email, ':username' => $username]);
if ($row = $check->fetch()) {
    fwrite(STDERR, 'An account already uses one of these values: ' . $row['id_number'] . ' / ' . $row['email'] . ' / ' . $row['username'] . PHP_EOL);
    exit(1);
}

echo PHP_EOL . 'Create this administrator account? Type YES to continue: ';
if (trim((string) fgets(STDIN)) !== 'YES') {
    echo 'Cancelled.' . PHP_EOL;
    exit(1);
}

$pdo = db();
try {
    $pdo->beginTransaction();

    $hash = hash_password($password);
    $insert = $pdo->prepare(
        "INSERT INTO users
            (id_number, first_name, middle_name, family_name, name_extension, birthdate,
             street, barangay, city, province, country, zip_code,
             email, username, password_hash, role, status, email_verified_at,
             privacy_consent_at, contact_number, employee_type, date_hired, job_position,
             monthly_salary_encrypted, created_at)
         VALUES
            (:id, :first, :middle, :family, :extension, :birthdate,
             :street, :barangay, :city, :province, :country, :zip,
             :email, :username, :hash, 'admin', 'active', NOW(),
             NOW(), :contact, :employee, :hired, :position,
             :salary, NOW())"
    );
    $insert->execute([
        ':id' => $idNumber,
        ':first' => $firstName,
        ':middle' => $middleName !== '' ? $middleName : null,
        ':family' => $familyName,
        ':extension' => $extension !== '' ? $extension : null,
        ':birthdate' => $birthdate,
        ':street' => $street,
        ':barangay' => $barangay,
        ':city' => $city,
        ':province' => $province,
        ':country' => $country,
        ':zip' => $zip,
        ':email' => $email,
        ':username' => $username,
        ':hash' => $hash,
        ':contact' => $contact,
        ':employee' => $employee,
        ':hired' => $dateHired,
        ':position' => $position,
        ':salary' => encrypt_sensitive($salary),
    ]);

    $answerInsert = $pdo->prepare(
        'INSERT INTO security_answers (id_number, question_id, answer_hash, created_at) VALUES (:id, :q, :hash, NOW())'
    );
    foreach ($questions as $index => $questionId) {
        $answerInsert->execute([
            ':id' => $idNumber,
            ':q' => $questionId,
            ':hash' => hash_answer($answers[$index]),
        ]);
    }

    $pdo->prepare('INSERT INTO password_history (id_number, password_hash, created_at) VALUES (:id, :hash, NOW())')
        ->execute([':id' => $idNumber, ':hash' => $hash]);

    $pdo->prepare('INSERT INTO wallet_accounts (id_number, balance, currency) VALUES (:id, 0.00, :currency)')
        ->execute([':id' => $idNumber, ':currency' => SIMULATED_CURRENCY]);

    $pdo->commit();

    activity_log('ADMIN_CREATED', 'Administrator account created through the CLI setup script', $username, $idNumber);

    echo PHP_EOL . 'Administrator created successfully.' . PHP_EOL;
    echo '  ID Number : ' . $idNumber . PHP_EOL;
    echo '  Username  : ' . $username . PHP_EOL;
    echo '  Email     : ' . $email . PHP_EOL;
    echo 'The password was not printed or stored in clear text.' . PHP_EOL;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    private_log('create_admin failed: ' . $e->getMessage());
    fwrite(STDERR, 'Could not create the administrator: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
