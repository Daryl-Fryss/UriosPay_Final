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
$old = [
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
];

$age = null;
$formTime = time();

/** Renders the message area below one field. */
function field_error(array $errors, string $key): string
{
    $message = $errors[$key] ?? '';
    $class = $message !== '' ? 'hint hint--error' : 'hint';
    return '<p class="' . $class . '" data-error-for="' . e($key) . '" id="' . e($key) . '_error">' . e($message) . '</p>';
}

if (is_post()) {
    csrf_require('registration');

    $formTime = (int) ($_POST['form_time'] ?? 0);
    $honeypot = post_str('website');
    $tooFast = $formTime <= 0 || (time() - $formTime) < 2;

    // Protection 8: a bot fills the hidden field or submits instantly.
    // The response is deliberately silent: no hint about what was detected.
    if ($honeypot !== '' || $tooFast) {
        activity_log('HONEYPOT_TRIGGERED', $honeypot !== '' ? 'Hidden field was filled' : 'Form submitted in under 2 seconds');
        redirect('register.php');
    }

    foreach (array_keys($old) as $key) {
        if (in_array($key, ['questions', 'answers'], true)) {
            continue;
        }
        $old[$key] = post_str($key, $key === 'country' ? 'Philippines' : '');
    }
    $old['questions'] = array_values(array_map('strval', (array) ($_POST['question'] ?? ['', '', ''])));
    $old['answers'] = array_values(array_map('strval', (array) ($_POST['answer'] ?? ['', '', ''])));
    while (count($old['questions']) < 3) { $old['questions'][] = ''; }
    while (count($old['answers']) < 3) { $old['answers'][] = ''; }

    $old['email'] = mb_strtolower($old['email'], 'UTF-8');
    $old['username'] = trim($old['username']);

    // ---------- core fields ----------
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
    if ($old['name_extension_select'] !== 'Other') {
        $old['name_extension_other'] = '';
    }

    [$birthError, $age] = validate_birthdate($old['birthdate']);
    if ($birthError !== null) { $errors['birthdate'] = $birthError; }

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

    $emailError = validate_email($old['email']);
    if ($emailError !== null) { $errors['email'] = $emailError; }

    $usernameError = validate_username($old['username']);
    if ($usernameError !== null) { $errors['username'] = $usernameError; }

    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
    $passwordError = validate_password($password, $old['username'], $old['first_name'], $old['family_name']);
    if ($passwordError !== null) { $errors['password'] = $passwordError; }
    if ($confirmPassword === '') {
        $errors['confirm_password'] = 'Please re-enter your password.';
    } elseif ($password !== $confirmPassword) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    // ---------- authentication questions ----------
    $questionError = validate_question_choice($old['questions']);
    if ($questionError !== null) {
        $errors['questions'] = $questionError;
    }
    $answerErrors = [];
    foreach ($old['questions'] as $index => $questionId) {
        $answerErrors[$index] = validate_answer($old['answers'][$index], 'Answer');
    }

    // ---------- UriosPay system fields ----------
    $contactError = validate_contact_number($old['contact_number']);
    if ($contactError !== null) { $errors['contact_number'] = $contactError; }

    $employeeError = validate_employee_type($old['employee_type']);
    if ($employeeError !== null) { $errors['employee_type'] = $employeeError; }

    $hiredError = validate_date_hired($old['date_hired'], $old['birthdate']);
    if ($hiredError !== null) { $errors['date_hired'] = $hiredError; }

    $positionError = validate_position($old['job_position']);
    if ($positionError !== null) { $errors['job_position'] = $positionError; }

    // ---------- privacy consent ----------
    if (post_str('privacy_consent') !== '1') {
        $errors['privacy_consent'] = 'You must agree to the Privacy Notice to register.';
    }

    // ---------- CAPTCHA (server verified) ----------
    if (!captcha_check(post_str('captcha'), 'registration')) {
        $errors['captcha'] = 'CAPTCHA verification failed. Please try the new code.';
    }

    // ---------- uniqueness (only after the format checks pass) ----------
    if (!isset($errors['id_number'])) {
        $stmt = db()->prepare('SELECT 1 FROM users WHERE id_number = :id LIMIT 1');
        $stmt->execute([':id' => $old['id_number']]);
        if ($stmt->fetchColumn() !== false) {
            $errors['id_number'] = 'This ID Number is already registered.';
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

    // Answer errors are shown under each answer input.
    foreach ($answerErrors as $index => $answerError) {
        if ($answerError !== null) {
            $errors['answer_' . $index] = $answerError;
        }
    }

    if ($errors === []) {
        $finalExtension = null;
        if ($old['name_extension_select'] === 'Jr.' || $old['name_extension_select'] === 'Sr.') {
            $finalExtension = $old['name_extension_select'];
        } elseif ($old['name_extension_select'] === 'Other') {
            $finalExtension = trim($old['name_extension_other']);
        }

        $role = $old['employee_type'] === 'non_teaching' ? 'staff' : 'teacher';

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
                ':password_hash' => hash_password($password),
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
                ':hash' => hash_password($password),
            ]);

            $pdo->commit();
        } catch (PDOException $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            private_log('Registration insert failed: ' . $e->getMessage());
            if ((string) $e->getCode() === '23000') {
                // Find out which unique value clashed and show that field's message.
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
        }
    }
}

layout_start('Register', ['layout' => 'public', 'active' => 'register']);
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

        <form method="post" action="<?= e(url('register.php')) ?>" data-allow-resubmit>
            <?= csrf_field() ?>
            <input type="hidden" name="form_time" value="<?= e((string) $formTime) ?>">
            <div class="honeypot" aria-hidden="true">
                <label for="website">Website</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off" value="">
            </div>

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
                               required data-rule="name" data-label="First Name" aria-describedby="first_name_error" autocomplete="given-name">
                        <?= field_error($errors, 'first_name') ?>
                    </div>
                    <div class="field">
                        <label for="middle_name">Middle Name <span class="optional">optional</span></label>
                        <input type="text" id="middleName" name="middle_name" maxlength="50" value="<?= e($old['middle_name']) ?>"
                               data-rule="name" data-label="Middle Name" data-required="0" aria-describedby="middle_name_error" autocomplete="additional-name">
                        <?= field_error($errors, 'middle_name') ?>
                    </div>
                    <div class="field">
                        <label for="family_name">Family Name <span class="req">*</span></label>
                        <input type="text" id="familyName" name="family_name" maxlength="50" value="<?= e($old['family_name']) ?>"
                               required data-rule="name" data-label="Family Name" aria-describedby="family_name_error" autocomplete="family-name">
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

            <div class="form-section">
                <div class="form-section__head">
                    <?= icon_svg('home') ?><h2>Complete address</h2>
                </div>
                <div class="form-grid">
                    <div class="field span-2">
                        <label for="street">Purok / Street <span class="req">*</span></label>
                        <input type="text" id="street" name="street" maxlength="50" value="<?= e($old['street']) ?>" required
                               autocomplete="address-line1" aria-describedby="street_error">
                        <?= field_error($errors, 'street') ?>
                    </div>
                    <div class="field">
                        <label for="barangay">Barangay <span class="req">*</span></label>
                        <input type="text" id="barangay" name="barangay" maxlength="50" value="<?= e($old['barangay']) ?>" required
                               data-rule="place" data-label="Barangay" autocomplete="address-line2" aria-describedby="barangay_error">
                        <?= field_error($errors, 'barangay') ?>
                    </div>
                    <div class="field">
                        <label for="city">Municipality / City <span class="req">*</span></label>
                        <input type="text" id="city" name="city" maxlength="50" value="<?= e($old['city']) ?>" required
                               data-rule="place" data-label="Municipality / City" autocomplete="address-level2" aria-describedby="city_error">
                        <?= field_error($errors, 'city') ?>
                    </div>
                    <div class="field">
                        <label for="province">Province <span class="req">*</span></label>
                        <input type="text" id="province" name="province" maxlength="50" value="<?= e($old['province']) ?>" required
                               data-rule="place" data-label="Province" autocomplete="address-level1" aria-describedby="province_error">
                        <?= field_error($errors, 'province') ?>
                    </div>
                    <div class="field">
                        <label for="country">Country <span class="req">*</span></label>
                        <input type="text" id="country" name="country" maxlength="60" value="<?= e($old['country']) ?>" required
                               data-rule="place" data-label="Country" autocomplete="country-name" aria-describedby="country_error">
                        <?= field_error($errors, 'country') ?>
                    </div>
                    <div class="field">
                        <label for="zip_code">ZIP Code <span class="req">*</span></label>
                        <input type="text" id="zip_code" name="zip_code" maxlength="4" inputmode="numeric"
                               value="<?= e($old['zip_code']) ?>" required autocomplete="postal-code" aria-describedby="zip_code_error">
                        <?= field_error($errors, 'zip_code') ?>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <div class="form-section__head">
                    <?= icon_svg('mail') ?><h2>Account details</h2>
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="email">Email Address <span class="req">*</span></label>
                        <input type="email" id="email" name="email" maxlength="100" value="<?= e($old['email']) ?>" required
                               data-rule="email" autocomplete="email" aria-describedby="email_error">
                        <?= field_error($errors, 'email') ?>
                        <p class="hint">Use an inbox you can open — your codes and alerts arrive here.</p>
                    </div>
                    <div class="field">
                        <label for="contact_number">Contact Number <span class="req">*</span></label>
                        <input type="tel" id="contact_number" name="contact_number" maxlength="11" inputmode="numeric"
                               value="<?= e($old['contact_number']) ?>" required data-rule="contact"
                               autocomplete="tel" aria-describedby="contact_number_error">
                        <?= field_error($errors, 'contact_number') ?>
                        <p class="hint">11 digits, starting with 09.</p>
                    </div>
                    <div class="field">
                        <label for="username">Username <span class="req">*</span></label>
                        <input type="text" id="username" name="username" maxlength="20" value="<?= e($old['username']) ?>" required
                               autocomplete="username" data-username-check="<?= e(url('api/username_check.php')) ?>"
                               aria-describedby="username_error username_availability">
                        <?= field_error($errors, 'username') ?>
                        <p class="hint" id="username_availability" data-username-availability aria-live="polite">6–20 characters; starts with a letter.</p>
                    </div>
                    <div class="field">
                        <label for="password">Password <span class="req">*</span></label>
                        <div class="input-group">
                            <input type="password" id="password" name="password" minlength="8" maxlength="64" required
                                   autocomplete="new-password" aria-describedby="password_error">
                            <button type="button" class="input-group__button" data-toggle-password data-target="password"
                                    aria-label="Show password" aria-pressed="false"><?= icon_svg('eye') ?><span data-eye-label hidden>Show</span></button>
                        </div>
                        <div class="strength" id="strengthMeter" aria-live="polite">
                            <div class="strength__bar"><span class="strength__seg"></span><span class="strength__seg"></span><span class="strength__seg"></span></div>
                            <span class="strength__label" data-strength-label>Use 8+ characters with a mix of letters, numbers and symbols.</span>
                        </div>
                        <?= field_error($errors, 'password') ?>
                    </div>
                    <div class="field">
                        <label for="confirmPassword">Re-enter Password <span class="req">*</span></label>
                        <div class="input-group">
                            <input type="password" id="confirmPassword" name="confirm_password" minlength="8" maxlength="64" required
                                   autocomplete="new-password" aria-describedby="confirm_password_error">
                            <button type="button" class="input-group__button" data-toggle-password data-target="confirmPassword"
                                    aria-label="Show password" aria-pressed="false"><?= icon_svg('eye') ?></button>
                        </div>
                        <?= field_error($errors, 'confirm_password') ?>
                    </div>
                </div>
            </div>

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
                                       value="<?= e($old['answers'][$i] ?? '') ?>" required data-rule="answer"
                                       data-label="Answer <?= $i + 1 ?>" autocomplete="off"
                                       aria-describedby="answer_<?= $i ?>_error">
                                <?= field_error($errors, 'answer_' . $i) ?>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>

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

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Create account <?= icon_svg('arrow') ?></button>
                <span class="form-actions__note">Already registered? <a href="<?= e(url('login.php')) ?>">Log in here</a>.</span>
            </div>
        </form>
    </div>
</div>

<?php layout_end(); ?>
