<?php
declare(strict_types=1);

/**
 * seed_settings.php
 * ---------------------------------------------------------------------
 * EVERY limit and timer used by UriosPay lives here. No other file may
 * contain these numbers as a "magic number"; other files call
 * seed_setting('name') or the named constant instead.
 *
 * These are the authoritative values from the approved project settings
 * (updated seed requirements). They replace the earlier draft formulas.
 * ---------------------------------------------------------------------
 */

/** The exact question bank from handout Section 5. */
const QUESTION_BANK = [
    1 => 'What was the name of your first pet?',
    2 => 'Who was your best friend in high school?',
    3 => 'Who was your favorite teacher in high school?',
    4 => 'What is your mother’s maiden first name?',
    5 => 'What street did you live on in Grade 7?',
    6 => 'What was the first song you learned by heart?',
    7 => 'What was the name of your high school?',
    8 => 'What dish did you cook for the first time?',
];

// ---------- Registration limits ----------
const USERNAME_MIN = 6;
const USERNAME_MAX = 20;
const PASSWORD_MIN = 8;
const PASSWORD_MAX = 64;
const NAME_MAX = 50;
const MINIMUM_AGE = 18;
const QUESTIONS_REQUIRED = 3;
const ANSWER_MIN = 2;
const ANSWER_MAX = 50;

// ---------- Log-in protection ----------
const FORGOT_AFTER_FAILURES = 2;          // Forgot Password? link becomes visible
const LOCKOUT_TIER1_AT = 3;
const LOCKOUT_TIER2_AT = 6;
const LOCKOUT_TIER3_AT = 9;
const LOCKOUT_TIER1_SECONDS = 15;
const LOCKOUT_TIER2_SECONDS = 30;
const LOCKOUT_TIER3_SECONDS = 60;
const IP_BLOCK_THRESHOLD = 10;           // failures in the window, across any account
const IP_BLOCK_WINDOW_MIN = 10;
const IP_BLOCK_DURATION_MIN = 10;

// ---------- OTP ----------
const OTP_LENGTH = 6;
const OTP_EXPIRY_MINUTES = 5;
const OTP_MAX_WRONG_ENTRIES = 3;
const OTP_RESEND_COOLDOWN_SEC = 60;
const OTP_MAX_RESENDS = 3;               // extra codes after the first
const OTP_RESEND_WINDOW_MIN = 15;

// ---------- Sessions ----------
const NORMAL_IDLE_TIMEOUT_SECONDS = 15;      // normal teacher/staff users
const ADMIN_IDLE_TIMEOUT_SECONDS = 900;      // administrators: 15 minutes
const IDLE_WARNING_SECONDS = 60;             // warning before a 15-minute timeout
const SESSION_TIMEOUT_OPTIONS = [
    15  => '15 seconds',
    60  => '1 minute',
    300 => '5 minutes',
    900 => '15 minutes',
    0   => 'No automatic timeout',
];

// ---------- Other fixed rules ----------
const PASSWORD_HISTORY_COUNT = 3;
const DASHBOARD_REFRESH_SEC = 60;
const DASHBOARD_EVENT_LIMIT = 50;
const MONITOR_WINDOW_HOURS = 24;
const MONITOR_OTP_WINDOW_MIN = 10;
const MONITOR_OTP_THRESHOLD = 5;
const MONITOR_ACCOUNT_IP_COUNT = 3;
const OFF_HOURS_START = 0;                 // 12:00 AM
const OFF_HOURS_END = 5;                   // 05:00 AM (exclusive)
const CAPTCHA_LENGTH = 6;
const CAPTCHA_EXPIRY_SEC = 300;

/** Money settings for the wallet. */
const SIMULATED_CURRENCY = 'PHP';
const SIMULATED_MIN_TRANSFER = 1.00;
const SIMULATED_MAX_TRANSFER = 100000.00;
const SIMULATED_MIN_WITHDRAWAL = 100.00;
const SIMULATED_MAX_WITHDRAWAL = 50000.00;
const SIMULATED_FEE = 0.00;

/**
 * Returns every setting as one array. Useful for scripts/show_seed.php
 * and for the automated checks.
 */
function seed_settings(): array
{
    static $settings = null;
    if ($settings !== null) {
        return $settings;
    }

    $settings = [
        'username_min'            => USERNAME_MIN,
        'username_max'            => USERNAME_MAX,
        'password_min'            => PASSWORD_MIN,
        'password_max'            => PASSWORD_MAX,
        'name_max'                => NAME_MAX,
        'minimum_age'             => MINIMUM_AGE,
        'forgot_after_failures'   => FORGOT_AFTER_FAILURES,
        'lockout_tier1_at'        => LOCKOUT_TIER1_AT,
        'lockout_tier2_at'        => LOCKOUT_TIER2_AT,
        'lockout_tier3_at'        => LOCKOUT_TIER3_AT,
        'lockout_tier1_seconds'   => LOCKOUT_TIER1_SECONDS,
        'lockout_tier2_seconds'   => LOCKOUT_TIER2_SECONDS,
        'lockout_tier3_seconds'   => LOCKOUT_TIER3_SECONDS,
        'otp_length'              => OTP_LENGTH,
        'otp_expiry_minutes'      => OTP_EXPIRY_MINUTES,
        'otp_max_wrong_entries'   => OTP_MAX_WRONG_ENTRIES,
        'otp_resend_cooldown_sec' => OTP_RESEND_COOLDOWN_SEC,
        'otp_max_resends'         => OTP_MAX_RESENDS,
        'otp_resend_window_min'   => OTP_RESEND_WINDOW_MIN,
        'idle_timeout_seconds'    => NORMAL_IDLE_TIMEOUT_SECONDS,
        'admin_idle_timeout_seconds' => ADMIN_IDLE_TIMEOUT_SECONDS,
        'idle_mode'               => 'per_user',
        'idle_warning_seconds'    => IDLE_WARNING_SECONDS,
        'session_timeout_options' => SESSION_TIMEOUT_OPTIONS,
        'ip_block_threshold'      => IP_BLOCK_THRESHOLD,
        'ip_block_window_minutes' => IP_BLOCK_WINDOW_MIN,
        'ip_block_duration_min'   => IP_BLOCK_DURATION_MIN,
        'password_history_count'  => PASSWORD_HISTORY_COUNT,
        'questions_required'      => QUESTIONS_REQUIRED,
        'answer_min'              => ANSWER_MIN,
        'answer_max'              => ANSWER_MAX,
        'timezone'                => 'Asia/Manila',
    ];

    return $settings;
}

/** Reads ONE setting. A wrong name stops the program instead of returning null. */
function seed_setting(string $name): mixed
{
    $all = seed_settings();
    if (!array_key_exists($name, $all)) {
        throw new InvalidArgumentException('Unknown seed setting: ' . $name);
    }
    return $all[$name];
}

/**
 * The system now uses per-user session timeouts.
 *
 * Normal teachers/staff default to 15 seconds. Administrators use 15
 * minutes so an administrator is not thrown out while reviewing records.
 * An administrator may override a normal user's timeout from Accounts.
 *
 * This function is kept for compatibility with older pages/scripts.
 */
function idle_mode(): string
{
    return 'per_user';
}

/**
 * Effective idle timeout for a user.
 *
 * @param array<string,mixed>|null $user
 */
function idle_timeout_seconds(?array $user = null): int
{
    if ($user === null && function_exists('current_user')) {
        $user = current_user();
    }

    if (is_array($user)) {
        if (($user['role'] ?? '') === 'admin') {
            return ADMIN_IDLE_TIMEOUT_SECONDS;
        }
        $configured = $user['session_timeout_seconds'] ?? null;
        if ($configured !== null && $configured !== '') {
            return max(0, (int) $configured);
        }
    }

    return NORMAL_IDLE_TIMEOUT_SECONDS;
}

/** Human wording for a timeout in seconds. */
function idle_duration_label(int $seconds): string
{
    if ($seconds <= 0) {
        return 'no automatic timeout';
    }
    if ($seconds < 60) {
        return $seconds . ' second' . ($seconds === 1 ? '' : 's');
    }
    if ($seconds % 60 === 0) {
        $minutes = intdiv($seconds, 60);
        return $minutes . ' minute' . ($minutes === 1 ? '' : 's');
    }
    return $seconds . ' seconds';
}

/** Human wording for the active timeout, used in messages. */
function idle_timeout_label(?array $user = null): string
{
    return idle_duration_label(idle_timeout_seconds($user));
}

/** The session-expired message for a given number of seconds. */
function idle_message_for_seconds(int $seconds): string
{
    return 'Your session has expired due to ' . idle_duration_label($seconds)
        . ' of inactivity. For your security, you must log in again to continue.';
}

/** The exact session-expired message for the active user/timeout. */
function idle_expired_message(?array $user = null): string
{
    return idle_message_for_seconds(idle_timeout_seconds($user));
}

/** Returns the question texts for a list of question ids. */
function question_texts(array $ids): array
{
    $result = [];
    foreach ($ids as $id) {
        $number = (int) $id;
        if (isset(QUESTION_BANK[$number])) {
            $result[$number] = QUESTION_BANK[$number];
        }
    }
    return $result;
}
