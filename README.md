# UriosPay

**UriosPay: A Secure Digital Wallet Registration, Authentication, and Transaction Monitoring System**

IT 107 Information Assurance and Security 1, Final Laboratory Project
Caraga State University, BS Information Technology, 1st Semester A.Y. 2026-2027

UriosPay is a **simulated** wallet for learning. It never touches real banks or real money.

## Stack

HTML, CSS and JavaScript (frontend) | PHP (backend) | MySQL | XAMPP | PHPMailer over SMTP | Chart.js | Git

## Folder map

| Path | What goes there |
|---|---|
| `css/` | All stylesheets (no inline styles) |
| `js/` | All JavaScript, including Chart.js (no inline scripts) |
| `php/` | All PHP logic: settings, config loader, database, later validation, sessions, email |
| `images/` | All images |
| `scripts/` | Command-line tools: seed check, database tests, email test, later `monitor.php` |
| `database/` | SQL files: `schema.sql`, `schema_security.sql`, `grants.sql` |
| `docs/` | Checklist, seed table, scope, setup guide, journal |
| `config.sample.php` | Template with FAKE values (committed) |
| `config.php` | The REAL secrets. Lives **outside** the web root. Never committed. |

## Setup

Follow `docs/setup-xampp.md`.

## Secrets

No password, key or token is ever written in this repository. The real `config.php` sits in
`C:\xampp\uriospay_private\` and is listed in `.gitignore`.

## Status

See `docs/requirements-checklist.md`. A box is ticked only when the feature is built **and** tested.
