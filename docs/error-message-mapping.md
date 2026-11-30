# Error Message Mapping

Every message below is produced by the PHP server. JavaScript repeats many of
them for convenience, but the server is authoritative and works with JavaScript
turned off. Messages name the actual mistake; “Invalid input” is never used.

**Legend — Behaviour:** *inline* = shown directly under its field; *banner* =
page-level alert; *redirect* = safe page with a message; *silent* = deliberately
neutral response that does not tell a bot what was detected.

## 1. Core registration fields

| Error condition | User-facing message | Behaviour | Rule / source |
|---|---|---|---|
| ID Number empty | ID Number is required. | inline | `validate_id_number()` |
| Wrong ID format | ID Number must follow the format xxxx-xxxx. | inline | Handout Sec. 4.4 |
| ID already exists | This ID Number is already registered. | inline | Primary key + unique check |
| First/Family Name empty | First Name is required. / Family Name is required. | inline | Required core field |
| Name shorter than 2 | First Name must be at least 2 characters. | inline | Handout Sec. 4.5 |
| Name over 50 | First Name must be at most 50 characters. | inline | Updated name limit |
| Name contains a digit | Numbers are not allowed in First Name. | inline | Handout Sec. 4.5 |
| Name contains punctuation/symbol | Special characters are not allowed in First Name. | inline | Handout Sec. 4.5 |
| Two spaces in a name | Double space is not allowed. | inline | Handout Sec. 4.5 |
| Three identical letters (case-insensitive) | Three consecutive identical letters are not allowed. | inline | Handout Sec. 4.5 |
| All capitals | Do not use all capital letters. | inline | Handout Sec. 4.5 |
| First letter lowercase | First letter of your name must be capital. | inline | Handout Sec. 4.5 |
| Capital letter inside a word | Only the first letter of each word may be capital. | inline | Title-case rule |
| Invalid Name Extension choice | Please select a valid name extension. | inline | Dropdown values Jr./Sr./Other |
| Other selected but empty | Please type your name extension or choose Jr. or Sr. | inline | Handout Sec. 4.5 |
| Name Extension over 50 | Name Extension must be at most 50 characters. | inline | Length rule |
| Name Extension contains digits | Name Extension may contain letters and periods only. | inline | Safe value rule |
| Name Extension not Roman/Title Case | Name Extension must be a Roman numeral or Title Case text. | inline | Accepts I, II, III, IV, IX, X |
| Birthdate empty | Birthdate is required. | inline | Required |
| Birthdate impossible | Please enter a valid birthdate. | inline | Server date parsing |
| Future birthdate | Birthdate cannot be in the future. | inline | Handout Sec. 4.6 |
| Age under 18 | You must be at least 18 years old to register. | inline | Handout Sec. 4.6 |
| Street empty | Purok / Street is required. | inline | Handout Sec. 4.7 |
| Street length | Purok / Street must be 3 to 50 characters. | inline | Handout Sec. 4.7 |
| Street characters | Purok / Street may contain letters, numbers and spaces only. | inline | Handout Sec. 4.7 |
| Barangay/City/Province empty | Barangay is required. / Municipality / City is required. / Province is required. | inline | Handout Sec. 4.7 |
| Place length | Barangay must be 2 to 50 characters. | inline | Handout Sec. 4.7 |
| Place contains digits | Numbers are not allowed in Barangay. | inline | Handout Sec. 4.7 |
| Place contains symbols | Special characters are not allowed in Barangay. | inline | Handout Sec. 4.7 |
| Place all capitals | Do not use all capital letters. | inline | Title Case |
| Place not Title Case | Province must be in Title Case. | inline | Allows connectors such as “del”, “de”, “of” |
| ZIP empty | ZIP Code is required. | inline | Handout Sec. 4.7 |
| ZIP not four digits | ZIP Code must be exactly 4 digits. | inline | Handout Sec. 4.7 |
| Email empty | Email Address is required. | inline | Handout Sec. 4.8 |
| Email over 100 | Email Address must be at most 100 characters. | inline | Handout Sec. 4.8 |
| Email contains spaces | Email Address cannot contain spaces. | inline | Handout Sec. 4.8 |
| Email invalid | Please enter a valid email address. | inline | Handout Sec. 4.10 |
| Email already registered | This email is already registered. | inline | Unique key |
| Username empty | Username is required. | inline | Handout Sec. 4.9 |
| Username format | Username must start with a letter and contain letters and numbers only. | inline | Handout Sec. 4.9 |
| Username shorter than 6 | Username must be at least 6 characters. | inline | Updated seed |
| Username longer than 20 | Username must be at most 20 characters. | inline | Updated seed |
| Username taken | This username is already taken. | inline | Unique key; live check |
| Password empty | Password is required. | inline | Required |
| Password shorter than 8 | Password must be at least 8 characters. | inline | Updated seed |
| Password longer than 64 | Password is too long (64 characters at most). | inline | Handout Sec. 4.9 |
| Password over 72 bytes | Password is too long for secure hashing (72 bytes at most). | inline | bcrypt limit |
| Password missing a character class | Password must include an uppercase letter, a lowercase letter, a number and a special character. | inline | Strong-password rule |
| Password scored Weak | Password is too weak. Add more kinds of characters or make it longer. | inline | Design decision §2 |
| Confirm Password empty | Please re-enter your password. | inline | Required |
| Passwords differ | Passwords do not match. | inline | Handout Sec. 4.9 |
| Fewer/more than three questions | Please choose exactly 3 account questions. | inline | Updated requirement |
| Question not in bank | Please choose questions from the provided list only. | inline | Server whitelist |
| Duplicate question | Please choose three different account questions. | inline | Unique selection + DB key |
| Answer empty | Answer is required. | inline | Handout Sec. 5 |
| Answer length | Answer must be 2 to 50 characters. | inline | Handout Sec. 5 |
| Answer characters | Answer may contain letters and spaces only. | inline | Handout Sec. 5 |
| Double space in answer | Double space is not allowed. | inline | Handout Sec. 5 |
| Privacy consent not ticked | You must agree to the Privacy Notice to register. | inline | Handout Sec. 4.3 |
| CAPTCHA missing/wrong/expired | CAPTCHA verification failed. Please try the new code. | banner | Server-side GD CAPTCHA; `CAPTCHA_FAILED` logged |
| Honeypot filled or form submitted in under 2 seconds | *(no explanation)* | silent redirect to `register.php` | `HONEYPOT_TRIGGERED` logged; no account saved |

## 2. UriosPay system fields

| Error condition | User-facing message | Behaviour | Rule |
|---|---|---|---|
| Contact empty | Contact Number is required. | inline | Approved proposal |
| Contact not 11 digits / not 09 | Contact Number must be 11 digits and start with 09. | inline | `validate_contact_number()` |
| Employee type empty | Please select your employee type. | inline | Approved proposal |
| Employee type faked | Please select a valid employee type. | inline | Server whitelist, not the dropdown |
| Date hired empty | Date Hired is required. | inline | Approved proposal |
| Date hired impossible | Please enter a valid Date Hired. | inline | Calendar validation |
| Date hired in future | Date Hired cannot be in the future. | inline | Design rule |
| Date hired before age 18 | Date Hired cannot be before you turned 18. | inline | Design rule |
| Position empty | Position is required. | inline | Approved proposal |
| Position length | Position must be 2 to 50 characters. | inline | Design rule |
| Position double space | Double space is not allowed. | inline | Design rule |
| Position characters | Position may contain letters, numbers, spaces, apostrophes and hyphens only. | inline | Design rule |
| Salary empty | Monthly Salary is required. | inline | Approved proposal |
| Salary format/range | Monthly Salary must be an amount in pesos between 1000.00 and 500000.00, such as 24750.00. | inline | Encrypted field rule |
| Database refuses plain salary | *(safe banner: registration could not be saved)* | banner | CHECK on ciphertext length |

## 3. Log-in, lockout and IP blocking

| Error condition | User-facing message | Behaviour | Rule |
|---|---|---|---|
| Empty username/password | Please enter your username and password. | banner | Required fields |
| CAPTCHA wrong | CAPTCHA verification failed. Please try the new code. | banner | Does **not** count as a failed log-in |
| Wrong username **or** password | Invalid username or password. | banner | Identical for both; `LOGIN_FAILED` |
| Account temporarily locked | Too many failed attempts. This account is locked for N seconds. | banner + countdown | Server re-checks every POST |
| Lockout banner detail | Too many failed attempts: N — Log-in resumes in Ns. | lockout banner | Shows the count and live countdown once |
| Failed-attempt progress | Failed attempts: N. X more failed attempt(s) will lock the account for Y seconds. | notice above form | Visible before the next lockout |
| Network blocked | Too many failed attempts from your network. Please try again after TIME. | banner | 10 failures / 10 min / any account |
| Pending account, correct password | Your account still needs e-mail verification. Enter the code or request a new one. | redirect | Not enumeration: password was correct |
| Suspended/inactive account | This account is not active. Please contact the school administrator. | banner | Status check |
| Session idle expired | Your session has expired due to 15 seconds of inactivity. For your security, you must log in again to continue. | login page | Teacher/staff default; administrators use 15 minutes; admin override changes the wording |
| Protected page without session | Please log in to continue. | redirect | `require_login()` |
| Logged out | You have been logged out. | login page | Session destroyed |

## 4. OTP

| Error condition | User-facing message | Behaviour | Rule |
|---|---|---|---|
| OTP not 6 digits | Please enter the complete 6-digit code. | banner | Input validation |
| No active code | This verification code is invalid, expired or already used. Request a new code. | banner | Single use / cancelled |
| Code expired | This verification code has expired. Request a new code. | banner | 5 minutes |
| Wrong code, attempts left | Incorrect verification code. N attempts remaining. | banner | `OTP_FAILED` |
| Third wrong entry | Three wrong entries. This code is now cancelled; request a new one. | banner | Attempts cancelled |
| Already cancelled | This code was cancelled after three wrong entries. Request a new code. | banner | State check |
| Resend too early | Please wait N seconds before requesting another code. | banner | 60-second cooldown |
| Resend limit | Too many codes requested for this account. Please try again in a few minutes. | banner | First + 3 resends / 15 min |
| E-mail delivery failed | The e-mail could not be sent right now. Please try again in a moment. | banner | Technical detail only in private log |
| No pending OTP session | Please start the verification step again. | redirect | Direct URL cannot skip steps |

## 5. Forgot Password and Change Password

| Error condition | User-facing message | Behaviour | Rule |
|---|---|---|---|
| Username empty | Please enter your username. | banner | Step 1 |
| Account locked | This account is temporarily locked. Try again in N seconds. | banner | Same counter as log-in |
| CAPTCHA failure | CAPTCHA verification failed. Please try the new code. | banner | Step 1 server check |
| Recovery session missing | Your recovery session has expired. Please start again. | banner | Server stage check |
| No question selected | Please choose one of the questions shown. | banner | Must be one of the three |
| Blank answer | Please enter your answer twice. | banner | Answer + re-enter |
| Answers differ | Answers do not match. | banner | Checked before hashing |
| Wrong answer | Your answer is incorrect. | banner | Same lockout/IP path as log-in |
| Current password wrong | Your current password is incorrect. | inline | Re-authentication |
| New passwords differ | Mismatch Password | inline | Exact handout message |
| New password weak/too short | Password must be at least 8 characters. / Password is too weak… | inline | Same rules as registration |
| Reuse of recent password | You cannot reuse a recent password. | inline | Newest three hashes |
| Success | Successfully Change Password. | banner | Exact handout message |
| Direct reset URL without verification | Please complete the password-recovery verification before opening the Change Password page. | redirect | `reset_verified` session marker |

## 6. Financial features

| Error condition | User-facing message | Behaviour | Rule |
|---|---|---|---|
| GCash number empty | GCash number is required. | inline | Link/transfer |
| GCash number invalid | GCash number must be 11 digits and start with 09. | inline | `validate_gcash_number()` |
| Account name empty/long | Account name is required (100 characters at most). | inline | Link form |
| Account name characters | Account name may contain letters, spaces, periods and hyphens only. | inline | Link form |
| Amount empty | Amount is required. | inline | Transfer/withdraw |
| Amount format | Please enter a valid amount with up to two decimals. | inline | Server regex |
| Amount below minimum | Amount must be at least ₱1.00. / Amount must be at least ₱100.00. | inline | Simulated limits |
| Amount above maximum | Amount must not exceed ₱100,000.00. / … ₱50,000.00. | inline | Simulated limits |
| Insufficient balance | Insufficient wallet balance. | inline/banner | Server lock + cents compare |
| Transfer purpose invalid | Purpose may contain letters, numbers, spaces, commas, periods and hyphens only. | inline | Optional field |
| Withdrawal method faked | Please select a valid withdrawal method. | inline | Whitelist |
| Withdrawal details invalid | Please enter the account or pick-up details (150 characters at most). / Details may contain letters, numbers, spaces and . , # - only. | inline | Prototype rule |
| Duplicate submission | This transfer was already submitted. Check your transaction history. / This request was already submitted. | banner | UNIQUE client token |
| Expired review page | This transfer review expired. Please review the details again. | banner | Session draft + token match |
| Database failure during money move | The transfer could not be completed. Please try again. | banner | Transaction rolled back; technical detail private |

## 7. Access control and system errors

| Error condition | User-facing message | Behaviour | Rule |
|---|---|---|---|
| Non-admin opens admin page | Access denied — “This area is for administrators only. This attempt has been recorded in the security log.” | 403 page | `require_admin()`; `ADMIN_ACCESS_DENIED` |
| Non-admin calls admin JSON | `{"ok":false,"message":"Access denied."}` | 403 JSON | Same check |
| Logged-out JSON request | `{"ok":false,"message":"Login required."}` | 401 JSON, no data | `require_login()` |
| Missing/invalid CSRF token | Your form session expired or the security token was missing. Please go back, reload the page and try again. | 400 page / JSON | `CSRF_REJECTED` logged |
| Notification not owned | That notification could not be found on your account. | banner | Update filtered by owner |
| Unexpected server error | The server could not complete this request. Please try again. If the problem continues, contact the school administrator. | 500 page | No stack trace; private log only |
| Page/script not found or blocked | Page Not Found | 404 | `.htaccess`, CLI guard |
| Monitor/create-admin opened in browser | Page Not Found | 404 | `PHP_SAPI !== 'cli'` guard |
