<?php
declare(strict_types=1);

require_once __DIR__ . '/seed_settings.php';

/**
 * validation.php
 * ---------------------------------------------------------------------
 * SERVER-SIDE validation for every field. JavaScript repeats these rules
 * only to help the user; the server never trusts the browser.
 * Every function returns either null (valid) or the exact error message.
 * ---------------------------------------------------------------------
 */

const COMMON_PASSWORDS = [
    'password', 'password1', 'password123', '12345678', '123456789', '1234567890',
    'qwerty123', 'qwertyuiop', 'iloveyou', 'admin123', 'letmein123', 'welcome1',
    'abc12345', 'school123', 'teacher123', 'uriospay', 'juandelacruz',
];

/** ID Number must be four digits, a hyphen, four digits. */
function validate_id_number(string $value): ?string
{
    if ($value === '') {
        return 'ID Number is required.';
    }
    if (!preg_match('/^[0-9]{4}-[0-9]{4}$/', $value)) {
        return 'ID Number must follow the format xxxx-xxxx.';
    }
    return null;
}

/**
 * Applies every handout name rule to First, Middle and Family Name.
 * $required is false for Middle Name and Name Extension.
 */
function validate_name(string $value, string $label, bool $required = true): ?string
{
    if ($value === '') {
        return $required ? $label . ' is required.' : null;
    }
    if (mb_strlen($value) < 2) {
        return $label . ' must be at least 2 characters.';
    }
    if (mb_strlen($value) > NAME_MAX) {
        return $label . ' must be at most ' . NAME_MAX . ' characters.';
    }
    if (preg_match('/[0-9]/', $value)) {
        return 'Numbers are not allowed in ' . $label . '.';
    }
    if (preg_match('/[^A-Za-z ]/', $value)) {
        return 'Special characters are not allowed in ' . $label . '.';
    }
    if (str_contains($value, '  ')) {
        return 'Double space is not allowed.';
    }
    if (preg_match('/(.)\1\1/iu', $value)) {
        return 'Three consecutive identical letters are not allowed.';
    }
    if (mb_strtoupper($value, 'UTF-8') === $value) {
        return 'Do not use all capital letters.';
    }
    if (!preg_match('/^[A-Z][a-z]*(?: [A-Z][a-z]*)*$/', $value)) {
        if (preg_match('/^[a-z]/', $value)) {
            return 'First letter of your name must be capital.';
        }
        return 'Only the first letter of each word may be capital.';
    }
    return null;
}

/**
 * Name Extension is special: the handout allows Jr., Sr., or a Roman
 * numeral typed under "Other" (I, II, III, IV, IX, X). Those values are
 * all capitals and can contain three identical letters, so the normal
 * name rules cannot apply unchanged. The value is stored exactly as typed.
 */
function validate_name_extension(string $value, string $otherValue = ''): ?string
{
    $chosen = $value;
    if ($chosen === '') {
        return null;
    }
    if (!in_array($chosen, ['Jr.', 'Sr.', 'Other'], true)) {
        return 'Please select a valid name extension.';
    }
    if ($chosen !== 'Other') {
        return null;
    }

    $text = trim($otherValue);
    if ($text === '') {
        return 'Please type your name extension or choose Jr. or Sr.';
    }
    if (mb_strlen($text) > NAME_MAX) {
        return 'Name Extension must be at most ' . NAME_MAX . ' characters.';
    }
    if (str_contains($text, '  ')) {
        return 'Double space is not allowed.';
    }
    if (!preg_match('/^[A-Za-z. ]+$/', $text)) {
        return 'Name Extension may contain letters and periods only.';
    }
    // Accept Roman numerals in capitals, or normal Title Case text.
    if (preg_match('/^(X|IX|IV|V?I{0,3})$/', $text) === 1) {
        return null;
    }
    if (preg_match('/^[A-Z][a-z]*(?: [A-Z][a-z]*)*$/', $text) === 1) {
        return null;
    }
    return 'Name Extension must be a Roman numeral or Title Case text.';
}

/** Calculates exact age in whole years on a given date. */
function calculate_age(string $birthdate, ?DateTimeImmutable $today = null): ?int
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $birthdate);
    if (!$date || $date->format('Y-m-d') !== $birthdate) {
        return null;
    }
    $today ??= new DateTimeImmutable('today', new DateTimeZone('Asia/Manila'));
    return $date->diff($today)->y;
}

/** Validates a birthdate and returns [error, age]. */
function validate_birthdate(string $value): array
{
    if ($value === '') {
        return ['Birthdate is required.', null];
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) {
        return ['Please enter a valid birthdate.', null];
    }
    $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Manila'));
    if ($date > $today) {
        return ['Birthdate cannot be in the future.', null];
    }
    $age = $date->diff($today)->y;
    if ($age < MINIMUM_AGE) {
        return ['You must be at least 18 years old to register.', $age];
    }
    return [null, $age];
}

/** Purok / Street: letters, digits and spaces. */
function validate_street(string $value): ?string
{
    if ($value === '') {
        return 'Purok / Street is required.';
    }
    if (mb_strlen($value) < 3 || mb_strlen($value) > 50) {
        return 'Purok / Street must be 3 to 50 characters.';
    }
    if (!preg_match('/^[A-Za-z0-9 ]+$/', $value)) {
        return 'Purok / Street may contain letters, numbers and spaces only.';
    }
    if (str_contains($value, '  ')) {
        return 'Double space is not allowed.';
    }
    return null;
}

/** True when every word is Capitalised, or is a common lowercase connector. */
function is_place_title_case(string $value): bool
{
    $connectors = ['del', 'de', 'la', 'las', 'los', 'ng', 'of', 'and', 'the', 'upon'];
    $words = explode(' ', $value);
    foreach ($words as $index => $word) {
        if (preg_match('/^[A-Z][a-z]*$/', $word) === 1) {
            continue;
        }
        if ($index > 0 && in_array($word, $connectors, true)) {
            continue;
        }
        return false;
    }
    return true;
}

/** Barangay, City, Province and Country: letters and spaces, Title Case. */
function validate_place(string $value, string $label, int $min = 2, int $max = 50): ?string
{
    if ($value === '') {
        return $label . ' is required.';
    }
    if (mb_strlen($value) < $min || mb_strlen($value) > $max) {
        return $label . ' must be ' . $min . ' to ' . $max . ' characters.';
    }
    if (preg_match('/[0-9]/', $value)) {
        return 'Numbers are not allowed in ' . $label . '.';
    }
    if (preg_match('/[^A-Za-z ]/', $value)) {
        return 'Special characters are not allowed in ' . $label . '.';
    }
    if (str_contains($value, '  ')) {
        return 'Double space is not allowed.';
    }
    if (mb_strtoupper($value, 'UTF-8') === $value) {
        return 'Do not use all capital letters.';
    }
    if (!is_place_title_case($value)) {
        return $label . ' must be in Title Case.';
    }
    return null;
}

function validate_zip(string $value): ?string
{
    if ($value === '') {
        return 'ZIP Code is required.';
    }
    if (!preg_match('/^[0-9]{4}$/', $value)) {
        return 'ZIP Code must be exactly 4 digits.';
    }
    return null;
}

function validate_email(string $value): ?string
{
    $value = trim($value);
    if ($value === '') {
        return 'Email Address is required.';
    }
    if (mb_strlen($value) > 100) {
        return 'Email Address must be at most 100 characters.';
    }
    if (preg_match('/\s/', $value)) {
        return 'Email Address cannot contain spaces.';
    }
    if (filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
        return 'Please enter a valid email address.';
    }
    return null;
}

function validate_username(string $value): ?string
{
    if ($value === '') {
        return 'Username is required.';
    }
    if (!preg_match('/^[A-Za-z][A-Za-z0-9]*$/', $value)) {
        return 'Username must start with a letter and contain letters and numbers only.';
    }
    if (mb_strlen($value) < USERNAME_MIN) {
        return 'Username must be at least ' . USERNAME_MIN . ' characters.';
    }
    if (mb_strlen($value) > USERNAME_MAX) {
        return 'Username must be at most ' . USERNAME_MAX . ' characters.';
    }
    return null;
}

/**
 * Password strength (documented in docs/design-decisions.md).
 * Returns score, label and the reasons a password is weak.
 */
function password_strength(string $password, string $username = '', string $firstName = '', string $familyName = ''): array
{
    $lower = mb_strtolower($password, 'UTF-8');
    $reasons = [];

    if (in_array($lower, COMMON_PASSWORDS, true)) {
        $reasons[] = 'common password';
    }
    if ($password !== '' && preg_match('/^(.)\1+$/u', $password)) {
        $reasons[] = 'one repeated character';
    }
    if (mb_strlen($password) < PASSWORD_MIN) {
        $reasons[] = 'too short';
    }

    foreach ([$username, $firstName, $familyName] as $personal) {
        $personal = mb_strtolower(trim($personal), 'UTF-8');
        if (mb_strlen($personal) >= 4 && str_contains($lower, $personal)) {
            $reasons[] = 'contains your name or username';
            break;
        }
    }

    $score = 0;
    $score += preg_match('/[a-z]/', $password) ? 1 : 0;
    $score += preg_match('/[A-Z]/', $password) ? 1 : 0;
    $score += preg_match('/[0-9]/', $password) ? 1 : 0;
    $score += preg_match('/[^A-Za-z0-9]/', $password) ? 1 : 0;
    $length = mb_strlen($password);
    $score += $length >= 12 ? 1 : 0;
    $score += $length >= 16 ? 1 : 0;

    $hasAllClasses = $score >= 4;

    if ($reasons !== [] || !$hasAllClasses) {
        $label = 'Weak';
    } else {
        $label = 'Strong';
    }

    return ['score' => $score, 'label' => $label, 'reasons' => $reasons];
}

/** Full password rule check. Weak passwords are refused. */
function validate_password(string $password, string $username = '', string $firstName = '', string $familyName = ''): ?string
{
    if ($password === '') {
        return 'Password is required.';
    }
    if (mb_strlen($password) < PASSWORD_MIN) {
        return 'Password must be at least ' . PASSWORD_MIN . ' characters.';
    }
    if (mb_strlen($password) > PASSWORD_MAX) {
        return 'Password is too long (' . PASSWORD_MAX . ' characters at most).';
    }
    if (strlen($password) > 72) {
        return 'Password is too long for secure hashing (72 bytes at most).';
    }
    if (
        !preg_match('/[a-z]/', $password)
        || !preg_match('/[A-Z]/', $password)
        || !preg_match('/[0-9]/', $password)
        || !preg_match('/[^A-Za-z0-9]/', $password)
    ) {
        return 'Password must include an uppercase letter, a lowercase letter, a number and a special character.';
    }
    $strength = password_strength($password, $username, $firstName, $familyName);
    if ($strength['label'] === 'Weak') {
        return 'Password is too weak. Add more kinds of characters or make it longer.';
    }
    return null;
}

/** Security answer: 2-50 characters, letters and spaces only. */
function validate_answer(string $value, string $label = 'Answer'): ?string
{
    $value = trim($value);
    if ($value === '') {
        return $label . ' is required.';
    }
    if (mb_strlen($value) < ANSWER_MIN || mb_strlen($value) > ANSWER_MAX) {
        return $label . ' must be ' . ANSWER_MIN . ' to ' . ANSWER_MAX . ' characters.';
    }
    if (!preg_match('/^[A-Za-z ]+$/', $value)) {
        return $label . ' may contain letters and spaces only.';
    }
    if (str_contains($value, '  ')) {
        return 'Double space is not allowed.';
    }
    return null;
}

/** Three DIFFERENT question numbers from the handout bank. */
function validate_question_choice(array $ids): ?string
{
    if (count($ids) !== QUESTIONS_REQUIRED) {
        return 'Please choose exactly ' . QUESTIONS_REQUIRED . ' account questions.';
    }
    $clean = [];
    foreach ($ids as $id) {
        $number = (int) $id;
        if (!isset(QUESTION_BANK[$number])) {
            return 'Please choose questions from the provided list only.';
        }
        $clean[] = $number;
    }
    if (count(array_unique($clean)) !== QUESTIONS_REQUIRED) {
        return 'Please choose three different account questions.';
    }
    return null;
}

// ---------------------------------------------------------------------
// UriosPay system fields (approved proposal)
// ---------------------------------------------------------------------

function validate_contact_number(string $value): ?string
{
    if ($value === '') {
        return 'Contact Number is required.';
    }
    if (!preg_match('/^09[0-9]{9}$/', $value)) {
        return 'Contact Number must be 11 digits and start with 09.';
    }
    return null;
}

function validate_employee_type(string $value): ?string
{
    if ($value === '') {
        return 'Please select your employee type.';
    }
    if (!in_array($value, ['teacher', 'faculty', 'non_teaching'], true)) {
        return 'Please select a valid employee type.';
    }
    return null;
}

function validate_date_hired(string $value, ?string $birthdate): ?string
{
    if ($value === '') {
        return 'Date Hired is required.';
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) {
        return 'Please enter a valid Date Hired.';
    }
    $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Manila'));
    if ($date > $today) {
        return 'Date Hired cannot be in the future.';
    }
    if ($birthdate !== null && $birthdate !== '') {
        $birth = DateTimeImmutable::createFromFormat('!Y-m-d', $birthdate);
        if ($birth) {
            $eighteenth = $birth->modify('+' . MINIMUM_AGE . ' years');
            if ($date < $eighteenth) {
                return 'Date Hired cannot be before you turned 18.';
            }
        }
    }
    return null;
}

function validate_position(string $value): ?string
{
    if ($value === '') {
        return 'Position is required.';
    }
    if (mb_strlen($value) < 2 || mb_strlen($value) > NAME_MAX) {
        return 'Position must be 2 to ' . NAME_MAX . ' characters.';
    }
    if (str_contains($value, '  ')) {
        return 'Double space is not allowed.';
    }
    if (!preg_match("/^[A-Za-z0-9 '\\-]+$/", $value)) {
        return 'Position may contain letters, numbers, spaces, apostrophes and hyphens only.';
    }
    return null;
}

/**
 * Monthly Salary: digits with up to two decimals, 1000.00 to 500000.00.
 * Returns [error, normalized amount].
 */
function validate_salary(string $value): array
{
    if ($value === '') {
        return ['Monthly Salary is required.', null];
    }
    if (!preg_match('/^[0-9]{1,6}(?:\.[0-9]{1,2})?$/', $value)) {
        return ['Monthly Salary must be an amount in pesos between 1000.00 and 500000.00, such as 24750.00.', null];
    }
    $amount = (float) $value;
    if ($amount < 1000.00 || $amount > 500000.00) {
        return ['Monthly Salary must be an amount in pesos between 1000.00 and 500000.00, such as 24750.00.', null];
    }
    return [null, number_format($amount, 2, '.', '')];
}

/** GCash number: exactly 11 digits starting with 09. */
function validate_gcash_number(string $value): ?string
{
    if ($value === '') {
        return 'GCash number is required.';
    }
    $digits = preg_replace('/\s+/', '', $value) ?? '';
    if (!preg_match('/^09[0-9]{9}$/', $digits)) {
        return 'GCash number must be 11 digits and start with 09.';
    }
    return null;
}

/** Transfer amount: number with up to two decimals inside the allowed range. */
function validate_transfer_amount(string $value, float $balance): array
{
    if ($value === '') {
        return ['Amount is required.', null];
    }
    if (!preg_match('/^[0-9]{1,9}(?:\.[0-9]{1,2})?$/', $value)) {
        return ['Please enter a valid amount with up to two decimals.', null];
    }
    $amount = (float) $value;
    if ($amount < SIMULATED_MIN_TRANSFER) {
        return ['Amount must be at least ' . peso(SIMULATED_MIN_TRANSFER) . '.', null];
    }
    if ($amount > SIMULATED_MAX_TRANSFER) {
        return ['Amount must not exceed ' . peso(SIMULATED_MAX_TRANSFER) . '.', null];
    }
    if ($amount > $balance) {
        return ['Insufficient wallet balance.', null];
    }
    return [null, number_format($amount, 2, '.', '')];
}

/** Withdrawal amount: number with up to two decimals inside the allowed range. */
function validate_withdrawal_amount(string $value, float $balance): array
{
    if ($value === '') {
        return ['Amount is required.', null];
    }
    if (!preg_match('/^[0-9]{1,9}(?:\.[0-9]{1,2})?$/', $value)) {
        return ['Please enter a valid amount with up to two decimals.', null];
    }
    $amount = (float) $value;
    if ($amount < SIMULATED_MIN_WITHDRAWAL) {
        return ['Amount must be at least ' . peso(SIMULATED_MIN_WITHDRAWAL) . '.', null];
    }
    if ($amount > SIMULATED_MAX_WITHDRAWAL) {
        return ['Amount must not exceed ' . peso(SIMULATED_MAX_WITHDRAWAL) . '.', null];
    }
    if ($amount > $balance) {
        return ['Insufficient wallet balance.', null];
    }
    return [null, number_format($amount, 2, '.', '')];
}

/** A simple 3-40 character free-text description/purpose. */
function validate_purpose(string $value): ?string
{
    if ($value === '') {
        return null; // optional
    }
    if (mb_strlen($value) > 100) {
        return 'Purpose must be at most 100 characters.';
    }
    if (!preg_match('/^[A-Za-z0-9 ,.\-]+$/', $value)) {
        return 'Purpose may contain letters, numbers, spaces, commas, periods and hyphens only.';
    }
    return null;
}
