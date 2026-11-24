# Database Setup and Migration Guide

**Database:** `uriospay`
**Engine:** InnoDB, `utf8mb4_unicode_ci`
**Application account:** `uriospay_app` (least privilege)
**Schema file:** `database/schema.sql`
**Permissions file:** `database/grants.sql`

## 1. Tables

| Table | Purpose | Important keys / rules |
|---|---|---|
| `users` | Accounts, profile, role, status, encrypted salary | PK `id_number`; unique e-mail and username; CHECK on ID/contact/ZIP/email case/ciphertext length |
| `security_questions` | The eight handout questions | PK `id`; seeded once |
| `security_answers` | Three hashed answers per user | Unique `(id_number, question_id)`; FK to users/questions |
| `otp_codes` | Hashed registration/login/reset/e-mail-change codes | Purpose enum, expiry, attempts, status; FK user |
| `login_attempts` | Every password attempt for IP counting | Index `(ip_address, successful, created_at)` |
| `login_lockouts` | Progressive lockout keyed by typed username | PK `username_key`; survives cookies |
| `ip_blocks` | Active/expired IP blocks | Index `(ip_address, blocked_until)` |
| `password_history` | bcrypt hashes for reuse checks | FK user; newest three compared |
| `activity_logs` | Append-only audit trail | Indexes for time/event/IP; NO update or delete |
| `security_flags` | Monitor findings | Unique `(pattern_code, target, flag_date)` |
| `wallet_accounts` | One simulated wallet per user | Unique user; CHECK balance ≥ 0 |
| `transactions` | Money movements | Unique reference and client token; CHECK amount > 0 |
| `salary_history` | Salary credits posted by payroll | Unique reference; owner-filtered |
| `linked_accounts` | Encrypted GCash number, last four in clear | Unique `(id_number, provider)` |
| `withdrawal_requests` | Pending withdrawal requests and held amount; bank/pick-up details encrypted | Unique reference; FK transaction |
| `notifications` | In-app messages | Owner-filtered index |

## 2. Fresh installation

### phpMyAdmin

1. `http://localhost/phpmyadmin`
2. **Import** with no database selected.
3. Choose `database/schema.sql` → **Import**.
4. Confirm 16 tables and 8 question rows.

### Command line

```powershell
cd C:\xampp\htdocs\UriosPay
C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql
```

### Clean demo dump for submission

`database/uriospay_demo.sql` is a complete dump of a separate demo database
(`uriospay_demo`) containing one administrator, two teacher accounts and test
records in every table. It is safe to submit because it contains no real salary
or personal data from the development database.

```powershell
C:\xampp\mysql\bin\mysql.exe -u root < database\uriospay_demo.sql
```

The dump creates `uriospay_demo`; the running application still uses `uriospay`.
The three demo passwords are kept outside the repository in
`C:\xampp\uriospay_private\demo-accounts.txt`.

Then apply permissions **as an administrator account**:

```powershell
C:\xampp\mysql\bin\mysql.exe -u root uriospay < database\grants.sql
```

Verify:

```powershell
C:\xampp\mysql\bin\mysql.exe -u root -e "USE uriospay; SHOW TABLES; SELECT COUNT(*) AS questions FROM security_questions;"
```

Expected: 16 tables, 8 questions, **0 user accounts**. No teacher, staff or
administrator account is inserted by the schema. Create the administrator with
`php scripts\create_admin.php`.

## 3. Why there are no fake accounts

The project explicitly must not ship seeded teacher accounts or test accounts.
The schema creates structure and the question bank only. Real people register
through the form, verify their e-mail, and become active. The administrator is
created once through the CLI script.

For the demonstration, create two real test users through registration with
inboxes you can open, then document them separately. Do not add them to
`schema.sql`.

## 4. Migrating the earlier scaffold

The earlier scaffold's tables were:

| Old | New |
|---|---|
| `auth_answers` | `security_answers` |
| `otps` | `otp_codes` |
| `activity_log` | `activity_logs` |
| `login_lockouts` | `login_lockouts` (same name, new schema) |

Corresponding old tables used 17-character usernames, 21-character names, a
4-minute OTP and 18/36/72-second lockouts. The updated schema uses 20/50/5
minutes and 15/30/60 seconds.

Migration procedure for a copy with rows:

1. **Back up first:**
   ```powershell
   C:\xampp\mysql\bin\mysqldump.exe -u root uriospay > C:\xampp\uriospay_private\backup-before-v2.sql
   ```
2. Import `database/schema.sql`. It uses `CREATE TABLE IF NOT EXISTS`, so it
   adds the new tables but does not silently delete old ones.
3. Copy rows with a reviewed SQL script, for example:
   ```sql
   INSERT INTO security_answers (id_number, question_id, answer_hash, created_at)
   SELECT id_number, question_no, answer_hash, created_at FROM auth_answers;
   ```
   Adjust names/columns only after checking the old data.
4. Verify row counts and foreign keys.
5. Drop the old tables only after the backup and verification.
6. Apply `database/grants.sql`.

The development machine's old tables contained **0 rows**; the clean schema was
therefore imported after verification, and no user data was lost.

## 5. Read-only audit log

Two independent controls protect `activity_logs`:

1. `database/grants.sql` grants the app account `SELECT, INSERT` only.
2. `schema.sql` installs `BEFORE UPDATE` and `BEFORE DELETE` triggers that
   `SIGNAL SQLSTATE 45000`.

Test both:

```powershell
php scripts\test_db.php
```

The two “Activity log rejects…” lines must pass. A normal administrator has no
edit/delete/clear button because the application never exposes one.

## 6. Backups and reset

Create a backup:

```powershell
C:\xampp\mysql\bin\mysqldump.exe -u root uriospay > C:\xampp\uriospay_private\uriospay-backup.sql
```

Reset the development database (destroys all data):

```powershell
C:\xampp\mysql\bin\mysql.exe -u root -e "DROP DATABASE uriospay;"
C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\UriosPay\database\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root uriospay < C:\xampp\htdocs\UriosPay\database\grants.sql
php C:\xampp\htdocs\UriosPay\scripts\create_admin.php
```

Backups contain personal data and encrypted values. Keep them outside
`htdocs`, never commit them, and protect them under the school's data policy.

## 7. Automatic monitoring

`scripts/monitor.php` writes `security_flags`. The unique key
`(pattern_code, target, flag_date)` enforces one flag per pattern, target and
day. The script is CLI-only and blocked from the browser by
`scripts/.htaccess`.
