<?php
declare(strict_types=1);

/**
 * scripts/show_seed.php
 * Prints the authoritative UriosPay limits and checks the constants.
 * Run: php scripts\show_seed.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found');
}

require_once __DIR__ . '/../php/bootstrap.php';

$expected = [
    'username_min' => 6,
    'username_max' => 20,
    'password_min' => 8,
    'password_max' => 64,
    'name_max' => 50,
    'forgot_after_failures' => 2,
    'lockout_tier1_at' => 3,
    'lockout_tier2_at' => 6,
    'lockout_tier3_at' => 9,
    'lockout_tier1_seconds' => 15,
    'lockout_tier2_seconds' => 30,
    'lockout_tier3_seconds' => 60,
    'otp_expiry_minutes' => 5,
    'ip_block_threshold' => 10,
    'ip_block_window_minutes' => 10,
    'questions_required' => 3,
];

$actual = seed_settings();
$ok = true;

echo 'UriosPay authoritative settings' . PHP_EOL;
echo str_repeat('-', 52) . PHP_EOL;
printf("%-30s %-10s %-10s %s\n", 'Setting', 'Expected', 'Actual', 'Result');

foreach ($expected as $key => $value) {
    $actualValue = $actual[$key] ?? null;
    $pass = $actualValue === $value;
    $ok = $ok && $pass;
    printf("%-30s %-10s %-10s %s\n", $key, (string) $value, (string) $actualValue, $pass ? 'PASS' : 'FAIL');
}

echo str_repeat('-', 52) . PHP_EOL;
printf("%-30s %s\n", 'Normal user idle timeout', idle_duration_label(NORMAL_IDLE_TIMEOUT_SECONDS));
printf("%-30s %s\n", 'Administrator idle timeout', idle_duration_label(ADMIN_IDLE_TIMEOUT_SECONDS));
printf("%-30s %s\n", 'OTP length / max wrong', OTP_LENGTH . ' digits / ' . OTP_MAX_WRONG_ENTRIES);
printf("%-30s %s\n", 'Resend cooldown / limit', OTP_RESEND_COOLDOWN_SEC . 's / ' . OTP_MAX_RESENDS . ' per ' . OTP_RESEND_WINDOW_MIN . ' min');
printf("%-30s %s\n", 'IP block duration', IP_BLOCK_DURATION_MIN . ' minutes');
printf("%-30s %s\n", 'Question bank size', (string) count(QUESTION_BANK));
echo PHP_EOL . 'RESULT: ' . ($ok ? 'all authoritative values match.' : 'MISMATCH FOUND.') . PHP_EOL;

exit($ok ? 0 : 1);
