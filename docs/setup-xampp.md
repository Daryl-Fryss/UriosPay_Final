# UriosPay Setup Guide (XAMPP on Windows)

Follow the steps in order. Commands assume Windows and the default XAMPP folder `C:\xampp`.

> The scripts in this guide were tested with PHP 8.3 and MariaDB 10.11 on Linux, with a local test mail server.
> They have **not** yet been run on your XAMPP, Gmail or phpMyAdmin. Step 9 is where you prove that.

## 1. Install the tools

| Tool | Notes |
|---|---|
| XAMPP | Start **Apache** and **MySQL** in the XAMPP Control Panel |
| Git | https://git-scm.com |
| Composer | https://getcomposer.org (it finds `C:\xampp\php\php.exe` during install) |
| An inbox you can open | Gmail works. The OTP and alert emails go here. |

Open a new terminal and check:

```
C:\xampp\php\php.exe -v
git --version
composer --version
```

Tip: add `C:\xampp\php` to your Windows PATH so you can type `php` instead of the full path.

## 2. Put the project in place

```
cd C:\xampp\htdocs
mkdir uriospay
cd uriospay
git init
```

Copy the project files into `C:\xampp\htdocs\uriospay`.

The website will be at http://localhost/uriospay/

## 3. Create the private folder (outside the web root)

```
mkdir C:\xampp\uriospay_private
mkdir C:\xampp\uriospay_private\logs
copy C:\xampp\htdocs\uriospay\config.sample.php C:\xampp\uriospay_private\config.php
```

`C:\xampp\uriospay_private` is **not** inside `htdocs`, so Apache never serves it.

The program looks for `config.php` in `<folder above htdocs>\uriospay_private\`.
To use another place, set the environment variable `URIOSPAY_CONFIG` to the full file path.

## 4. Create the encryption key

```
php scripts\generate_key.php
```

Copy the printed text into `encryption_key_base64` in `C:\xampp\uriospay_private\config.php`.
Do not paste it anywhere else.

## 5. Create the database

1. Open http://localhost/phpmyadmin
2. Click **Import** (top menu, with no database selected).
3. Choose `database\schema.sql`, then **Import**.
4. Import `database\schema_security.sql` the same way.

If phpMyAdmin complains about the trigger section, run it from the terminal instead:

```
C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root < database\schema_security.sql
```

(XAMPP's default `root` has no password.)

## 6. Create the limited database user

In phpMyAdmin: **User accounts > Add user account**

| Field | Value |
|---|---|
| User name | `uriospay_app` |
| Host name | Local (`localhost`) |
| Password | a strong password you choose |
| Create database with same name / Grant all privileges | leave **unchecked** |
| Global privileges | tick **nothing** |

Then import `database\grants.sql`.

Put the same password in `C:\xampp\uriospay_private\config.php` under `db` > `pass`.

Why not use `root`? A limited user cannot change or delete audit-log rows, even if the code has a bug.

## 7. Set up email

Install PHPMailer inside the project folder:

```
cd C:\xampp\htdocs\uriospay
composer require phpmailer/phpmailer
```

This creates `composer.json` and `composer.lock` (commit both) and a `vendor` folder (never committed).

**Option A: Gmail**
1. Turn on 2-Step Verification for the Google account.
2. Create an **App Password** (Google Account > Security > App passwords).
3. In `config.php` under `smtp`:

| Key | Value |
|---|---|
| host | `smtp.gmail.com` |
| port | `587` |
| encryption | `tls` |
| username | your Gmail address |
| password | the 16-character App Password |
| from_email | your Gmail address |

**Option B: Mailpit** (only if your instructor approved it): host `127.0.0.1`, port `1025`, encryption `none`, empty username and password.

## 8. Fix paths in config.php

Under `app`, set `log_dir` to `C:/xampp/uriospay_private/logs` (forward slashes are fine on Windows).

## 9. Run the checks

From `C:\xampp\htdocs\uriospay`:

```
php scripts\show_seed.php
php scripts\test_db.php
php scripts\test_schema.php
php scripts\test_mail.php your.inbox@gmail.com
```

| Script | What a good result looks like |
|---|---|
| `show_seed.php` | `RESULT: all values match the seed table.` |
| `test_db.php` | `RESULT: all required checks passed.` and two PASS lines about the audit log |
| `test_schema.php` | `RESULT: all schema rules behave as expected.` |
| `test_mail.php` | `SENT.` and the email arrives in your inbox |

Take a screenshot of the received email. It is your Checkpoint 1 evidence.

## 10. Check the folder protection

Open these in a browser. Each one should say **Page Not Found**:

- http://localhost/uriospay/php/db.php
- http://localhost/uriospay/scripts/test_db.php
- http://localhost/uriospay/database/schema.sql
- http://localhost/uriospay/.git/config
- http://localhost/uriospay/css/ (a folder, so no file list)

If you see a file list or file contents, Apache is ignoring `.htaccess`. Open `C:\xampp\apache\conf\httpd.conf`, find `<Directory "C:/xampp/htdocs">` and make sure it says `AllowOverride All`, then restart Apache.

## Troubleshooting

| Problem | Likely cause |
|---|---|
| `Config file not found. Expected: ...` | `config.php` is not at the path shown. Check step 3. |
| `Access denied for user 'uriospay_app'` | Wrong password in `config.php`, or `grants.sql` was not imported |
| `Unknown database 'uriospay'` | `schema.sql` was not imported |
| `Table missing` | Import `schema_security.sql` |
| `PHPMailer is not installed` | Run `composer require phpmailer/phpmailer` in the project folder |
| `SMTP Error: Could not authenticate` | Use a Gmail App Password, not your normal password |
| `Could not connect to SMTP host` | Wrong host or port, or a firewall is blocking port 587 |
| `could not find driver` | In `C:\xampp\php\php.ini` make sure `extension=pdo_mysql` has no `;` in front, then restart Apache |
