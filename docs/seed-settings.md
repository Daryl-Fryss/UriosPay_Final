# UriosPay Seed Settings and Validation Rules

**Seed:** D1 = 3, D2 = 1 (see `seed-table.md` for the formulas and working)
**Handout reference:** Sections 2.2, 4, 5, 6, 8 and 12

Every number below lives in **one** place in the code (a single settings file in `php/`). No other file may contain these numbers directly. The server enforces all of them. JavaScript only helps the user and is never the only check.

## 1. Seeded settings

| Setting | Value | Unit | Enforced where |
|---|---:|---|---|
| Minimum username length | 6 | characters | Registration (browser and server) |
| Maximum username length | 17 | characters | Registration (browser and server) |
| Minimum password length | 9 | characters | Registration, Change Password |
| Maximum password length | 64 | characters | Registration, Change Password (fixed by handout) |
| Maximum length of each name field | 21 | characters | Registration |
| Failed log-ins before "Forgot Password?" appears | 3 | attempts | Log-in page |
| Lockout tier 1 (after 3 failures) | 18 | seconds | Server and database |
| Lockout tier 2 (after 6 failures) | 36 | seconds | Server and database |
| Lockout tier 3 (after 9 failures) | 72 | seconds | Server and database |
| OTP expiry | 4 | minutes | Server and database |
| Idle session timeout | 8 | minutes | Server (every protected page) |
| IP block threshold | 9 | failures in 10 minutes, any account | Server and database |
| Authentication questions | Q2, Q5, Q7 | question numbers | Registration, Forgot Password |

## 2. Fixed values from the handout (not seeded)

| Setting | Value | Handout section |
|---|---|---|
| OTP length | 6 digits | 6 |
| Wrong OTP entries before the OTP is cancelled | 3 | 6 |
| OTP resend cooldown | 60 seconds | 6 |
| Maximum OTP resends | 3 per 15 minutes | 6 |
| IP block window | 10 minutes | 12 |
| Idle warning before logout | 1 minute | 8 |
| Minimum age to register | 18 years | 4.6 |
| Passwords remembered (cannot be reused) | last 3 | 10, 12 |
| Dashboard auto-refresh | 60 seconds | 13 |
| Latest events shown on dashboard | 50 | 13 |
| Monitoring window | last 24 hours | 14 |
| Off-hours window (Philippine time) | 12:00 AM to 5:00 AM | 14 |
| Monitor pattern 2 | 3 or more different IPs | 14 |
| Monitor pattern 3 | 5 or more `OTP_FAILED` in 10 minutes | 14 |

## 3. Registration validation rules

Every rule is checked in **JavaScript and PHP**. The PHP check must still work when JavaScript is turned off.

### 3.1 ID Number

| Rule | Detail |
|---|---|
| Format | Four digits, a hyphen, four digits. Placeholder `xxxx-xxxx` |
| Key | Primary key of the `users` table |
| Required | Yes |

| Input | Message |
|---|---|
| `1234-567` | ID Number must follow the format xxxx-xxxx. |
| Already in the database | This ID Number is already registered. |

### 3.2 Name fields (First, Middle, Family, Name Extension)

All of these apply to every name field.

- Letters only, no digits
- No special characters
- No digit followed by letters (for example `4nn`)
- No double spaces
- Not all capital letters
- No three identical letters in a row, upper or lower case (`Juaaan` and `JuAaan` are both rejected)
- First letter of each word capital, the rest small (`Juan Carlo` is correct)
- At least 2 characters and at most **21**
- Middle Name is optional, but if anything is typed, every rule above applies
- Name Extension is optional: dropdown with Jr., Sr. and Other. If the user picks Other and types a value (I, II, III, IV, IX, X), save exactly what was typed. Do not add it to the dropdown list in the database.

| Input | Field | Message |
|---|---|---|
| `juan` | First Name | First letter of your name must be capital. |
| `JUAN` | First Name | Do not use all capital letters. |
| `Ju4n` | First Name | Numbers are not allowed in First Name. |
| `Juan!` | First Name | Special characters are not allowed in First Name. |
| `Juan  Carlo` | First Name | Double space is not allowed. |
| `Juaaan` | First Name | Three consecutive identical letters are not allowed. |

### 3.3 Birthdate and Age

| Rule | Detail |
|---|---|
| Age | Calculated automatically from Birthdate; the Age field is read-only |
| Server | Recalculates age itself and never trusts the Age sent by the browser |
| Future date | Rejected |

| Input | Message |
|---|---|
| Age under 18 | You must be at least 18 years old to register. |

### 3.4 Address

| Field | Rule |
|---|---|
| Purok / Street | Required. Letters, digits and spaces. No double spaces. 3 to 50 characters. |
| Barangay | Required. Letters and spaces. Title Case. 2 to 50 characters. |
| Municipality / City | Required. Letters and spaces. Title Case. 2 to 50 characters. |
| Province | Required. Letters and spaces. Title Case. 2 to 50 characters. |
| Country | Required. Letters and spaces. Title Case. |
| ZIP Code | Required. Exactly 4 digits. |

### 3.5 Email

| Rule | Detail |
|---|---|
| Format | Valid email, no spaces |
| Length | At most 100 characters |
| Storage | Lowercase |
| Unique | Yes |
| Inbox | Must be a real inbox you can open on demo day |

| Input | Message |
|---|---|
| `juan@` | Please enter a valid email address. |
| Already in the database | This email is already registered. |

### 3.6 Username and Password

| Field | Rule |
|---|---|
| Username | Letters and digits only. Starts with a letter. 6 to 17 characters. Unique. |
| Username check | Live availability check while typing, result shown under the field |
| Password | At least 9 and at most 64 characters |
| Strength meter | Live: Weak, Medium or Strong. Weak cannot be submitted. |
| Re-enter Password | Must match the password |

| Input | Message |
|---|---|
| Passwords differ | Passwords do not match. |

The exact rules for Weak, Medium and Strong are **my own design decision** and are written in the Design Decisions document.

### 3.7 Authentication answers

| Rule | Detail |
|---|---|
| Questions | Q2, Q5, Q7 (all three required) |
| Length | 2 to 50 characters |
| Characters | Letters and spaces only |
| Spacing | No double spaces |
| Storage | Converted to lowercase, then hashed |

### 3.8 Privacy consent

| Rule | Detail |
|---|---|
| Checkbox | Required and **unchecked by default** |
| Wording | I have read the Privacy Notice and agree to the collection and processing of my personal data in accordance with the Data Privacy Act of 2012 (RA 10173). |
| Stored | Date and time of consent |

| Input | Message |
|---|---|
| Box not ticked | You must agree to the Privacy Notice to register. |

## 4. Messages fixed by the handout for other flows

| Where | Situation | Message |
|---|---|---|
| Log-in | Any failure (wrong username or wrong password) | Invalid username or password. |
| Change Password | New password matches a recent one | You cannot reuse a recent password. |
| Change Password | Success | Successfully Change Password |
| Change Password | Password and re-entry differ | Mismatch Password |

## 5. System-specific fields

The fields from my approved proposal (Appendix A), with their rules and messages, are listed in `system-scope.md`. They are added to the Error Message Mapping once Appendix A is filled in.
