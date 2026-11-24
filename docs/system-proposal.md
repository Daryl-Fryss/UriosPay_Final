# System Proposal (Appendix A Summary)

**System name:** UriosPay: A Secure Digital Wallet Registration, Authentication,
and Transaction Monitoring System

**Who uses it:** Teachers, faculty and other authorised workers of Fr. Urios
Academy of Magallanes, Inc.; one administrator created outside public
registration.

**What it stores:** Account details, hashed authentication data, simulated
salary/wallet records and security-log events. No real bank or GCash credentials.

**Why accounts need protecting:** The system holds personal information and
salary information. A takeover would expose another employee's financial
records or allow fraudulent simulated transfers.

**Sensitive field to encrypt (protection 13):** Monthly Salary. The linked GCash
number is encrypted with the same AES-256-GCM mechanism.

**System fields (four registration fields, four kinds; salary managed by payroll):**

| Field | Kind | Required | Rule | Error message |
|---|---|---|---|---|
| Contact Number | Formatted number | Yes | 11 digits, starts with 09 | Contact Number must be 11 digits and start with 09. |
| Employee Type | Dropdown | Yes | Teacher / Faculty Member / Non-Teaching Staff | Please select a valid employee type. |
| Date Hired | Date | Yes | Real date, not future, not before age 18 | See `error-message-mapping.md` |
| Position | Free text | Yes | Letters, numbers, spaces, apostrophes, hyphens; 2-50 | Position may contain letters, numbers, spaces, apostrophes and hyphens only, 2 to 50 characters. |
| Monthly Salary | Amount (encrypted) | Admin only | 1000.00-500000.00, two decimals; set on Payroll | Monthly Salary must be an amount in pesos between 1000.00 and 500000.00, such as 24750.00. |

**Core fields:** ID Number (`xxxx-xxxx`), names, birthdate/age, six address
fields, e-mail, username, password, three authentication questions from the
handout bank, Privacy consent and CAPTCHA.

**Scope and users:** See `docs/system-scope.md` for the full approved scope,
roles, in/out-of-scope list and technology choices.

**Approval:** October 22, 2026 · Instructor: Mr. Rencel B. Sevilla. The signed
Appendix A form is the official copy.
