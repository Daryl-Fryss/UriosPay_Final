# Final Demonstration Guide

**Time:** about 20 minutes
**Goal:** show the running system, explain the security decisions in your own
words, and be ready to build one new small requirement live.

Before you begin:

1. Start **Apache** and **MySQL** in XAMPP.
2. Open Chrome with only: the system, VS Code, your inbox and a terminal.
3. Confirm `php scripts\test_db.php` passes.
4. Have the demo administrator and two teacher accounts ready (see
   `C:\xampp\uriospay_private\demo-accounts.txt`).
5. Normal users expire after **15 seconds** of inactivity; administrators use
   **15 minutes**. An administrator can change a teacher’s timeout on Accounts.
6. Keep the private config closed. Never show a password, App Password, OTP or
   key.

## 1. Opening (1 minute)

- Show the public home page and the Privacy Notice.
- Introduce it as the **UriosPay faculty salary portal** for Fr. Urios Academy of
  Magallanes, Inc. If asked about bank/GCash integrations, explain the academic
  scope honestly.
- Mention the three roles: teacher, non-teaching staff, administrator.

## 2. Registration with a bad input first (2 minutes)

1. Open Register — the form is a five-page wizard: Personal, Address, Account,
   Questions, Employment.
2. On Personal, type `juan` as First Name and `1234-567` as ID Number.
3. Click Next; point to the messages directly under each field.
4. Correct them and click through Address, Account details and Account questions.
5. On Employment, fill the employment fields, tick consent and solve the CAPTCHA,
   then click Create account.
6. Show the OTP page.

Say: “The browser checks help the user, but every rule runs again in PHP. If I
turn JavaScript off, the server still refuses the same input.”

Optional proof: open DevTools → Settings → Disable JavaScript, submit a bad
name, and show the server message.

## 3. E-mail verification (2 minutes)

1. Open the inbox; show the UriosPay OTP e-mail with the code and expiry.
2. Enter the code.
3. Show the verified message, then log in.

Say: “Only a bcrypt hash is stored. The code expires in 5 minutes, is single
use, and three wrong entries cancel it.”

## 4. Log-in and lockout (3 minutes)

1. Log in with the correct password and show that the OTP page appears before
   any session exists.
2. Enter the OTP and open the dashboard.
3. Log out. Try the wrong password twice.
4. Point out the failure counter: after the first failure it says
   “Failed attempts: 1 … 2 more attempts will lock the account for 15 seconds.”
   After the second, **Forgot Password? Reset Here** appears and the counter says
   one more attempt.
5. Fail a third time; show the banner “Too many failed attempts: 3”, tier 1,
   15-second countdown and disabled controls.
6. Reload the page while locked; show that the lockout remains.
7. If time allows, fail until 6 and 9 to show the 30-second and 60-second tiers.
8. Optionally show the lockout alert e-mail, which now states the lockout length.

Say: “The counter is in the database, not a cookie. The IP rule is separate:
ten failures in ten minutes across any accounts blocks the address.”

## 5. Recovery and change password (3 minutes)

1. Open Forgot Password, enter the username and CAPTCHA.
2. Show only that user's three questions.
3. Enter the answer twice (wrong once to show the message, then correct).
4. Show the reset e-mail and enter the code.
5. Demonstrate that typing `change_password.php?mode=reset` in a fresh tab is
   refused.
6. Change the password; show “Successfully Change Password.”
7. Try the old password (fails) and try reusing the current one (refused).

Say: “The recovery page is unlocked by a server-side marker after the OTP, and
the marker is deleted after use.”

## 6. Wallet and transactions (4 minutes)

0. Sign in as the administrator, open **Payroll**, set the teacher's monthly
   salary, and click **Credit salary**. Sign out and back in as the teacher.
1. Dashboard: balance, latest salary, recent transactions.
2. Wallet: link a GCash number; show only the last four digits.
3. Transfer: enter an amount, review, confirm; show the reference and new
   balance.
4. Try a transfer larger than the balance; show the refusal.
5. Withdraw: review, confirm; show the pending request and held amount.
6. History: filter by type and date; open Salary History.

Say: “The balance is calculated on the server inside a transaction with
`SELECT … FOR UPDATE`. A unique client token blocks double submission. The
salary and GCash number are AES-256-GCM encrypted at rest.”

## 7. Isolation and authorization (2 minutes)

1. Log in as the second teacher; show that only that teacher's records appear.
2. Try to open the administrator page; show **Access denied**.
3. Log back in as administrator; open Security Center.
4. Point out the summary cards, 24-hour chart, top IPs, flags, filters and the
   absence of edit/delete controls.
5. Open DevTools → Network, show the JSON response and the security headers.

Say: “Every financial query filters by the session's owner ID. Hiding a menu is
not the protection; the server checks the role.”

## 8. Monitoring script (2 minutes)

In the terminal:

```powershell
cd C:\xampp\htdocs\UriosPay
php scripts\monitor.php
```

Explain the four patterns:

1. one IP at/above the threshold,
2. one account targeted from three IPs,
3. five OTP failures in ten minutes,
4. successful log-in between 12 AM and 5 AM.

Run it a second time; show that it writes no duplicate flag for the same day.
Open `scripts/monitor.php` in a browser to show **Page Not Found**.

## 9. Session timeout and Back button (1 minute)

- Log in as a teacher and do not click anything; after 15 seconds the page
  redirects by itself and shows the exact “15 seconds of inactivity” message.
  Moving the mouse alone does not keep it alive.
- Log in as the administrator; after more than 15 seconds the admin session is
  still active. Open Accounts and show the session-timeout selector.
- Press Back or open the dashboard URL; show that it redirects to log-in.
- Explain that the session was destroyed on the server, not merely hidden.

## 10. Close (1 minute)

- State the academic boundary honestly: no real payment network is connected,
  while the authentication, logging and transaction logic is real code.
- Mention the honest limitations: the prototype stops withdrawals at “pending”,
  and the teacher 15-second / admin 15-minute timeout is controlled per user.
- Be ready to explain any four code sections: bootstrap/session, validation,
  OTP service, lockout/IP, crypto, wallet transaction, monitor, admin data.

## Likely instructor questions

| Question | Short answer |
|---|---|
| Why is the password not encrypted? | It only needs comparison, so a one-way bcrypt hash is correct. Encryption would be reversible and unnecessary. |
| Why encrypt the salary? | The owner must see it again; hashing would make that impossible. |
| What stops SQL injection? | PDO prepared statements with emulation off; no user input is concatenated. |
| What stops XSS on the dashboard? | `htmlspecialchars` on the server and `textContent` in the refresh script. |
| Why does a failed CAPTCHA not lock the account? | The password was never checked; otherwise anyone could lock a victim. |
| How do you know the subject cannot open another teacher's page? | No page accepts an owner ID; every query uses the session's `id_number`. |
| Can you delete a log row? | No: no UI, no database grant, and triggers reject UPDATE/DELETE. |
| Why not hide the JavaScript file? | The browser must request it; real protection is server-side. |
| What happens if the encryption key is lost? | Salary/GCash ciphertext cannot be recovered; restore the key from secure backup. |
| Show a new requirement, live. | Keep the code small and explain every line. Practise adding a field, a validation rule or a dashboard filter. |
