# UriosPay System Scope

**Course:** IT 107 Information Assurance and Security 1, Final Laboratory Project
**School:** Caraga State University, BS Information Technology, 1st Semester A.Y. 2026-2027
**Student:** Daryl Fryss Pusa (Student No. 241-01031)
**Seed:** D1 = 3, D2 = 1 (see `seed-table.md`)

> **Status:** Sections marked **TO FILL IN** must be copied from my signed Appendix A (System Proposal). They are left blank on purpose so that no field is invented. Remove this note once every section is filled.

## 1. System name

**UriosPay: A Secure Digital Wallet Registration, Authentication, and Transaction Monitoring System**

## 2. Purpose

UriosPay is a **simulated** digital wallet built for educational purposes. It demonstrates secure registration, email OTP verification, log-in protection, password recovery and security monitoring.

It does not connect to real banks or payment services, does not collect real payment credentials, and does not process real money. Every balance and transaction is labeled as simulated.

## 3. Appendix A: System proposal

| Question from Appendix A | Answer |
|---|---|
| System name | UriosPay |
| Who uses it | **TO FILL IN** |
| What it stores | **TO FILL IN** |
| Why the account needs protecting | **TO FILL IN** |
| Date approved | **TO FILL IN** |
| Instructor | **TO FILL IN** |

## 4. Users and roles

| Role | Description | How the account is created |
|---|---|---|
| User | **TO FILL IN** (who the registered users are) | Public registration form, then email OTP |
| Administrator | Views the read-only security monitoring dashboard | Created directly in the database or by a setup script, never through registration |

## 5. System-specific fields (Handout Sec. 4.2)

These are added to the core registration fields. Each needs its own validation rule and exact error message, like the core fields.

| Field | Required? | Rule | Error message | Sensitive? |
|---|---|---|---|---|
| **TO FILL IN** | | | | |
| **TO FILL IN** | | | | |
| **TO FILL IN** | | | | |
| **TO FILL IN** | | | | |

The handout asks for your own system fields from the approved proposal. Add more rows if the proposal lists more.

### Field encrypted at rest (protection 13)

| Item | Value |
|---|---|
| Field chosen | **TO FILL IN** |
| Why it must be shown again (so it is encrypted, not hashed) | **TO FILL IN** |
| Who may see it decrypted | The account owner only |

## 6. Core fields (the same for every system)

ID Number, First Name, Middle Name (optional), Family Name, Name Extension (optional), Birthdate and Age, Address (six fields), Email, Username, Password and Re-enter Password, three authentication questions (Q2, Q5, Q7), and the Privacy consent checkbox.

The rules for each are in `seed-settings.md`.

## 7. In scope

- Registration with server-side validation, Privacy Notice, consent and CAPTCHA
- Email OTP for registration, log-in and password recovery
- Log-in with progressive lockout, session protection and idle timeout
- Forgot Password and Change Password, with password history
- Security alert emails
- Activity logging
- IP blocking
- Administrator-only read-only security monitoring dashboard
- Command-line monitoring script (`scripts/monitor.php`)
- A simulated wallet and demo transactions, **only as far as my approved proposal includes them** (**TO FILL IN**)

## 8. Out of scope

- Real banks, real GCash or any real payment service
- Real payment credentials or real money
- Administrator accounts created through public registration
- Editing or deleting audit-log records
- Any feature the approved proposal does not list

## 9. Technology

| Part | Choice |
|---|---|
| Frontend | HTML, CSS, JavaScript |
| Backend | PHP |
| Database | MySQL |
| Local environment | XAMPP |
| Email | PHPMailer over SMTP |
| CAPTCHA | **TO FILL IN** (provider chosen) |
| Charts | Chart.js (kept in `js/`) |
| Version control | Git |

## 10. Design reference

The UriosPay Teacher Wallet Dashboard mockup (11 screens) is a **visual reference only**. Where it conflicts with the handout, the handout wins. Known conflicts:

| Mockup | Handout requirement |
|---|---|
| Log-in with "Email or Teacher ID" and no CAPTCHA | Username, password and CAPTCHA |
| "Forgot password?" always visible | Appears only after 3 failed log-ins |
| "Contact your school admin" instead of Register | A Register link that is disabled during lockout |
| "Remember me" checkbox | Not allowed to weaken the 8-minute idle timeout |
| Two-Factor Authentication toggle | Email OTP is always required |
| Teacher ID `TCH-2025-034` | ID Number must be `xxxx-xxxx` |
| Name "Ma. Lourdes Santos" | Name rules reject periods |

## 11. Approval

| Item | Value |
|---|---|
| Student signature | **TO FILL IN** |
| Instructor | **TO FILL IN** |
| Date approved | **TO FILL IN** |
