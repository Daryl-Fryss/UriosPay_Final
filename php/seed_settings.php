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
const IDLE_TIMEOUT_SECONDS_DEFAULT = 900;  // 15 minutes (handout setting)
const IDLE_TIMEOUT_SECONDS_ALT = 10;       // optional short demo mode
const IDLE_MODE_DEFAULT = '15_minutes';
const IDLE_MODE_ALTERNATIVE = '10_seconds';
const IDLE_WARNING_SECONDS = 60;           // warning before the 15-minute timeout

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
        'idle_timeout_seconds'    => idle_timeout_seconds(),
        'idle_mode'               => idle_mode(),
        'idle_warning_seconds'    => IDLE_WARNING_SECONDS,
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
 * Which idle-timeout mode is active.
 *
 * The default is the 15-minute mode required by the handout. For a short
 * classroom demonstration you may set this in the 'app' section of the REAL
 * config.php (outside the web root):
 *
 *     'idle_mode' => '10_seconds',
 *
 * Nothing else needs to change: the server, the countdown and the
 * warning message all read the value from here.
 */
function idle_mode(): string
{
    $mode = IDLE_MODE_DEFAULT;
    try {
        if (function_exists('app_config')) {
            $config = app_config();
            $configured = $config['app']['idle_mode'] ?? IDLE_MODE_DEFAULT;
            $mode = is_string($configured) ? $configured : IDLE_MODE_DEFAULT;
        }
    } catch (Throwable $e) {
        $mode = IDLE_MODE_DEFAULT;
    }
    return $mode === IDLE_MODE_ALTERNATIVE ? IDLE_MODE_ALTERNATIVE : IDLE_MODE_DEFAULT;
}

/** The active idle timeout in seconds. */
function idle_timeout_seconds(): int
{
    return idle_mode() === IDLE_MODE_ALTERNATIVE
        ? IDLE_TIMEOUT_SECONDS_ALT
        : IDLE_TIMEOUT_SECONDS_DEFAULT;
}

/** Human wording for the active timeout, used in messages. */
function idle_timeout_label(): string
{
    if (idle_mode() === IDLE_MODE_ALTERNATIVE) {
        return '10 seconds';
    }
    return '15 minutes';
}

/**
 * The exact session-expired message for the active mode.
 * The default wording uses "15 minutes"; the demo mode uses "10 seconds".
 */
function idle_expired_message(): string
{
    return 'Your session has expired due to ' . idle_timeout_label()
        . ' of inactivity. For your security, you must log in again to continue.';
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
