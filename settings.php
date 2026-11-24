<?php
declare(strict_types=1);

require_once __DIR__ . '/php/bootstrap.php';
require_once __DIR__ . '/php/layout.php';

require_login();
$user = current_user();
if ($user === null) {
    redirect('login.php');
}
$id = (string) $user['id_number'];

if (is_post()) {
    csrf_require('account settings');
    $action = post_str('action');
    if ($action === 'notification_preferences') {
        $securityEmail = post_str('notify_security_email') === '1' ? 1 : 0;
        $transactionEmail = post_str('notify_transaction_email') === '1' ? 1 : 0;
        try {
            $stmt = db()->prepare('UPDATE users SET notify_security_email = :security, notify_transaction_email = :transaction WHERE id_number = :id');
            $stmt->execute([':security' => $securityEmail, ':transaction' => $transactionEmail, ':id' => $id]);
            activity_log('SETTINGS_UPDATED', 'E-mail preferences updated', (string) $user['username'], $id);
            flash('success', 'Your e-mail preferences were saved.');
        } catch (Throwable $e) {
            private_log('Settings update failed: ' . $e->getMessage());
            flash('error', 'The setting could not be saved. Please try again.');
        }
        redirect('settings.php');
    }
}

layout_start('Settings', [
    'active' => 'settings',
    'heading' => 'Settings',
    'subtitle' => 'Account details and preferences',
]);
?>

<?php page_heading('Settings', 'Manage your account details and notification preferences.'); ?>

<div class="grid-main">
    <div class="stack">
        <div class="card">
            <div class="settings-section">
                <h2>Account</h2>
                <p>Your sign-in and contact details.</p>

                <div class="settings-row">
                    <div class="settings-row__text">
                        <strong>Password</strong>
                        <span>Last updated <?= e(pht((string) $user['updated_at'], 'M j, Y')) ?>.</span>
                    </div>
                    <div class="settings-row__action">
                        <a class="btn btn-outline btn-sm" href="<?= e(url('change_password.php')) ?>">Change</a>
                    </div>
                </div>

                <div class="settings-row">
                    <div class="settings-row__text">
                        <strong>E-mail address</strong>
                        <span><?= e($user['email']) ?> · sign-in codes and receipts are sent here.</span>
                    </div>
                    <div class="settings-row__action">
                        <a class="btn btn-outline btn-sm" href="<?= e(url('change_email.php')) ?>">Change</a>
                    </div>
                </div>

                <div class="settings-row">
                    <div class="settings-row__text">
                        <strong>Account questions</strong>
                        <span>Change the questions used to recover your account.</span>
                    </div>
                    <div class="settings-row__action">
                        <a class="btn btn-outline btn-sm" href="<?= e(url('security_questions.php')) ?>">Update</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="settings-section mb-0">
                <h2>Notification preferences</h2>
                <p>E-mails are sent to the address on your account: <strong><?= e($user['email']) ?></strong>.</p>
                <form method="post" action="<?= e(url('settings.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="notification_preferences">
                    <input type="hidden" name="notify_security_email" value="0">
                    <input type="hidden" name="notify_transaction_email" value="0">
                    <div class="settings-row">
                        <div class="settings-row__text">
                            <strong>Account alert e-mails</strong>
                            <span>Sign-in and password-change alerts. In-app notifications are always recorded.</span>
                        </div>
                        <div class="settings-row__action">
                            <label class="check-row">
                                <input type="checkbox" name="notify_security_email" value="1"<?= (int) $user['notify_security_email'] === 1 ? ' checked' : '' ?>>
                                <span class="sr-only">Enable account alert e-mails</span>
                            </label>
                        </div>
                    </div>
                    <div class="settings-row">
                        <div class="settings-row__text">
                            <strong>Transaction receipt e-mails</strong>
                            <span>Receive an e-mail when a salary is credited, a transfer is completed or a withdrawal is submitted.</span>
                        </div>
                        <div class="settings-row__action">
                            <label class="check-row">
                                <input type="checkbox" name="notify_transaction_email" value="1"<?= (int) $user['notify_transaction_email'] === 1 ? ' checked' : '' ?>>
                                <span class="sr-only">Enable transaction receipt e-mails</span>
                            </label>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary btn-sm">Save preferences</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <aside class="stack">
        <div class="card">
            <h2>Account</h2>
            <div class="account-facts">
                <div class="account-fact"><span>Username</span><strong class="mono"><?= e($user['username']) ?></strong></div>
                <div class="account-fact"><span>Role</span><strong><?= e(role_label((string) $user['role'])) ?></strong></div>
                <div class="account-fact"><span>ID Number</span><strong class="mono"><?= e($user['id_number']) ?></strong></div>
                <div class="account-fact"><span>Account status</span><strong><span class="status status--completed">Active</span></strong></div>
            </div>
            <a class="btn btn-outline btn-sm btn-block mt-2" href="<?= e(url('profile.php')) ?>">View profile</a>
        </div>

        <div class="card">
            <h2>About UriosPay</h2>
            <div class="account-facts">
                <div class="account-fact"><span>Version</span><strong>1.0</strong></div>
                <div class="account-fact"><span>Currency</span><strong>PHP</strong></div>
            </div>
            <a class="btn btn-ghost btn-sm btn-block mt-2" href="<?= e(url('privacy.php')) ?>">Read Privacy Notice</a>
        </div>
    </aside>
</div>

<?php layout_end(); ?>
