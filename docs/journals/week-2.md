# Week 2 Development Journal — Registration and Verification

**Week:** 2 (registration and verification)
**Work session date:** 17 November 2026
**Honesty note:** the code was written and server-tested in one session. Live
Gmail delivery and the screenshots are still manual tasks.

## What I built this week

- `register.php` with every core field, four approved registration system fields, complete
  address, calculated age, three chosen questions and hashed answers.
- Server-side validation for ID format, name rules, birthdate/age, address,
  e-mail, username, password strength, contact number, employee type, date
  hired, position and salary.
- Privacy Notice (`privacy.php`) with the exact consent wording, stored consent
  timestamp and a required unticked checkbox.
- Honeypot plus minimum form time, with silent refusal and `HONEYPOT_TRIGGERED`
  logging.
- Own PHP GD image CAPTCHA used on registration, log-in and Forgot Password;
  server-verified, hashed in the session, expiring after 5 minutes and
  single-use.
- Six-digit `random_int()` OTPs, stored only as bcrypt hashes, with 5-minute
  expiry, three-attempt cancellation, single use, 60-second resend cooldown and
  a 3-resend/15-minute limit.
- PHPMailer templates for registration, log-in and reset OTPs.
- `verify_otp.php`, which cannot be opened without the matching server-side
  pending state.

## Where I got stuck

- The live CAPTCHA cannot be automated honestly, so I injected a known challenge
  into a local session only for testing. The production page still verifies the
  image on the server.
- Automated registration initially failed because PowerShell's `%s` date was
  timezone-shifted, making the form look “too fast”. I switched to PHP's
  `time()` for the test payload.
- Gmail SMTP connectivity was intermittent; OTP issuance and verification were
  tested at the service level while delivery remains manual.

## How I solved it

- Ran a full registration POST with a test account, confirmed the pending row,
  three answer hashes, one password-history row and one OTP row, then deleted
  the account.
- Tested three wrong OTPs cancelling the code, single use, expiry, cooldown and
  resend limit.
- Confirmed the duplicate/unique rules also exist as database constraints, not
  only in PHP.

## What I learned about security

- Client-side validation is a convenience; the server must repeat every rule.
- Hashing a 6-digit OTP is not enough on its own — expiry, attempt limits and
  single use are what make it safe.
- Answers to security questions are personal data and must never be returned by
  any endpoint.
- Silent honeypot refusal avoids teaching a bot what failed.

## Commits this week (count)

**0 commits made in this session.** Follow the Week 2 section of the commit
guide. Do not claim a push that did not happen.
