# Secret Rotation and Git History Checklist

**Why this file exists:** the earlier scaffold's committed `config.sample.php`
contained real-looking values (database password, Gmail account/App Password and
an encryption key). The current sample is sanitized, but Git keeps old commits.
Removing text in a new commit does **not** remove it from history.

This file does not repeat any secret value.

## Required actions before submission

- [ ] Rotate the Gmail App Password in the Google account (revoke the old one).
- [ ] Change the `uriospay_app` database password.
- [ ] Generate a new AES key with `php scripts\generate_key.php`.
- [ ] Put the new values only in `C:\xampp\uriospay_private\config.php`.
- [ ] If salary/GCash/withdrawal ciphertext already exists, write and review a
      one-time re-encryption maintenance script (decrypt with old key, encrypt
      with new key) before removing the old key. On the empty development
      database, simply reset the database after changing the key.
- [ ] Search the working tree for accidental secrets:

  ```powershell
  git grep -n -I -E "smtp|app password|encryption_key|password" -- . ":(exclude)docs" ":(exclude)vendor"
  ```

  A word match is not automatically a secret; inspect each hit.
- [ ] Back up the repository and private configuration.
- [ ] Tell the project owner/instructor that the old history contains exposed
      values. **Do not force-push or rewrite history as part of this project.**
      If the institution decides a history purge is required, only the
      repository owner may authorise it, with a backup and a coordinated plan.
- [ ] Run `php scripts\test_mail.php your.inbox@gmail.com` and one full
      registration to confirm the new credentials.

## Do not

- Do not paste a secret into chat, a screenshot, an issue, a commit message or a
  documentation file.
- Do not “fix” the problem by only editing the current file.
- Do not force-push or delete existing commits.
- Do not claim the repository is clean until the history review and rotation are
  actually complete.

## Current status

- Working tree: `config.sample.php` sanitized.
- Git history: **not yet reviewed by the owner/instructor**.
- Credentials: **must be treated as compromised until rotated.**
