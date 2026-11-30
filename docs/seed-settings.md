# UriosPay Settings and Validation Rules (Authoritative)

**Source of truth in code:** `php/seed_settings.php`
**Supersedes:** the earlier draft derived from the handout's Section 2.2 formulas.
The updated authoritative values below are the ones implemented.

## 1. Limits and timers

| Setting | Value | Enforced in |
|---|---:|---|
| Minimum username length | 6 | Registration (browser + server) |
| Maximum username length | 20 | Registration (browser + server) |
| Minimum password length | 8 | Registration, Change Password |
| Maximum password length | 64 characters / 72 bytes | Registration, Change Password |
| Maximum length of each name field | 50 | Registration, admin setup |
| Failed log-ins before “Forgot Password? Reset Here” appears | 2 | Log-in page (UI only) |
| Lockout tier 1 | 3 failures → 15 seconds | Server + database |
| Lockout tier 2 | 6 failures → 30 seconds | Server + database |
| Lockout tier 3 | 9 failures → 60 seconds | Server + database |
| OTP length | 6 digits | Server |
| OTP expiry | 5 minutes | Server + database |
| Wrong OTP entries before cancellation | 3 | Server + database |
| OTP resend cooldown | 60 seconds | Server + database |
| OTP resend limit | first send + 3 resends per 15 minutes | Server + database |
| IP block threshold | 10 failed password attempts | Server + database |
| IP failure window | 10 minutes | Server + database |
| IP block duration | 10 minutes | Server + database |
| Normal user idle session timeout | **15 seconds** | Server + JavaScript countdown |
| Administrator idle session timeout | **15 minutes** | Server + JavaScript countdown |
| Admin override for a user | 15 s / 1 min / 5 min / 15 min / no timeout | Accounts page |
| Warning before a timeout longer than 60 s | 60 seconds | JavaScript + server value |
| Minimum age | 18 years | Registration |
| Password history | newest 3 hashes | Change Password |
| Authentication questions | user chooses **3 different** from the 8-question bank | Registration, Forgot Password |
| Answer length / characters | 2–50, letters and spaces, no double space | Registration, recovery |
| Dashboard auto-refresh | 60 seconds | Admin page + JSON endpoint |
| Latest events shown | 50 | Admin dashboard |
| Monitor window | 24 hours | `scripts/monitor.php` |
| Monitor pattern 3 window / threshold | 10 minutes / 5 OTP failures | Monitor script |
| Monitor pattern 2 threshold | 3 different IPs for one username | Monitor script |
| Off-hours window | 12:00 AM to 4:59 AM Philippine time | Monitor script |
| Simulated currency | PHP | Wallet |
| Simulated transfer range | ₱1.00–₱100,000.00 | Transfer |
| Simulated withdrawal range | ₱100.00–₱50,000.00 | Withdrawal |

> **Conflict note.** The handout's formula table would yield different values
> (for example username max 17, password min 9, lockout 18/36/72 seconds, OTP
> 4 minutes, idle 8 minutes, IP threshold 9). The project's updated
> authoritative table replaces those draft values. Likewise, the handout fixes
> Q2/Q5/Q7 by seed, while the updated requirement lets the user choose three
> different questions from the same bank. Both conflicts are recorded in
> `docs/design-decisions.md`.

## 2. Changing a user’s idle timeout

The timeout is now **per user**, not a global config switch.

- Normal teacher/staff accounts: **15 seconds** by default.
- Administrator accounts: **15 minutes**, so an administrator is not signed out
  while reviewing payroll or monitoring records.
- An administrator can change a teacher/staff timeout on **Accounts**:
  15 seconds, 1 minute, 5 minutes, 15 minutes, or “No automatic timeout”.
- The change is recorded in the activity log and the user is notified.

The old `app.idle_mode` value in the private config is no longer used.

## 3. Password strength (design decision)

A password is accepted only when it is **Strong**. It must contain at least one
uppercase letter, one lowercase letter, one number and one special character,
and it must **not**:

- be on the common-password list (`password`, `12345678`, `qwerty123`, …),
- be a single character repeated,
- be shorter than 8 characters, or
- contain the username, first name or family name (4+ letters, case-insensitive).

Missing any character class is reported as Weak and refused.

## 4. Name rules

All four name fields:

- letters only, no digits or symbols,
- no double spaces,
- not all capitals,
- no three identical letters in a row (case-insensitive),
- first letter of each word capital, the rest small,
- 2–50 characters.

Middle Name is optional but the rules apply if filled. Name Extension accepts
`Jr.`, `Sr.`, or a typed Roman numeral / Title Case value under “Other” and is
saved exactly as typed.

Address: Purok/Street allows letters, digits and spaces (3–50); Barangay, City,
Province and Country are Title Case letters/spaces and accept lowercase
connectors such as `del`, `de` and `of`; ZIP is exactly 4 digits.

## 5. ID, e-mail, username

| Field | Rule |
|---|---|
| ID Number | `xxxx-xxxx`, primary key, unique, stored exactly |
| E-mail | valid format, lowercase, ≤100 characters, unique |
| Username | starts with a letter, letters/digits only, 6–20 characters, unique |
| Password | 8–64 characters, ≤72 bytes, not Weak, matches confirmation |

## 6. System fields (four at registration; salary by payroll)

| Field | Rule | Message |
|---|---|---|
| Contact Number | 11 digits, starts with 09 | Contact Number must be 11 digits and start with 09. |
| Employee Type | `teacher`, `faculty`, `non_teaching` only | Please select a valid employee type. |
| Date Hired | real date, not future, not before 18th birthday | see `error-message-mapping.md` |
| Position | letters, numbers, spaces, apostrophes, hyphens; 2-50; no double space | Position may contain letters, numbers, spaces, apostrophes and hyphens only, 2 to 50 characters. |
| Monthly Salary | 1000.00-500000.00; digits + up to 2 decimals; set by admin | Monthly Salary must be an amount in pesos between 1000.00 and 500000.00, such as 24750.00. |

The salary and linked GCash number are encrypted with AES-256-GCM. New accounts
start with a zero salary and a zero wallet; the payroll administrator sets the
monthly salary and posts the credit.
