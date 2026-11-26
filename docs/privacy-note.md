# Privacy Note (RA 10173)

**System:** UriosPay — simulated teacher salary wallet and transaction-monitoring system
**School:** Fr. Urios Academy of Magallanes, Inc.
**Purpose:** academic prototype for IT 107 Information Assurance and Security 1
**Last updated:** 17 November 2026

This note explains which registration and financial fields are personal or
sensitive personal information under the Data Privacy Act of 2012 (RA 10173),
why each is needed, how it is protected, who may access it, and how long it is
kept. The same information is shown to users on `privacy.php`.

## 1. Fields collected and why

| Field | RA 10173 classification (practical) | Why it is needed | Protection |
|---|---|---|---|
| ID Number (`xxxx-xxxx`) | Identifier | Unique employee/account key required by the specification | Primary key; server validation; access limited by session |
| First, middle, family name, extension | Personal information | Identify the account holder on records and alerts | Escaped output; visible only to owner/admin where necessary |
| Birthdate | Personal information | Calculate age and enforce the 18+ rule | Stored as a date; age is calculated, not stored |
| Street, barangay, city, province, country, ZIP | Personal information | School payroll contact records | Visible only to owner; escaped output |
| E-mail address | Personal information | Deliver registration, log-in and reset OTPs, and security alerts | Lowercased; unique; never shown to other teachers |
| Contact number | Personal information | Reach the employee about payroll matters | Validated; visible only to owner |
| Username | Identifier | Sign-in name | Unique; escaped |
| Password | Sensitive authentication data | Prove identity | bcrypt hash, cost 12; never readable |
| Three authentication questions + answers | Sensitive personal information (may reveal personal history) | Secondary identity check during recovery | Questions are public bank items; answers are lowercased and bcrypt-hashed; never displayed |
| Employee type, date hired, position | Employment information | Payroll context for the wallet | Visible to owner; role-restricted |
| Monthly salary | Sensitive personal/financial information | Set by the payroll administrator to calculate the monthly credit | AES-256-GCM; decrypted only for the owner's session; never logged. The employee cannot edit it. |
| Linked GCash number | Financial identifier | Default destination for transfers | AES-256-GCM; only the last four digits shown |
| Wallet balance, transactions, salary history, withdrawals | Financial information | Demonstrate wallet and monitoring features | Server-calculated; queries filtered by owner; withdrawal bank/pick-up details encrypted |
| Notifications | Personal information | Tell the owner about transactions and security events | Owner-only query; escape output |
| IP address, browser user agent, event history | Personal information in context | Detect and investigate attacks; accountability | Append-only log; read-only admin view; never contains passwords, answers, OTPs or keys |
| Privacy consent timestamp | Legal evidence | Prove consent under RA 10173 | Stored with the account |

## 2. What is deliberately **not** collected

- No real bank account, debit/credit card or real GCash credentials.
- No government ID numbers beyond the school ID format required by the project.
- No geolocation, camera, microphone or contact-list access.
- No advertising identifiers or third-party analytics.
- No passwords, answers, OTPs or encryption keys in logs, URLs or e-mail bodies
  (OTP e-mails contain the code by design, because the code is the message).

## 3. Lawful basis and consent

Registration requires an explicit, unticked checkbox:

> “I have read the Privacy Notice and agree to the collection and processing of
> my personal data in accordance with the Data Privacy Act of 2012 (RA 10173).”

The server refuses registration without it and stores the date and time of
consent. Security logging is carried out for the legitimate interest of
protecting accounts and the school, and is proportionate to that purpose.

## 4. How the data is protected

- **Hashing:** passwords (bcrypt 12), authentication answers and OTP codes.
- **Encryption:** salary and GCash number with AES-256-GCM, random 12-byte IV,
  16-byte authentication tag, key outside the public web root.
- **Database:** prepared statements, least-privilege application account,
  unique constraints, CHECK constraints, foreign keys, strict SQL mode.
- **Sessions:** HttpOnly, SameSite=Lax, strict mode, ID regeneration, server-side
  15-second idle timeout for teachers/staff (15 minutes for administrators),
  full destruction on log-out.
- **Access control:** every financial query filters by the session's owner ID;
  admin pages and JSON endpoints require the administrator role server-side.
- **Audit:** append-only `activity_logs`; the app account has no UPDATE/DELETE;
  triggers refuse both even for a stronger account.
- **Transport:** production deployment must use HTTPS; the local XAMPP prototype
  uses HTTP only on `localhost`.
- **Email:** OTP and alert messages contain no password, no answer and no
  encryption key.

## 5. Who may access the data

| Role | Access |
|---|---|
| Teacher / staff (owner) | Own profile, wallet, salary, transactions, linked account, notifications. Never another person's records. |
| Administrator | Security events, failed attempts, lockouts, blocked IPs, flags, summary counts, and the Payroll page for employee salaries. The security monitoring centre does not browse salaries. |
| Developer / database administrator | Technical maintenance only, using a separate privileged account, under school supervision. |
| Third party | None. Gmail SMTP only transports the message; it does not receive a copy of wallet or salary records. |

## 6. Retention

- Active account records: kept while the account exists for the project.
- Unverified registrations: may be reviewed and removed after 24 hours by the
  school administrator.
- Security logs: kept for the project demonstration and assessment. They are not
  editable. A production school system would apply the school's records
  retention schedule and the NPC guidance.
- Encrypted salary and transaction records: deleted with the account through
  `ON DELETE CASCADE` when an authorised administrator removes it.

## 7. Rights of the data subject

Under RA 10173 the account holder may be informed, object, access, correct,
request erasure or blocking where the law allows, claim damages, and complain to
the National Privacy Commission. For this prototype, requests go to the project
owner or the school administrator named in the approved proposal.

## 8. Contact

Project owner: the student named in the approved System Proposal.
School: Fr. Urios Academy of Magallanes, Inc.
Course: IT 107 Information Assurance and Security 1.
