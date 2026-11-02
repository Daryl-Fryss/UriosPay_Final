<?php
declare(strict_types=1);

/**
 * seed_settings.php
 * ---------------------------------------------------------------
 * EVERY number that comes from my seed lives in this one file.
 * No other file is allowed to contain 6, 17, 9, 21, 18, 36, 72, 4 or 8
 * as a "magic number". Other files ask this file instead.
 *
 * Seed rule (handout section 2.2):
 *   D2 = last digit of my student number
 *   D1 = second-to-last digit
 * Student number 241-01031  ->  D1 = 3, D2 = 1
 *
 * "%" is PHP's "mod" (the remainder after division). Example: 7 % 4 = 3.
 * ---------------------------------------------------------------
 */

const SEED_D1 = 3;
const SEED_D2 = 1;

/** The question bank from handout section 5. */
const QUESTION_BANK = [
    1 => 'What was the name of your first pet?',
    2 => 'Who was your best friend in elementary school?',
    3 => 'Who was your favorite teacher in high school?',
    4 => 'What is your mother\'s maiden first name?',
    5 => 'What street did you live on in Grade 1?',
    6 => 'What was the first song you learned by heart?',
    7 => 'What was the name of your elementary school?',
    8 => 'What dish did you cook for the first time?',
];

/**
 * Returns all settings as one array.
 * The array is built once and then reused.
 */
function seed_settings(): array
{
    static $settings = null;
    if ($settings !== null) {
        return $settings;
    }

    $d1 = SEED_D1;
    $d2 = SEED_D2;

    $settings = [
        // ---------- Derived from my seed (handout 2.2) ----------
        'username_min'            => 6 + ($d1 % 3),     // 6
        'username_max'            => 16 + ($d2 % 5),    // 17
        'password_min'            => 8 + ($d2 % 4),     // 9
        'name_max'                => 20 + $d2,          // 21
        'forgot_after_failures'   => 2 + ($d1 % 2),     // 3
        'lockout_tier1_seconds'   => 15 + $d1,          // 18
        'lockout_tier2_seconds'   => 30 + (2 * $d1),    // 36
        'lockout_tier3_seconds'   => 60 + (4 * $d1),    // 72
        'otp_expiry_minutes'      => 3 + ($d2 % 3),     // 4
        'idle_timeout_minutes'    => 5 + ($d1 % 5),     // 8
        'ip_block_threshold'      => 8 + $d2,           // 9

        // Auth questions A, B, C = question numbers from QUESTION_BANK
        'auth_question_ids'       => [
            ($d2 % 8) + 1,          // A -> Q2
            (($d2 + 3) % 8) + 1,    // B -> Q5
            (($d2 + 5) % 8) + 1,    // C -> Q7
        ],

        // ---------- Fixed by the handout (same for every student) ----------
        'password_max'            => 64,
        'lockout_tiers'           => [3 => 'lockout_tier1_seconds',
                                      6 => 'lockout_tier2_seconds',
                                      9 => 'lockout_tier3_seconds'],
        'otp_length'              => 6,
        'otp_max_wrong_entries'   => 3,
        'otp_resend_cooldown_sec' => 60,
        'otp_max_resends'         => 3,
        'otp_resend_window_min'   => 15,
        'idle_warning_seconds'    => 60,
        'minimum_age_years'       => 18,
        'password_history_count'  => 3,
        'ip_block_window_minutes' => 10,
        'ip_block_duration_min'   => 10,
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

/** Returns the three question texts for the registered question numbers. */
function auth_questions(): array
{
    $result = [];
    foreach (seed_setting('auth_question_ids') as $number) {
        $result[$number] = QUESTION_BANK[$number];
    }
    return $result;
}
