<?php
declare(strict_types=1);

require_once __DIR__ . '/../php/bootstrap.php';
require_once __DIR__ . '/../php/layout.php';
require_once __DIR__ . '/../php/account_admin.php';

require_admin();
$admin = current_user();
if ($admin === null) {
    redirect('login.php');
}
$adminId = (string) $admin['id_number'];
$queryString = mb_substr(get_str('q', post_str('q')), 0, 100);

if (is_post()) {
    csrf_require('account management');
    $action = post_str('action');
    $id = post_str('id_number');

    $result = match ($action) {
        'reset_password' => admin_reset_password($id, (string) ($_POST['new_password'] ?? ''), $adminId),
        'unlock' => admin_unlock_account($id, $adminId),
        'set_status' => admin_set_status($id, post_str('status'), $adminId),
        'set_session_timeout' => admin_set_session_timeout($id, (int) post_str('session_timeout_seconds'), $adminId),
        'delete_account' => admin_delete_account($id, $adminId),
        default => ['ok' => false, 'error' => 'Unknown action.'],
    };
    flash($result['ok'] ? 'success' : 'error', $result['ok'] ? 'Account updated.' : (string) ($result['error'] ?? 'The action failed.'));

    $return = 'admin/accounts.php';
    if ($queryString !== '') {
        $return .= '?q=' . rawurlencode($queryString);
    }
    redirect($return);
}

$accounts = admin_account_list($queryString);

layout_start('Account Management', [
    'active' => 'accounts',
    'heading' => 'Account Management',
    'subtitle' => 'Reset passwords, unlock accounts, change status, or remove accounts',
]);
?>

<?php page_heading('Account Management', 'Administrator actions on employee accounts are recorded.'); ?>

<form method="get" action="<?= e(url('admin/accounts.php')) ?>" class="filter-bar filter-bar--payroll">
    <div class="field">
        <label for="q">Search account</label>
        <input type="search" id="q" name="q" value="<?= e($queryString) ?>" placeholder="Name, username, e-mail or ID">
    </div>
    <button type="submit" class="btn btn-primary filter-bar__submit"><?= icon_svg('search') ?> Search</button>
    <?php if ($queryString !== ''): ?>
        <a class="btn btn-outline" href="<?= e(url('admin/accounts.php')) ?>">Clear</a>
    <?php endif; ?>
</form>

<div class="table-wrap">
    <table class="data">
        <thead>
            <tr>
                <th>Account</th>
                <th>Role</th>
                <th>Status</th>
                <th class="num">Balance</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($accounts === []): ?>
                <tr>
                    <td colspan="5">
                        <div class="empty-state">
                            <span class="empty-state__icon"><?= icon_svg('profile') ?></span>
                            <h3>No accounts found</h3>
                            <p><?= $queryString !== '' ? 'No account matches this search.' : 'No accounts exist yet.' ?></p>
                        </div>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($accounts as $account): ?>
                    <?php
                    $isSelf = $account['id_number'] === $adminId;
                    $isAdmin = $account['role'] === 'admin';
                    $name = trim(($account['first_name'] ?? '') . ' ' . ($account['middle_name'] ?? '') . ' ' . ($account['family_name'] ?? ''));
                    ?>
                    <tr>
                        <td>
                            <div class="table-desc">
                                <strong><?= e($name) ?></strong>
                                <span class="mono"><?= e($account['id_number']) ?> · <?= e($account['username']) ?></span>
                                <span class="tiny muted"><?= e($account['email']) ?></span>
                                <span class="tiny muted">Auto sign-out: <?= e(idle_timeout_label($account)) ?></span>
                            </div>
                        </td>
                        <td class="nowrap"><?= e(role_label((string) $account['role'])) ?><br><span class="tiny muted"><?= e($account['job_position']) ?></span></td>
                        <td>
                            <span class="status <?= $account['status'] === 'active' ? 'status--completed' : 'status--failed' ?>">
                                <?= $account['status'] === 'active' ? 'Active' : 'Suspended' ?>
                            </span>
                        </td>
                        <td class="num strong"><?= e(peso((float) ($account['balance'] ?? 0))) ?></td>
                        <td>
                            <?php if (!$isSelf && !$isAdmin): ?>
                                <div class="payroll-actions">
                                    <form method="post" action="<?= e(url('admin/accounts.php')) ?>" class="payroll-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="reset_password">
                                        <input type="hidden" name="id_number" value="<?= e($account['id_number']) ?>">
                                        <input type="hidden" name="q" value="<?= e($queryString) ?>">
                                        <input type="password" name="new_password" maxlength="64" placeholder="New password" required>
                                        <button type="submit" class="btn btn-outline btn-sm">Reset</button>
                                    </form>
                                    <form method="post" action="<?= e(url('admin/accounts.php')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="unlock">
                                        <input type="hidden" name="id_number" value="<?= e($account['id_number']) ?>">
                                        <input type="hidden" name="q" value="<?= e($queryString) ?>">
                                        <button type="submit" class="btn btn-outline btn-sm">Unlock</button>
                                    </form>
                                    <form method="post" action="<?= e(url('admin/accounts.php')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="set_status">
                                        <input type="hidden" name="status" value="<?= $account['status'] === 'active' ? 'suspended' : 'active' ?>">
                                        <input type="hidden" name="id_number" value="<?= e($account['id_number']) ?>">
                                        <input type="hidden" name="q" value="<?= e($queryString) ?>">
                                        <button type="submit" class="btn btn-outline btn-sm">
                                            <?= $account['status'] === 'active' ? 'Suspend' : 'Activate' ?>
                                        </button>
                                    </form>
                                    <form method="post" action="<?= e(url('admin/accounts.php')) ?>" class="payroll-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="set_session_timeout">
                                        <input type="hidden" name="id_number" value="<?= e($account['id_number']) ?>">
                                        <input type="hidden" name="q" value="<?= e($queryString) ?>">
                                        <select name="session_timeout_seconds" aria-label="Session timeout for <?= e($account['username']) ?>">
                                            <?php foreach (SESSION_TIMEOUT_OPTIONS as $secondsOption => $label): ?>
                                                <option value="<?= e((string) $secondsOption) ?>"<?= idle_timeout_seconds($account) === $secondsOption ? ' selected' : '' ?>>
                                                    <?= e($label) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-outline btn-sm">Set timeout</button>
                                    </form>
                                    <form method="post" action="<?= e(url('admin/accounts.php')) ?>" data-confirm="Delete this account and all its records permanently?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_account">
                                        <input type="hidden" name="id_number" value="<?= e($account['id_number']) ?>">
                                        <input type="hidden" name="q" value="<?= e($queryString) ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <span class="tiny muted">No self-service actions</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="notice mt-3">
    <?= icon_svg('info') ?>
    <p>Resetting a password also unlocks the account. Deleting an account removes its wallet, salary history, transactions, answers and notifications.</p>
</div>

<?php layout_end(); ?>
