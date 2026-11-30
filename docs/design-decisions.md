# UriosPay Design Decisions

**Project:** UriosPay — Teacher Salary Wallet and Transaction Monitoring System
**Course:** IT 107 Information Assurance and Security 1
**Implementation:** PHP 8.2, MySQL/MariaDB, Apache (XAMPP), PHPMailer

This document records every design choice, including every “Your call” box in the
student handout. The code and this document must be changed together if a choice
changes.

> **Requirement conflict noted before implementation.** The handout's seed
> formulas (Section 2.2) would produce different limits from the updated
> authoritative values supplied for this project (for example 17 versus 20 for
> the maximum username length, 9 versus 8 for the minimum password length, and
> 18/36/72 versus 15/30/60 seconds for lockouts). The updated authoritative
> values supersede the older draft values. The same applies to the three
> authentication questions: the handout fixes three by seed, while the updated
> requirement says the user must choose exactly three different questions from
> the handout's Section 5 bank. This implementation follows the updated
> requirement and still uses only the handout's eight questions.

## 1. Password hashing: bcrypt, cost 12

Passwords are hashed with PHP `password_hash($password, PASSWORD_BCRYPT, ['cost' => 12])`
and checked with `password_verify()`. bcrypt is deliberately slow, includes a
random salt in every hash, and is available on every XAMPP installation without
extra extensions. The cost can be raised later with `password_needs_rehash()`.
bcrypt only reads the first 72 bytes, so the server rejects passwords longer
than 72 bytes instead of silently truncating them. Passwords are never encrypted,
logged, e-mailed or placed in a URL.

## 2. Weak vs Strong

Strength is decided on the server and mirrored in JavaScript for live feedback.
A password is accepted only when it is **Strong**, meaning it contains:

- at least one **uppercase** letter,
- at least one **lowercase** letter,
- at least one **number**, and
- at least one **special character**,

and it is **not** on the common-password list, is not one character repeated,
is at least 8 characters, and does not contain the username, first name or
family name (4+ letters, case-insensitive). If any character class is missing,
the password is shown as **Weak** and is refused with a message naming the
requirement. This replaces the earlier three-tier Weak/Medium/Strong scale with
a single strong-password rule.

## 3. Authentication answers are hashed, not stored as text

Answers are compared, never displayed, so a one-way hash is the correct tool.
The server trims, lowercases and then bcrypt-hashes each answer. A stolen
database therefore does not reveal a teacher's childhood pet, school or street —
information that could be reused to attack other accounts. Answers are never
included in HTML, JavaScript, JSON, error messages or logs. Answers are limited
to letters and spaces, 2–50 characters, with no double spaces.

## 4. A failed CAPTCHA does not count as a failed log-in

A failed CAPTCHA means the password was never checked, so it is not an
authentication failure. If it counted, an attacker could lock any teacher's
account by submitting wrong CAPTCHAs on purpose. Shared school networks would
also punish one user's typing mistakes across an entire office. The failure is
still written to the audit log as `CAPTCHA_FAILED`. Account lockout and IP
blocking therefore reflect real credential failures only.

## 5. Disabling the Back button is not enough

JavaScript cannot honestly disable Chrome's Back button, and hiding a page is
not access control. UriosPay instead checks the session and role on the server
for every protected page and API call, sends `Cache-Control: no-store`, destroys
the session on log-out and on idle expiry, and reloads a page restored from the
browser's back/forward cache (`pageshow` with `persisted`). The browser may still
show a cached-looking frame for a moment, but the next request is refused. The
protection is server-side authorization, not a disabled button.

## 6. How a verified user reaches Change Password

After a correct security answer, `forgot_password.php` stores
`reset_stage = 'otp'`, the target user ID and the reset questions in the session.
After the correct reset OTP, `verify_otp.php` sets `reset_verified = true` and
`reset_verified_at`. `change_password.php?mode=reset` refuses to render unless
both markers exist, the user ID belongs to the recovery session, and the marker
is less than 10 minutes old. The OTP is single-use and the markers are deleted
after a successful change, so reloading or pressing Back cannot replay it.
Typing the Change Password URL directly redirects to Forgot Password.

## 7. The application database account cannot delete log rows

No. `database/grants.sql` gives `uriospay_app` only `SELECT` and `INSERT` on
`activity_logs`. The schema also installs `BEFORE UPDATE` and `BEFORE DELETE`
triggers that raise an SQL error. Two independent controls mean a bug or a
compromised application account cannot rewrite the evidence trail. An
administrator can read the log but cannot edit or clear it from the dashboard.

## 8. Scheduling the monitoring script every 15 minutes

`scripts/monitor.php` is CLI-only. On Windows, create a Task Scheduler task:

```
schtasks /Create /TN "UriosPay Security Monitor" /SC MINUTE /MO 15 /TR "\"C:\xampp\php\php.exe\" \"C:\xampp\htdocs\UriosPay\scripts\monitor.php\"" /RU %USERNAME%
```

The task must run as the Windows user who can read the private configuration.
`security_flags` prevents duplicate flags for the same pattern, target and day,
so a 15-minute schedule does not create noise. The script is also run by hand
during the demonstration. On Linux/cron the equivalent is:
`*/15 * * * * /usr/bin/php /var/www/uriospay/scripts/monitor.php`.

## 9. A JavaScript file cannot be truly hidden

A browser loads `js/app.js` with a `<script>` tag using exactly the same HTTP
request as a visitor who types the address. If the server denied the direct
request, the page itself would break. UriosPay blocks directory listings and
serves only the files pages need, but this is hygiene, not secrecy. Real
protection lives in server-side authorization, prepared statements, output
escaping, CSRF tokens and validation — never in hiding client-side code.

## 10. Hashing versus encryption

A hash is one-way: the server can only compare a supplied value with it. This is
right for passwords, authentication answers and OTP codes. Encryption is
reversible with the key: this is right for the monthly salary and the linked
GCash number, because the owner must see them again. UriosPay uses bcrypt for
the first group and AES-256-GCM for the second.

## 11. CAPTCHA: own PHP GD image

The handout permits Google reCAPTCHA v2 or an own image CAPTCHA. UriosPay draws
its own six-character image with GD, noise lines and dots, stores only a keyed
hash in the session, compares case-insensitively on the server, expires it after
five minutes, and uses it up after every check. This needs no third-party
account, works on a restricted lab network, sends no visitor data to Google, and
can be tested reliably. It is one layer among several; it is not the only bot
defence.

## 12. ID Number, age and names

ID Number is the primary key and must be `xxxx-xxxx`. Age is calculated on the
server from the birthdate; the read-only Age input is only a convenience. A
future birthdate or an age below 18 is refused. Names follow every handout rule;
the Name Extension is the one deliberate exception because the handout itself
allows `Jr.`, `Sr.` and Roman numerals such as `III`, which would otherwise fail
the “no three identical letters” and Title Case rules.

## 13. Progressive lockout: counter continues after a lockout

The tiers are 3 failures → 15 seconds, 6 → 30 seconds and 9 → 60 seconds, with
further failures at multiples of three kept at the 60-second tier. The handout
resets the counter only after a successful log-in, so the counter is not reset
when a lockout expires. This prevents an attacker from waiting 15 seconds and
starting again with a clean three attempts. A successful log-in deletes the
lockout row. The state lives in `login_lockouts`, not in a cookie, so reloading
or clearing cookies changes nothing.

## 14. IP blocking counts credential failures only

The global rule is 10 failed password attempts in 10 minutes from one IP across
any usernames. The count comes from `login_attempts`, the same table that records
each password check, and is not based on a forwarded header. `REMOTE_ADDR` is
used because it is set by Apache from the TCP connection; `X-Forwarded-For` is
ignored unless a trusted proxy is explicitly configured later. Wrong security
answers count because they are credential failures. A wrong CAPTCHA does not.
OTP failures are monitored separately (pattern 3), not folded into this count.

## 15. OTP resend counting

The first code is the original send; up to three further codes are allowed in a
rolling 15-minute window (four rows maximum). The cooldown is 60 seconds from
the newest row. A new code cancels every previous active code for that purpose.
The counts come from the database, so clearing the browser does not reset them.

## 16. Idle timeout: 15 seconds for users, 15 minutes for administrators

Normal teacher/staff accounts use a server-enforced **15-second** inactivity
timeout. Administrator accounts use **15 minutes** so an administrator is not
signed out while reviewing payroll or monitoring records. The timeout is stored
per user in `users.session_timeout_seconds`; `NULL` means the 15-second default,
and an administrator can set 15 seconds, 1 minute, 5 minutes, 15 minutes, or
“No automatic timeout” from the Accounts page. The server updates `last_activity`
on real page requests and on activity pings. Automatic dashboard refreshes are
deliberately excluded (`URIOSPAY_NO_ACTIVITY_TOUCH`) so a background tab cannot
keep a session alive. Cross-tab activity is shared through `localStorage`, but
only user input sends a ping. Mouse movement alone does not reset the timer, and
returning to a hidden tab does not reset it; if the timeout passed while the tab
was hidden, the page expires immediately.

## 17. Payroll administrator and salary credits

This is a prototype and no bank or GCash API is contacted. Registration no
longer asks the employee for a salary. The account is created with a zero salary
and a zero wallet. The payroll administrator uses the **Payroll** page to set a
teacher's monthly salary and to post one salary credit for the current month.
The salary credit is recorded in `transactions` and `salary_history`, and the
employee receives a notification. The interface presents the result as the
normal salary credit; this document records that no bank or GCash service is
contacted.

A second credit for the same employee and month is refused, and the user cannot
change their own salary. The monthly salary remains encrypted at rest with
AES-256-GCM. The employee sees the amount in their profile and salary history but
can never edit it.

## 18. Authentication questions: user chooses three

The updated requirement allows the user to choose exactly three different
questions from the handout bank. The server checks that all three IDs exist in
`security_questions`, are different, and that every answer is present and valid.
The database also has a unique key on `(id_number, question_id)`. The older
handout seed method of fixing Q2/Q5/Q7 is not used because it conflicts with the
updated authoritative requirement. The project is for the high school
department, so the wording of Q2, Q5 and Q7 now refers to high school
(`best friend in high school`, `Grade 7`, `name of your high school`); the
question IDs and answer hashes are unchanged.

## 19. Administrator accounts

There is no administrator registration page. `scripts/create_admin.php` is a
CLI-only setup script that validates every field, hashes the password, stores
three hashed answers, creates an empty wallet and writes an `ADMIN_CREATED` audit
event. It never prints the password. The administrator then signs in through the
same password + e-mail OTP flow. The security centre is read-only; the separate
**Payroll** page is the only place where salaries are set and credited.

## 20. Error messages and username enumeration

Log-in and Forgot Password use the same messages whether or not an account
exists. The only exception is after a correct password, when the site may tell a
pending user to verify their e-mail; at that point the person already knows the
credentials, so no new information leaks. Field errors name the actual mistake
and appear under the field, never in one generic list.

## 21. Why the CSP allows inline style attributes

The application sends `style-src 'self'`, so authored pages cannot use `<style>`
blocks or inline CSS. It adds `style-src-attr 'unsafe-inline'` because Chart.js
sets a few sizing style attributes on its own `<canvas>` at runtime. The browser
page templates contain **no** `style` attributes (verified by a project search);
email templates do use inline styles because e-mail clients require them, but
they are not web pages. Scripts remain restricted to `'self'`, so the important
code-injection control is unchanged.

## 22. Why some response headers appear twice

Apache's `.htaccess` sends baseline security headers for static files, and PHP
sends the full policy (including CSP) for every dynamic page. Identical duplicate
headers are harmless; the values agree. Removing the static baseline would leave
CSS/JS responses without `nosniff`, so both layers are kept deliberately.

## 23. Encryption key management

The AES-256-GCM key is 32 random bytes, base64-encoded in the private
`config.php` outside the web root. It is never hardcoded in project files or
committed. A 12-byte random IV and 16-byte authentication tag are stored with
each value as `base64(iv | tag | ciphertext)`. If the key is lost, encrypted
salaries, GCash numbers and withdrawal details cannot be recovered; the
documented recovery path is to restore the key from the school's secure backup. Rotating the key requires a
maintenance script that decrypts with the old key and re-encrypts with the new
one; that script is not part of the student prototype and would be written and
reviewed before any production use.
