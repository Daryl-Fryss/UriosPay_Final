# UriosPay System Scope

**Course:** IT 107 Information Assurance and Security 1, Final Laboratory Project
**School:** Caraga State University, BS Information Technology, 1st Semester A.Y. 2026–2027
**Student:** Daryl Fryss Pusa (Student No. 241-01031)
**Approved system name:** UriosPay: A Secure Digital Wallet Registration, Authentication, and Transaction Monitoring System
**Institution in the scenario:** Fr. Urios Academy of Magallanes, Inc.

## 1. Purpose

UriosPay is the faculty salary wallet for the teachers and staff of Fr.
Urios Academy of Magallanes, Inc. It demonstrates secure registration, e-mail
OTP verification, two-step log-in, progressive lockout, IP blocking, password
recovery, an append-only audit trail, automated monitoring and a read-only
administrator security centre.

It does **not** connect to a bank, GCash or any real payment network, does not
collect real payment credentials and does not move real money. The web interface
presents the normal school portal; this scope document records the prototype
boundary for academic review.

## 2. Appendix A: System proposal

| Question from Appendix A | Answer |
|---|---|
| System name | UriosPay |
| Who uses it | Teachers, faculty and other authorised workers of Fr. Urios Academy of Magallanes, Inc., plus a manually created administrator |
| What it stores | Personal account details and salary/wallet records |
| Why the account needs protecting | It holds personal information and salary information |
| Sensitive field to encrypt (protection 13) | Monthly Salary (and the linked GCash number) |
| Date approved | October 22, 2026 |
| Instructor | Mr. Rencel B. Sevilla |

The signed Appendix A form remains the official copy. This file summarises it.

## 3. Users and roles

| Role | Capabilities | How the account is created |
|---|---|---|
| Teacher | Own dashboard, wallet, transfer, withdrawal, history, salary, profile, settings, notifications | Public registration + e-mail OTP |
| School staff (non-teaching) | Same personal features as a teacher | Public registration + e-mail OTP |
| Administrator | Security centre: summary cards, chart, top IPs, flags, latest 50 events, filters; plus their own personal pages | `scripts/create_admin.php` only, never public registration |

Server-side checks (`require_login`, `require_admin`, owner-filtered queries)
enforce these boundaries. Hiding a navigation item is not treated as security.

## 4. System fields (handout Sec. 2.1 and 4.2)

Four registration fields of four kinds — more than the required four fields and
three kinds. Each is validated in the browser and on the server. Monthly Salary
is no longer entered by the employee; it is set and credited by the payroll
administrator.

| Field | Kind | Required | Rule | Error message |
|---|---|---|---|---|
| Contact Number | Formatted number | Yes | 11 digits, starts with 09 | Contact Number must be 11 digits and start with 09. |
| Employee Type | Dropdown | Yes | Teacher / Faculty Member / Non-Teaching Staff; server whitelist | Please select a valid employee type. |
| Date Hired | Date | Yes | Real date, not future, not before 18th birthday | See `error-message-mapping.md` |
| Position | Free text | Yes | Letters, numbers, spaces, apostrophes, hyphens; 2-50; no double space | Position may contain letters, numbers, spaces, apostrophes and hyphens only, 2 to 50 characters. |
| Monthly Salary | Amount (encrypted) | Admin only | Digits + up to 2 decimals; 1000.00–500000.00; set on the Payroll page | Monthly Salary must be an amount in pesos between 1000.00 and 500000.00, such as 24750.00. |

**Encrypted field:** Monthly Salary. It must be shown again to its owner, so it
is encrypted (AES-256-GCM, random 12-byte IV, 16-byte tag) rather than hashed.
The key lives in `C:\xampp\uriospay_private\config.php`, outside the web root.
The linked GCash number uses the same mechanism. The salary is decrypted only
for the owner's session.

## 5. Core fields

ID Number (`xxxx-xxxx`, primary key), First Name, Middle Name (optional), Family
Name, Name Extension (optional), Birthdate with calculated Age, complete Address
(six fields), Email, Username, Password and confirmation, three authentication
questions, Privacy consent, and CAPTCHA. Rules are in `seed-settings.md` and
messages in `error-message-mapping.md`.

## 6. Authentication questions

The eight-question bank from handout Section 5 is seeded into
`security_questions`, with the high-school wording used for this project. Registration requires the user to choose **three
different** questions and answer all three. Answers are lowercased and hashed
with bcrypt. Forgot Password shows only the account's own three questions; an
unknown username receives three decoy questions and the same messages.

## 7. Financial features

- Wallet balance, total deposits, transfers and withdrawals
- New wallets start at ₱0.00. The payroll administrator sets the monthly salary
  and posts the monthly credit from the Payroll page.
- Salary history by year
- Link / replace / unlink a GCash account (number encrypted)
- Two-step GCash transfer: review, then confirm
- Withdrawal request: review, then confirm; the amount is held immediately; the
  bank/pick-up details are encrypted with the same AES-256-GCM mechanism
- Transaction history with type/date filters and pagination
- Owner-only notifications
- Server-side balance calculation, `SELECT … FOR UPDATE`, unique reference and
  unique client token, integer-cent arithmetic

## 8. Security features

- Registration/login/recovery CAPTCHA (own GD image, server-verified)
- E-mail OTP for registration, log-in and reset
- Progressive lockout 15/30/60 seconds at 3/6/9 failures
- Global IP block: 10 failures in 10 minutes across any account
- Session hardening, 15-second idle timeout for teachers/staff, 15 minutes for
  administrators, with an admin per-user override
- CSRF tokens, honeypot, output escaping, prepared statements
- Password history (last three)
- Activity log with append-only triggers and least-privilege database account
- AES-256-GCM encryption at rest
- Security headers (CSP, nosniff, frame denial, referrer and permissions policy)
- Administrator-only read-only security centre with JSON refresh
- Administrator-only Payroll page to set salaries and post monthly credits
- Administrator-only withdrawal review (approve, complete, reject with refund)
- Administrator account management (reset password, unlock, suspend, delete)
- CLI monitoring script with four detection patterns and daily deduplication
- CLI administrator setup script

## 9. In scope

Five-page registration and verification, authentication and recovery, personal
wallet and salary records, transfers and withdrawals, notifications, security
monitoring, change e-mail, authentication-question updates, CSV export,
database backup/restore, documentation and the four-week development evidence.

## 10. Out of scope

- Real banks, real GCash, real payment credentials or real money
- Administrator self-registration
- Editing or deleting audit records
- An approval workflow that moves a pending withdrawal to completed (the
  interface presents it as pending; this build has no completion step)
- Native mobile applications
- Any feature not listed in the approved proposal or this scope

## 11. Technology

| Part | Choice |
|---|---|
| Frontend | HTML5, CSS3, vanilla JavaScript (no inline CSS/JS) |
| Backend | PHP 8.2 (compatible with PHP 8.x) |
| Database | MySQL/MariaDB in XAMPP (utf8mb4, InnoDB, strict mode) |
| Email | PHPMailer over the existing Gmail SMTP account |
| CAPTCHA | Own PHP GD image, server-verified |
| Charts | Chart.js stored locally in `js/` |
| Version control | Existing Git repository |

## 12. Design reference conflicts

The supplied UriosPay mockup is a visual guide. Where it conflicts with the
handout or the approved security requirements, the requirements win:

| Mockup | Implemented behaviour |
|---|---|
| “Email or Teacher ID” + no CAPTCHA | Username + password + CAPTCHA, then e-mail OTP |
| “Forgot password?” always visible | Appears after 2 failed attempts (updated requirement) |
| “Remember me” | Not offered; it would weaken the idle timeout |
| Two-factor toggle | OTP is always required; the toggle is not a dead control |
| Teacher ID `TCH-2025-034` | ID Number is `xxxx-xxxx` and is the employee key |
| Always-visible language/notification preferences | Only working controls are shown; security e-mail preference is functional |
| “Unlink Account” without confirmation | Unlink works with a confirmation and a CSRF token |

## 13. Approval

| Item | Value |
|---|---|
| Date approved | October 22, 2026 |
| Instructor | Mr. Rencel B. Sevilla |
| Signatures | On the signed Appendix A form |
