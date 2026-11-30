# UriosPay Requirements Checklist

**System:** UriosPay — Teacher Salary Wallet and Transaction Monitoring System
**Course:** IT 107 Information Assurance and Security 1, Final Laboratory Project
**Source of truth:** `Security1_Student_Handout.docx`, approved proposal, and the
updated authoritative settings in `docs/seed-settings.md`.
**How to read:** `[x]` = built **and** exercised in this workspace. `[ ]` =
still requires the owner (live inbox, screenshot, browser check, commit/push).
No Student Seed Table is included.

## 1. Layout (Sec. 3) [G1, G2, G3]

- [x] System name above the header on public pages and in the app sidebar
- [x] Header links in the upper-right, following log-in state
- [x] Log-out absent for visitors
- [x] Footer copyright on public and authenticated pages
- [x] Field names above inputs
- [x] Required red asterisk and optional red “optional”
- [x] ID placeholder `xxxx-xxxx`
- [x] Errors directly under their fields
- [x] Responsive layout at desktop/tablet/mobile CSS breakpoints
- [x] No inline authored CSS or JavaScript
- [ ] Owner captures the responsive screenshots

## 2. Registration (Sec. 4) [F1, F2, S3]

- [x] Five-page registration wizard: Personal, Address, Account details,
      Account questions, Employment
- [x] Draft saved between pages; Back keeps the entered values (password must
      be re-entered if the user returns to Account details)
- [x] ID Number format, primary key, duplicate message
- [x] First, Middle (optional), Family Name, Name Extension (optional)
- [x] Every name rule (letters, no digits/symbols, no double space, not all caps,
      no triple letters, Title Case, 2–50)
- [x] Name Extension Jr./Sr./Other typed value; Roman numerals accepted
- [x] Birthdate with read-only Age calculated on the server
- [x] Under-18 and future dates refused
- [x] Six address fields with validation and Title Case connectors
- [x] E-mail valid, lowercase, ≤100, unique
- [x] Username 6–20, letters/digits, starts with a letter, unique
- [x] Live username availability check
- [x] Password 8–64 / 72 bytes, live strength meter, only Strong accepted
      (uppercase + lowercase + number + special character)
- [x] Confirmation match
- [x] Three different questions from the handout bank + hashed answers
- [x] Four approved registration system fields with server-side whitelists
- [x] Monthly salary is set and credited only by the payroll administrator
- [x] Privacy Notice linked; consent unchecked by default with exact wording
- [x] Consent date/time stored
- [x] Honeypot silently refused and logged
- [x] Dropdown values checked server-side
- [x] Validation works with JavaScript off (server is authoritative)
- [x] Exact handout error messages for core rules
- [ ] Owner captures registration screenshots

## 3. Authentication questions (Sec. 5 / updated) [F5, S1]

- [x] Uses the eight-question bank with the updated high-school wording
- [x] User chooses exactly three different questions
- [x] All answers required
- [x] Answers 2–50, letters/spaces, no double spaces
- [x] Lowercased then bcrypt-hashed
- [x] Never displayed or returned in any response

## 4. E-mail OTP (Sec. 6) [F3, S1, S5]

- [x] Used for registration, log-in and Forgot Password
- [x] Six digits from `random_int`
- [x] Stored hashed with purpose, expiry, attempts
- [x] Expires after 5 minutes; e-mail states the expiry
- [x] Three wrong entries cancel the code
- [x] Single use; new code cancels previous
- [x] 60-second resend cooldown with visible countdown
- [x] At most 3 resends per 15 minutes
- [x] OTP page cannot be skipped by URL
- [x] E-mail has system name, purpose, code, expiry, warning line
- [x] No password and no auto-login link
- [x] PHPMailer over SMTP
- [ ] Owner verifies live delivery in a real inbox
- [ ] Owner captures OTP e-mail screenshots

## 5. CAPTCHA (Sec. 7) [F6, S7]

- [x] Registration
- [x] Log-in
- [x] Forgot Password
- [x] Verified on the server; missing/wrong/expired refused
- [x] No secret key required for the own-image CAPTCHA
- [x] Design decision: failed CAPTCHA does **not** count as a failed log-in

## 6. Log-in and lockout (Sec. 8) [F4, S4, S5, S8, S9]

- [x] Username, password and CAPTCHA required
- [x] Correct password sends OTP; no session before OTP
- [x] Correct OTP creates the session and regenerates the ID
- [x] One message for every credential failure
- [x] Show Password toggle
- [x] Forgot Password link appears after 2 failures
- [x] 3→15 s, 6→30 s, 9→60 s lockout
- [x] Failed-attempt count visible; next threshold and lockout length shown
- [x] Full 15/30/60 seconds starts after the alert e-mail is sent
- [x] Countdown matches the configured seconds
- [x] Log-in and register links disabled while locked
- [x] Lockout survives reload/cookies/edited controls
- [x] Successful log-in resets the counter
- [x] Every protected page checks the session first
- [x] Back button does not show protected content after logout
- [x] Normal users: 15-second idle timeout with exact message
- [x] Administrators: 15-minute idle timeout; 15-second rule does not apply
- [x] Administrator can change a teacher/staff session timeout from Accounts
- [ ] Owner demonstrates the idle timeout and the admin override
- [ ] Owner captures the lockout countdown screenshots

## 7. Security alert e-mails (Sec. 9) [F7]

- [x] Tier 1 alert implemented
- [x] Tier 2 and tier 3 once per tier
- [x] Password-change alert
- [x] No alert for a non-existent username
- [x] Includes failure count, PHT time, IP, user agent
- [x] “If this was not you…” with recovery link
- [x] No password in the message
- [x] Log-in page does not say an alert was sent
- [x] Every alert logged `ALERT_EMAIL_SENT`
- [ ] Owner verifies the real e-mail content/screenshot

## 8. Forgot and Change Password (Sec. 10–11) [F5, S5, S9]

- [x] Step 1 username + CAPTCHA
- [x] Step 2 shows only the user's three questions (decoys for unknown)
- [x] Answer + re-enter must match before checking
- [x] Wrong answer counts toward the same lockout/IP rules
- [x] Step 3 reset OTP follows every OTP rule
- [x] Change Password opens only after correct OTP
- [x] Direct Change Password URL refused
- [x] Unknown username behaves like a real one
- [x] Change Password has strength meter and confirmation
- [x] Same length rules as registration; only Strong accepted
- [x] Last three passwords cannot be reused
- [x] “Successfully Change Password” and “Mismatch Password” messages
- [x] New password hashed
- [x] Reset used up; reload/back cannot reuse it
- [x] Password-changed e-mail sent
- [ ] Owner verifies the reset e-mail end-to-end

## 9. Required protections (Sec. 12) [S1–S11]

- [x] 1. SQL injection: prepared statements for all application queries
- [x] 2. XSS: escaping on server pages and `textContent` on JSON refresh
- [x] 3. CSRF: token on every POST, server check, rejection logged
- [x] 4. Username enumeration: identical messages; decoy recovery questions
- [x] 5. IP blocking: 10 failures / 10 minutes across accounts
- [x] 6. Session hardening: regenerate, HttpOnly, SameSite, idle timeout, destroy
- [x] 7. Password history: last three hashes
- [x] 8. Honeypot: hidden field, silent refusal
- [x] 9. Activity log: required events with time/IP/browser
- [x] 10. Error handling: no PHP/SQL error to users; private log
- [x] 11. Secrets outside web root; sample sanitized; `.gitignore`
- [ ] 11b. Owner rotates/purges any secret present in Git history
- [x] 12. Security headers: CSP, nosniff, frame denial, referrer/permissions
- [x] 13. AES-256-GCM encryption with random IV and auth tag

## 10. Monitoring dashboard (Sec. 13) [F8, S5, S6, S11, G3]

- [x] Admin role only, created by CLI script
- [x] Admin logs in through the same password + OTP flow
- [x] Normal user sees "Access denied"; `ADMIN_ACCESS_DENIED` logged
- [x] Admin-only Payroll page sets employee salaries and posts one credit per month
- [x] Every dashboard visit logs `ADMIN_VIEWED_DASHBOARD`
- [x] Summary cards: successful, failed, locked, blocked, OTPs, alerts, flags
- [x] 24-hour failed-login chart with local Chart.js
- [x] Top five IPs with blocked status
- [x] Monitor flags displayed
- [x] Latest 50 events with date/type/username/IP filters
- [x] No edit, delete or clear-log controls
- [x] No UPDATE/DELETE code path for the log
- [x] JSON endpoint refreshes every 60 seconds and checks the admin session
- [x] JSON returns no data when logged out
- [x] All displayed values escaped
- [ ] Owner captures dashboard screenshots

## 11. Events to log (Sec. 13.4) [Protection 9]

- [x] `REGISTERED`
- [x] `ACCOUNT_VERIFIED`
- [x] `LOGIN_SUCCESS`
- [x] `LOGIN_FAILED` (username stored exactly as typed)
- [x] `OTP_SENT`
- [x] `OTP_FAILED`
- [x] `LOCKOUT_TIER_1/2/3`
- [x] `IP_BLOCKED`
- [x] `ALERT_EMAIL_SENT`
- [x] `RESET_REQUESTED`
- [x] `PASSWORD_CHANGED`
- [x] `CAPTCHA_FAILED`
- [x] `CSRF_REJECTED`
- [x] `ADMIN_VIEWED_DASHBOARD`
- [x] `ADMIN_ACCESS_DENIED`
- [x] Additional useful events (logout, session expired, profile/settings,
      GCash link, honeypot) are also recorded

## 12. Monitoring script (Sec. 14) [F9]

- [x] Runs with `php scripts\monitor.php`
- [x] Reads the last 24 hours
- [x] Pattern 1: one IP at/above 10 failures
- [x] Pattern 2: one username from 3+ IPs
- [x] Pattern 3: 5+ OTP failures in 10 minutes
- [x] Pattern 4: successful log-in 12 AM–5 AM PHT
- [x] Writes `security_flags` with no duplicate per pattern/target/day
- [x] Prints a console summary
- [x] Prepared statements
- [x] Not reachable from the browser
- [ ] Owner schedules it with Task Scheduler (guide provided)

## 13. Project structure (Sec. 15) [S10, P1]

- [x] `css/`, `js/`, `php/`, `images/`, `scripts/monitor.php`, `docs/`
- [x] `config.php` outside web root, not committed
- [x] `config.sample.php` contains fake values only
- [x] `.gitignore` lists config, vendor, logs
- [x] Directory listing off
- [x] Direct `.php` / `.sql` / `.md` / sample requests blocked
- [x] Design decision written for hiding JavaScript

## 14. Submission package (Sec. 16.2) [P1–P6]

- [x] Git repository with 30+ commits across 4 weeks (35+ commits, 2–25 November; owner still needs to push)
- [x] SQL dump with required tables and at least 5 test records (`database/uriospay_demo.sql`)
- [x] System Proposal (scope) documented; signed Appendix A held by owner (owner must sign the printed copy)
- [x] Authoritative settings table documented (no Student Seed Table)
- [x] Threat Model (`docs/threat-model.md`)
- [x] Design Decisions (`docs/design-decisions.md`)
- [x] Privacy note (`docs/privacy-note.md`)
- [x] Error Message Mapping (`docs/error-message-mapping.md`)
- [x] Development Journals (`docs/journals/`)
- [x] Test accounts: one admin and two teachers created; passwords in the private `demo-accounts.txt`

## 15. Checkpoints (Sec. 16.1)

- [x] **Checkpoint 1** code/evidence prepared (owner still needs the real test e-mail screenshot and push)
- [x] **Checkpoint 2** registration, consent, OTP, CAPTCHA implemented and tested
- [x] **Checkpoint 3** log-in OTP, lockout, alerts (code), recovery, activity log
- [x] **Checkpoint 4** protections, dashboard, monitor script
- [ ] **Demo** run end-to-end on the presentation machine

## 16. Demo preparation (Sec. 17–18) [D1, D2, A1, A2]

- [ ] Can explain every feature in own words
- [ ] Ran the full self-test checklist personally
- [ ] Rehearsed the demo order
- [ ] Ready to build one new small requirement live
- [ ] Screenshots captured per `docs/screenshot-guide.md`
- [ ] Commit hashes verified after push

## 17. Additional functional features

- [x] Admin withdrawal review: approve, complete, and reject (with automatic refund)
- [x] Admin account management: reset password, unlock, suspend/activate, delete
- [x] Admin view of each employee's salary history
- [x] User change e-mail with verification code sent to the new address
- [x] User update of the three authentication questions and answers
- [x] User cancel of a pending withdrawal with refund
- [x] Transaction history CSV export
- [x] Transaction receipt e-mail preference
- [x] CLI database backup and restore scripts

## Design Decisions (“Your call”)
- [x] Password hashing algorithm and settings
- [x] Strong-password rule (uppercase + lowercase + number + special character)
- [x] Why answers are hashed
- [x] Does a failed CAPTCHA count as a failed log-in?
- [x] Why disabling the back button is not enough
- [x] How a verified user reaches Change Password
- [x] Should the app database account delete log rows?
- [x] Scheduling `monitor.php` every 15 minutes
- [x] Can a JavaScript file be hidden?
- [x] Hashing versus encryption
