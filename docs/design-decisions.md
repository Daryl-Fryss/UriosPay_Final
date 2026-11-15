# UriosPay Design Decisions

> **DRAFT.** These choices were picked with help, using the handout as the guide. Before you submit,
> rewrite each reason **in your own words** and make sure you can explain it out loud at the demo.
> If you disagree with a choice, change it here and in the code together.

## Decisions made so far

| # | Decision | My choice | Handout reference |
|---|---|---|---|
| 1 | Field encrypted at rest | Monthly Salary | Sec. 12, protection 13 |
| 2 | System fields | Contact Number, Employee Type, Date Hired, Position, Monthly Salary | Sec. 2.1, 4.2 |
| 3 | CAPTCHA type | Own PHP GD image CAPTCHA | Sec. 7.1 |
| 4 | Password hashing | bcrypt, cost 12 (`PASSWORD_BCRYPT`) | Sec. 4.4 (Your call) |
| 5 | Weak, Medium, Strong | Scoring rules in `seed-settings.md` section 3.6 | Sec. 4.9 (Your call) |
| 6 | Failed CAPTCHA and lockout | A failed CAPTCHA does **not** count as a failed log-in | Sec. 7 (Your call) |
| 7 | OTP resend limit | First send plus up to 3 resends in any 15 minutes | Sec. 6.2 |
| 8 | Unverified registrations | Proposed: expire after 24 hours | Not in the handout |
| 9 | Database strict mode | Forced on for every connection | Protections 1 and 10 |
| 10 | Time zone | Everything stored in Philippine time (+08:00) | Sec. 9, 14 |

## Reasons

### 1. Encrypted field: Monthly Salary
The proposal says the system stores salaries, so the salary is the data most worth protecting. It must be shown again to its owner, so it has to be **encrypted** (reversible with a key), not hashed. A hash is right for passwords, answers and OTPs, which are only ever compared. AES-256-GCM also detects tampering, because it adds an authentication tag.

### 2. System fields
Five fields of five kinds (formatted number, dropdown, date, free text, amount) meet the handout's "at least four fields, at least three kinds". Each is something a school payroll account needs, and nothing more (the privacy rule "collect only what you need"). In a real system the school would set the salary. Here the employee enters a simulated one because the handout puts the encrypted field in the registration form.

### 3. CAPTCHA: PHP GD image
The handout allows reCAPTCHA v2 or an image CAPTCHA. The image CAPTCHA was chosen because:
- it needs no outside service and no secret key, so there is one less secret to leak (protection 11);
- it works on a restricted lab network and on demo day without depending on Google;
- no visitor data is sent to a third party, which suits a school handling personal data under RA 10173;
- every rule can be tested automatically (wrong answer, missing answer, reused image).

Trade-offs: it is weaker against modern bots than reCAPTCHA and has no audio option. It is one layer among several (lockout, IP blocking, honeypot). If you prefer reCAPTCHA v2, only the CAPTCHA check and the `captcha` section of `config.php` change.

### 4. Hashing: bcrypt, cost 12
bcrypt is deliberately slow and adds a random salt automatically, so identical passwords produce different hashes. It works on every XAMPP install. `password_needs_rehash` lets the cost be raised later. bcrypt only reads the first 72 bytes, so the server refuses longer passwords instead of silently cutting them. Authentication answers and OTPs use the same function.

Note on OTPs: a 6-digit code has only 1,000,000 possibilities, so its hash alone would not stop a thief who copies the database. The protection is the 4-minute expiry and the 3-attempt limit.

### 5. Password strength
Length and variety add points, and anything containing the username or name, or on a common-password list, is Weak whatever its score. This rewards long passphrases and blocks the most guessed choices. The full rules and examples are in `seed-settings.md`.

### 6. A failed CAPTCHA does not count as a failed log-in
- The password was never checked, so it is not an authentication failure.
- If it counted, anyone could lock a victim's account by failing the CAPTCHA on purpose.
- Many teachers probably share one school IP address, so counting typing mistakes could block them all.

It is still written to the activity log as `CAPTCHA_FAILED`.

### 7. OTP resends
The handout gives a 60-second cooldown and 3 resends per 15 minutes. I count the first email as the original send, then allow 3 more, so at most 4 emails in any 15 minutes.

### 8. Unverified registrations (proposed, confirm in Week 2)
A registration that is saved but never verified keeps its ID number, username and email. The handout does not say what happens to it. Proposal: after 24 hours it counts as abandoned and the same person may register again. This needs the app's database user to be allowed to delete such rows, which will be added to `grants.sql` and explained when built.

### 9. Strict database mode
Some XAMPP installs run MySQL in a lenient mode where too-long text is silently cut and a bad dropdown value becomes empty. This was seen in testing: without strict mode the database accepted all three of those bad values. `php/db.php` now forces strict mode for every connection, so the database refuses them even if the PHP checks have a gap.

### 10. Time zone
The Philippines has no daylight saving time, so storing every date and time as +08:00 is safe and keeps alert emails and the 12:00 AM to 5:00 AM log-in check simple.

## Still to decide (later weeks)

| Handout "Your call" | Sec. |
|---|---|
| Why an authentication answer is hashed, not stored as text | 5 |
| Why disabling the back button is not enough | 8.4 |
| How the verified user reaches Change Password | 10 |
| Should the app's database account be able to delete log rows? (current answer: no) | 13.3 |
| How to run `monitor.php` every 15 minutes | 14 |
| Can a JavaScript file really be hidden? | 15 |
| Hashing versus encryption (explain in your own words) | 12 |