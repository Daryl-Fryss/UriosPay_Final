# UriosPay Seed Table

**Course:** IT 107 Information Assurance and Security 1, Final Laboratory Project
**School:** Caraga State University, BS Information Technology, 1st Semester A.Y. 2026-2027
**Handout reference:** Section 2.2, "Derive your seed"

## 1. Student seed

| Item | Value |
|---|---|
| Name | Daryl Fryss Pusa |
| Student No. | 241-01031 |
| D2 (last digit) | 1 |
| D1 (second-to-last digit) | 3 |
| My System | UriosPay |

**Rule:** D2 is the last digit of the student number and D1 is the second-to-last digit.

For `241-01031`, the last two digits are **3** and **1**, so **D1 = 3** and **D2 = 1**.

`mod` means the remainder after division. Example: 7 mod 4 = 3.

## 2. Derived values

| # | Parameter | Formula | Working | Mine |
|---|---|---|---|---|
| 1 | Min username length | 6 + (D1 mod 3) | 6 + (3 mod 3) = 6 + 0 | **6** |
| 2 | Max username length | 16 + (D2 mod 5) | 16 + (1 mod 5) = 16 + 1 | **17** |
| 3 | Min password length | 8 + (D2 mod 4) | 8 + (1 mod 4) = 8 + 1 | **9** |
| 4 | Max length of each name field | 20 + D2 | 20 + 1 | **21** |
| 5 | Failed log-ins before "Forgot Password?" appears | 2 + (D1 mod 2) | 2 + (3 mod 2) = 2 + 1 | **3** |
| 6 | Lockout tier 1 (seconds) | 15 + D1 | 15 + 3 | **18** |
| 7 | Lockout tier 2 (seconds) | 30 + (2 x D1) | 30 + 6 | **36** |
| 8 | Lockout tier 3 (seconds) | 60 + (4 x D1) | 60 + 12 | **72** |
| 9 | OTP expiry (minutes) | 3 + (D2 mod 3) | 3 + (1 mod 3) = 3 + 1 | **4** |
| 10 | Idle session timeout (minutes) | 5 + (D1 mod 5) | 5 + (3 mod 5) = 5 + 3 | **8** |
| 11 | IP block threshold (failures in 10 min, any account) | 8 + D2 | 8 + 1 | **9** |
| 12 | Auth question A | Q[(D2 mod 8) + 1] | Q[(1 mod 8) + 1] = Q[2] | **Q2** |
| 13 | Auth question B | Q[((D2 + 3) mod 8) + 1] | Q[((1 + 3) mod 8) + 1] = Q[4 + 1] | **Q5** |
| 14 | Auth question C | Q[((D2 + 5) mod 8) + 1] | Q[((1 + 5) mod 8) + 1] = Q[6 + 1] | **Q7** |

## 3. My three authentication questions

The question numbers refer to the question bank in Section 5 of the handout.

| Slot | Question number | Question text |
|---|---|---|
| A | Q2 | Who was your best friend in elementary school? |
| B | Q5 | What street did you live on in Grade 1? |
| C | Q7 | What was the name of your elementary school? |

## 4. Full question bank (for reference)

| # | Question |
|---|---|
| Q1 | What was the name of your first pet? |
| Q2 | Who was your best friend in elementary school? |
| Q3 | Who was your favorite teacher in high school? |
| Q4 | What is your mother's maiden first name? |
| Q5 | What street did you live on in Grade 1? |
| Q6 | What was the first song you learned by heart? |
| Q7 | What was the name of your elementary school? |
| Q8 | What dish did you cook for the first time? |

## 5. Lockout schedule (from rows 6-8)

| Consecutive failures | Locked for |
|---|---|
| 3 | 18 seconds |
| 6 | 36 seconds |
| 9 | 72 seconds |
