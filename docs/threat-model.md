# UriosPay Threat Model

**System:** UriosPay — simulated teacher salary wallet and transaction-monitoring system
**Scope:** the PHP application, MySQL database, SMTP account, private configuration, and the administrator security centre
**Method:** asset → actor → attack surface → threat/vulnerability → control → expected outcome

> “Tested” below means the control was exercised during the implementation session
> described in `security-testing.md`. Items marked **manual** still require the
> project owner to confirm them on the presentation machine (for example a real
> inbox receiving a live OTP).

## 1. Assets

| Asset | Why it matters | Where it lives |
|---|---|---|
| Passwords | Direct account takeover if read | bcrypt hash in `users.password_hash` |
| Authentication answers | Reused to recover accounts | bcrypt hash in `security_answers` |
| OTP codes | Second factor; short-lived | bcrypt hash in `otp_codes` |
| Monthly salary | Sensitive personal/financial data | AES-256-GCM ciphertext in `users` |
| Linked GCash number | Financial identifier | AES-256-GCM ciphertext in `linked_accounts` |
| Wallet, salary and transaction records | Integrity of the simulated payroll | `wallet_accounts`, `transactions`, `salary_history`, `withdrawal_requests` |
| Audit log and security flags | Accountability and detection | `activity_logs`, `security_flags` |
| SMTP and encryption secrets | Email spoofing / full data disclosure | private `config.php` outside `htdocs` |
| Administrator session | Read access to all security events | signed session cookie + server session |

## 2. Threat actors

| Actor | Capability | Motivation |
|---|---|---|
| Curious student / unauthorised staff | Browser, URL guessing, changing IDs in requests | See another teacher's salary or wallet |
| Opportunistic attacker | Automated credential stuffing, script injection, form tampering | Account takeover, data theft |
| Malicious bot | Mass registration, OTP guessing, form flooding | Resource abuse, spam, bypassing controls |
| Insider with database access | Reads tables directly | Salary disclosure |
| Network observer | Reads unencrypted traffic on a shared network | Session theft |
| Careless developer | Commits secrets, leaves debug output on | Full compromise |

## 3. Attack surfaces

- Public registration, log-in, CAPTCHA endpoint, Forgot Password and OTP pages
- Authenticated wallet, transfer, withdrawal, profile, settings and notification pages
- JSON endpoint for the administrator dashboard
- CLI monitor and administrator setup scripts (must never be reachable from HTTP)
- SMTP credentials and the private configuration file
- The Git repository and its history
- The database account and its grants

## 4. Threats, vulnerabilities, controls and outcomes

| # | Threat | Vulnerability it exploits | Control implemented | CIA | Tested / status |
|---|---|---|---|---|---|
| 1 | Attacker injects SQL | User input concatenated into SQL | PDO prepared statements everywhere, `ATTR_EMULATE_PREPARES = false` | C, I | Tested: `' OR '1'='1` username returns no account; all queries prepared |
| 2 | Stored/reflected XSS | Unescaped log or profile data | `e()` = `htmlspecialchars` on every displayed value; JSON endpoint + `textContent` in JS | C, I | Tested: `<script>alert(1)</script>` stored in the log appears only as `&lt;script&gt;` on the dashboard |
| 3 | CSRF on money/profile actions | Browser sends a victim's cookie for a forged request | Random 32-byte CSRF token per session; every POST checked server-side; rejection logged as `CSRF_REJECTED` | I | Tested: POST without a token returns 400 and is logged |
| 4 | Username enumeration | Different messages for unknown user and wrong password | One message: “Invalid username or password.”; decoy questions for unknown recovery usernames | C | Tested: wrong username and wrong password both show the same message; Forgot Password shows three decoy questions |
| 5 | Password guessing | Unlimited attempts | Progressive lockout 3→15 s, 6→30 s, 9→60 s; global IP block at 10 failures / 10 min | C, A | Tested: tier values, countdown, DB persistence, 10-failure block across accounts |
| 6 | Session fixation / theft | Session ID accepted from an attacker or kept after log-in | ID regenerated on log-in and after password change; HttpOnly, SameSite=Lax, `use_strict_mode`; server idle timeout; logout destroys the session | C, I | Tested: old session cookie stops working after a password change; direct access after logout redirects |
| 7 | Password reuse | Old password still valid after a change | bcrypt history; newest three hashes refused | I | Tested: current password reuse returns “You cannot reuse a recent password.” |
| 8 | Automated registration | Hidden field / instant submission | CSS-hidden honeypot plus a minimum form time; silent redirect; `HONEYPOT_TRIGGERED` logged | I | Tested: filled honeypot redirects to `register.php` and creates no account |
| 9 | Repudiation | No record of security events | Append-only `activity_logs` with event, username typed, user ID, IP, user agent, details, time | I, A | Tested: INSERT works; UPDATE and DELETE are refused by triggers and grants |
| 10 | Error-based information leak | PHP/SQL errors printed to the browser | `display_errors=0`, private error log outside web root, generic 500 page, exception handler | C | Tested: 404/500 paths show no trace; technical errors only in `uriospay_private/logs` |
| 11 | Secret disclosure | Credentials in Git or web root | `config.php` outside `htdocs`, `.gitignore`, `config.sample.php` contains fake values only; `.htaccess` blocks sample/config-adjacent files | C | Partially tested: sample is blocked (403); **manual action required: rotate any secret that was ever committed** |
| 12 | Clickjacking / MIME sniffing | Page framed or content treated as another type | `X-Frame-Options: DENY`, CSP `frame-ancestors 'none'`, `X-Content-Type-Options: nosniff`, Referrer-Policy, Permissions-Policy | C, I | Tested in response headers |
| 13 | Database or backup theft reveals salaries | Plain sensitive fields | AES-256-GCM for salary, GCash number and withdrawal bank/pick-up details; key outside web root; hash for passwords/answers/OTPs | C | Tested: ciphertext does not contain the plain value; decrypt round-trip works; database CHECK rejects a plain salary |
| 14 | OTP guessing | Unlimited attempts on a 6-digit code | 5-minute expiry, 3 wrong entries cancel the code, single use, resend cooldown/limit, OTP guessing flag (pattern 3) | C, I | Tested: 3 wrong entries cancel the code; correct code then fails; monitor detects 5 failures/10 min |
| 15 | Duplicate money submission | Double-click or replayed confirm | Unique client token on every transfer/withdrawal; `UNIQUE` index; POST→redirect→GET | I | Tested: reusing a client token is rejected; duplicate confirmation shows a safe message |
| 16 | Negative or overdrawn balance | Client-supplied amount/balance | Amount validation, integer-cent arithmetic, `SELECT … FOR UPDATE`, CHECK `balance >= 0` | I | Tested: negative amount rejected, insufficient balance rejected, database negative balance refused |
| 17 | One teacher reads another teacher's records | Trusting an ID in the URL | Every query is filtered by the session's `id_number`; no financial page accepts an owner ID from the request | C | Tested: pages only show the signed-in account; admin dashboard shows security events, not salaries |
| 18 | Non-admin opens security dashboard/API | UI hiding only | `require_admin()` on page and JSON endpoint; refusal logged `ADMIN_ACCESS_DENIED` | C | Tested: teacher gets 403 on the page and 403 JSON; administrator gets 200 |
| 19 | Background tab defeats idle timeout | Automatic refresh resets the timer | Dashboard refresh calls `URIOSPAY_NO_ACTIVITY_TOUCH`; pings only on real user events; server checks every request | C | Tested: teacher 15 s expiry; admin 16 s still active; admin override to 300 s works |
| 20 | Off-hours or targeted attack goes unnoticed | No analysis of logs | `scripts/monitor.php` detects IP threshold, multi-IP targeting, OTP guessing and 12 AM–5 AM log-ins; deduplicated daily flags | I, A | Tested in an isolated database: four patterns written, second run produced zero new flags |
| 21 | Log injection / stored script in username | Attacker-controlled username displayed in the dashboard | Length limit, JSON encoding, `textContent`, `htmlspecialchars` on server-rendered rows | C, I | Tested with a script-tag username |
| 22 | Session expiry message confusion | Wrong timeout shown | One source of truth in `php/seed_settings.php`; per-user message; admin override | C | Teacher 15 s, admin 15 min and 300 s override verified |

## 5. Residual risks and limitations

- This is a **simulated** system. It does not connect to a bank, GCash or a real
  payment network, so financial fraud controls beyond the prototype are out of
  scope.
- The CAPTCHA is an in-house GD image. It is weaker than a modern risk-based
  service and has no audio alternative; lockout and IP blocking remain the main
  defences.
- A compromised administrator account can read the security log. It still cannot
  edit or delete it, and every dashboard visit is logged.
- Email delivery depends on Gmail SMTP and the network. A failed send is logged;
  the user can request a new code after the cooldown.
- Normal teacher/staff sessions expire after 15 seconds of inactivity.
  Administrators use 15 minutes, and an administrator can override a user’s
  timeout from Accounts (15 s, 1 min, 5 min, 15 min, or no timeout).
- If a secret was committed before this implementation, Git history still holds
  it. Rotation is mandatory; see `security-testing.md` section 8.
