<?php
declare(strict_types=1);

/**
 * scripts/test_mail.php
 * Sends one test message through the existing Gmail SMTP configuration.
 * Run: php scripts\test_mail.php your.inbox@gmail.com
 *
 * The SMTP password is read from the private config and never printed.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found');
}

require_once __DIR__ . '/../php/bootstrap.php';

$to = $argv[1] ?? '';
if (validate_email($to) !== null) {
    fwrite(STDERR, 'Usage: php scripts\\test_mail.php your.inbox@gmail.com' . PHP_EOL);
    exit(1);
}

echo 'Sending a test message to ' . $to . ' ...' . PHP_EOL;

$html = email_shell(
    'SMTP test message',
    '<p style="font-size:15px;line-height:1.6;">This message confirms that UriosPay can send e-mail through the configured SMTP account.</p>'
    . '<p style="font-size:13px;color:#5d6b82;">Sent at ' . e(pht(date('Y-m-d H:i:s'), 'F j, Y g:i A')) . ' (Philippine time).</p>'
);

$ok = send_mail($to, 'UriosPay user', 'UriosPay SMTP test', $html, 'UriosPay SMTP test message.');

if ($ok) {
    echo 'SENT. Check the inbox (and the spam folder).' . PHP_EOL;
    activity_log('SMTP_TEST', 'Test e-mail sent to a configured inbox');
    exit(0);
}

fwrite(STDERR, 'FAILED. The technical reason is in the private error log.' . PHP_EOL);
exit(1);
