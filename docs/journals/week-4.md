# Week 4 Development Journal — Recovery, Monitoring and Integration

**Week:** 4 (recovery, monitoring, integration)
**Work session date:** 25 November 2026
**Honesty note:** the final documentation was written in the same session. The
15-second teacher timeout and 15-minute administrator timeout are now per user;
an administrator can override a teacher’s timeout. Real inbox tests and
screenshots remain manual tasks; Git commits were made in this session.

## What I built this week

- Forgot Password flow: username + CAPTCHA, the user's own three questions,
  answer + re-enter, hashed comparison, reset OTP, then a guarded Change
  Password page.
- Unknown usernames receive decoy questions and the same messages; no “no such
  user”.
- Change Password with current-password re-authentication, strength rules,
  confirmation, last-three-password history, session regeneration, audit event,
  in-app notification and e-mail alert.
- Reset markers in the session (`reset_verified`, timestamp, 10-minute limit) so
  the Change Password URL cannot be opened directly and cannot be replayed.
- CLI monitor `scripts/monitor.php` with four patterns: IP over threshold,
  multi-IP account targeting, OTP guessing in 10 minutes, and 12 AM–5 AM
  log-ins. Daily deduplication via a unique key.
- Administrator security centre with eight summary cards, a 24-hour Chart.js bar
  chart, top five IPs with blocked status, monitor flags, latest 50 events and
  date/event/username/IP filters.
- Administrator-only Payroll page for setting salaries and posting monthly credits.
- Read-only JSON endpoint with a 60-second refresh, admin session check and 401
  when logged out.
- Wallet, salary history, GCash linking, two-step transfer, withdrawal
  requests, transaction history, notifications and profile/settings.
- Documentation set: proposal/scope, threat model, design decisions, privacy
  note, error mapping, installation, database, SMTP, testing, Git guide,
  screenshot guide and demo guide.

## Where I got stuck

- Proving that the admin JSON endpoint returns nothing when logged out required
  sending the JSON `Accept` header; a normal browser navigation correctly
  redirects to log-in instead.
- The monitor needed realistic test events. I used an isolated copy of the
  database so the real audit log and dashboard were not filled with fake
  incidents, then dropped it.
- The first placeholder hash in the log-in timing comparison was mistyped; I
  replaced it with a valid bcrypt hash.
- The 15-second teacher session made long manual page walks impractical; each test batch
  created a fresh session first.

## How I solved it

- Ran the monitor twice in the isolated database: 4 flags on the first run, 0
  new on the second.
- Verified all four monitor patterns and the printed report format.
- Verified transfer and withdrawal review/confirm flows, insufficient balance,
  duplicate token, ownership filtering and that the balance changed correctly.
- Verified the admin page and JSON with an administrator session and 403 with a
  teacher session.
- Deleted all temporary accounts; the final database has zero users.

## What I learned about security

- Recovery is the easiest place to accidentally create a bypass; a session gate
  plus a timestamp plus single-use OTP closes the obvious holes.
- Monitoring is only useful if duplicate flags and noise are controlled.
- Read-only means the database account itself must lack UPDATE/DELETE, not just
  the UI.
- Honest documentation is part of the deliverable: untested items must stay
  untested in the report.

## Commits this week (count)

**24 commits made in this session (25 November 2026).** They group the
completed feature set, documentation, schema, demo dump and test accounts. The
owner still must push and record the final hash with `git rev-parse HEAD` after
confirming the push. No screenshot or hash is claimed until it actually exists.
