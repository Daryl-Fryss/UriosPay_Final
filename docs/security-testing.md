# Security Testing Guide and Results

**Environment:** Windows, XAMPP (Apache 2.4.58, PHP 8.2.12, MariaDB 10.4.32), Gmail SMTP, Google Chrome intended for UI checks.
**Test date:** 17 November 2026 (implementation session).
**Database state during tests:** temporary accounts were created only for the test, then deleted. Any account created by the project owner during manual verification was preserved.

Status values:

- **PASS** — executed in this workspace and the observed result matched.
- **MANUAL** — the code path exists, but the owner must confirm it on the demo machine (inbox, browser UI, screenshots, or a configuration switch).
- **NOT RUN** — not executed yet; do not claim it as evidence.

## 1. Automated database and crypto tests

`php scripts\test_db.php` — **PASS, 24/24**

- PDO connection, all 16 tables, prepared statement
- AES-256-GCM round-trip; plain salary absent from ciphertext; IV + tag present
- Activity log accepts INSERT
- Activity log rejects UPDATE and DELETE (triggers + grants)

`php scripts\test_schema.php` — **PASS, 9/9**

- 8 questions seeded
- duplicate ID refused, bad ID format refused, uppercase e-mail refused
- invalid contact refused, plain salary refused, negative wallet balance refused
- audit UPDATE/DELETE refused

`php scripts\show_seed.php` — **PASS** — every authoritative setting matched
(6/20 username, 8 password, 50 names, 2 forgot threshold, 15/30/60 lockout,
5-minute OTP, 10-failure IP rule, 3 questions).

## 2. Functional test cases (server side)

| # | Feature | Procedure | Expected | Actual | Status |
|---:|---|---|---|---|---|
| 1 | Valid registration | POST full form (no salary field) with injected test CAPTCHA | 302 to OTP page; pending user, zero encrypted salary, 3 answers, 1 password-history row, 1 OTP row | Exactly that | PASS |
| 2 | Duplicate ID / e-mail / username | Re-submit existing values | Field-specific “already registered/taken” message; no second row | Field checks + unique constraints tested | PASS |
| 3 | Invalid ID format | `1234-567` | “ID Number must follow the format xxxx-xxxx.” | Exact message | PASS |
| 4 | Invalid birthdate / under 18 | Future date, age 17 | Future rejected; “You must be at least 18 years old to register.” | Exact messages | PASS |
| 5 | Name rules | `juan`, `JUAN`, `Ju4n`, `Juan!`, `Juan  Carlo`, `Juaaan` | Six exact handout messages | All six matched | PASS |
| 6 | Name length > 50 | 51 characters | “must be at most 50 characters” | Matched | PASS |
| 7 | Username below/above length | 3 chars, 21 chars | 6–20 messages | Matched | PASS |
| 8 | Password below minimum | 7 chars | “Password must be at least 8 characters.” | Matched | PASS |
| 9 | Password mismatch | Different confirmation | “Passwords do not match.” | Matched | PASS |
| 10 | Weak password | `abcdefghi` | “Password is too weak…” | Matched | PASS |
| 11 | Missing required fields | Empty POST | Field messages; no insert | Server-side validation | PASS |
| 12 | Privacy consent unticked | Valid data, box empty | “You must agree to the Privacy Notice to register.” | Matched | PASS |
| 13 | Duplicate security questions | 1,1,2 | “Please choose three different authentication questions.” | Matched | PASS |
| 14 | Missing answer | Empty answer | Answer-required message | Matched | PASS |
| 15 | CAPTCHA valid | Inject test code + submit | Accepted and consumed | PASS |
| 16 | CAPTCHA wrong/missing | Submit without/incorrect code | “CAPTCHA verification failed…” | PASS |
| 17 | Direct POST with no CAPTCHA | Same | Refused; `CAPTCHA_FAILED` logged | PASS |
| 18 | Honeypot | Fill hidden field | Silent redirect to register; no account; log | PASS |
| 19 | Correct OTP | Service-level test | Accepted once | PASS |
| 20 | Wrong OTP | One wrong entry | Rejected with attempts left | PASS |
| 21 | Three wrong OTPs then correct | 3 wrong + correct | Code cancelled; correct fails | PASS |
| 22 | OTP single use | Correct code twice | Second use fails | PASS |
| 23 | OTP expiry | Expired row | “expired” message | Expired code rejected with “This verification code has expired…” | PASS |
| 24 | OTP resend cooldown/limit | Second issue inside 60 s / 5th in 15 min | Refused with wait/limit message | Cooldown and “Too many codes requested” both observed | PASS |
| 25 | Correct credentials | Valid password | OTP e-mail sent; no session yet | PASS (HTTP redirect to OTP page; e-mail MANUAL) |
| 26 | Incorrect credentials | Wrong password | “Invalid username or password.” | PASS |
| 27 | Forgot link visibility | After 1 and 2 failures | Hidden then visible | PASS |
| 28 | Tier 1 lockout | Third failure | 15 seconds, banner “Too many failed attempts: 3”, tier 1 | PASS |
| 29 | Tier 2 lockout | Sixth failure | 30 seconds, banner count 6, tier 2 | PASS (service-level) |
| 30 | Tier 3 lockout | Ninth failure | 60 seconds, banner count 9, tier 3 | PASS (service-level) |
| 30a | Failure counter visible | First and second failures | “Failed attempts: 1/2” and “X more attempts…” | PASS |
| 30b | Next-threshold notice | After a lockout expires | Count and next 3/6/9 threshold with the next duration | PASS |
| 31 | Lockout survives reload/cookies | New request while locked | Refused from database state | PASS |
| 32 | IP block threshold | 10 failures across 10 usernames from one IP | Block row, remaining > 0 | PASS |
| 33 | Block active | Request from blocked IP | Refused | PASS (service-level) |
| 34 | Forgot Password identify | Known username + CAPTCHA | 302 to answer step; 3 own questions | PASS |
| 35 | Forgot Password unknown user | Unknown username | Same screen with 3 decoy questions | PASS |
| 36 | Wrong security answer | Wrong text | “Your answer is incorrect.” + same lockout/IP counting | PASS |
| 37 | Correct security answer | Q2 answer `bantay` | Reset OTP issued; redirect to OTP page | PASS (e-mail MANUAL) |
| 38 | Change Password URL direct | No reset session | Redirect to Forgot Password with message | PASS |
| 39 | Change Password mismatch | Different new/confirm | “Mismatch Password” | PASS |
| 40 | Current password wrong | Wrong current | “Your current password is incorrect.” | PASS |
| 41 | Reuse current password | New = current | “You cannot reuse a recent password.” | PASS |
| 42 | Successful change | Valid new password | 302 success; new hash verifies; history row added; session ID regenerated | PASS |
| 42a | Admin sets salary | Admin Payroll saves ₱24,000 for a test teacher | Salary encrypted; employee's profile shows the new amount | PASS |
| 42b | Admin credits salary | Admin Payroll clicks Credit salary | Wallet +₱24,000; salary history and transaction created; second credit refused | PASS |
| 43 | Own dashboard | Teacher session | Renders only own wallet/salary | PASS |
| 44 | Other teacher record | Change an ID in a URL/request | No page accepts an owner ID; queries use session ID | PASS (code review + page tests) |
| 45 | Admin page as teacher | GET admin dashboard | 403 “Access denied” + `ADMIN_ACCESS_DENIED` | PASS |
| 46 | Admin JSON as teacher | GET endpoint with JSON headers | 403 JSON | PASS |
| 47 | Admin page as admin | GET | 200, summary/chart/top IPs/flags/events | PASS |
| 48 | Admin JSON as admin | GET | 200 JSON payload | PASS |
| 49 | Logged-out admin JSON | No session | 401 JSON, no data | PASS |
| 50 | Valid transfer | Review then confirm ₱1,000 | Completed, reference, balance reduced | PASS |
| 51 | Insufficient balance | ₱999,999 | Refused, no balance change | PASS |
| 52 | Negative amount | `-5` | Refused | PASS |
| 53 | Duplicate token | Reuse client token | Refused | PASS |
| 54 | Withdrawal | Review then confirm ₱500 | Pending request, amount held, balance reduced | PASS |
| 55 | Salary ownership | Salary page | Only own rows | PASS |
| 56 | XSS in username | `<script>alert(1)</script>` at log-in, then dashboard | Escaped; no literal script tag | PASS |
| 57 | SQL injection | `' OR '1'='1` as username | No account, no SQL error | PASS |
| 58 | CSRF missing | POST without token | 400, `CSRF_REJECTED` | PASS |
| 59 | Security headers | Inspect response | CSP, nosniff, DENY, Referrer-Policy, Permissions-Policy, no-store | PASS |
| 60 | Protected folders | Browser requests | 403/404 for `php/`, `scripts/`, `database/`, `config.sample.php` | PASS |
| 61 | Logout | POST logout then open dashboard | 302 to log-in; session destroyed | PASS |
| 62 | Back after logout | Same session cookie | Dashboard redirects; no content | PASS |
| 63 | Normal user 15-second idle | Teacher `last_activity` 16 s old | Session destroyed; 15-second message | PASS |
| 63a | Administrator 15-minute idle | Admin `last_activity` 16 s old | Admin session still active | PASS |
| 63b | Admin override | Set teacher timeout to 300 s; 16 s-old session | Session still active; page shows 300 s | PASS |
| 64 | Background refresh does not extend session | Admin JSON refresh | `URIOSPAY_NO_ACTIVITY_TOUCH` path; session still expires | PASS (code + 401 after expiry) |
| 65 | Monitor patterns | Isolated database with 4 planted patterns | 4 flags written; second run 0 new | PASS |
| 66 | Monitor browser access | GET `scripts/monitor.php` | 404 | PASS |
| 67 | Security flags dedupe | Run monitor twice | 4 then 0 new | PASS |

## 3. Tests that must be performed manually

These are not marked PASS.

| Test | Why manual | What to record |
|---|---|---|
| Real registration e-mail | Needs the owner's inbox and live Gmail | Screenshot of the OTP e-mail and time received |
| Real log-in OTP | Same | Screenshot of the OTP screen and e-mail |
| Reset OTP end-to-end | Same | Screenshot of reset code and successful change |
| Lockout alert e-mail content | Needs inbox | Screenshot showing count, time, IP, browser |
| Password-changed e-mail | Needs inbox | Screenshot |
| Idle timeout demonstration | Teacher 15 s; admin 15 min | Screenshot of teacher expiry and admin still active |
| Admin session-timeout override | Accounts page | Screenshot of the select and the updated user label |
| Chrome Back button after expiry | Browser behaviour | Screen recording/screenshot |
| Responsive layout | Chrome device toolbar | Screenshots at desktop/tablet/mobile |
| Browser console | Chrome DevTools | Confirm zero JS errors on each page |
| Two-user isolation in the UI | Create two real accounts | Screenshot that each sees only own data |
| Administrator creation script | Interactive CLI; needs a real password | Terminal screenshot without password |
| `php scripts\test_mail.php` | Sends a real message | Screenshot of received mail |
| Screenshots and Git commits | Owner's process | Follow the screenshot and Git guides |

## 4. Notes and limitations

- The test environment stopped Apache/MySQL between some tool calls. This is an
  environment issue, not an application error; scripts were re-run after
  restarting XAMPP.
- The SMTP connection was not reliably available during automated testing.
  OTP issuance, hashing, expiry, cancellation and single-use were tested at the
  service level; actual delivery remains manual.
- CAPTCHA tests used a server-session challenge injected by a local CLI helper,
  which is equivalent to a human typing the image. No production bypass exists;
  the helper is outside the project and was not shipped.
- Temporary test accounts were deleted. The final database contains the project
  owner's account and the three intentional demo accounts listed in the private
  `demo-accounts.txt`; no other seeded teacher or staff account exists.
- The monitor test used an isolated copy of the schema and was dropped
  afterwards. The production `security_flags` table is not pre-filled with fake
  incidents.
- The 15-second timeout for normal users makes multi-page automated checks difficult; the tests
  above create a fresh session and perform requests in one command.
- After the automated tests, the development database was reset to a clean
  schema (16 tables, 8 questions) and the project owner then registered an
  account during manual use. That account was preserved; the test results above
  were observed before the reset and re-running the scripts reproduces them.

## 5. Reproduce the automated checks

```powershell
cd C:\xampp\htdocs\UriosPay
php scripts\show_seed.php
php scripts\test_db.php
php scripts\test_schema.php
php scripts\monitor.php
```

For the browser/HTTP checks and the exact payloads used, see the development
journal and the screenshot guide. Never run these tests against real user data.

## 6. Self-test checklist (handout Sec. 18) — status

| Handout check | Status |
|---|---|
| Can any password/answer/OTP/encrypted field be read in the database? | No — verified |
| JavaScript off, bad registration input still caught? | Yes — server validation is independent |
| 3 failures, reload/clear cookies/re-enable button — still locked? | Yes — database-backed |
| Alert e-mail arrived with time, IP, browser? | MANUAL — needs inbox |
| OTP step skipped by typing the user page URL? | No — session gate |
| Change Password URL typed directly? | No — redirects |
| 3 wrong OTPs then correct — correct fails? | Yes |
| Old OTP after expiry works? | No |
| `' OR '1'='1` — SQL error or log-in? | No |
| `<script>alert(1)</script>` on dashboard — alert? | No — escaped |
| Delete CSRF/CAPTCHA and submit — accepted? | No |
| Wrong username vs wrong password messages identical? | Yes |
| Change password to current — accepted? | No |
| Idle past timeout - still logged in? | No for teacher/staff; administrators use 15 min |
| Normal user opens admin URL? | No — 403 |
| Logged out, JSON endpoint returns data? | No — 401 |
| `scripts/monitor.php` in browser runs? | No — 404 |
| Any button/code edits or deletes a log row? | No |
| Git history contains passwords/keys? | **Needs rotation/purge — see §7** |
| Countdown matches configured seconds? | Yes - lockout 15/30/60; idle 15 s normal / 15 min admin |
