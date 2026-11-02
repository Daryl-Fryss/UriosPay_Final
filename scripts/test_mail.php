<?php
declare(strict_types=1);

/**
 * scripts/test_mail.php  -  sends ONE test email through your SMTP settings.
 * This is the "one test email sent" proof for Checkpoint 1.
 *
 * Run:   php scripts/test_mail.php you@example.com
 * Debug: php scripts/test_mail.php you@example.com --debug
 *
 * Needs PHPMailer:   composer require phpmailer/phpmailer
 * The test email contains NO password, OTP or secret.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found');
}

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/../php/config_loader.php';
require_once __DIR__ . '/../php/error_logger.php';
require_once __DIR__ . '/../php/seed_settings.php';

$autoload = __DIR__ . '/../vendor/autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, 'PHPMailer is not installed. Run:  composer require phpmailer/phpmailer' . PHP_EOL);
    exit(1);
}
require_once $autoload;

// ---- read the command line ----
$to    = $argv[1] ?? '';
$debug = in_array('--debug', $argv, true);

if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
    fwrite(STDERR, 'Usage: php scripts/test_mail.php your.inbox@example.com [--debug]' . PHP_EOL);
    exit(1);
}

// ---- read the SMTP settings ----
try {
    $smtp = app_config()['smtp'] ?? null;
    if (!is_array($smtp)) {
        throw new RuntimeException('The smtp section is missing from config.php.');
    }
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}

foreach (['host', 'port', 'encryption', 'from_email', 'from_name'] as $key) {
    if (!array_key_exists($key, $smtp) || config_is_placeholder($smtp[$key])) {
        fwrite(STDERR, "smtp.{$key} is missing or still CHANGE_ME in your config.php." . PHP_EOL);
        exit(1);
    }
}

$needsLogin = (string) ($smtp['username'] ?? '') !== '';
if ($needsLogin && config_is_placeholder($smtp['password'] ?? null)) {
    fwrite(STDERR, 'smtp.password is still CHANGE_ME in your config.php.' . PHP_EOL);
    exit(1);
}

// ---- build and send ----
$now  = new DateTimeImmutable('now', new DateTimeZone(seed_setting('timezone')));
$mail = new PHPMailer(true);   // true = errors become exceptions

try {
    $mail->isSMTP();
    $mail->Host     = (string) $smtp['host'];
    $mail->Port     = (int) $smtp['port'];
    $mail->SMTPAuth = $needsLogin;
    $mail->Timeout  = 15;
    $mail->CharSet  = 'UTF-8';

    if ($needsLogin) {
        $mail->Username = (string) $smtp['username'];
        $mail->Password = (string) $smtp['password'];
    }

    switch ($smtp['encryption']) {
        case 'tls':   // STARTTLS, usually port 587
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            break;
        case 'ssl':   // implicit TLS, usually port 465
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            break;
        case 'none':  // local testing tools such as Mailpit
            $mail->SMTPSecure  = '';
            $mail->SMTPAutoTLS = false;
            break;
        default:
            throw new RuntimeException("smtp.encryption must be 'tls', 'ssl' or 'none'.");
    }

    if ($debug) {
        $mail->SMTPDebug   = 2;
        // The debug text can contain your login in base64. Hide those lines.
        $mail->Debugoutput = static function (string $text): void {
            $text = rtrim($text);
            if (preg_match('/CLIENT -> SERVER: [A-Za-z0-9+\/=]{12,}$/', $text) === 1) {
                $text = preg_replace('/(CLIENT -> SERVER: ).*/', '$1[hidden]', $text);
            }
            echo '  ' . $text . PHP_EOL;
        };
        echo 'DEBUG ON. Do not paste this output in public: it can reveal server details.' . PHP_EOL;
    }

    $mail->setFrom((string) $smtp['from_email'], (string) $smtp['from_name']);
    $mail->addAddress($to);
    $mail->Subject = 'UriosPay SMTP test';
    $mail->Body    = "This is a test email from UriosPay.\n\n"
                   . 'Sent: ' . $now->format('F j, Y g:i A') . " (Philippine time)\n"
                   . "If you can read this, your SMTP settings work.\n"
                   . "This message contains no password or one-time code.\n";

    $mail->send();
    echo 'SENT. Check the inbox of ' . $to . ' (and the spam folder).' . PHP_EOL;
    exit(0);

} catch (MailException | RuntimeException $e) {
    // PHPMailer's message never contains your password. Details go to the private log too.
    private_log('SMTP test failed: ' . $e->getMessage());
    fwrite(STDERR, 'NOT SENT. ' . $e->getMessage() . PHP_EOL);
    fwrite(STDERR, 'Tip: for Gmail use an App Password, port 587 and encryption "tls".' . PHP_EOL);
    exit(1);
}
