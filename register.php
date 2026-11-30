<?php
declare(strict_types=1);

require_once __DIR__ . '/php/bootstrap.php';
require_once __DIR__ . '/php/layout.php';

require_guest();

/**
 * register.php
 * ---------------------------------------------------------------------
 * Every field is validated in the browser (js/validation.js) and again
 * here on the server. The server is the only authority: the form works
 * with JavaScript turned off.
 * ---------------------------------------------------------------------
 */

$errors = [];
$defaults = [
    'id_number' => '',
    'first_name' => '',
    'middle_name' => '',
    'family_name' => '',
    'name_extension_select' => '',
    'name_extension_other' => '',
    'birthdate' => '',
    'street' => '',
    'barangay' => '',
    'city' => '',
    'province' => '',
    'country' => 'Philippines',
    'zip_code' => '',
    'email' => '',
    'username' => '',
    'contact_number' => '',
    'employee_type' => '',
    'date_hired' => '',
    'job_position' => '',
    'questions' => ['', '', ''],
    'answers' => ['', '', ''],
    'password_hash' => '',
];

$draft = $_SESSION['register_draft'] ?? [];
$old = array_merge($defaults, is_array($draft) ? $draft : []);
$old['questions'] = array_values(array_map('strval', (array) ($old['questions'] ?? ['', '', ''])));
$old['answers'] = array_values(array_map('strval', (array) ($old['answers'] ?? ['', '', ''])));
while (count($old['questions']) < 3) { $old['questions'][] = ''; }
while (count($old['answers']) < 3) { $old['answers'][] = ''; }

$step = max(1, min(5, (int) get_str('step', '1')));
$age = null;
$formTime = (int) ($_SESSION['register_started_at'] ?? 0);
if ($formTime <= 0) {
    $formTime = time();
    $_SESSION['register_started_at'] = $formTime;
}

/** Renders the message area below one field. */
function field_error(array $errors, string $key): string
{
    $message = $errors[$key] ?? '';
    $class = $message !== '' ? 'hint hint--error' : 'hint';
    return '<p class="' . $class . '" data-error-for="' . e($key) . '" id="' . e($key) . '_error">' . e($message) . '</p>';
}

/** Fields that belong to each wizard step. */
function register_step_fields(): array
{
    return [
        1 => ['id_number', 'first_name', 'middle_name', 'family_name', 'name_extension_select', 'name_extension_other', 'birthdate'],
        2 => ['street', 'barangay', 'city', 'province', 'country', 'zip_code'],
        3 => ['email', 'contact_number', 'username'],
        4 => ['questions', 'answers'],
        5 => ['employee_type', 'date_hired', 'job_position'],
    ];
}

/** Saves the current draft without ever storing the plain password. */
function register_save_draft(array $old): void
{
    $draft = $old;
    unset($draft['password'], $draft['confirm_password'], $draft['captcha'], $draft['privacy_consent'], $draft['website']);
    $_SESSION['register_draft'] = $draft;
}

/** Maps a field error to the first wizard step that shows it. */
function register_error_step(array $errors): int
{
    $map = [
        'id_number' => 1, 'first_name' => 1, 'middle_name' => 1, 'family_name' => 1,
        'name_extension_select' => 1, 'name_extension_other' => 1, 'birthdate' => 1,
        'street' => 2, 'barangay' => 2, 'city' => 2, 'province' => 2, 'country' => 2, 'zip_code' => 2,
        'email' => 3, 'contact_number' => 3, 'username' => 3, 'password' => 3, 'confirm_password' => 3,
        'questions' => 4, 'answer_0' => 4, 'answer_1' => 4, 'answer_2' => 4,
        'employee_type' => 5, 'date_hired' => 5, 'job_position' => 5,
        'privacy_consent' => 5, 'captcha' => 5, 'general' => 5,
    ];
    $first = 5;
    foreach (array_keys($errors) as $key) {
        if (isset($map[$key])) {
            $first = min($first, $map[$key]);
        }
    }
    return $first;
}

/**
 * Validates one wizard step. When $includePassword is false the password is
 * not re-validated because only its bcrypt hash was kept in the draft.
 */
function register_validate_step(int $step, array $old, string $password, string $confirmPassword, bool $includePassword): array
{
    $errors = [];

    if ($step === 1) {
        $idError = validate_id_number($old['id_number']);
        if ($idError !== null) { $errors['id_number'] = $idError; }
        $firstNameError = validate_name($old['first_name'], 'First Name', true);
        if ($firstNameError !== null) { $errors['first_name'] = $firstNameError; }
        $middleNameError = validate_name($old['middle_name'], 'Middle Name', false);
        if ($middleNameError !== null) { $errors['middle_name'] = $middleNameError; }
        $familyNameError = validate_name($old['family_name'], 'Family Name', true);
        if ($familyNameError !== null) { $errors['family_name'] = $familyNameError; }
        $extensionError = validate_name_extension($old['name_extension_select'], $old['name_extension_other']);
        if ($extensionError !== null) { $errors['name_extension_select'] = $extensionError; }
        [$birthError, $unusedAge] = validate_birthdate($old['birthdate']);
        if ($birthError !== null) { $errors['birthdate'] = $birthError; }
        if (!isset($errors['id_number'])) {
            $stmt = db()->prepare('SELECT 1 FROM users WHERE id_number = :id LIMIT 1');
            $stmt->execute([':id' => $old['id_number']]);
            if ($stmt->fetchColumn() !== false) {
                $errors['id_number'] = 'This ID Number is already registered.';
            }
        }
    } elseif ($step === 2) {
        $streetError = validate_street($old['street']);
        if ($streetError !== null) { $errors['street'] = $streetError; }
        $barangayError = validate_place($old['barangay'], 'Barangay');
        if ($barangayError !== null) { $errors['barangay'] = $barangayError; }
        $cityError = validate_place($old['city'], 'Municipality / City');
        if ($cityError !== null) { $errors['city'] = $cityError; }
        $provinceError = validate_place($old['province'], 'Province');
        if ($provinceError !== null) { $errors['province'] = $provinceError; }
        $countryError = validate_place($old['country'], 'Country', 2, 60);
        if ($countryError !== null) { $errors['country'] = $countryError; }
        $zipError = validate_zip($old['zip_code']);
        if ($zipError !== null) { $errors['zip_code'] = $zipError; }
    } elseif ($step === 3) {
        $emailError = validate_email($old['email']);
        if ($emailError !== null) { $errors['email'] = $emailError; }
        $contactError = validate_contact_number($old['contact_number']);
        if ($contactError !== null) { $errors['contact_number'] = $contactError; }
        $usernameError = validate_username($old['username']);
        if ($usernameError !== null) { $errors['username'] = $usernameError; }

        if ($includePassword) {
            $passwordError = validate_password($password, $old['username'], $old['first_name'], $old['family_name']);
            if ($passwordError !== null) { $errors['password'] = $passwordError; }
            if ($confirmPassword === '') {
                $errors['confirm_password'] = 'Please re-enter your password.';
            } elseif ($password !== $confirmPassword) {
                $errors['confirm_password'] = 'Passwords do not match.';
            }
        }

        if (!isset($errors['email'])) {
            $stmt = db()->prepare('SELECT 1 FROM users WHERE email = :email LIMIT 1');
            $stmt->execute([':email' => $old['email']]);
            if ($stmt->fetchColumn() !== false) {
                $errors['email'] = 'This email is already registered.';
            }
        }
        if (!isset($errors['username'])) {
            $stmt = db()->prepare('SELECT 1 FROM users WHERE username = :username LIMIT 1');
            $stmt->execute([':username' => $old['username']]);
            if ($stmt->fetchColumn() !== false) {
                $errors['username'] = 'This username is already taken.';
            }
        }
    } elseif ($step === 4) {
        $questionError = validate_question_choice($old['questions']);
        if ($questionError !== null) { $errors['questions'] = $questionError; }
        foreach ($old['questions'] as $index => $questionId) {
            $answerError = validate_answer($old['answers'][$index], 'Answer');
            if ($answerError !== null) { $errors['answer_' . $index] = $answerError; }
        }
    } elseif ($step === 5) {
        $employeeError = validate_employee_type($old['employee_type']);
        if ($employeeError !== null) { $errors['employee_type'] = $employeeError; }
        $hiredError = validate_date_hired($old['date_hired'], $old['birthdate']);
        if ($hiredError !== null) { $errors['date_hired'] = $hiredError; }
        $positionError = validate_position($old['job_position']);
        if ($positionError !== null) { $errors['job_position'] = $positionError; }
    }

    return $errors;
}

if (is_post()) {
    csrf_require('registration');
    $action = post_str('action', 'next');

    // Keep only the values the user actually submitted on this step.
    foreach (register_step_fields()[$step] as $key) {
        if ($key === 'questions') {
            if (array_key_exists('question', $_POST)) {
                $old['questions'] = array_values(array_map('strval', (array) ($_POST['question'] ?? ['', '', ''])));
            }
        } elseif ($key === 'answers') {
            if (array_key_exists('answer', $_POST)) {
                $old['answers'] = array_values(array_map('strval', (array) ($_POST['answer'] ?? ['', '', ''])));
            }
        } elseif (array_key_exists($key, $_POST)) {
            $old[$key] = post_str($key, $key === 'country' ? 'Philippines' : '');
        }
    }
    while (count($old['questions']) < 3) { $old['questions'][] = ''; }
    while (count($old['answers']) < 3) { $old['answers'][] = ''; }
    $old['email'] = mb_strtolower(trim($old['email']), 'UTF-8');
    $old['username'] = trim($old['username']);
    if ($old['name_extension_select'] !== 'Other') {
        $old['name_extension_other'] = '';
    }

    if ($action === 'back') {
        register_save_draft($old);
        redirect('register.php?step=' . max(1, $step - 1));
    }

    $password = $step === 3 ? (string) ($_POST['password'] ?? '') : '';
    $confirmPassword = $step === 3 ? (string) ($_POST['confirm_password'] ?? '') : '';

    if ($action === 'next') {
        $errors = register_validate_step($step, $old, $password, $confirmPassword, $step === 3);
        if ($old['birthdate'] !== '') {
            [$birthError, $birthAge] = validate_birthdate($old['birthdate']);
            if ($birthError === null) { $age = $birthAge; }
        }

        if ($errors === []) {
            if ($step === 3) {
                $old['password_hash'] = hash_password($password);
            }
            register_save_draft($old);
            redirect('register.php?step=' . min(5, $step + 1));
        }
    }

    if ($action === 'submit') {
        $errors = [];
        foreach ([1, 2, 4, 5] as $validateStep) {
            $errors += register_validate_step($validateStep, $old, '', '', false);
        }
        $errors += register_validate_step(3, $old, '', '', false);

        if (post_str('privacy_consent') !== '1') {
            $errors['privacy_consent'] = 'You must agree to the Privacy Notice to register.';
        }
        if (!captcha_check(post_str('captcha'), 'registration')) {
            $errors['captcha'] = 'CAPTCHA verification failed. Please try the new code.';
        }

        $honeypot = post_str('website');
        $tooFast = $formTime <= 0 || (time() - $formTime) < 2;
        if ($honeypot !== '' || $tooFast) {
            activity_log('HONEYPOT_TRIGGERED', $honeypot !== '' ? 'Hidden field was filled' : 'Form submitted in under 2 seconds');
            unset($_SESSION['register_draft'], $_SESSION['register_started_at']);
            redirect('register.php?step=1');
        }

        if ($old['password_hash'] === '') {
            $errors['password'] = 'Please re-enter your password.';
        }

        if ($errors !== []) {
            $step = register_error_step($errors);
        } else {
            $finalExtension = null;
            if ($old['name_extension_select'] === 'Jr.' || $old['name_extension_select'] === 'Sr.') {
                $finalExtension = $old['name_extension_select'];
            } elseif ($old['name_extension_select'] === 'Other') {
                $finalExtension = trim($old['name_extension_other']);
            }

            $role = $old['employee_type'] === 'non_teaching' ? 'staff' : 'teacher';
            $passwordHash = (string) $old['password_hash'];

            try {
                $pdo = db();
                $pdo->beginTransaction();

                $insert = $pdo->prepare(
                    "INSERT INTO users
                        (id_number, first_name, middle_name, family_name, name_extension, birthdate,
                         street, barangay, city, province, country, zip_code,
                         email, username, password_hash, role, status,
                         privacy_consent_at, contact_number, employee_type, date_hired, job_position,
                         monthly_salary_encrypted, created_at)
                     VALUES
                        (:id_number, :first_name, :middle_name, :family_name, :name_extension, :birthdate,
                         :street, :barangay, :city, :province, :country, :zip_code,
                         :email, :username, :password_hash, :role, 'pending',
                         NOW(), :contact_number, :employee_type, :date_hired, :job_position,
                         :salary_encrypted, NOW())"
                );
                $insert->execute([
                    ':id_number' => $old['id_number'],
                    ':first_name' => $old['first_name'],
                    ':middle_name' => $old['middle_name'] !== '' ? $old['middle_name'] : null,
                    ':family_name' => $old['family_name'],
                    ':name_extension' => $finalExtension,
                    ':birthdate' => $old['birthdate'],
                    ':street' => $old['street'],
                    ':barangay' => $old['barangay'],
                    ':city' => $old['city'],
                    ':province' => $old['province'],
                    ':country' => $old['country'],
                    ':zip_code' => $old['zip_code'],
                    ':email' => $old['email'],
                    ':username' => $old['username'],
                    ':password_hash' => $passwordHash,
                    ':role' => $role,
                    ':contact_number' => $old['contact_number'],
                    ':employee_type' => $old['employee_type'],
                    ':date_hired' => $old['date_hired'],
                    ':job_position' => $old['job_position'],
                    ':salary_encrypted' => encrypt_sensitive('0.00'),
                ]);

                $answerInsert = $pdo->prepare(
                    'INSERT INTO security_answers (id_number, question_id, answer_hash, created_at)
                     VALUES (:id, :question, :hash, NOW())'
                );
                foreach ($old['questions'] as $index => $questionId) {
                    $answerInsert->execute([
                        ':id' => $old['id_number'],
                        ':question' => (int) $questionId,
                        ':hash' => hash_answer($old['answers'][$index]),
                    ]);
                }

                $history = $pdo->prepare(
                    'INSERT INTO password_history (id_number, password_hash, created_at)
                     VALUES (:id, :hash, NOW())'
                );
                $history->execute([
                    ':id' => $old['id_number'],
                    ':hash' => $passwordHash,
                ]);

                $pdo->commit();
            } catch (PDOException $e) {
                if (isset($pdo) && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                private_log('Registration insert failed: ' . $e->getMessage());
                if ((string) $e->getCode() === '23000') {
                    $check = db()->prepare('SELECT id_number, email, username FROM users WHERE id_number = :id OR email = :email OR username = :username LIMIT 1');
                    $check->execute([':id' => $old['id_number'], ':email' => $old['email'], ':username' => $old['username']]);
                    $clash = $check->fetch();
                    if ($clash) {
                        if ($clash['id_number'] === $old['id_number']) { $errors['id_number'] = 'This ID Number is already registered.'; }
                        if ($clash['email'] === $old['email']) { $errors['email'] = 'This email is already registered.'; }
                        if ($clash['username'] === $old['username']) { $errors['username'] = 'This username is already taken.'; }
                    } else {
                        $errors['general'] = 'This account could not be saved because one of the details is already in use.';
                    }
                } else {
                    $errors['general'] = 'We could not save your registration right now. Please try again.';
                }
            } catch (Throwable $e) {
                if (isset($pdo) && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                private_log('Registration failed: ' . $e->getMessage());
                $errors['general'] = 'We could not save your registration right now. Please try again.';
            }

            if ($errors === []) {
                unset($_SESSION['register_draft'], $_SESSION['register_started_at']);
                activity_log('REGISTERED', 'Account created and awaiting e-mail verification', $old['username'], $old['id_number']);

                $userRow = [
                    'id_number' => $old['id_number'],
                    'first_name' => $old['first_name'],
                    'email' => $old['email'],
                    'username' => $old['username'],
                ];

                $issued = otp_issue($old['id_number'], 'register');
                if (!$issued['ok']) {
                    flash('warning', $issued['error'] ?? 'The verification code could not be created.');
                    $_SESSION['pending_otp'] = ['id' => $old['id_number'], 'purpose' => 'register', 'email' => $old['email'], 'created' => time()];
                    redirect('verify_otp.php');
                }

                $sent = send_otp_email($userRow, 'register', (string) $issued['code'], (string) $issued['expires_at']);
                if ($sent) {
                    activity_log('OTP_SENT', 'Registration OTP e-mailed', $old['username'], $old['id_number']);
                    flash('success', 'Account created. Enter the 6-digit code sent to ' . mask_email($old['email']) . '.');
                } else {
                    activity_log('OTP_SEND_FAILED', 'Registration OTP could not be delivered', $old['username'], $old['id_number']);
                    flash('warning', 'Your account was created, but the e-mail could not be sent right now. Use “Resend code” in a moment.');
                }

                $_SESSION['pending_otp'] = [
                    'id' => $old['id_number'],
                    'purpose' => 'register',
                    'email' => $old['email'],
                    'created' => time(),
                ];
                redirect('verify_otp.php');
            } else {
                $step = register_error_step($errors);
            }
        }
    }
}

if ($age === null && $old['birthdate'] !== '') {
    [$birthError, $birthAge] = validate_birthdate($old['birthdate']);
    if ($birthError === null) { $age = $birthAge; }
}

layout_start('Register', ['layout' => 'public', 'active' => 'register', 'body_class' => 'register-page']);
$questionBank = QUESTION_BANK;
$maxDate = (new DateTimeImmutable('today', new DateTimeZone('Asia/Manila')))->format('Y-m-d');
?>

<div class="register-wrap">
    <div class="register-card">
        <div class="register-intro">
            <div>
                <h1>Create your UriosPay account</h1>
                <p>For high school teachers, faculty and non-teaching staff of Fr. Urios Academy of Magallanes, Inc.
                    Fields marked with <span class="req">*</span> are required.</p>
            </div>
        </div>

        <?php if (isset($errors['general'])): ?>
            <div class="alert alert--error" role="alert"><?= icon_svg('alert', 'icon alert__icon') ?><p><?= e($errors['general']) ?></p></div>
        <?php endif; ?>

        <?php
        $stepNames = [1 => 'Personal', 2 => 'Address', 3 => 'Account', 4 => 'Questions', 5 => 'Employment'];
        ?>
        <ol class="wizard-steps" aria-label="Registration steps">
            <?php for ($i = 1; $i <= 5; $i++): ?>
                <li class="wizard-step<?= $i === $step ? ' is-active' : ($i < $step ? ' is-done' : '') ?>"<?= $i === $step ? ' aria-current="step"' : '' ?>>
                    <span class="wizard-step__num"><?= $i ?></span>
                    <span class="wizard-step__label"><?= e($stepNames[$i]) ?></span>
                </li>
            <?php endfor; ?>
        </ol>

        <form method="post" action="<?= e(url('register.php?step=' . $step)) ?>" data-allow-resubmit>
            <?= csrf_field() ?>
            <input type="hidden" name="form_time" value="<?= e((string) $formTime) ?>">
            <div class="honeypot" aria-hidden="true">
                <label for="website">Website</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off" value="">
            </div>

            <?php if ($step === 1): ?>
<div class="form-section">
                <div class="form-section__head">
                    <?= icon_svg('user') ?><h2>Personal information</h2><p>Exactly as it appears in school records</p>
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="id_number">ID Number <span class="req">*</span></label>
                        <input type="text" id="id_number" name="id_number" placeholder="xxxx-xxxx" inputmode="numeric"
                               maxlength="9" value="<?= e($old['id_number']) ?>" required
                               aria-describedby="id_number_error" autocomplete="off">
                        <?= field_error($errors, 'id_number') ?>
                    </div>
                    <div class="field">
                        <label for="birthdate">Birthdate <span class="req">*</span></label>
                        <input type="date" id="birthdate" name="birthdate" max="<?= e($maxDate) ?>"
                               value="<?= e($old['birthdate']) ?>" required aria-describedby="birthdate_error">
                        <?= field_error($errors, 'birthdate') ?>
                    </div>
                    <div class="field">
                        <label for="first_name">First Name <span class="req">*</span></label>
                        <input type="text" id="firstName" name="first_name" maxlength="50" value="<?= e($old['first_name']) ?>"
                               required placeholder="Juan" data-rule="name" data-label="First Name" aria-describedby="first_name_error" autocomplete="given-name">
                        <?= field_error($errors, 'first_name') ?>
                    </div>
                    <div class="field">
                        <label for="middle_name">Middle Name <span class="optional">optional</span></label>
                        <input type="text" id="middleName" name="middle_name" maxlength="50" value="<?= e($old['middle_name']) ?>"
                               placeholder="Optional" data-rule="name" data-label="Middle Name" data-required="0" aria-describedby="middle_name_error" autocomplete="additional-name">
                        <?= field_error($errors, 'middle_name') ?>
                    </div>
                    <div class="field">
                        <label for="family_name">Family Name <span class="req">*</span></label>
                        <input type="text" id="familyName" name="family_name" maxlength="50" value="<?= e($old['family_name']) ?>"
                               required placeholder="Dela Cruz" data-rule="name" data-label="Family Name" aria-describedby="family_name_error" autocomplete="family-name">
                        <?= field_error($errors, 'family_name') ?>
                    </div>
                    <div class="field">
                        <label for="name_extension_select">Name Extension <span class="optional">optional</span></label>
                        <select id="name_extension_select" name="name_extension_select" data-extension-select
                                data-extension-other="name_extension_other" aria-describedby="name_extension_select_error">
                            <option value="">None</option>
                            <option value="Jr."<?= $old['name_extension_select'] === 'Jr.' ? ' selected' : '' ?>>Jr.</option>
                            <option value="Sr."<?= $old['name_extension_select'] === 'Sr.' ? ' selected' : '' ?>>Sr.</option>
                            <option value="Other"<?= $old['name_extension_select'] === 'Other' ? ' selected' : '' ?>>Other</option>
                        </select>
                        <?= field_error($errors, 'name_extension_select') ?>
                    </div>
                    <div class="field" data-extension-other-wrap>
                        <label for="name_extension_other">Type your extension <span class="optional">only if Other</span></label>
                        <input type="text" id="name_extension_other" name="name_extension_other" maxlength="50"
                               value="<?= e($old['name_extension_other']) ?>" placeholder="e.g. III or IV"
                               aria-describedby="name_extension_other_error">
                        <?= field_error($errors, 'name_extension_other') ?>
                    </div>
                    <div class="field">
                        <label for="age">Age <span class="optional">calculated</span></label>
                        <input type="text" id="age" value="<?= $age !== null ? e((string) $age) : '' ?>" readonly tabindex="-1" aria-readonly="true">
                        <p class="hint">Calculated from your birthdate on the server. Minimum age: 18.</p>
                    </div>
                </div>
            </div>

            <?php endif; ?>
<?php if ($step === 2): ?>
<div class="form-section">
                <div class="form-section__head">
                    <?= icon_svg('home') ?><h2>Complete address</h2>
                </div>
                <div class="form-grid">
                    <div class="field span-2">
                        <label for="street">Purok / Street <span class="req">*</span></label>
                        <input type="text" id="street" name="street" maxlength="50" value="<?= e($old['street']) ?>" required
                               placeholder="e.g. Purok 1" autocomplete="address-line1" aria-describedby="street_error">
                        <?= field_error($errors, 'street') ?>
                    </div>
                    <div class="field">
                        <label for="barangay">Barangay <span class="req">*</span></label>
                        <input type="text" id="barangay" name="barangay" maxlength="50" value="<?= e($old['barangay']) ?>" required
                               placeholder="Poblacion" data-rule="place" data-label="Barangay" autocomplete="address-line2" aria-describedby="barangay_error">
                        <?= field_error($errors, 'barangay') ?>
                    </div>
                    <div class="field">
                        <label for="city">Municipality / City <span class="req">*</span></label>
                        <input type="text" id="city" name="city" maxlength="50" value="<?= e($old['city']) ?>" required
                               placeholder="Magallanes" data-rule="place" data-label="Municipality / City" autocomplete="address-level2" aria-describedby="city_error">
                        <?= field_error($errors, 'city') ?>
                    </div>
                    <div class="field">
                        <label for="province">Province <span class="req">*</span></label>
                        <input type="text" id="province" name="province" maxlength="50" value="<?= e($old['province']) ?>" required
                               placeholder="Agusan del Norte" data-rule="place" data-label="Province" autocomplete="address-level1" aria-describedby="province_error">
                        <?= field_error($errors, 'province') ?>
                    </div>
                    <div class="field">
                        <label for="country">Country <span class="req">*</span></label>
                        <input type="text" id="country" name="country" maxlength="60" value="<?= e($old['country']) ?>" required
                               placeholder="Philippines" data-rule="place" data-label="Country" autocomplete="country-name" aria-describedby="country_error">
                        <?= field_error($errors, 'country') ?>
                    </div>
                    <div class="field">
                        <label for="zip_code">ZIP Code <span class="req">*</span></label>
                        <input type="text" id="zip_code" name="zip_code" maxlength="4" inputmode="numeric"
                               value="<?= e($old['zip_code']) ?>" required placeholder="1234" autocomplete="postal-code" aria-describedby="zip_code_error">
                        <?= field_error($errors, 'zip_code') ?>
                    </div>
                </div>
            </div>

            <?php endif; ?>
<?php if ($step === 3): ?>
<div class="form-section">
                <div class="form-section__head">
                    <?= icon_svg('mail') ?><h2>Account details</h2>
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="email">Email Address <span class="req">*</span></label>
                        <input type="email" id="email" name="email" maxlength="100" value="<?= e($old['email']) ?>" required
                               placeholder="you@example.com" data-rule="email" autocomplete="email" aria-describedby="email_error">
                        <?= field_error($errors, 'email') ?>
                        <p class="hint">Use an inbox you can open — your codes and alerts arrive here.</p>
                    </div>
                    <div class="field">
                        <label for="contact_number">Contact Number <span class="req">*</span></label>
                        <input type="tel" id="contact_number" name="contact_number" maxlength="11" inputmode="numeric"
                               value="<?= e($old['contact_number']) ?>" required placeholder="09XXXXXXXXX" data-rule="contact"
                               autocomplete="tel" aria-describedby="contact_number_error">
                        <?= field_error($errors, 'contact_number') ?>
                        <p class="hint">11 digits, starting with 09.</p>
                    </div>
                    <div class="field">
                        <label for="username">Username <span class="req">*</span></label>
                        <input type="text" id="username" name="username" maxlength="20" value="<?= e($old['username']) ?>" required
                               placeholder="e.g. juandelacruz" autocomplete="username" data-username-check="<?= e(url('api/username_check.php')) ?>"
                               aria-describedby="username_error username_availability">
                        <?= field_error($errors, 'username') ?>
                        <p class="hint" id="username_availability" data-username-availability aria-live="polite">6–20 characters; starts with a letter.</p>
                    </div>
                    <div class="field">
                        <label for="password">Password <span class="req">*</span></label>
                        <div class="input-group">
                            <input type="password" id="password" name="password" minlength="8" maxlength="64" required
                                   placeholder="Create a strong password" autocomplete="new-password" aria-describedby="password_error">
                            <button type="button" class="input-group__button" data-toggle-password data-target="password"
                                    aria-label="Show password" aria-pressed="false"><?= icon_svg('eye') ?><span data-eye-label hidden>Show</span></button>
                        </div>
                        <div class="strength" id="strengthMeter" aria-live="polite">
                            <div class="strength__bar"><span class="strength__seg"></span><span class="strength__seg"></span><span class="strength__seg"></span></div>
                            <span class="strength__label" data-strength-label>Use 8+ characters with an uppercase letter, a lowercase letter, a number and a special character.</span>
                        </div>
                        <?= field_error($errors, 'password') ?>
                    </div>
                    <div class="field">
                        <label for="confirmPassword">Re-enter Password <span class="req">*</span></label>
                        <div class="input-group">
                            <input type="password" id="confirmPassword" name="confirm_password" minlength="8" maxlength="64" required
                                   placeholder="Re-enter password" autocomplete="new-password" aria-describedby="confirm_password_error">
                            <button type="button" class="input-group__button" data-toggle-password data-target="confirmPassword"
                                    aria-label="Show password" aria-pressed="false"><?= icon_svg('eye') ?></button>
                        </div>
                        <?= field_error($errors, 'confirm_password') ?>
                    </div>
                </div>
            </div>

            <?php endif; ?>
<?php if ($step === 4): ?>
<div class="form-section">
                <div class="form-section__head">
                    <?= icon_svg('shield') ?><h2>Account questions</h2><p>Choose three different questions</p>
                </div>
                <p class="hint mb-2">Answers may contain letters and spaces only (2–50 characters).</p>
                <?php if (isset($errors['questions'])): ?>
                    <p class="hint hint--error" data-question-hint><?= e($errors['questions']) ?></p>
                <?php else: ?>
                    <p class="hint" data-question-hint></p>
                <?php endif; ?>
                <div class="stack">
                    <?php for ($i = 0; $i < 3; $i++): ?>
                        <div class="grid-2">
                            <div class="field">
                                <label for="question_<?= $i ?>">Question <?= $i + 1 ?> <span class="req">*</span></label>
                                <select id="question_<?= $i ?>" name="question[]" data-question-select required>
                                    <option value="">Select a question</option>
                                    <?php foreach ($questionBank as $number => $text): ?>
                                        <option value="<?= e((string) $number) ?>"<?= (string) ($old['questions'][$i] ?? '') === (string) $number ? ' selected' : '' ?>>
                                            Q<?= e((string) $number) ?>. <?= e($text) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($errors['questions']) && $i === 0): ?>
                                    <p class="hint hint--error"><?= e($errors['questions']) ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="field">
                                <label for="answer_<?= $i ?>">Your Answer <?= $i + 1 ?> <span class="req">*</span></label>
                                <input type="text" id="answer_<?= $i ?>" name="answer[]" maxlength="50"
                                       value="<?= e($old['answers'][$i] ?? '') ?>" required placeholder="Your answer" data-rule="answer"
                                       data-label="Answer <?= $i + 1 ?>" autocomplete="off"
                                       aria-describedby="answer_<?= $i ?>_error">
                                <?= field_error($errors, 'answer_' . $i) ?>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>

            <?php endif; ?>
<?php if ($step === 5): ?>
<div class="form-section">
                <div class="form-section__head">
                    <?= icon_svg('bank') ?><h2>Employment information</h2><p>UriosPay system fields</p>
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="employee_type">Employee Type <span class="req">*</span></label>
                        <select id="employee_type" name="employee_type" required aria-describedby="employee_type_error">
                            <option value="">Select employee type</option>
                            <option value="teacher"<?= $old['employee_type'] === 'teacher' ? ' selected' : '' ?>>Teacher</option>
                            <option value="faculty"<?= $old['employee_type'] === 'faculty' ? ' selected' : '' ?>>Faculty Member</option>
                            <option value="non_teaching"<?= $old['employee_type'] === 'non_teaching' ? ' selected' : '' ?>>Non-Teaching Staff</option>
                        </select>
                        <?= field_error($errors, 'employee_type') ?>
                    </div>
                    <div class="field">
                        <label for="date_hired">Date Hired <span class="req">*</span></label>
                        <input type="date" id="date_hired" name="date_hired" max="<?= e($maxDate) ?>"
                               value="<?= e($old['date_hired']) ?>" required aria-describedby="date_hired_error">
                        <?= field_error($errors, 'date_hired') ?>
                    </div>
                    <div class="field">
                        <label for="job_position">Position <span class="req">*</span></label>
                        <input type="text" id="job_position" name="job_position" maxlength="50" value="<?= e($old['job_position']) ?>"
                               required placeholder="e.g. Grade 9 Adviser" aria-describedby="job_position_error">
                        <?= field_error($errors, 'job_position') ?>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <div class="form-section__head">
                    <?= icon_svg('lock') ?><h2>Privacy consent and verification</h2>
                </div>
                <div class="check-row mb-2">
                    <input type="checkbox" id="privacy_consent" name="privacy_consent" value="1"
                           <?= post_str('privacy_consent') === '1' ? 'checked' : '' ?> required
                           aria-describedby="privacy_consent_error">
                    <label for="privacy_consent">I have read the <a href="<?= e(url('privacy.php')) ?>" target="_blank" rel="noopener">Privacy Notice</a>
                        and agree to the collection and processing of my personal data in accordance with the Data Privacy Act of 2012 (RA 10173). <span class="req">*</span></label>
                </div>
                <?= field_error($errors, 'privacy_consent') ?>

                <div class="captcha-row">
                    <div>
                        <img class="captcha-image" id="captchaImage" src="<?= e(url('captcha.php')) ?>" data-src="<?= e(url('captcha.php')) ?>"
                             alt="CAPTCHA image. Use the refresh button if the characters are unclear." width="232" height="68">
                        <div class="captcha-refresh">
                            <?= icon_svg('refresh', 'icon') ?>
                            <button type="button" class="btn-link" data-captcha-refresh data-target="captchaImage" data-field="captcha">Get a new code</button>
                        </div>
                    </div>
                    <div class="field">
                        <label for="captcha">Type the characters shown <span class="req">*</span></label>
                        <input type="text" id="captcha" name="captcha" maxlength="6" autocomplete="off" required
                               aria-describedby="captcha_error">
                        <?= field_error($errors, 'captcha') ?>
                    </div>
                </div>
            </div>

            <?php endif; ?>

            <div class="form-actions wizard-actions">
                <?php if ($step > 1): ?>
                    <button type="submit" name="action" value="back" class="btn btn-outline" formnovalidate>Back</button>
                <?php endif; ?>
                <?php if ($step < 5): ?>
                    <button type="submit" name="action" value="next" class="btn btn-primary">Next <?= icon_svg('arrow') ?></button>
                <?php else: ?>
                    <button type="submit" name="action" value="submit" class="btn btn-primary">Create account <?= icon_svg('arrow') ?></button>
                <?php endif; ?>
                <span class="form-actions__note">Step <?= $step ?> of 5 · Already registered?
                    <a href="<?= e(url('login.php')) ?>">Log in here</a>.</span>
            </div>
        </form>
    </div>
</div>

<?php layout_end(); ?>
