# Week 1 Development Journal — Planning and Setup

**Week:** 1 (planning and setup)
**Work session date:** 17 November 2026
**Honesty note:** the implementation was completed in one consolidated session.
The four week headings follow the required project schedule; they are not a
claim that four separate calendar weeks of work occurred. Screenshots, real
inbox tests and Git commits are still pending and are not marked complete.

## What I built this week

- Read the IT 107 handout and the approved UriosPay system scope.
- Inspected the existing scaffold: schema, config loader, DB connection, error
  logger, seed settings, setup notes and test scripts.
- Found that no application pages existed yet, and that the seed settings were
  still the older draft values.
- Replaced the draft settings with the authoritative table: username 6–20,
  password minimum 8, names 50, forgot-link after 2, lockouts 15/30/60 s,
  OTP 5 minutes, idle 15 seconds for users / 15 minutes for admins, IP threshold
  10 in 10 minutes.
- Designed and imported the complete 16-table schema with foreign keys, unique
  keys, CHECK constraints, indexes and append-only triggers.
- Set up the project folders and shared PHP libraries: bootstrap, helpers,
  crypto, validation, activity logging, authentication, CAPTCHA, mailer, OTP,
  lockout, wallet, notifications, admin data and layout.
- Built the navy/white/gold design system, public pages, authenticated shell,
  responsive rules and local SVG artwork.
- Preserved the existing private `config.php` outside the web root and the
  existing Gmail SMTP configuration.

## Where I got stuck

- The first scaffold contained real-looking values in the committed sample
  config. I sanitized the sample, but the Git history still needs the owner's
  rotation decision.
- MySQL and Apache were not running at the start, and background processes
  sometimes stopped between terminal commands. I restarted them and reran the
  checks.
- GD was disabled in `php.ini`, so the image CAPTCHA could not work. I enabled
  `extension=gd` and kept a backup of the previous `php.ini`.
- The old schema used different table names. I confirmed the old tables had zero
  rows before replacing them, so no user data was lost.

## How I solved it

- Used `php -l` on every PHP file, then imported the schema and ran the database
  checks until all passed.
- Created temporary accounts only to test pages, then deleted them. The final
  database has zero user accounts.
- Applied least-privilege grants after all tests, so the app can no longer
  update or delete the audit log.

## What I learned about security

- Security settings must have one source of truth; duplicating limits invites
  drift.
- Least privilege and database triggers are complementary controls.
- A committed secret is compromised forever until rotated and purged.
- A 15-second idle timeout is a strong control for a demonstration but makes
  testing require fresh sessions.

## Commits this week (count)

**0 commits made in this session.** The commit plan is in
`docs/github-commit-guide.md`; the owner must commit and push. No other hash or
push is claimed.
