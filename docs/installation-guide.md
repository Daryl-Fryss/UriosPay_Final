# UriosPay Installation Guide (Windows + XAMPP)

This guide assumes the existing project at `C:\xampp\htdocs\UriosPay` and the
existing private configuration at `C:\xampp\uriospay_private\config.php`.
It does **not** ask you to create a new project folder, and it never prints a
real password or key.

## 1. Start the local server

1. Open **XAMPP Control Panel**.
2. Start **Apache** and **MySQL**.
3. Open `http://localhost/uriospay/` in Google Chrome.

If Apache or MySQL is already running, do not start a second copy.

## 2. Check the PHP version and extensions

```powershell
C:\xampp\php\php.exe -v
C:\xampp\php\php.exe -m | Select-String "gd|openssl|pdo_mysql|mbstring"
```

You need PHP 8.x, `gd` (for the image CAPTCHA), `openssl` (AES and SMTP),
`pdo_mysql` and `mbstring`.

If `gd` is missing, open `C:\xampp\php\php.ini`, find `;extension=gd`, remove the
leading semicolon, save, and restart Apache. A backup of the previous file was
kept as `php.ini.uriospay-backup` on the development machine.

## 3. Check Composer and PHPMailer

```powershell
composer --version
Test-Path C:\xampp\htdocs\UriosPay\vendor\autoload.php
```

If `vendor` is missing:

```powershell
Set-Location C:\xampp\htdocs\UriosPay
composer install
```

`composer install` reads `composer.json`/`composer.lock` and rebuilds the
`vendor` folder. Never commit `vendor`.

## 4. Preserve the private configuration

The application expects:

```
C:\xampp\uriospay_private\config.php
C:\xampp\uriospay_private\logs\
```

That folder is **outside** `htdocs`, so Apache cannot serve it. Check it exists:

```powershell
Test-Path C:\xampp\uriospay_private\config.php
```

The real file must contain the database password, Gmail App Password and a
32-byte base64 encryption key. Do not paste those values into chat, screenshots
or `config.sample.php`.

To use a different location, set the environment variable `URIOSPAY_CONFIG` to
the full path before starting Apache. Do not commit that path if it contains a
secret.

## 5. Import the database

### Option A — phpMyAdmin (recommended for the report)

1. Open `http://localhost/phpmyadmin`.
2. Click **Import** **without selecting a database**.
3. Choose `C:\xampp\htdocs\UriosPay\database\schema.sql`.
4. Click **Import**.
5. Confirm that the `uriospay` database exists with 16 tables.

### Option B — command line

```powershell
cd C:\xampp\htdocs\UriosPay
C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql
```

XAMPP's default `root` has no password on a local machine. If yours has one,
use `-p` and type it at the prompt; never put it in a file.

### Existing installation with old table names

The earlier scaffold used `auth_answers`, `otps`, `activity_log` and
`login_lockouts`. The current schema uses `security_answers`, `otp_codes`,
`activity_logs` and `login_lockouts`. The development database contained **zero
rows** in the old tables when it was upgraded, so the clean install was applied.
If your copy contains real rows, back it up first and follow
`docs/database-setup.md` section 4.

## 6. Apply least-privilege database permissions

The application user is `uriospay_app`. Create it in phpMyAdmin if it does not
exist (User accounts → Add user account; no global privileges). Then import:

```powershell
cd C:\xampp\htdocs\UriosPay
C:\xampp\mysql\bin\mysql.exe -u root uriospay < database\grants.sql
```

This grants only the operations the code needs. The audit table gets `SELECT`
and `INSERT` only. Verify:

```powershell
C:\xampp\mysql\bin\mysql.exe -u root -e "SHOW GRANTS FOR 'uriospay_app'@'localhost';"
```

## 7. Verify the database and settings

```powershell
cd C:\xampp\htdocs\UriosPay
php scripts\show_seed.php
php scripts\test_db.php
php scripts\test_schema.php
```

Expected:

- `show_seed.php`: `RESULT: all authoritative values match.`
- `test_db.php`: `0 failed, 24 passed.`
- `test_schema.php`: `0 failed, 9 passed.`

These scripts only run in the command line; a browser request returns
**Page Not Found**.

## 8. Verify Gmail SMTP

```powershell
php scripts\test_mail.php your.inbox@gmail.com
```

Expected: `SENT.` and the message arrives. If it fails, see
`docs/gmail-smtp.md`. The SMTP password is read from the private config and is
never printed.

## 9. Create the administrator account

There is no public administrator registration. Run:

```powershell
php scripts\create_admin.php
```

The script asks for the ID Number, names, birthdate, address, e-mail, username,
contact number, employee type, date hired, position, password,
and three different security questions/answers. Password entry is visible in the
terminal, so run this in a private window; it is hashed and never printed or
stored in clear text. The administrator's own wallet starts at zero; teacher
salaries are set later on the Payroll page.

The administrator then signs in through the normal username + password + e-mail
OTP flow and can open **Security Center** in the sidebar.

## 10. Register a teacher account

1. Open `http://localhost/uriospay/register.php`.
2. Fill every required field. Use an inbox you can open.
3. Tick the Privacy Notice consent.
4. Solve the image CAPTCHA.
5. Submit and enter the 6-digit code sent by e-mail.
6. After verification, the account is active with a **₱0.00** wallet. Sign in as
   the administrator, open **Payroll**, set the teacher's monthly salary, and
   credit it before demonstrating transfers or withdrawals.

## 11. Run the security monitor

```powershell
cd C:\xampp\htdocs\UriosPay
php scripts\monitor.php
```

The script scans the last 24 hours, prints a report, and writes flags to
`security_flags`. Running it twice on the same day writes no duplicate flags.

To schedule it every 15 minutes:

```powershell
schtasks /Create /TN "UriosPay Security Monitor" /SC MINUTE /MO 15 /TR "\"C:\xampp\php\php.exe\" \"C:\xampp\htdocs\UriosPay\scripts\monitor.php\"" /RU %USERNAME%
```

Run it by hand during the demonstration as well.

## 11a. Back up and restore the database

Back up (writes into `C:\xampp\uriospay_private\backups`):

```powershell
php scripts\backup.php
```

Restore (overwrites the current database; use with care):

```powershell
php scripts\restore.php C:\xampp\uriospay_private\backups\urriospay-YYYYMMDD-HHMMSS.sql --yes
```

Both scripts are CLI-only and use the local XAMPP `root` account (no password)
because the application account does not have CREATE/DROP privileges.

## 12. Switch the idle timeout

The default is the handout setting of **15 minutes**. For a quick demonstration
you may switch to **10 seconds** by editing only the private config:

```php
'app' => [
    // ...
    'idle_mode' => '15_minutes',  // default
    // 'idle_mode' => '10_seconds', // optional short demo
],
```

Log out and log in again (or restart the browser session). The server, countdown
and warning dialog all read this value. The 15-minute mode warns one minute before
expiry; the 10-second mode shows the exact short message.

## 13. Check the protected files in a browser

Each of these must show **Page Not Found** or **403**:

- `http://localhost/uriospay/php/db.php`
- `http://localhost/uriospay/scripts/monitor.php`
- `http://localhost/uriospay/database/schema.sql`
- `http://localhost/uriospay/config.sample.php`
- `http://localhost/uriospay/.git/config`

If a folder lists files, enable `AllowOverride All` for
`<Directory "C:/xampp/htdocs">` in `C:\xampp\apache\conf\httpd.conf` and restart
Apache.

## 14. Rotate any secret that was ever committed

The earlier `config.sample.php` in this workspace contained real values before
this implementation. Removing them from the current file does **not** remove
them from Git history. Before submitting:

1. Change the Gmail App Password in the Google account.
2. Change the `uriospay_app` database password.
3. Generate a new encryption key with `php scripts\generate_key.php`.
4. Put the new values only in `C:\xampp\uriospay_private\config.php`.
5. Re-encrypt existing salary/GCash values with a reviewed maintenance script
   before changing the encryption key (or reset the development database).
6. Do **not** rewrite history or force-push. Report the exposure to the project
   owner/instructor. If the institution later requires a history purge, only the
   repository owner may authorise it, with a backup and a coordinated plan.

## 15. Troubleshooting

| Symptom | Likely cause |
|---|---|
| “The application is not configured.” | Private `config.php` missing or wrong path |
| `Access denied for user 'uriospay_app'` | Wrong password in private config, or grants not applied |
| `Unknown database 'uriospay'` | `schema.sql` not imported |
| CAPTCHA image is broken | GD extension not enabled, or session not writable |
| “CAPTCHA verification failed” every time | Session cookie blocked, or the image expired after 5 minutes |
| OTP e-mail not received | SMTP issue (see `gmail-smtp.md`), or check spam |
| Login immediately says session expired | The 10-second demo mode is active; switch `idle_mode` to `15_minutes` or interact with the page |
| Chart does not draw | `js/chart.umd.min.js` missing, or CSP blocked by an edited header |
| `Page Not Found` for a real page | Wrong URL/case, or `.htaccess` blocking a file type |
