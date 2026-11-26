# Checkpoint 1 Documentation

**Checkpoint:** 1 — proposal approved, settings recorded, repository and
`.gitignore` created, one test e-mail sent.
**Project:** UriosPay — Teacher Salary Wallet and Transaction Monitoring System
**School:** Fr. Urios Academy of Magallanes, Inc.
**Instructor:** Mr. Rencel B. Sevilla
**Approval date recorded in the proposal:** October 22, 2026
**Status recorded on:** 17 November 2026

> This file records what is actually true. A tick means the evidence exists in
> the workspace or was observed during the implementation session. A checkbox
> left unticked is still the owner's task.

## 1. Proposal and scope

- [x] Approved system name: **UriosPay: A Secure Digital Wallet Registration,
      Authentication, and Transaction Monitoring System**
- [x] Users: teachers, faculty, non-teaching staff and a manually created
      administrator
- [x] What is stored: personal account details and salary/wallet data
- [x] Why accounts need protection: personal information and salary records
- [x] Sensitive field to encrypt: **Monthly Salary** (plus the linked GCash
      number)
- [x] Four system fields of four kinds: Contact Number, Employee Type, Date
      Hired, Position
- [x] Monthly Salary is set on the administrator Payroll page, not at registration
- [x] Scope documented in `docs/system-scope.md`
- [x] Signed Appendix A form is the official copy (kept by the owner)

## 2. Authoritative settings

The updated values replace the earlier draft formulas. The conflict is recorded
in `docs/design-decisions.md`.

| Setting | Value |
|---|---:|
| Username | 6–20 characters |
| Password | minimum 8, maximum 64 characters / 72 bytes |
| Name fields | maximum 50 characters |
| Forgot Password link after | 2 failed attempts |
| Lockout tiers | 3 → 15 s, 6 → 30 s, 9 → 60 s |
| OTP expiry | 5 minutes |
| Normal user idle timeout | 15 seconds |
| Administrator idle timeout | 15 minutes |
| Admin override | 15 s / 1 min / 5 min / 15 min / no timeout |
| IP block threshold | 10 failures in 10 minutes across any account |
| Authentication questions | user chooses 3 different from the handout bank |

`php scripts\show_seed.php` reports that every value matches. The earlier
`docs/seed-table.md` has been removed because the final documentation must not
include the Student Seed Table.

## 3. Repository

- [x] Existing Git repository retained (do not create a second one)
- [x] Branch inspected: `main`
- [x] Existing commits preserved (16 scaffold commits before this work)
- [x] `.gitignore` excludes `config.php`, `.env`, `vendor/`, logs, editor files
- [x] `config.sample.php` contains placeholders only
- [x] Private config kept at `C:\xampp\uriospay_private\config.php`
- [ ] Owner commits and pushes the implemented work (see
      `docs/github-commit-guide.md`)
- [ ] Owner records the verified pushed hash with `git rev-parse HEAD`

**Remote note:** the brief mentions `UriosPay_F.git`; the working copy's
`origin` is `UriosPay_Final.git`. This was not changed automatically. Verify with
`git remote -v` before pushing.

## 4. Environment and database

- [x] PHP 8.2.12 with `pdo_mysql`, `openssl`, `mbstring`, `gd`
- [x] Composer 2.11.1; PHPMailer installed in `vendor/`
- [x] Apache and MySQL started from XAMPP during development
- [x] `database/schema.sql` imported: 16 tables + 8 questions
- [x] `database/grants.sql` applied: least privilege, append-only log
- [x] `php scripts\test_db.php`: 24/24 pass
- [x] `php scripts\test_schema.php`: 9/9 pass
- [x] No teacher, staff or administrator accounts are seeded
- [x] Administrator setup script created: `scripts/create_admin.php`
- [ ] Owner creates the real administrator account before the demo

## 5. E-mail

- [x] Existing Gmail SMTP configuration preserved in the private config
- [x] PHPMailer installed
- [x] OTP, lockout alert and password-change templates implemented
- [ ] `scripts/test_mail.php` live send confirmed (script exists and is ready; earlier network attempts were not reliable)
- [ ] One real test e-mail captured as a screenshot (owner task)
- [ ] Real registration/login/reset OTP delivery confirmed on the demo machine

The Gmail App Password is never printed by the application or this document. If
it was ever committed, rotate it; see `docs/gmail-smtp.md` §7.

## 6. Checkpoint 1 evidence checklist

| Evidence | Status |
|---|---|
| Approved proposal / scope | Exists (`docs/system-scope.md`; signed form held by owner) |
| Authoritative settings table | Exists (`docs/seed-settings.md`) |
| Git repository with history | Exists; new commits still pending |
| `.gitignore` | Exists |
| One test e-mail sent | Script exists; live send still to be captured |
| Initial project structure | Exists |
| Initial database | Imported and verified |

## 7. Honest limitations

- The implementation was consolidated into one development session, so the
  weekly journals describe the work by schedule phase rather than four separate
  calendar weeks.
- The earlier scaffold's `config.sample.php` had contained real-looking values.
  The current file is sanitized, but Git history must be reviewed and the
  credentials rotated by the owner.
- Screenshots and Git pushes are intentionally not claimed here.
