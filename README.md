# UriosPay

**UriosPay: A Secure Digital Wallet Registration, Authentication, and Transaction Monitoring System**

IT 107 Information Assurance and Security 1 · Final Laboratory Project
Caraga State University, BS Information Technology, 1st Semester A.Y. 2026–2027
Scenario institution: Fr. Urios Academy of Magallanes, Inc.

UriosPay is the faculty salary wallet and transaction-monitoring portal of
Fr. Urios Academy of Magallanes, Inc.

## What the system does

- Five-page teacher/staff registration wizard (Personal, Address, Account,
  Questions, Employment) with complete browser **and** server validation
- Privacy Notice and recorded RA 10173 consent
- Own PHP GD image CAPTCHA on registration, log-in and password recovery
- Six-digit e-mail OTP (5-minute expiry, single use, 3-attempt cancellation,
  60-second resend cooldown, 3 resends/15 minutes)
- Two-step log-in: password + OTP, then session creation
- Progressive lockout (15/30/60 seconds), visible failed-attempt counter, and
  global IP blocking (10 in 10 minutes)
- Forgot Password and Change Password with last-three-password history
- Wallet, salary history, GCash linking, transfers and withdrawals
- Database-backed notifications and profile/settings
- Administrator-only Payroll page for setting salaries and posting monthly credits
- Administrator withdrawal review (approve, complete, reject with refund) and
  account management (reset password, unlock, suspend, delete)
- Change e-mail (with verification) and update authentication questions
- Cancel a pending withdrawal, and export transaction history as CSV
- Transaction receipt e-mails and notification preferences
- Append-only audit log, administrator security centre, and CLI monitor with
  four detection patterns
- 15-second idle timeout for teachers/staff, 15 minutes for administrators,
  and a per-user timeout override on the Accounts page

## Stack

PHP 8.2 · MySQL/MariaDB (XAMPP) · HTML5 · CSS3 · vanilla JavaScript · PHPMailer
over Gmail SMTP · Chart.js (local) · Git

## Folder map

| Path | Contents |
|---|---|
| `css/` | One shared stylesheet, no inline styles |
| `js/` | Interface, validation, session timer, admin dashboard, local Chart.js |
| `php/` | Bootstrap, config loader, DB, validation, crypto, auth, OTP, mailer, lockout, wallet, admin data, layout |
| `api/` | Username availability, session ping, admin JSON endpoint |
| `admin/` | Administrator-only security centre |
| `images/` | Logo, favicon and campus illustration (SVG) |
| `scripts/` | CLI monitor, administrator setup, key generation, test scripts |
| `database/` | `schema.sql`, `grants.sql` |
| `docs/` | Proposal/scope, checkpoint, threat model, decisions, privacy note, error map, journals, guides |
| `Screenshots/` | Week 1–4 evidence folders (to be filled by the owner) |
| `config.sample.php` | Template with **fake** values (committed) |
| `config.php` | Real secrets, lives **outside** the web root, never committed |

## Quick start

```powershell
cd C:\xampp\htdocs\UriosPay

# 1. Start Apache + MySQL in XAMPP
# 2. Import database\schema.sql through phpMyAdmin (no database selected)
# 3. Apply least-privilege permissions
C:\xampp\mysql\bin\mysql.exe -u root uriospay < database\grants.sql

# 4. Check
php scripts\show_seed.php
php scripts\test_db.php
php scripts\test_schema.php

# 5. Create the administrator (CLI only)
php scripts\create_admin.php

# 6. Open
# http://localhost/uriospay/
```

Full instructions: [`docs/installation-guide.md`](docs/installation-guide.md).
Database details: [`docs/database-setup.md`](docs/database-setup.md).
SMTP: [`docs/gmail-smtp.md`](docs/gmail-smtp.md).

## Documentation

| Document | Purpose |
|---|---|
| [System scope / proposal](docs/system-scope.md) | Approved scope and system fields |
| [Appendix A summary](docs/system-proposal.md) | One-page proposal summary |
| [Checkpoint 1](docs/checkpoint-1.md) | Evidence and status for the first checkpoint |
| [Settings and rules](docs/seed-settings.md) | Authoritative limits and validation |
| [Threat model](docs/threat-model.md) | Assets, attackers, controls, CIA mapping |
| [Design decisions](docs/design-decisions.md) | Every “Your call” with reasoning |
| [Privacy note](docs/privacy-note.md) | RA 10173 field-by-field justification |
| [Error message mapping](docs/error-message-mapping.md) | Every user-facing message |
| [Requirements checklist](docs/requirements-checklist.md) | Honest done/pending list |
| [Security testing](docs/security-testing.md) | Tests run, results, manual items |
| [Installation guide](docs/installation-guide.md) | Windows/XAMPP setup |
| [Database guide](docs/database-setup.md) | Schema, migration, grants, backups |
| [Gmail SMTP guide](docs/gmail-smtp.md) | App Password and troubleshooting |
| [Secret rotation](docs/secret-rotation.md) | Required cleanup if a real value reached Git history |
| [GitHub commit guide](docs/github-commit-guide.md) | 40-commit plan and commands |
| [Screenshot guide](docs/screenshot-guide.md) | Week 1–4 evidence list |
| [Demo guide](docs/demo-guide.md) | 20-minute presentation flow |
| [Journals](docs/journals/) | Week 1–4 honest development notes |

## Security notice

- Real secrets belong only in `C:\xampp\uriospay_private\config.php`.
- `config.sample.php` must never contain a real value.
- If a password, App Password or encryption key was ever committed, **rotate it**
  and purge the history with a reviewed process. Deleting it in a later commit
  is not enough. See `docs/installation-guide.md` §14 and
  `docs/security-testing.md` §7.
- The database application account has no UPDATE/DELETE on the audit log.
- The administrator security centre is read-only.

## Status

Implemented and server-tested: registration, OTP, CAPTCHA, authentication,
lockout, IP blocking, recovery, password history, wallet/transfers/withdrawals,
notifications, admin dashboard, monitor, encryption, logging and documentation.

Still requires the owner: real inbox tests, the 15-minute mode demonstration,
screenshots, Git commits/push, and creation of the real administrator and demo
accounts. See `docs/requirements-checklist.md` for the exact list.
