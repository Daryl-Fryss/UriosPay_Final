# GitHub Commit and Push Guide

**Existing repository:** https://github.com/Daryl-Fryss/UriosPay_Final.git

> **Check the remote first.** The project brief mentions
> `https://github.com/Daryl-Fryss/UriosPay_F.git`, but this working copy's
> `origin` is currently `https://github.com/Daryl-Fryss/UriosPay_Final.git`.
> Do not silently replace it. Run `git remote -v`, confirm which repository
> your instructor expects, and only then decide whether to change it.

## 1. Golden rules

- Never commit `config.php`, an App Password, a database password or an
  encryption key.
- Never force-push or delete existing commits.
- Make each commit about one feature or one document set.
- Commit only after the listed test has been run.
- Do not invent a commit hash. `git rev-parse HEAD` gives the **local** hash;
  confirm the push before submitting it.
- The 16 older scaffold commits are preserved. The 40 commits below are the
  implementation plan for the work now in the working tree.

## 2. Beginner commands

```powershell
cd C:\xampp\htdocs\UriosPay

# What is changed?
git status

# Which branch am I on?
git branch --show-current

# What are the recent commits?
git log --oneline --decorate -10

# Which remote is configured?
git remote -v

# Stage ONLY the files for this commit
git add path\to\file.php path\to\other.css

# Review exactly what will be committed
git diff --cached

# Commit
git commit -m "feat: describe the change"

# Push the current branch
git push

# Did the push succeed? (nothing listed means everything is pushed)
git log origin/main..HEAD --oneline

# Latest LOCAL commit hash
git rev-parse HEAD

# Show the latest commit and its files
git log -1 --stat
```

`git rev-parse HEAD` returns the hash of your latest **local** commit. It does
not prove the commit reached GitHub. Check `git log origin/main..HEAD --oneline`
(empty output = pushed) and open the repository's Commits page before submitting
the hash.

## 3. Commit plan

### Week 1 — planning and setup

| # | Message | Files / feature | Test before committing | Screenshot |
|---:|---|---|---|---|
| 1 | `docs: record authoritative project scope and settings` | `docs/system-scope.md`, `docs/seed-settings.md`, `docs/requirements-checklist.md` | `php scripts\show_seed.php` | Week 1 settings table |
| 2 | `security: add safe configuration template outside web root` | `config.sample.php`, `.gitignore`, `.htaccess` | `config.sample.php` opens as 403 in browser | Week 1 protected file |
| 3 | `feat: add complete UriosPay database schema` | `database/schema.sql` | Import, then `php scripts\test_db.php` | Week 1 tables in phpMyAdmin |
| 4 | `security: make audit log append-only with triggers` | schema triggers, `database/grants.sql` | Update/delete on `activity_logs` fails | Week 1 trigger result |
| 5 | `security: apply least-privilege database permissions` | `database/grants.sql` | `SHOW GRANTS` shows SELECT/INSERT only on log | Week 1 grants |
| 6 | `test: add database and schema verification scripts` | `scripts/test_db.php`, `scripts/test_schema.php`, `scripts/show_seed.php` | Both report 0 failed | Week 1 terminal |
| 7 | `style: add navy and gold design system` | `css/style.css`, `images/logo.png`, `images/favicon.png`, `images/campus.jpg` | Page loads, no missing assets | Week 1 landing page |
| 8 | `feat: add shared bootstrap, layout and security headers` | `php/bootstrap.php`, `php/layout.php`, `php/helpers.php`, `php/auth.php` | Response headers include CSP/nosniff/DENY | Week 1 network tab |

### Week 2 — registration and verification

| # | Message | Files / feature | Test before committing | Screenshot |
|---:|---|---|---|---|
| 9 | `feat: add public home and privacy notice` | `index.php`, `privacy.php` | Both pages and footer load | Week 2 home/privacy |
| 10 | `feat: build registration form with all required fields` | `register.php`, `php/validation.php` | Form renders on desktop/mobile | Week 2 registration form |
| 11 | `feat: validate every registration field on the server` | `php/validation.php`, `register.php` | Bad names/ID/e-mail produce exact messages | Week 2 validation error |
| 12 | `security: hash authentication answers before storage` | `php/crypto.php`, `php/validation.php` | DB shows only `$2y$` hashes | Week 2 answers table |
| 13 | `feat: add server-verified image CAPTCHA` | `php/captcha.php`, `captcha.php`, `js/app.js` | Missing/wrong CAPTCHA refused | Week 2 CAPTCHA |
| 14 | `feat: add e-mail OTP templates and PHPMailer sender` | `php/mailer.php`, `php/otp_service.php` | `php scripts\test_mail.php` sends | Week 2 e-mail |
| 15 | `feat: implement registration OTP verification` | `verify_otp.php` | Correct code activates; direct URL redirects | Week 2 OTP page |
| 16 | `security: add honeypot and silent bot refusal` | `register.php`, `php/activity.php` | Filled hidden field creates no account | Week 2 honeypot log |
| 17 | `test: verify registration and OTP rules` | `docs/security-testing.md` | Test table updated with real results | Week 2 terminal |

### Week 3 — authentication security

| # | Message | Files / feature | Test before committing | Screenshot |
|---:|---|---|---|---|
| 18 | `feat: implement two-step login with e-mail OTP` | `login.php`, `php/auth.php` | Correct password goes to OTP, not dashboard | Week 3 login + OTP |
| 19 | `security: add progressive account lockout` | `php/lockout.php`, `login.php` | 3/6/9 failures show 15/30/60 s countdown | Week 3 lockout |
| 20 | `security: add global per-IP blocking` | `php/lockout.php`, `login_attempts`, `ip_blocks` | 10 failures across usernames block the IP | Week 3 IP block |
| 21 | `security: harden sessions and regenerate IDs` | `php/auth.php`, `php/bootstrap.php` | New ID after login; old cookie invalid | Week 3 cookie change |
| 22 | `feat: add idle timeout countdown and per-user override` | `js/session-timer.js`, `php/seed_settings.php`, `admin/accounts.php` | 15 s users / 15 min admin; admin can override | Week 3 expired message |
| 23 | `feat: send lockout and password-change alert e-mails` | `php/mailer.php`, `php/lockout.php` | Alert arrives with time/IP/browser | Week 3 alert e-mail |
| 24 | `security: log authentication and security events` | `php/activity.php`, pages | Events visible in `activity_logs` | Week 3 log rows |
| 25 | `feat: add authenticated dashboard and navigation shell` | `dashboard.php`, `php/layout.php` | Sidebar/topbar responsive; countdown runs | Week 3 dashboard |
| 26 | `test: verify lockout and IP thresholds` | `docs/security-testing.md` | Real results recorded | Week 3 terminal |

### Week 4 — recovery, monitoring and integration

| # | Message | Files / feature | Test before committing | Screenshot |
|---:|---|---|---|---|
| 27 | `feat: implement secure password recovery` | `forgot_password.php`, `verify_otp.php` | Known user sees own 3 questions; unknown sees decoys | Week 4 forgot step |
| 28 | `security: enforce last-three password history` | `change_password.php`, `password_history` | Current password reuse refused | Week 4 reuse error |
| 29 | `feat: add change password page and security alert` | `change_password.php`, `php/mailer.php` | Success, mismatch and wrong-current messages | Week 4 change password |
| 30 | `feat: add wallet and salary history` | `wallet.php`, `salary.php`, `php/wallet_service.php` | Balance and salary rows only for owner | Week 4 wallet/salary |
| 31 | `feat: add GCash linking and reviewed transfers` | `transfer.php`, `wallet.php` | Review → confirm; insufficient/duplicate refused | Week 4 transfer review |
| 32 | `feat: add withdrawal requests and transaction history` | `withdraw.php`, `history.php` | Amount held; filters/pagination work | Week 4 withdrawal/history |
| 33 | `feat: add notifications, profile and settings` | `notifications.php`, `profile.php`, `settings.php` | Mark read, profile update, notification preference | Week 4 notifications/profile |
| 34 | `feat: add administrator security centre and payroll` | `admin/dashboard.php`, `admin/payroll.php`, `php/admin_data.php` | Admin 200; teacher 403; salary set/credit works | Week 4 admin dashboard |
| 35 | `feat: add JSON endpoint with 60-second refresh` | `api/admin_dashboard.php`, `js/admin-dashboard.js`, `js/chart.umd.min.js` | Chart and table update; logged-out returns 401 | Week 4 chart |
| 36 | `feat: add CLI security monitoring script` | `scripts/monitor.php` | Four patterns, second run 0 new | Week 4 monitor report |
| 37 | `feat: add secure administrator setup script` | `scripts/create_admin.php` | Creates admin, no password printed | Week 4 admin creation |
| 38 | `docs: add threat model, privacy note and error mapping` | `docs/threat-model.md`, `docs/privacy-note.md`, `docs/error-message-mapping.md` | Documents match code messages | Week 4 docs |
| 39 | `docs: add installation, database and SMTP guides` | `docs/installation-guide.md`, `docs/database-setup.md`, `docs/gmail-smtp.md` | Commands followed successfully | Week 4 setup |
| 40 | `docs: add journals, screenshot guide and demo guide` | `docs/journals/*.md`, `docs/screenshot-guide.md`, `docs/demo-guide.md`, `README.md` | Documents exist and are honest | Week 4 final |

## 4. Exact commands for each commit

Use this pattern, replacing the paths and message with the row above.

```powershell
# Commit 1
git add docs/system-scope.md docs/seed-settings.md docs/requirements-checklist.md
git diff --cached
git commit -m "docs: record authoritative project scope and settings"

# Commit 2
git add config.sample.php .gitignore .htaccess
git commit -m "security: add safe configuration template outside web root"

# Commit 3
git add database/schema.sql
git commit -m "feat: add complete UriosPay database schema"

# Commit 4
git add database/schema.sql database/grants.sql
git commit -m "security: make audit log append-only with triggers"

# Commit 5
git add database/grants.sql
git commit -m "security: apply least-privilege database permissions"

# Commit 6
git add scripts/test_db.php scripts/test_schema.php scripts/show_seed.php scripts/test_mail.php scripts/generate_key.php
git commit -m "test: add database and schema verification scripts"

# Commit 7
git add css/style.css images/logo.png images/favicon.png images/campus.jpg
git commit -m "style: add navy and gold design system"

# Commit 8
git add php/bootstrap.php php/layout.php php/helpers.php php/auth.php php/error_logger.php php/config_loader.php php/db.php php/seed_settings.php
git commit -m "feat: add shared bootstrap, layout and security headers"

# Commit 9
git add index.php privacy.php
git commit -m "feat: add public home and privacy notice"

# Commit 10
git add register.php php/validation.php js/validation.js
git commit -m "feat: build registration form with all required fields"

# Commit 11
git add php/validation.php register.php
git commit -m "feat: validate every registration field on the server"

# Commit 12
git add php/crypto.php php/validation.php
git commit -m "security: hash authentication answers before storage"

# Commit 13
git add php/captcha.php captcha.php js/app.js
git commit -m "feat: add server-verified image CAPTCHA"

# Commit 14
git add php/mailer.php php/otp_service.php
git commit -m "feat: add e-mail OTP templates and PHPMailer sender"

# Commit 15
git add verify_otp.php
git commit -m "feat: implement registration OTP verification"

# Commit 16
git add register.php php/activity.php
git commit -m "security: add honeypot and silent bot refusal"

# Commit 17
git add docs/security-testing.md
git commit -m "test: verify registration and OTP rules"

# Commit 18
git add login.php php/auth.php
git commit -m "feat: implement two-step login with e-mail OTP"

# Commit 19
git add php/lockout.php login.php php/seed_settings.php
git commit -m "security: add progressive account lockout"

# Commit 20
git add php/lockout.php database/schema.sql database/grants.sql
git commit -m "security: add global per-IP blocking"

# Commit 21
git add php/auth.php php/bootstrap.php
git commit -m "security: harden sessions and regenerate IDs"

# Commit 22
git add js/session-timer.js php/seed_settings.php php/layout.php
git commit -m "feat: add idle timeout countdown and mode switch"

# Commit 23
git add php/mailer.php php/lockout.php change_password.php
git commit -m "feat: send lockout and password-change alert e-mails"

# Commit 24
git add php/activity.php php/bootstrap.php
git commit -m "security: log authentication and security events"

# Commit 25
git add dashboard.php php/layout.php css/style.css
git commit -m "feat: add authenticated dashboard and navigation shell"

# Commit 26
git add docs/security-testing.md
git commit -m "test: verify lockout and IP thresholds"

# Commit 27
git add forgot_password.php verify_otp.php
git commit -m "feat: implement secure password recovery"

# Commit 28
git add change_password.php database/schema.sql
git commit -m "security: enforce last-three password history"

# Commit 29
git add change_password.php php/mailer.php
git commit -m "feat: add change password page and security alert"

# Commit 30
git add wallet.php salary.php php/wallet_service.php
git commit -m "feat: add wallet and salary history"

# Commit 31
git add transfer.php wallet.php php/wallet_service.php
git commit -m "feat: add GCash linking and reviewed transfers"

# Commit 32
git add withdraw.php history.php php/wallet_service.php
git commit -m "feat: add withdrawal requests and transaction history"

# Commit 33
git add notifications.php profile.php settings.php php/notifications_service.php
git commit -m "feat: add notifications, profile and settings"

# Commit 34
git add admin/dashboard.php admin/payroll.php php/admin_data.php
git commit -m "feat: add administrator security centre and payroll"

# Commit 35
git add api/admin_dashboard.php js/admin-dashboard.js js/chart.umd.min.js
git commit -m "feat: add JSON endpoint with 60-second refresh"

# Commit 36
git add scripts/monitor.php
git commit -m "feat: add CLI security monitoring script"

# Commit 37
git add scripts/create_admin.php
git commit -m "feat: add secure administrator setup script"

# Commit 38
git add docs/threat-model.md docs/privacy-note.md docs/error-message-mapping.md
git commit -m "docs: add threat model, privacy note and error mapping"

# Commit 39
git add docs/installation-guide.md docs/database-setup.md docs/gmail-smtp.md
git commit -m "docs: add installation, database and SMTP guides"

# Commit 40
git add docs/journals/week-1.md docs/journals/week-2.md docs/journals/week-3.md docs/journals/week-4.md docs/screenshot-guide.md docs/demo-guide.md README.md
git commit -m "docs: add journals, screenshot guide and demo guide"
```

After each commit, push:

```powershell
git push
git log origin/main..HEAD --oneline
```

If `git push` complains about no upstream, use:

```powershell
git push -u origin main
```

## 5. Verify the real hash after pushing

```powershell
git rev-parse HEAD
git log -1 --format="%H %s"
git log origin/main..HEAD --oneline
```

The third command should print **nothing**. Open
`https://github.com/<owner>/<repo>/commits/main` and confirm the same message
and hash. Only then write the hash in the submission.

## 6. If you need to change the remote

Do this only after confirming with the instructor/project owner:

```powershell
git remote -v
git remote set-url origin https://github.com/Daryl-Fryss/UriosPay_F.git
git remote -v
git fetch origin
git status
```

Never run `git push --force`, `git reset --hard` on a shared branch, or delete
the existing repository.

## 7. What NOT to commit

- `C:\xampp\uriospay_private\config.php` (outside the repo anyway)
- `vendor/` (rebuild with `composer install`)
- `*.log`
- screenshots containing a real e-mail address, password, OTP or key
- database dumps containing real personal data
- any `.env` file

Before the first push, search the staged diff:

```powershell
git diff --cached | Select-String -Pattern "password|secret|api[_-]?key|BEGIN PRIVATE"
```

A match is not automatically a secret (the word “password” appears in labels),
but investigate every match before committing.

## 8. Appendix — commit the finished working tree without empty commits

The 40-row plan above describes incremental development. If the implementation
is already finished (as in this workspace), following it literally can produce
**empty commits**, because files such as `schema.sql`, `grants.sql` and
`validation.php` would appear in more than one step. Empty commits are not
acceptable.

Use this appendix instead. It gives every file exactly one home, so every commit
has real content. Run each command, then check `git status`; never commit when
nothing is staged.

```powershell
# W0-01
git add -A -- css/.gitkeep js/.gitkeep images/.gitkeep images/logo.svg images/favicon.svg images/campus.svg database/schema_security.sql docs/seed-table.md docs/setup-xampp.md docs/development-journal.md
git commit -m "chore: remove superseded scaffold files and placeholders"

# W1-01
git add config.sample.php .gitignore .htaccess
git commit -m "security: add safe configuration template and web protections"

# W1-02
git add database/schema.sql
git commit -m "feat: add complete database schema with constraints and indexes"

# W1-03
git add database/grants.sql
git commit -m "security: add least-privilege database permissions"

# W1-04
git add scripts/test_db.php scripts/test_schema.php scripts/show_seed.php scripts/test_mail.php scripts/generate_key.php
git commit -m "test: add database, schema, settings and SMTP checks"

# W1-05
git add php/config_loader.php php/db.php php/error_logger.php php/seed_settings.php
git commit -m "feat: add configuration loader, database and authoritative settings"

# W1-06
git add php/helpers.php
git commit -m "feat: add shared escaping, CSRF, flash and URL helpers"

# W1-07
git add php/crypto.php
git commit -m "security: add bcrypt hashing and AES-256-GCM encryption"

# W1-08
git add php/validation.php
git commit -m "feat: validate every registration and financial field"

# W1-09
git add php/activity.php
git commit -m "security: add append-only audit logging"

# W1-10
git add php/auth.php php/bootstrap.php
git commit -m "security: add hardened sessions, idle timeout and security headers"

# W1-11
git add php/captcha.php
git commit -m "feat: add server-verified image CAPTCHA"

# W1-12
git add php/mailer.php
git commit -m "feat: add PHPMailer OTP and security alert templates"

# W1-13
git add php/otp_service.php
git commit -m "feat: add expiring, single-use, rate-limited OTP service"

# W1-14
git add php/lockout.php
git commit -m "security: add progressive lockout and per-IP blocking"

# W1-15
git add php/notifications_service.php
git commit -m "feat: add owner-only database notifications"

# W1-16
git add php/wallet_service.php
git commit -m "feat: add transaction-safe wallet operations"

# W1-17
git add php/admin_data.php
git commit -m "feat: add read-only security centre queries"

# W1-18
git add php/layout.php
git commit -m "feat: add shared public, auth and application layouts"

# W1-19
git add css/style.css images/logo.png images/favicon.png images/campus.jpg
git commit -m "style: add responsive navy and gold design system"

# W1-20
git add js/app.js js/validation.js
git commit -m "feat: add interface behaviour and live validation"

# W1-21
git add js/session-timer.js
git commit -m "feat: add cross-tab idle countdown and warning"

# W1-22
git add js/chart.umd.min.js js/admin-dashboard.js
git commit -m "feat: add local Chart.js and admin refresh logic"

# W2-01
git add index.php privacy.php
git commit -m "feat: add public home and RA 10173 privacy notice"

# W2-02
git add register.php
git commit -m "feat: add complete registration form"

# W2-03
git add verify_otp.php captcha.php
git commit -m "feat: add OTP verification page and CAPTCHA endpoint"

# W3-01
git add login.php
git commit -m "feat: implement two-step login and lockout display"

# W3-02
git add dashboard.php
git commit -m "feat: add authenticated dashboard"

# W3-03
git add forgot_password.php
git commit -m "feat: implement secure password recovery"

# W3-04
git add change_password.php
git commit -m "feat: add password change with history enforcement"

# W3-05
git add logout.php
git commit -m "security: destroy the session on logout"

# W4-01
git add wallet.php
git commit -m "feat: add wallet balance and linked GCash account"

# W4-02
git add transfer.php
git commit -m "feat: add reviewed GCash transfers"

# W4-03
git add withdraw.php
git commit -m "feat: add reviewed withdrawal requests"

# W4-04
git add history.php salary.php
git commit -m "feat: add transaction and salary history"

# W4-05
git add profile.php settings.php
git commit -m "feat: add profile and account settings"

# W4-06
git add notifications.php
git commit -m "feat: add notification centre"

# W4-07
git add admin/dashboard.php admin/payroll.php
git commit -m "feat: add administrator security centre and payroll"

# W4-08
git add api/username_check.php api/activity_ping.php api/admin_dashboard.php
git commit -m "feat: add username, activity and admin JSON endpoints"

# W4-09
git add scripts/monitor.php
git commit -m "feat: add four-pattern CLI security monitor"

# W4-10
git add scripts/create_admin.php
git commit -m "feat: add secure CLI administrator setup"

# W4-11
git add docs/system-scope.md docs/system-proposal.md docs/seed-settings.md docs/requirements-checklist.md docs/checkpoint-1.md
git commit -m "docs: add scope, proposal, settings and checkpoint evidence"

# W4-12
git add docs/threat-model.md docs/design-decisions.md docs/privacy-note.md docs/error-message-mapping.md
git commit -m "docs: add threat model, decisions, privacy note and error map"

# W4-13
git add docs/installation-guide.md docs/database-setup.md docs/gmail-smtp.md docs/secret-rotation.md
git commit -m "docs: add installation, database, SMTP and rotation guides"

# W4-14
git add docs/security-testing.md docs/journals/week-1.md docs/journals/week-2.md docs/journals/week-3.md docs/journals/week-4.md
git commit -m "docs: add security test results and four weekly journals"

# W4-15
git add docs/github-commit-guide.md docs/screenshot-guide.md docs/demo-guide.md docs/README.md README.md
git commit -m "docs: add commit, screenshot and demonstration guides"

# W4-16
git add Screenshots/README.md Screenshots/.htaccess Screenshots/Week_1/.gitkeep Screenshots/Week_2/.gitkeep Screenshots/Week_3/.gitkeep Screenshots/Week_4/.gitkeep
git commit -m "docs: create screenshot evidence folders for four weeks"

# W4-17
git add admin/withdrawals.php admin/accounts.php admin/salary_history.php php/withdrawal_admin.php php/account_admin.php
git commit -m "feat: add admin withdrawal review and account management"

# W4-18
git add change_email.php security_questions.php export.php scripts/backup.php scripts/restore.php
git commit -m "feat: add change email, security questions, CSV export and backups"
```

That is **49 non-empty commits** plus the existing 16 scaffold commits. The
`W1/W2/W3/W4` labels are planning labels; commit dates will be the real dates you
run the commands. Do not backdate or fabricate them. If your instructor requires
the commits to appear across four separate calendar weeks, you cannot honestly
manufacture that after the fact; continue the project with real weekly changes
and document the actual dates.

After the sequence:

```powershell
git push
git log origin/main..HEAD --oneline
git rev-parse HEAD
```

Only submit the hash after the GitHub Commits page shows it.
