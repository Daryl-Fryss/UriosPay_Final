<?php
declare(strict_types=1);

require_once __DIR__ . '/php/bootstrap.php';
require_once __DIR__ . '/php/layout.php';

/**
 * change_email.php
 * Changes the account e-mail after current-password re-authentication and a
 * one-time code sent to the NEW address. The new address is only applied once
 * the code is verified, so a typo cannot lock the owner out.
 */

require_login();
$user = current_user();
if ($user === null) {
    redirect('login.php');
}
$id = (string) $user['id_number'];
$pending = $_SESSION['email_change'] ?? null;
$pending = is_array($pending) && isset($pending['new_email']) ? $pending : null;

if (is_post()) {
    csrf_require('change email');
    $action = post_str('action');

    if ($action === 'cancel') {
        unset($_SESSION['email_change']);
        flash('info', 'E-mail change cancelled.');
        redirect('settings.php');
    }

    if ($action === 'request') {
        $newEmail = mb_strtolower(trim(post_str('new_email')), 'UTF-8');
        $currentPassword = (string) ($_POST['current_password'] ?? '');

        $error = null;
        if (!verify_password($currentPassword, (string) $user['password_hash'])) {
            $error = 'Your current password is incorrect.';
        } elseif (($emailError = validate_email($newEmail)) !== null) {
            $error = $emailError;
        } elseif ($newEmail === (string) $user['email']) {
            $error = 'The new e-mail address is the same as your current one.';
        } else {
            $stmt = db()->prepare('SELECT 1 FROM users WHERE email = :email AND id_number <> :id LIMIT 1');
            $stmt->execute([':email' => $newEmail, ':id' => $id]);
            if ($stmt->fetchColumn() !== false) {
                $error = 'This email is already registered.';
            }
        }

        if ($error !== null) {
            flash('error', $error);
        } else {
            $issued = otp_issue($id, 'change_email');
            if (!$issued['ok']) {
                flash('error', (string) ($issued['error'] ?? 'A code could not be created.'));
            } else {
                $emailUser = $user;
                $emailUser['email'] = $newEmail;
                $sent = send_otp_email($emailUser, 'change_email', (string) $issued['code'], (string) $issued['expires_at']);
                $_SESSION['email_change'] = ['new_email' => $newEmail, 'created' => time()];
                if ($sent) {
                    activity_log('OTP_SENT', 'Change-email OTP e-mailed', (string) $user['username'], $id);
                    flash('success', 'A confirmation code was sent to ' . mask_email($newEmail) . '.');
                } else {
                    activity_log('OTP_SEND_FAILED', 'Change-email OTP could not be delivered', (string) $user['username'], $id);
                    flash('warning', 'The code could not be e-mailed right now. Use “Resend code” in a moment.');
                }
            }
            redirect('change_email.php');
        }
    }

    if ($action === 'resend') {
        if ($pending === null) {
            flash('error', 'Start the e-mail change again.');
            redirect('change_email.php');
        }
        $issued = otp_issue($id, 'change_email');
        if (!$issued['ok']) {
            flash('error', (string) ($issued['error'] ?? 'A code could not be created.'));
        } else {
            $emailUser = $user;
            $emailUser['email'] = (string) $pending['new_email'];
            $sent = send_otp_email($emailUser, 'change_email', (string) $issued['code'], (string) $issued['expires_at']);
            flash($sent ? 'success' : 'warning', $sent ? 'A new code was sent.' : 'The code could not be sent right now. Try again in a moment.');
        }
        redirect('change_email.php');
    }

    if ($action === 'verify') {
        if ($pending === null) {
            flash('error', 'Start the e-mail change again.');
            redirect('change_email.php');
        }
        $result = otp_verify($id, 'change_email', post_str('otp'));
        if (!$result['ok']) {
            flash('error', (string) ($result['error'] ?? 'Incorrect verification code.'));
            redirect('change_email.php');
        }

        $oldEmail = (string) $user['email'];
        $newEmail = (string) $pending['new_email'];
        try {
            $stmt = db()->prepare('UPDATE users SET email = :email, updated_at = NOW() WHERE id_number = :id');
            $stmt->execute([':email' => $newEmail, ':id' => $id]);
        } catch (Throwable $e) {
            private_log('Email change failed: ' . $e->getMessage());
            flash('error', 'The e-mail address could not be saved. Please try again.');
            redirect('change_email.php');
        }

        unset($_SESSION['email_change']);
        activity_log('EMAIL_CHANGED', 'E-mail address changed', (string) $user['username'], $id);
        notify($id, 'E-mail address changed', 'Your account e-mail was changed. If this was not you, contact the school administrator.', 'security', 'settings.php');
        flash('success', 'Your e-mail address was changed.');
        redirect('settings.php');
    }
}

$resendState = $pending !== null ? otp_resend_state($id, 'change_email') : ['wait' => 0, 'remaining' => 0];

layout_start('Change E-mail', [
    'active' => 'settings',
    'heading' => 'Change E-mail',
    'subtitle' => 'Update the address where codes and alerts are sent',
]);
?>

<?php page_heading('Change E-mail', 'We will send a code to the new address before making the change.'); ?>

<div class="grid-main">
    <div class="card">
        <?php if ($pending !== null): ?>
            <p class="muted mb-2">We sent a confirmation code to <strong><?= e(mask_email((string) $pending['new_email'])) ?></strong>.</p>
            <form method="post" action="<?= e(url('change_email.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="verify">
                <div class="field">
                    <label for="otp">6-digit confirmation code <span class="req">*</span></label>
                    <input type="text" id="otp" name="otp" class="otp-code-input" inputmode="numeric" pattern="[0-9]{6}"
                           maxlength="6" autocomplete="one-time-code" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Confirm new e-mail <?= icon_svg('arrow') ?></button>
            </form>
            <form method="post" action="<?= e(url('change_email.php')) ?>" class="mt-2 text-center">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="resend">
                <button type="submit" class="btn-link" data-resend-button data-wait="<?= e((string) $resendState['wait']) ?>"<?= $resendState['wait'] > 0 ? ' disabled' : '' ?>>
                    <?= $resendState['wait'] > 0 ? 'Resend available in ' . e((string) $resendState['wait']) . 's' : 'Resend code' ?>
                </button>
            </form>
            <form method="post" action="<?= e(url('change_email.php')) ?>" class="mt-2 text-center">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="cancel">
                <button type="submit" class="btn-link">Cancel</button>
            </form>
        <?php else: ?>
            <form method="post" action="<?= e(url('change_email.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="request">
                <div class="stack-sm">
                    <div class="field">
                        <label for="current_email">Current e-mail</label>
                        <input type="email" id="current_email" value="<?= e($user['email']) ?>" readonly tabindex="-1">
                    </div>
                    <div class="field">
                        <label for="new_email">New e-mail address <span class="req">*</span></label>
                        <input type="email" id="new_email" name="new_email" maxlength="100" required autocomplete="email">
                        <p class="hint">We will send a confirmation code to this address.</p>
                    </div>
                    <div class="field">
                        <label for="current_password">Current password <span class="req">*</span></label>
                        <div class="input-group">
                            <input type="password" id="current_password" name="current_password" maxlength="64" required autocomplete="current-password">
                            <button type="button" class="input-group__button" data-toggle-password data-target="current_password"
                                    aria-label="Show password" aria-pressed="false"><?= icon_svg('eye') ?></button>
                        </div>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Send confirmation code <?= icon_svg('arrow') ?></button>
                    <a class="btn btn-outline" href="<?= e(url('settings.php')) ?>">Cancel</a>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <aside class="stack">
        <div class="card">
            <h2>Why confirm the new address?</h2>
            <p class="muted small mb-0">Sign-in codes and account alerts are sent to this address. Confirming it first prevents a typing mistake from leaving you without access.</p>
        </div>
        <div class="card">
            <h2>Account</h2>
            <div class="account-facts">
                <div class="account-fact"><span>Username</span><strong class="mono"><?= e($user['username']) ?></strong></div>
                <div class="account-fact"><span>ID Number</span><strong class="mono"><?= e($user['id_number']) ?></strong></div>
            </div>
        </div>
    </aside>
</div>

<?php layout_end(); ?>
