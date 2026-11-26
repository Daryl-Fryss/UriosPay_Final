# Week 3 Development Journal — Authentication Security

**Week:** 3 (authentication security)
**Work session date:** 17 November 2026
**Honesty note:** lockout, IP blocking, session and page behaviour were tested
locally; alert e-mail delivery and browser screenshots remain manual.

## What I built this week

- Two-step log-in: username, password and CAPTCHA, then a separate e-mail OTP.
  No session is created until the OTP is correct.
- Uniform “Invalid username or password.” message, with a dummy hash comparison
  for unknown usernames to reduce timing differences.
- Server-side progressive lockout: 3 failures → 15 s, 6 → 30 s, 9 → 60 s, with a
  visible countdown and disabled log-in/register controls. State lives in
  `login_lockouts`, so reloads and cookie clearing do not help.
- Global per-IP block: 10 failed password attempts in 10 minutes across any
  usernames, using `REMOTE_ADDR`, a rolling window and `ip_blocks`.
- Forgot Password link appears after 2 failures (UI requirement; server rules
  unchanged).
- Session hardening: HttpOnly, SameSite=Lax, strict mode, ID regeneration after
  authentication, server-side idle timeout, full destruction on logout.
- 15-second idle timeout for teacher/staff accounts, 15 minutes for the
  administrator, with a per-user override on the Accounts page; background
  dashboard refresh does not count as activity.
- Security alert e-mails at lockout tiers and after password changes.
- Security headers: CSP, nosniff, X-Frame-Options DENY, Referrer-Policy,
  Permissions-Policy, no-store caching.
- Activity logging for `LOGIN_FAILED`, `LOGIN_SUCCESS`, tiers, `IP_BLOCKED`,
  `OTP_SENT`, `OTP_FAILED`, `CSRF_REJECTED`, `CAPTCHA_FAILED` and more.

## Where I got stuck

- Testing multiple pages with the 15-second teacher timeout required creating fresh
  sessions immediately before each batch.
- The environment stopped Apache/MySQL between some commands; I restarted them
  and repeated the checks.
- The first lockout test script accidentally called a service function with the
  wrong number of arguments; the error handler exposed the mistake only in the
  private log, which was useful.

## How I solved it

- Verified the exact lockout timings through the service and the HTTP page:
  15/30/60 seconds, persisted in the database, with the countdown shown.
- Verified 10 failures across 10 different usernames from one IP created a block.
- Verified the expired-session message text and that the old session cookie no
  longer works after logout.
- Verified CSRF rejection (400), XSS escaping and the teacher→admin 403 path.

## What I learned about security

- Client-side countdowns are feedback only; the server must re-check the lockout
  on every POST.
- Counting failures per IP across accounts is materially different from
  per-account lockout and catches distributed username guessing.
- An automatic refresh must not silently extend a session; the “touch” decision
  belongs on the server.
- Session regeneration after authentication and after a password change is easy
  to forget and easy to test.

## Commits this week (count)

**0 commits made in this session.** Use the Week 3 commit list. Screenshots of
the lockout, IP block and alert e-mail still need to be captured by the owner.
