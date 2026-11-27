# Screenshot Documentation Guide

Store evidence in:

```
Screenshots/Week_1/
Screenshots/Week_2/
Screenshots/Week_3/
Screenshots/Week_4/
```

**Rules**

- Capture only after the feature has been tested. Do not create a screenshot of
  something that does not work.
- Show the Chrome address bar (`localhost/uriospay/...`) where possible, so the
  screenshot proves the real running system.
- Never show a password, OTP, App Password, encryption key, private config file
  or a full e-mail address. Blur/redact those parts.
- File names below are suggestions; keep the number prefix so the order is
  obvious.
- Each file should have a short caption in the documentation/report.

## Week 1 — Planning and setup

| # | Feature | Exact moment to capture | Must be visible | Filename | Requirement |
|---:|---|---|---|---|---|
| 1 | Project structure | VS Code Explorer fully expanded (folders closed except `php`, `database`, `docs`) | `index.php`, `php/`, `database/`, `docs/`, `scripts/`, `css/`, `js/`, `images/` | `W1_01_project_structure.png` | Sec. 15 structure |
| 2 | Git repository | Terminal after `git status` and `git log --oneline -10` | Branch `main`, clean/expected files, existing commits | `W1_02_git_status.png` | P1 |
| 3 | Configuration safety | Browser showing `config.sample.php` → **403/404** | Address bar and “Page Not Found” | `W1_03_config_blocked.png` | Protection 11 |
| 4 | Protected PHP folder | Browser showing `/php/db.php` → **404** | Address bar and result | `W1_04_php_blocked.png` | Sec. 15 |
| 5 | Database tables | phpMyAdmin → `uriospay` → Structure/Table list | 16 tables and InnoDB | `W1_05_tables.png` | Database design |
| 6 | Audit triggers | phpMyAdmin → `activity_logs` → Triggers | `trg_activity_logs_no_update`, `no_delete` | `W1_06_triggers.png` | Protection 9/11 |
| 7 | Least privilege | Terminal `SHOW GRANTS FOR 'uriospay_app'@'localhost';` | `SELECT, INSERT` only on `activity_logs`, no global ALL | `W1_07_grants.png` | Protection 9 |
| 8 | Settings check | Terminal `php scripts\show_seed.php` | `RESULT: all authoritative values match.` | `W1_08_seed_check.png` | Sec. 2.2 / updated seeds |
| 9 | Database checks | Terminal `php scripts\test_db.php` | `0 failed, 24 passed` | `W1_09_db_test.png` | Checkpoint 1 |
| 10 | Initial UI | Chrome at desktop width on `index.php` | Navy/gold landing page, header and footer | `W1_10_landing.png` | G1, G3 |

## Week 2 — Registration and verification

| # | Feature | Exact moment to capture | Must be visible | Filename | Requirement |
|---:|---|---|---|---|---|
| 11 | Registration wizard (step 1) | Open `register.php` | Five-step indicator, labels above inputs, required asterisks | `W2_01_register_top.png` | F1, G2 |
| 12 | Registration validation | On Personal, submit `juan` as First Name and `1234-567` as ID | Error directly under each field | `W2_02_validation.png` | F1, S3 |
| 13 | Invalid age / consent | Age error on Personal; consent error on Employment | Both exact messages under their fields | `W2_03_age_consent.png` | F1, F2 |
| 14 | Account questions | Step 4 | Three selects from the handout bank; answers blank | `W2_04_questions.png` | F5 |
| 15 | CAPTCHA | Step 5, Employment bottom | CAPTCHA image, refresh link, privacy consent | `W2_05_captcha.png` | F6 |
| 16 | Honeypot evidence | After a test submission with the hidden field filled, show the log | `HONEYPOT_TRIGGERED` row, no new account | `W2_06_honeypot_log.png` | Protection 8 |
| 17 | OTP e-mail | Open the real inbox | Subject “Verify your UriosPay account”, 6 digits, expiry, warning line (redact address) | `W2_07_otp_email.png` | F3 |
| 18 | OTP entry | `verify_otp.php` after registration | Masked e-mail, 6-digit field, resend countdown | `W2_08_otp_page.png` | F3, S5 |
| 19 | Verified account | Successful verification message / login page | “Your account is verified…” | `W2_09_verified.png` | F3 |
| 20 | Hash-only answers | phpMyAdmin `security_answers` | `$2y$...` hashes, no readable answer | `W2_10_answer_hashes.png` | S1 |

## Week 3 — Authentication security

| # | Feature | Exact moment to capture | Must be visible | Filename | Requirement |
|---:|---|---|---|---|---|
| 21 | Login page | `login.php` at desktop width | Username, password, show/hide, CAPTCHA, register link | `W3_01_login.png` | F4, G2 |
| 22 | Forgot link hidden | Login page before any failure | **No** “Forgot Password? Reset Here” | `W3_02_forgot_hidden.png` | F4 |
| 23 | Forgot link and counter | After exactly 2 failed attempts | “Failed attempts: 2”, “1 more attempt”, “Forgot Password? Reset Here” | `W3_03_forgot_visible.png` | F4 |
| 24 | 15-second lockout | Immediately after the 3rd failure | “Too many failed attempts: 3”, tier 1, countdown 15→0, disabled button/link | `W3_04_lockout_15.png` | F4, S4 |
| 25 | 30/60-second tiers | 6th / 9th failure (or explain plan if capturing both is slow) | Tier 2/3 banners with 30 and 60 seconds | `W3_05_lockout_30_60.png` | F4, S4 |
| 26 | Lockout survives reload | Reload while locked | Same lockout banner, not a fresh form | `W3_06_lockout_reload.png` | S4 |
| 27 | IP block | After 10 failures across usernames from the same machine | “Too many failed attempts from your network…” | `W3_07_ip_block.png` | Protection 5 |
| 28 | Login OTP | After correct password | OTP page, no dashboard yet | `W3_08_login_otp.png` | F3, S5 |
| 29 | Alert e-mail | After tier 1 | Lockout length, PHT time, IP, browser, reset link | `W3_09_alert_email.png` | F7 |
| 30 | Dashboard | Logged-in `dashboard.php` | Balance, quick actions, latest salary, transactions, notifications, session chip | `W3_10_dashboard.png` | F8/G1 |
| 31 | Idle expiry | Log in as a teacher, wait 15 seconds, then interact | Exact "15 seconds of inactivity" message on login | `W3_11_idle_expired.png` | Sec. 8.4 |
| 31a | Admin timeout override | Admin → Accounts → set a teacher timeout | Selector and updated “Auto sign-out” label | `W4_12_timeout_override.png` | Sec. 13 |
| 32 | Session chip countdown | Topbar while active | Countdown and low/critical styling | `W3_12_session_chip.png` | S8 |
| 33 | Activity log | phpMyAdmin `activity_logs` sorted by newest | `LOGIN_FAILED`, `LOCKOUT_TIER_1`, `LOGIN_SUCCESS`, IP/time | `W3_13_activity_log.png` | Protection 9 |

## Week 4 — Recovery, monitoring and integration

| # | Feature | Exact moment to capture | Must be visible | Filename | Requirement |
|---:|---|---|---|---|---|
| 34 | Forgot step 1 | `forgot_password.php` | Username + CAPTCHA | `W4_01_forgot_step1.png` | F5 |
| 35 | Forgot step 2 | After valid username | "Choose the following question" + exactly the user's 3 questions + answer/re-enter | `W4_02_forgot_step2.png` | F5, S9 |
| 35a | Administrator Payroll | Open Payroll as admin; save a salary and credit it | Salary input, wallet balance, "Credited" status, balance added | `W4_02b_payroll.png` | Admin salary management |
| 36 | Reset OTP e-mail | Real inbox | Subject “Your UriosPay password reset code”, code and expiry | `W4_03_reset_email.png` | F3 |
| 37 | Change Password URL denied | Paste `change_password.php?mode=reset` directly in a fresh tab | Redirect/message “Please complete the password-recovery verification…” | `W4_04_change_url_denied.png` | S5 |
| 38 | Change Password success | After valid reset | “Successfully Change Password.” | `W4_05_change_success.png` | F5 |
| 39 | Password reuse refused | Try the current password | “You cannot reuse a recent password.” | `W4_06_reuse_refused.png` | Protection 7 |
| 40 | Wallet | `wallet.php` | Balance, totals, linked GCash, recent transactions | `W4_07_wallet.png` | Basic feature |
| 41 | Linked GCash | After linking | Masked number (last four only), account name, unlink button | `W4_08_gcash_linked.png` | Basic feature |
| 42 | Transfer review | After “Review transfer” | Recipient masked, amount, fee, balance after, confirm button | `W4_09_transfer_review.png` | Financial security |
| 43 | Transfer success | After confirm | Success banner / history row with reference | `W4_10_transfer_done.png` | Financial feature |
| 44 | Insufficient balance | Try more than the balance | “Insufficient wallet balance.” | `W4_11_insufficient.png` | Financial security |
| 45 | Withdrawal review | After “Review request” | Amount, method, details, held balance | `W4_12_withdraw_review.png` | Basic feature |
| 46 | Transaction history | `history.php` with filters | Reference, type, amount, status, date | `W4_13_history.png` | Basic feature |
| 47 | Salary history | `salary.php` with year filter | Reference, period, amount, credited date, status | `W4_14_salary.png` | Basic feature |
| 48 | Notifications | `notifications.php` | Unread badge, transaction/security items, mark read | `W4_15_notifications.png` | Basic feature |
| 49 | Profile | `profile.php` | Identity (read-only), editable contact/address, masked salary context | `W4_16_profile.png` | Basic feature |
| 50 | Settings | `settings.php` | Security rows, functional e-mail preference | `W4_17_settings.png` | Basic feature |
| 51 | Admin dashboard cards | `admin/dashboard.php` as admin | All 8 summary cards | `W4_18_admin_cards.png` | F8 |
| 52 | Admin chart | Same page | Chart.js bar chart, 24 hours | `W4_19_admin_chart.png` | F8 |
| 53 | Top IPs and flags | Same page, lower section | Top 5 IPs with blocked status; monitor flags | `W4_20_admin_ips_flags.png` | F8/F9 |
| 54 | Filtered events | Apply date/type/username/IP filter | Table updates with escaped attacker data | `W4_21_admin_filters.png` | F8, S6 |
| 55 | Admin read-only | Network/response or page top | No edit/delete/clear buttons; audit banner | `W4_22_admin_readonly.png` | S11 |
| 56 | Teacher denied | Logged in as teacher, open admin URL | “Access denied” 403 | `W4_23_admin_denied.png` | S5 |
| 57 | Monitor report | Terminal `php scripts\monitor.php` | Four pattern lines and “New flags written” | `W4_24_monitor.png` | F9 |
| 58 | JSON endpoint logged out | DevTools/open endpoint logged out (JSON header) | 401 / no data | `W4_25_json_denied.png` | F8, S5 |
| 59 | Security headers | DevTools → Network → Response Headers | CSP, nosniff, X-Frame-Options, Referrer-Policy | `W4_26_headers.png` | Protection 12 |
| 60 | Encryption at rest | phpMyAdmin `users.monthly_salary_encrypted` and `linked_accounts` | Base64 ciphertext, no readable salary/number | `W4_27_encrypted_db.png` | Protection 13 |
| 61 | Responsive desktop | 1440 px | Sidebar + content, no overlap | `W4_28_desktop.png` | G3 |
| 62 | Responsive tablet | 768–900 px | Sidebar collapsed/menu button, cards stack | `W4_29_tablet.png` | G3 |
| 63 | Responsive mobile | 390–430 px | Single column, readable text, usable buttons | `W4_30_mobile.png` | G3 |
| 64 | GitHub repository | Browser at the repository | Real repository URL, branch, files | `W4_31_github_repo.png` | P1 |
| 65 | GitHub commits | Repository → Commits | At least 30 real commits across the weeks | `W4_32_github_commits.png` | P1 |
| 66 | Latest commit hash | Terminal `git rev-parse HEAD` plus the GitHub commit page | Same hash locally and on GitHub | `W4_33_commit_hash.png` | P1 |
| 67 | Final demonstration | Full system running, demo accounts logged in | End-to-end flow (register → OTP → login → monitor → dashboard) | `W4_34_demo.png` | Demo |

## Suggested capture settings

- Chrome window at 1440×900 for desktop; use DevTools device toolbar for tablet
  (820 px) and mobile (390 px).
- Zoom 100%; hide bookmarks bar; close unrelated tabs.
- Use `Win + Shift + S` for a region or `Alt + Print Screen` for the window.
- Keep the mouse away from hover-only states unless the hover is the point.
- For terminal screenshots, increase font size so the command and result are
  readable.
- For phpMyAdmin, do not show the SQL tab if it contains a password; query
  results are enough.

## Evidence integrity

If a screenshot is missing, leave the row out of the report or mark it
“pending”. Do not reuse another week's screenshot, edit the address bar, or
capture a mockup as if it were the running system.
