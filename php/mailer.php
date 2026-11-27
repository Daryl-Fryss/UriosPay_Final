<?php
declare(strict_types=1);

require_once __DIR__ . '/config_loader.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/error_logger.php';
require_once __DIR__ . '/activity.php';

/**
 * mailer.php
 * ---------------------------------------------------------------------
 * PHPMailer over the existing Gmail SMTP configuration.
 * OTP codes are never written to a database column in clear text or to
 * any log file. Only the e-mail message contains the code.
 * ---------------------------------------------------------------------
 */

/** Sends an HTML e-mail. Returns true when the SMTP server accepted it. */
function send_mail(string $toEmail, string $toName, string $subject, string $html, string $plain = ''): bool
{
    $autoload = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
    if (!is_file($autoload)) {
        private_log('PHPMailer is not installed (vendor/autoload.php missing).');
        return false;
    }
    require_once $autoload;

    try {
        $smtp = app_config()['smtp'];
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = (string) $smtp['host'];
        $mail->Port = (int) $smtp['port'];
        $mail->SMTPAuth = (string) ($smtp['username'] ?? '') !== '';
        $mail->Username = (string) ($smtp['username'] ?? '');
        $mail->Password = (string) ($smtp['password'] ?? '');

        $encryption = strtolower((string) ($smtp['encryption'] ?? 'tls'));
        if ($encryption === 'tls') {
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        } elseif ($encryption === 'ssl') {
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mail->SMTPSecure = '';
            $mail->SMTPAutoTLS = false;
        }

        $mail->CharSet = 'UTF-8';
        $mail->Timeout = 20;
        $mail->setFrom((string) $smtp['from_email'], (string) $smtp['from_name']);
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html;
        $mail->AltBody = $plain !== '' ? $plain : trim(strip_tags(str_replace(['<br>', '</p>'], ["\n", "\n"], $html)));

        $mail->send();
        return true;
    } catch (Throwable $e) {
        // Technical detail only; never the code or the password.
        private_log('SMTP send failed: ' . $e->getMessage());
        return false;
    }
}

/** The shared navy/gold e-mail shell. */
function email_shell(string $heading, string $bodyHtml): string
{
    return '<!doctype html><html lang="en"><body style="margin:0;padding:0;background:#eef2f8;font-family:Segoe UI,Arial,sans-serif;color:#0b1f3f;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef2f8;padding:28px 12px;">'
        . '<tr><td align="center">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border:1px solid #dbe3ef;border-radius:12px;overflow:hidden;">'
        . '<tr><td style="background:#0b1f3f;padding:22px 28px;">'
        . '<div style="color:#d4a94a;font-size:12px;letter-spacing:2px;text-transform:uppercase;font-weight:700;">UriosPay</div>'
        . '<div style="color:#ffffff;font-size:18px;font-weight:700;margin-top:6px;">Faculty Salary Wallet</div>'
        . '<div style="color:#aebcd3;font-size:12px;margin-top:4px;">Fr. Urios Academy of Magallanes, Inc.</div>'
        . '</td></tr>'
        . '<tr><td style="padding:28px;">'
        . '<h1 style="margin:0 0 14px;font-size:21px;color:#0b1f3f;">' . e($heading) . '</h1>'
        . $bodyHtml
        . '</td></tr>'
        . '<tr><td style="background:#f6f8fc;border-top:1px solid #e4eaf4;padding:16px 28px;color:#5d6b82;font-size:12px;">'
        . 'This is an automated message from UriosPay. Please do not reply. If you did not request this, contact the school administrator.'
        . '</td></tr></table></td></tr></table></body></html>';
}

/** Subject line for each OTP purpose. */
function otp_subject(string $purpose): string
{
    return match ($purpose) {
        'register' => 'Verify your UriosPay account',
        'reset'    => 'Your UriosPay password reset code',
        'change_email' => 'Confirm your new UriosPay e-mail address',
        default    => 'Your UriosPay log-in code',
    };
}

function otp_heading(string $purpose): string
{
    return match ($purpose) {
        'register' => 'Verify your account',
        'reset'    => 'Password reset code',
        'change_email' => 'Confirm your new e-mail',
        default    => 'Your log-in code',
    };
}

/**
 * Sends a six-digit OTP. The caller already stored only its hash.
 */
function send_otp_email(array $user, string $purpose, string $code, string $expiresAt): bool
{
    $minutes = OTP_EXPIRY_MINUTES;
    $body = '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Hello ' . e($user['first_name']) . ',</p>'
        . '<p style="margin:0 0 18px;font-size:15px;line-height:1.6;">Use the code below to '
        . ($purpose === 'register' ? 'verify your UriosPay account' : ($purpose === 'reset' ? 'reset your UriosPay password' : ($purpose === 'change_email' ? 'confirm your new e-mail address' : 'finish signing in to UriosPay')))
        . '.</p>'
        . '<div style="background:#f2f6fc;border:1px solid #d8e2f1;border-radius:10px;padding:20px;text-align:center;margin:0 0 18px;">'
        . '<div style="font-size:12px;letter-spacing:2px;color:#5d6b82;text-transform:uppercase;">Verification code</div>'
        . '<div style="font-size:34px;font-weight:800;letter-spacing:8px;color:#0b1f3f;margin-top:8px;">' . e($code) . '</div>'
        . '<div style="font-size:13px;color:#5d6b82;margin-top:8px;">Expires at ' . e($expiresAt) . ' (Philippine time)</div>'
        . '</div>'
        . '<p style="margin:0 0 12px;font-size:14px;line-height:1.6;">The code is valid for ' . $minutes . ' minutes and can be used only once.</p>'
        . '<p style="margin:0;font-size:14px;line-height:1.6;color:#8a2c2c;">If you did not request this code, ignore this email and consider changing your password.</p>';

    return send_mail(
        (string) $user['email'],
        (string) $user['first_name'],
        otp_subject($purpose),
        email_shell(otp_heading($purpose), $body),
        'UriosPay ' . otp_heading($purpose) . ': ' . $code . ' (expires ' . $expiresAt . ' Philippine time). '
            . 'If you did not request this code, ignore this email and consider changing your password.'
    );
}

/**
 * Warns the account owner about repeated failed sign-in attempts.
 * Never sent for a username that does not exist.
 */
function send_lockout_alert_email(array $user, int $failures, int $tier, int $seconds): bool
{
    if ((int) ($user['notify_security_email'] ?? 1) !== 1) {
        return false;
    }

    $body = '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Hello ' . e($user['first_name']) . ',</p>'
        . '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;"><strong>Failed sign-in attempts on your account</strong></p>'
        . '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">We noticed several failed sign-in attempts on your UriosPay account.</p>'
        . '<table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;background:#f7f9fd;border:1px solid #e0e7f2;border-radius:8px;font-size:14px;">'
        . '<tr><td style="padding:10px 14px;color:#5d6b82;">Date and time</td><td style="padding:10px 14px;font-weight:600;">' . e(pht(date('Y-m-d H:i:s'))) . ' (PHT)</td></tr>'
        . '<tr><td style="padding:10px 14px;color:#5d6b82;">IP address</td><td style="padding:10px 14px;font-weight:600;">' . e(client_ip()) . '</td></tr>'
        . '<tr><td style="padding:10px 14px;color:#5d6b82;">Browser or device</td><td style="padding:10px 14px;font-weight:600;">' . e(client_user_agent()) . '</td></tr>'
        . '<tr><td style="padding:10px 14px;color:#5d6b82;">Lockout length</td><td style="padding:10px 14px;font-weight:600;">' . $seconds . ' seconds</td></tr>'
        . '</table>'
        . '<p style="margin:18px 0 10px;font-size:15px;line-height:1.6;">If this was not you, reset your password now:</p>'
        . '<p style="margin:0 0 18px;"><a href="' . e(url('forgot_password.php')) . '" style="background:#0b1f3f;color:#ffffff;padding:12px 20px;border-radius:8px;text-decoration:none;font-weight:700;font-size:14px;">Reset my password</a></p>'
        . '<p style="margin:0;font-size:13px;color:#5d6b82;line-height:1.6;">If you recognise this activity, you can ignore this message.</p>';

    $sent = send_mail(
        (string) $user['email'],
        (string) $user['first_name'],
        'Sign-in alert: failed attempts on your UriosPay account',
        email_shell('Failed sign-in attempts on your account', $body),
        'Failed sign-in attempts on your UriosPay account. Time: ' . pht(date('Y-m-d H:i:s')) . ' PHT. IP: ' . client_ip()
            . '. If this was not you, reset your password now: ' . url('forgot_password.php')
    );

    if ($sent) {
        activity_log('ALERT_EMAIL_SENT', 'Lockout tier ' . $tier . ' alert emailed', (string) $user['username'], (string) $user['id_number']);
    }
    return $sent;
}

/**
 * Sends a transaction receipt e-mail (only when the owner enabled it).
 */
function send_transaction_email(array $user, string $title, string $messageHtml): bool
{
    if ((int) ($user['notify_transaction_email'] ?? 1) !== 1) {
        return false;
    }

    $body = '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Hello ' . e($user['first_name']) . ',</p>'
        . '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">' . $messageHtml . '</p>'
        . '<p style="margin:0;font-size:13px;color:#5d6b82;line-height:1.6;">You can review this in your UriosPay transaction history.</p>';

    $sent = send_mail(
        (string) $user['email'],
        (string) $user['first_name'],
        $title,
        email_shell($title, $body),
        $title . '. ' . strip_tags($messageHtml)
    );
    if ($sent) {
        activity_log('ALERT_EMAIL_SENT', 'Transaction receipt e-mailed: ' . $title, (string) $user['username'], (string) $user['id_number']);
    }
    return $sent;
}

/**
 * Sends a transaction receipt e-mail to an account when the owner enabled it.
 */
function send_transaction_email_to_user(string $idNumber, string $title, string $messageHtml): bool
{
    try {
        $stmt = db()->prepare('SELECT * FROM users WHERE id_number = :id LIMIT 1');
        $stmt->execute([':id' => $idNumber]);
        $user = $stmt->fetch();
        return $user ? send_transaction_email($user, $title, $messageHtml) : false;
    } catch (Throwable $e) {
        private_log('send_transaction_email_to_user failed: ' . $e->getMessage());
        return false;
    }
}

/** Sent after a successful password change or reset. */
function send_password_changed_email(array $user): bool
{
    if ((int) ($user['notify_security_email'] ?? 1) !== 1) {
        return false;
    }

    $body = '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Hello ' . e($user['first_name']) . ',</p>'
        . '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;"><strong>Your password was changed.</strong></p>'
        . '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">This happened on ' . e(pht(date('Y-m-d H:i:s'))) . ' (Philippine time) from IP address ' . e(client_ip()) . '.</p>'
        . '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">If you did not change it, reset your password immediately and contact the school administrator.</p>'
        . '<p style="margin:0;"><a href="' . e(url('forgot_password.php')) . '" style="background:#0b1f3f;color:#ffffff;padding:12px 20px;border-radius:8px;text-decoration:none;font-weight:700;font-size:14px;">Open password recovery</a></p>';

    $sent = send_mail(
        (string) $user['email'],
        (string) $user['first_name'],
        'Your UriosPay password was changed',
        email_shell('Your password was changed', $body),
        'Your UriosPay password was changed on ' . pht(date('Y-m-d H:i:s')) . ' PHT from IP ' . client_ip()
            . '. If this was not you, reset it now: ' . url('forgot_password.php')
    );

    if ($sent) {
        activity_log('ALERT_EMAIL_SENT', 'Password changed alert emailed', (string) $user['username'], (string) $user['id_number']);
    }
    return $sent;
}
