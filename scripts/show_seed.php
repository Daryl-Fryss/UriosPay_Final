<?php
declare(strict_types=1);

/**
 * scripts/show_seed.php
 * Prints my seed table from the real settings file and checks it against
 * the values I worked out by hand in docs/seed-table.md.
 *
 * Run:  php scripts/show_seed.php
 * Exit code 0 = every value matches, 1 = something is different.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found');
}

require_once __DIR__ . '/../php/seed_settings.php';

// The answers I calculated by hand for D1 = 3, D2 = 1 (docs/seed-table.md).
$expected = [
    'username_min'          => 6,
    'username_max'          => 17,
    'password_min'          => 9,
    'name_max'              => 21,
    'forgot_after_failures' => 3,
    'lockout_tier1_seconds' => 18,
    'lockout_tier2_seconds' => 36,
    'lockout_tier3_seconds' => 72,
    'otp_expiry_minutes'    => 4,
    'idle_timeout_minutes'  => 8,
    'ip_block_threshold'    => 9,
    'auth_question_ids'     => [2, 5, 7],
];

echo "UriosPay seed check   D1=" . SEED_D1 . "  D2=" . SEED_D2 . PHP_EOL;
echo str_repeat('-', 52) . PHP_EOL;

$failures = 0;
foreach ($expected as $name => $want) {
    $got = seed_setting($name);
    $ok  = ($got === $want);
    if (!$ok) {
        $failures++;
    }
    printf(
        "%-6s %-24s %s%s\n",
        $ok ? 'OK' : 'WRONG',
        $name,
        is_array($got) ? 'Q' . implode(', Q', $got) : (string) $got,
        $ok ? '' : '   (expected ' . (is_array($want) ? 'Q' . implode(', Q', $want) : $want) . ')'
    );
}

echo PHP_EOL . 'My three authentication questions:' . PHP_EOL;
foreach (auth_questions() as $number => $text) {
    echo "  Q{$number}: {$text}" . PHP_EOL;
}

echo PHP_EOL . ($failures === 0
    ? 'RESULT: all values match the seed table.'
    : "RESULT: {$failures} value(s) do not match.") . PHP_EOL;

exit($failures === 0 ? 0 : 1);
