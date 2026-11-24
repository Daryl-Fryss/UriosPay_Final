<?php
declare(strict_types=1);

require_once __DIR__ . '/php/bootstrap.php';
require_once __DIR__ . '/php/layout.php';

/**
 * change_password.php
 * ---------------------------------------------------------------------
 * Two guarded modes:
 *   mode=reset    after a successful security answer + reset OTP.
 *                 The page cannot be opened directly; it needs the
 *                 server-side reset_verified marker.
 *   (default)     a logged-in user changing their own password; the
 *                 current password is required again.
 *
 * The last three stored password hashes cannot be reused.
 * ---------------------------------------------------------------------
 */

$mode = get_str('mode') === 'reset' ? 'reset' : 'account';
$errors = [];
$success = '';

if ($mode === 'reset') {
    if (is_logged_in()) {
        redirect('change_password.php');
    }
    $verifiedAt = (int) ($_SESSION['reset_verified_at'] ?? 0);
    $resetUserId = $_SESSION['reset_user_id'] ?? null;
    $ok = !empty($_SESSION['reset_verified'])
        && is_string($resetUserId)
        && $verifiedAt > 0
        && (time() - $verifiedAt) <= 600;

    if (!$ok) {
        unset($_SESSION['reset_stage'], $_SESSION['reset_verified'], $_SESSION['reset_verified_at'], $_SESSION['reset_user_id'], $_SESSION['reset_username'], $_SESSION['reset_questions'], $_SESSION['reset_email']);
        flash('error', 'Please complete the password-recovery verification before opening the Change Password page.');
        redirect('forgot_password.php');
    }

    $stmt = db()->prepare('SELECT * FROM users WHERE id_number = :id LIMIT 1');
    $stmt->execute([':id' => $resetUserId]);
    $user = $stmt->fetch() ?: null;
    if ($user === null) {
        flash('error', 'The account for this reset could not be found. Please start again.');
        redirect('forgot_password.php');
    }
} else {
    require_login();
    $user = current_user();
    if ($user === null) {
        redirect('login.php');
    }
}

if (is_post()) {
    csrf_require('change password');

    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if ($mode === 'account' && !verify_password($currentPassword, (string) $user['password_hash'])) {
        $errors['current_password'] = 'Your current password is incorrect.';
    }

    if ($newPassword === '') {
        $errors['new_password'] = 'New password is required.';
    } elseif ($newPassword !== $confirmPassword) {
        $errors['confirm_password'] = 'Mismatch Password';
        $errors['new_password'] = 'Mismatch Password';
    } else {
        $passwordError = validate_password($newPassword, (string) $user['username'], (string) $user['first_name'], (string) $user['family_name']);
        if ($passwordError !== null) {
            $errors['new_password'] = $passwordError;
        }
    }

    // History: the newest three hashes (current + two previous at most).
    if (!isset($errors['new_password'])) {
        $stmt = db()->prepare(
            'SELECT password_hash FROM password_history WHERE id_number = :id
             ORDER BY created_at DESC, id DESC LIMIT ' . (int) PASSWORD_HISTORY_COUNT
        );
        $stmt->execute([':id' => $user['id_number']]);
        foreach ($stmt->fetchAll() as $row) {
            if (verify_password($newPassword, (string) $row['password_hash'])) {
                $errors['new_password'] = 'You cannot reuse a recent password.';
                break;
            }
        }
    }

    if ($errors === []) {
        try {
            $pdo = db();
            $pdo->beginTransaction();

            $newHash = hash_password($newPassword);
            $update = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id_number = :id');
            $update->execute([':hash' => $newHash, ':id' => $user['id_number']]);

            $history = $pdo->prepare('INSERT INTO password_history (id_number, password_hash, created_at) VALUES (:id, :hash, NOW())');
            $history->execute([':id' => $user['id_number'], ':hash' => $newHash]);

            $pdo->commit();

            lockout_clear((string) $user['username']);
            activity_log('PASSWORD_CHANGED', 'Password changed via ' . ($mode === 'reset' ? 'password recovery' : 'account settings'), (string) $user['username'], (string) $user['id_number']);

            $freshUser = $user;
            $freshUser['password_hash'] = $newHash;
            $emailSent = send_password_changed_email($freshUser);
            if (!$emailSent) {
                private_log('Password-changed e-mail could not be sent for ' . $user['id_number']);
            }

            notify(
                (string) $user['id_number'],
                'Password changed',
                'Your UriosPay password was changed successfully. If this was not you, reset it immediately.',
                'security',
                'settings.php'
            );

            if ($mode === 'reset') {
                unset(
                    $_SESSION['reset_stage'],
                    $_SESSION['reset_verified'],
                    $_SESSION['reset_verified_at'],
                    $_SESSION['reset_user_id'],
                    $_SESSION['reset_username'],
                    $_SESSION['reset_questions'],
                    $_SESSION['reset_email']
                );
                flash('success', 'Successfully Change Password. Log in with your new password.');
                redirect('login.php?changed=1');
            }

            session_regenerate_id(true);
            $_SESSION['last_activity'] = time();
            flash('success', 'Successfully Change Password.');
            redirect('change_password.php?changed=1');
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            private_log('Password change failed: ' . $e->getMessage());
            $errors['general'] = 'The password could not be changed right now. Please try again.';
        }
    }
}

if ($mode === 'reset') {
    layout_start('Change Password', [
        'layout' => 'auth',
        'hero_title' => 'Set a new password.',
        'hero_text' => 'Choose a new password for your account.',
    ]);
} else {
    layout_start('Change Password', [
        'active' => 'settings',
        'heading' => 'Change Password',
        'subtitle' => 'Update the password you use to sign in',
    ]);
}
?>

<?php if ($mode === 'reset'): ?>
    <h2>Change Password</h2>
    <p class="muted">Choose a new password for your account.</p>
<?php else: ?>
    <?php page_heading('Change Password', 'Enter your current password to confirm this change.'); ?>
    <div class="grid-main">
        <div>
<?php endif; ?>

<?php if ($mode === 'account'): ?><div class="card"><?php endif; ?>

    <?php if (isset($_GET['changed'])): ?>
        <div class="alert alert--success" role="status"><?= icon_svg('check', 'icon alert__icon') ?><p>Successfully Change Password.</p></div>
    <?php endif; ?>

    <?php if (isset($errors['general'])): ?>
        <div class="alert alert--error" role="alert"><?= icon_svg('alert', 'icon alert__icon') ?><p><?= e($errors['general']) ?></p></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('change_password.php' . ($mode === 'reset' ? '?mode=reset' : ''))) ?>">
        <?= csrf_field() ?>
        <div class="stack-sm">
            <?php if ($mode === 'account'): ?>
                <div class="field">
                    <label for="current_password">Current Password <span class="req">*</span></label>
                    <div class="input-group">
                        <input type="password" id="current_password" name="current_password" maxlength="64" required autocomplete="current-password">
                        <button type="button" class="input-group__button" data-toggle-password data-target="current_password"
                                aria-label="Show password" aria-pressed="false"><?= icon_svg('eye') ?></button>
                    </div>
                    <?php if (isset($errors['current_password'])): ?>
                        <p class="hint hint--error"><?= e($errors['current_password']) ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="field">
                <label for="password">New Password <span class="req">*</span></label>
                <div class="input-group">
                    <input type="password" id="password" name="new_password" minlength="8" maxlength="64" required autocomplete="new-password">
                    <button type="button" class="input-group__button" data-toggle-password data-target="password"
                            aria-label="Show password" aria-pressed="false"><?= icon_svg('eye') ?></button>
                </div>
                <div class="strength" id="strengthMeter" aria-live="polite">
                    <div class="strength__bar"><span class="strength__seg"></span><span class="strength__seg"></span><span class="strength__seg"></span></div>
                    <span class="strength__label" data-strength-label>Use 8+ characters with a mix of letters, numbers and symbols.</span>
                </div>
                <?php if (isset($errors['new_password'])): ?>
                    <p class="hint hint--error" data-error-for="new_password"><?= e($errors['new_password']) ?></p>
                <?php else: ?>
                    <p class="hint" data-error-for="new_password"></p>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="confirmPassword">Confirm New Password <span class="req">*</span></label>
                <div class="input-group">
                    <input type="password" id="confirmPassword" name="confirm_password" minlength="8" maxlength="64" required autocomplete="new-password">
                    <button type="button" class="input-group__button" data-toggle-password data-target="confirmPassword"
                            aria-label="Show password" aria-pressed="false"><?= icon_svg('eye') ?></button>
                </div>
                <?php if (isset($errors['confirm_password'])): ?>
                    <p class="hint hint--error" data-error-for="confirm_password"><?= e($errors['confirm_password']) ?></p>
                <?php else: ?>
                    <p class="hint" data-error-for="confirm_password"></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save new password <?= icon_svg('arrow') ?></button>
            <span class="form-actions__note">
                <?php if ($mode === 'account'): ?>
                    <a href="<?= e(url('settings.php')) ?>">Cancel</a>
                <?php else: ?>
                    <a href="<?= e(url('login.php')) ?>">Cancel and log in</a>
                <?php endif; ?>
            </span>
        </div>
    </form>

<?php if ($mode === 'account'): ?>
        </div>
        <aside class="stack">
            <div class="card">
                <h2>Password tips</h2>
                <ul class="small muted mb-0">
                    <li>Use at least 8 characters.</li>
                    <li>Mix capital letters, small letters, numbers and symbols.</li>
                    <li>A long passphrase is stronger than a short complicated word.</li>
                    <li>Never reuse your school e-mail password.</li>
                </ul>
            </div>
        </aside>
    </div>
<?php endif; ?>

<?php
if ($mode === 'reset') {
    layout_end_auth();
} else {
    layout_end();
}
?>
