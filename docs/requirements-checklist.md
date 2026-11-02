# UriosPay Requirements Checklist

**System:** UriosPay: A Secure Digital Wallet Registration, Authentication, and Transaction Monitoring System
**Course:** IT 107 Information Assurance and Security 1, Final Laboratory Project
**School:** Caraga State University, BS Information Technology, 1st Semester A.Y. 2026-2027
**Source of truth:** `Security1_Student_Handout.docx`
**Seed:** D1 = 3, D2 = 1 (see `seed-table.md`)

## How to use this file

- `[ ]` means not done yet. Change it to `[x]` only when the feature is built **and** you have tested it.
- The IDs in brackets (F1, S3, G2, ...) are the rubric IDs from Section 19 of the handout.
- Handout section numbers are shown as "Sec. N".

## 1. Layout (Sec. 3) [G1, G2, G3]

- [ ] System name (UriosPay) appears above the header on every page
- [ ] Header links sit in the upper-right corner
- [ ] Header links follow login state:
  - [ ] Home (logged out): Home, Register, Log-in
  - [ ] Log-in page: Home, Register
  - [ ] Register page: Home, Log-in
  - [ ] After log-in: Home, Log-out
- [ ] Log-out never appears for a visitor
- [ ] Footer has a copyright statement
- [ ] Field name sits above the input box
- [ ] Required fields show a red asterisk
- [ ] Optional fields show the word "optional" in red
- [ ] ID Number placeholder is `xxxx-xxxx`
- [ ] Each error message appears directly under its own field
- [ ] Layout holds in a narrow window
- [ ] No inline CSS and no inline JavaScript

## 2. Registration (Sec. 4) [F1, F2, S3]

- [ ] ID Number: format `xxxx-xxxx`, primary key, duplicate message shown
- [ ] First Name, Middle Name (optional), Family Name, Name Extension (optional)
- [ ] Name rules applied to all four name fields (see `seed-settings.md`)
- [ ] Name Extension dropdown: Jr., Sr., Other (typed value saved exactly, not added to the list)
- [ ] Birthdate with read-only Age; server recalculates age
- [ ] Under 18 and future dates rejected
- [ ] Address: Purok/Street, Barangay, Municipality/City, Province, Country, ZIP Code
- [ ] Email: valid, lowercase, max 100 characters, unique
- [ ] Username: seeded length, letters and digits, starts with a letter, unique
- [ ] Live username-availability check shown under the field
- [ ] Password: seeded minimum, maximum 64
- [ ] Live strength meter (Weak, Medium, Strong); Weak cannot be submitted
- [ ] Re-enter Password must match
- [ ] Three authentication questions and answers
- [ ] System fields from the approved proposal (Appendix A)
- [ ] Privacy Notice page linked from the form
- [ ] Consent checkbox unchecked by default, with the exact handout wording
- [ ] Consent date and time stored
- [ ] Honeypot field present and refused silently when filled
- [ ] Every dropdown value checked against its allowed list on the server
- [ ] All validation works with JavaScript turned off
- [ ] Exact error messages from Sec. 4.10 used

## 3. Authentication questions (Sec. 5) [F5, S1]

- [ ] Question A = Q2, Question B = Q5, Question C = Q7
- [ ] All three answers required
- [ ] Answers are 2-50 characters, letters and spaces only, no double spaces
- [ ] Answers converted to lowercase, then hashed

## 4. Email OTP (Sec. 6) [F3, S1, S5]

- [ ] OTP used in Registration, Log-in and Forgot Password
- [ ] Six digits from `random_int`
- [ ] Stored hashed with purpose, expiry and attempt counter
- [ ] Expires after 4 minutes, and the email states the expiry time
- [ ] Three wrong entries cancel the OTP (even the correct code then fails)
- [ ] Single use; a new OTP cancels the previous one
- [ ] Resend cooldown of 60 seconds with a visible countdown
- [ ] Maximum 3 resends per 15 minutes
- [ ] OTP page cannot be skipped by typing the next URL
- [ ] Email includes system name, purpose, code, expiry time and the "If you did not request this code..." line
- [ ] Email never contains the password or a direct log-in link
- [ ] Sent with PHPMailer through SMTP

## 5. CAPTCHA (Sec. 7) [F6, S7]

- [ ] On Registration
- [ ] On Log-in
- [ ] On Forgot Password
- [ ] Verified on the server (missing or wrong CAPTCHA is refused)
- [ ] Secret key kept in the config file, never in JavaScript
- [ ] Design decision written: does a failed CAPTCHA count as a failed log-in?

## 6. Log-in and lockout (Sec. 8) [F4, S4, S5, S8, S9]

- [ ] Username, password and CAPTCHA required
- [ ] Correct credentials send the log-in OTP; no session yet
- [ ] Correct OTP creates the session and regenerates the session ID
- [ ] One message for every failure: "Invalid username or password."
- [ ] Show Password toggle
- [ ] "Forgot Password? Reset Here" appears after 3 consecutive failures
- [ ] Lockout after 3 failures: 18 seconds
- [ ] Lockout after 6 failures: 36 seconds
- [ ] Lockout after 9 failures: 72 seconds
- [ ] Visible countdown matches the seeded seconds exactly
- [ ] Log-in button and "Please register here" link disabled while locked
- [ ] Lockout survives reload, cleared cookies and edited buttons
- [ ] Successful log-in resets the failure counter
- [ ] Every protected page checks the session first
- [ ] Back button does not show a protected page after log-out
- [ ] Idle timeout of 8 minutes, with a warning 1 minute before

## 7. Security alert emails (Sec. 9) [F7]

- [ ] Email at lockout tier 1
- [ ] Email at tier 2 (once)
- [ ] Email at tier 3 (once)
- [ ] Email after a successful password change
- [ ] No email for a username that does not exist
- [ ] Email shows failed-attempt count, Philippine date and time, IP address, user agent
- [ ] Email says "If this was not you, reset your password now" with a Forgot Password link
- [ ] Email never contains any password
- [ ] Log-in page never reveals that an alert was sent
- [ ] Every alert logged as `ALERT_EMAIL_SENT`

## 8. Forgot Password and Change Password (Sec. 10-11) [F5, S5, S9]

- [ ] Step 1: username and CAPTCHA
- [ ] Step 2: "Choose the following question" shows only the user's three questions
- [ ] Your Answer and Re-enter Answer must match before checking
- [ ] Wrong answer counts toward the same lockout as log-in
- [ ] Step 3: reset OTP sent, following every OTP rule
- [ ] Step 4: Change Password opens only after the correct OTP
- [ ] Typing the Change Password URL directly does not open it
- [ ] Unknown username behaves exactly like a real one
- [ ] Change Password: Enter Password with strength meter, plus Re-enter Password
- [ ] Same length rules as registration; Weak not accepted
- [ ] Last 3 passwords cannot be reused: "You cannot reuse a recent password."
- [ ] Success message: "Successfully Change Password"
- [ ] Mismatch message: "Mismatch Password"
- [ ] New password is hashed
- [ ] Reset is used up (reload or back cannot reuse it)
- [ ] "Your password was changed" email sent

## 9. The 13 required protections (Sec. 12) [S1-S11]

- [ ] 1. SQL injection: prepared statements for every query
- [ ] 2. XSS: `htmlspecialchars` on all displayed data, including dashboard log data
- [ ] 3. CSRF: token in every POST form, checked on the server
- [ ] 4. Username enumeration: identical messages in Log-in and Forgot Password
- [ ] 5. IP blocking: 9 failures in 10 minutes from one IP blocks it for 10 minutes
- [ ] 6. Session hardening: regenerated ID, HttpOnly, SameSite, idle timeout, log-out destroys session
- [ ] 7. Password history: hashes of the last 3 passwords, reuse refused
- [ ] 8. Honeypot: hidden field, silent refusal
- [ ] 9. Activity log: every event in Sec. 13.4 recorded with time, IP and browser
- [ ] 10. Error handling: no PHP or SQL errors shown; real errors go to a log file outside the web root
- [ ] 11. Secrets: config outside the web root and listed in `.gitignore`; nothing in Git history
- [ ] 12. Security headers: `X-Frame-Options: DENY` and `X-Content-Type-Options: nosniff` on every page
- [ ] 13. Encryption at rest: at least one sensitive field with AES-256, random IV, decrypted only for its owner

## 10. Monitoring dashboard (Sec. 13) [F8, S5, S6, S11, G3]

- [ ] Admin role only; admin created in the database, never through registration
- [ ] Admin logs in through the same log-in, with OTP
- [ ] Normal user sees "Access denied" and `ADMIN_ACCESS_DENIED` is logged
- [ ] Every admin visit logs `ADMIN_VIEWED_DASHBOARD`
- [ ] Summary cards: successful log-ins, failed log-ins, accounts locked now, IPs blocked now, OTPs sent and failed, alert emails sent
- [ ] Bar chart of failed log-ins per hour for the last 24 hours (Chart.js kept in `js/`)
- [ ] Top 5 IP addresses by failures, with blocked status
- [ ] Flags written by the monitoring script
- [ ] Latest 50 events with filters: date range, event type, username, IP
- [ ] No edit, delete or clear-log buttons
- [ ] Code never runs UPDATE or DELETE on the activity log
- [ ] JSON endpoint refreshes every 60 seconds and checks for an admin session
- [ ] JSON endpoint returns nothing when logged out
- [ ] Every displayed value escaped

## 11. Events to log (Sec. 13.4) [P: protection 9]

- [ ] `REGISTERED`
- [ ] `ACCOUNT_VERIFIED`
- [ ] `LOGIN_SUCCESS`
- [ ] `LOGIN_FAILED` (username stored exactly as typed)
- [ ] `OTP_SENT`
- [ ] `OTP_FAILED`
- [ ] `LOCKOUT_TIER_1`
- [ ] `LOCKOUT_TIER_2`
- [ ] `LOCKOUT_TIER_3`
- [ ] `IP_BLOCKED`
- [ ] `ALERT_EMAIL_SENT`
- [ ] `RESET_REQUESTED`
- [ ] `PASSWORD_CHANGED`
- [ ] `CAPTCHA_FAILED`
- [ ] `CSRF_REJECTED`
- [ ] `ADMIN_VIEWED_DASHBOARD`
- [ ] `ADMIN_ACCESS_DENIED`

Each row stores: `id`, `event_type`, `username_typed`, `user_id`, `ip_address`, `user_agent`, `details`, `created_at`.

## 12. Monitoring script (Sec. 14) [F9]

- [ ] Runs with `php scripts/monitor.php`
- [ ] Reads the last 24 hours of the activity log
- [ ] Pattern 1: one IP with failures at or above 9
- [ ] Pattern 2: one username with failures from 3 or more different IPs
- [ ] Pattern 3: 5 or more `OTP_FAILED` for one account within 10 minutes
- [ ] Pattern 4: `LOGIN_SUCCESS` between 12:00 AM and 5:00 AM Philippine time
- [ ] Findings written to `security_flags` with no duplicate for the same pattern and target on the same day
- [ ] Console summary report printed
- [ ] Uses prepared statements
- [ ] Not reachable from the browser ("Page Not Found")

## 13. Project structure (Sec. 15) [S10, P1]

- [ ] `css/`, `js/`, `php/`, `images/`, `scripts/monitor.php`
- [ ] `config.php` outside the web root, never committed
- [ ] `config.sample.php` with fake values, committed
- [ ] `.gitignore` lists `config.php`, `vendor/` and the error log
- [ ] Directory listing turned off
- [ ] Opening a `.php` file directly shows "Page Not Found"
- [ ] Design decision written: what hiding a JavaScript file does and does not protect

## 14. Submission package (Sec. 16.2) [P1-P6]

- [ ] Git repository with at least 30 commits across at least 4 weeks
- [ ] SQL dump with all required tables and at least 5 test records
- [ ] System Proposal (Appendix A), signed
- [ ] Seed table on the first page of the documentation
- [ ] Threat Model (Appendix B), one row per protection
- [ ] Design Decisions document, one paragraph per "Your call"
- [ ] Privacy note (RA 10173): which fields are personal or sensitive, and why each is needed
- [ ] Error Message Mapping for every core and system field
- [ ] Development Journal, one entry per week
- [ ] Test accounts: one admin and two users, with inboxes you can open on demo day

## 15. Checkpoints (Sec. 16.1)

- [ ] **Checkpoint 1:** proposal approved, seed table filled, Git repo and `.gitignore` created, one test email sent
- [ ] **Checkpoint 2:** registration fully validated, privacy consent, registration OTP, CAPTCHA
- [ ] **Checkpoint 3:** log-in with OTP, lockout, alert emails, Forgot and Change Password, activity log
- [ ] **Checkpoint 4:** all 13 protections, dashboard, monitoring script
- [ ] **Demo:** everything live (Sec. 17)

## 16. Demo preparation (Sec. 17-18) [D1, D2, A1, A2]

- [ ] Can explain every feature in my own words
- [ ] Ran the full Self-test checklist (Sec. 18) myself
- [ ] Demo order rehearsed: bad input first, verify by OTP, log in, fail 3 times, show alert email, Forgot and Change Password, run script, open dashboard
- [ ] Ready to build one new requirement live, without AI

## Design Decisions required ("Your call" boxes)

Write one paragraph with reasoning for each:

- [ ] Password hashing algorithm and settings (Sec. 4.4)
- [ ] What makes a password Weak, Medium or Strong (Sec. 4.9)
- [ ] Why authentication answers are hashed, not stored as text (Sec. 5)
- [ ] Does a failed CAPTCHA count as a failed log-in? (Sec. 7)
- [ ] Why disabling the back button is not enough (Sec. 8.4)
- [ ] How the verified user reaches Change Password (Sec. 10)
- [ ] Should the app's database account be able to delete log rows? (Sec. 13.3)
- [ ] How to schedule `monitor.php` every 15 minutes (Sec. 14)
- [ ] Can a JavaScript file really be hidden? (Sec. 15)
- [ ] Hashing versus encryption (Sec. 12 note)
