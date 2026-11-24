# Gmail SMTP Configuration Guide

UriosPay uses the existing Gmail SMTP account through PHPMailer. The credentials
live only in `C:\xampp\uriospay_private\config.php`, outside the web root.

> **Never** put the Gmail address, App Password or any real credential in
> `config.sample.php`, a screenshot, the README, a commit or this document.

## 1. How Gmail SMTP is used

| Message | Trigger | Contains |
|---|---|---|
| Registration OTP | Immediately after registration is saved | 6-digit code, 5-minute expiry, warning line |
| Log-in OTP | After the correct username/password | 6-digit code, 5-minute expiry, warning line |
| Password reset OTP | After the correct security answer | 6-digit code, 5-minute expiry, warning line |
| Lockout alert | At lockout tiers 1, 2 and 3 (once per tier) | Failure count, Philippine time, IP, browser, reset link |
| Password-changed alert | After a successful change/reset | Time, IP, reset link |

No e-mail contains a password, authentication answer, wallet balance or
encryption key. The OTP e-mail contains the code because that is the purpose,
and it never contains an auto-login link.

## 2. Create a Gmail App Password

1. Sign in to the Google account that will send UriosPay mail.
2. Turn on **2-Step Verification** (Google Account → Security).
3. Open **App passwords** (Google Account → Security → 2-Step Verification →
   App passwords).
4. Create an app password for “Mail” / “Windows Computer”.
5. Copy the 16-character password. Google shows it once.

A normal Gmail password will not work with SMTP once 2-Step Verification is on.

## 3. Configure the private file

Edit **only** `C:\xampp\uriospay_private\config.php`:

```php
'smtp' => [
    'host'       => 'smtp.gmail.com',
    'port'       => 587,
    'encryption' => 'tls',
    'username'   => 'your.account@gmail.com',
    'password'   => 'the 16-character app password',
    'from_email' => 'your.account@gmail.com',
    'from_name'  => 'UriosPay',
],
```

- `587` + `tls` is the normal Gmail submission port.
- `465` + `ssl` also works if port 587 is blocked.
- `from_email` should normally be the same Gmail account; Gmail rejects some
  spoofed sender addresses.
- Do not add quotes you do not need; keep the file valid PHP.

The sample file contains placeholders only:

```php
'password' => 'CHANGE_ME_GMAIL_APP_PASSWORD',
```

## 4. Test without exposing the password

```powershell
cd C:\xampp\htdocs\UriosPay
php scripts\test_mail.php your.inbox@gmail.com
```

Expected output:

```
Sending a test message to your.inbox@gmail.com ...
SENT. Check the inbox (and the spam folder).
```

The script reads the password from the private config and never prints it.
Technical failures go to `C:\xampp\uriospay_private\logs\error.log`, without the
password.

## 5. Troubleshooting

| Error | Meaning | Fix |
|---|---|---|
| `Could not authenticate` | Wrong username/password or normal password used | Use the 16-character App Password; confirm 2-Step Verification |
| `Could not connect to SMTP host` | Network/port blocked or wrong host | Try port 465 with `ssl`; check firewall/VPN |
| `SMTP connect() failed` | TLS negotiation/network issue | Confirm `openssl` is enabled; try another network |
| `From address not allowed` | Gmail rejected the sender | Set `from_email` to the authenticated Gmail address |
| Message in spam | New sender / content | Mark “not spam”; check SPF/DKIM in a real deployment |
| `PHPMailer is not installed` | `vendor/autoload.php` missing | Run `composer install` in the project folder |
| Code never arrives but no error | Wrong recipient or Gmail delay | Check spam, verify the account e-mail, resend after 60 s |

## 6. Rate limits and abuse

Gmail has daily sending limits. UriosPay adds its own limits:

- one code per purpose per 60 seconds,
- at most four codes (first + 3 resends) per 15 minutes,
- three wrong entries cancel a code,
- codes expire after 5 minutes,
- alert e-mails are sent once per lockout tier, not once per attempt.

A failed send is logged as `OTP_SEND_FAILED`; the code is not shown to the user
as a fallback.

## 7. If the password was ever committed

Rotate it immediately:

1. Revoke the old App Password in Google Account → Security → App passwords.
2. Create a new one.
3. Put it only in the private config.
4. Do **not** rewrite history or force-push. Report the exposure to the project
   owner/instructor; the repository owner must decide any remediation.
5. Re-run `php scripts\test_mail.php` and one full registration to confirm.

Deleting the text in a new commit does not remove it from history.
