<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

/**
 * account_admin.php
 * Administrator-only account management: list, reset password, unlock,
 * suspend/activate and delete employee accounts.
 */

function admin_account_list(string $q = ''): array
{
    $sql = 'SELECT u.id_number, u.first_name, u.middle_name, u.family_name, u.username, u.email,
                   u.role, u.employee_type, u.job_position, u.status, u.created_at, u.email_verified_at,
                   u.session_timeout_seconds, w.balance
            FROM users u
            LEFT JOIN wallet_accounts w ON w.id_number = u.id_number';
    $params = [];
    if ($q !== '') {
        $like = '%' . $q . '%';
        $sql .= ' WHERE (u.id_number LIKE :q1 OR u.first_name LIKE :q2 OR u.family_name LIKE :q3 OR u.username LIKE :q4 OR u.email LIKE :q5)';
        $params[':q1'] = $like;
        $params[':q2'] = $like;
        $params[':q3'] = $like;
        $params[':q4'] = $like;
        $params[':q5'] = $like;
    }
    $sql .= ' ORDER BY u.created_at DESC LIMIT 200';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function admin_account_find(string $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM users WHERE id_number = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function admin_reset_password(string $id, string $newPassword, string $adminId): array
{
    $target = admin_account_find($id);
    if (!$target) {
        return ['ok' => false, 'error' => 'That account could not be found.'];
    }
    $error = validate_password($newPassword, (string) $target['username'], (string) $target['first_name'], (string) $target['family_name']);
    if ($error !== null) {
        return ['ok' => false, 'error' => $error];
    }

    try {
        $hash = hash_password($newPassword);
        $pdo = db();
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE users SET password_hash = :hash, updated_at = NOW() WHERE id_number = :id')
            ->execute([':hash' => $hash, ':id' => $id]);
        $pdo->prepare('INSERT INTO password_history (id_number, password_hash, created_at) VALUES (:id, :hash, NOW())')
            ->execute([':id' => $id, ':hash' => $hash]);
        $pdo->commit();

        lockout_clear((string) $target['username']);
        activity_log('PASSWORD_RESET_BY_ADMIN', 'Password reset by administrator', (string) $target['username'], $adminId);
        notify($id, 'Password reset by administrator', 'Your password was reset by the payroll office. Sign in with the new password and change it if needed.', 'security', 'change_password.php');
        $fresh = $target;
        $fresh['password_hash'] = $hash;
        send_password_changed_email($fresh);
        return ['ok' => true];
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        private_log('admin_reset_password failed: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'The password could not be reset right now.'];
    }
}

function admin_unlock_account(string $id, string $adminId): array
{
    $target = admin_account_find($id);
    if (!$target) {
        return ['ok' => false, 'error' => 'That account could not be found.'];
    }
    lockout_clear((string) $target['username']);
    activity_log('ACCOUNT_UNLOCKED', 'Account unlocked by administrator', (string) $target['username'], $adminId);
    return ['ok' => true];
}

function admin_set_status(string $id, string $status, string $adminId): array
{
    if (!in_array($status, ['active', 'suspended'], true)) {
        return ['ok' => false, 'error' => 'Invalid status.'];
    }
    if ($id === $adminId) {
        return ['ok' => false, 'error' => 'You cannot change your own account status.'];
    }
    $target = admin_account_find($id);
    if (!$target) {
        return ['ok' => false, 'error' => 'That account could not be found.'];
    }
    db()->prepare('UPDATE users SET status = :status, updated_at = NOW() WHERE id_number = :id')
        ->execute([':status' => $status, ':id' => $id]);
    activity_log(
        $status === 'suspended' ? 'ACCOUNT_SUSPENDED' : 'ACCOUNT_ACTIVATED',
        'Account ' . $status . ' by administrator',
        (string) $target['username'],
        $adminId
    );
    notify($id, 'Account status changed', $status === 'suspended' ? 'Your account was suspended. Contact the school administrator.' : 'Your account is active again.', 'security', 'login.php');
    return ['ok' => true];
}

function admin_set_session_timeout(string $id, int $seconds, string $adminId): array
{
    if (!array_key_exists($seconds, SESSION_TIMEOUT_OPTIONS)) {
        return ['ok' => false, 'error' => 'Choose a valid session timeout.'];
    }
    $target = admin_account_find($id);
    if (!$target) {
        return ['ok' => false, 'error' => 'That account could not be found.'];
    }
    if (($target['role'] ?? '') === 'admin') {
        return ['ok' => false, 'error' => 'Administrator sessions are fixed at 15 minutes.'];
    }
    if ($id === $adminId) {
        return ['ok' => false, 'error' => 'You cannot change your own session timeout.'];
    }

    db()->prepare('UPDATE users SET session_timeout_seconds = :seconds, updated_at = NOW() WHERE id_number = :id')
        ->execute([':seconds' => $seconds, ':id' => $id]);

    activity_log(
        'SESSION_TIMEOUT_UPDATED',
        'Session timeout set to ' . idle_duration_label($seconds),
        (string) $target['username'],
        $adminId
    );
    notify(
        $id,
        'Session timeout updated',
        'An administrator set your automatic sign-out timeout to ' . idle_duration_label($seconds) . '.',
        'security',
        'login.php'
    );

    return ['ok' => true];
}

function admin_delete_account(string $id, string $adminId): array
{
    if ($id === $adminId) {
        return ['ok' => false, 'error' => 'You cannot delete your own account.'];
    }
    $target = admin_account_find($id);
    if (!$target) {
        return ['ok' => false, 'error' => 'That account could not be found.'];
    }
    try {
        activity_log('ACCOUNT_DELETED', 'Account deleted by administrator: ' . $id, (string) $target['username'], $adminId);
        db()->prepare('DELETE FROM users WHERE id_number = :id')->execute([':id' => $id]);
        return ['ok' => true];
    } catch (Throwable $e) {
        private_log('admin_delete_account failed: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'The account could not be deleted right now.'];
    }
}
