<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

/**
 * withdrawal_admin.php
 * Administrator-only review of withdrawal requests: approve, complete and
 * reject (with refund). All money movements are transaction-safe.
 */

/** Withdrawal requests for the admin review queue. */
function admin_withdrawals(string $status = 'pending', int $limit = 50): array
{
    $limit = max(1, min(200, $limit));
    if (!in_array($status, ['pending', 'approved', 'completed', 'rejected', 'cancelled', 'all'], true)) {
        $status = 'pending';
    }
    $sql = 'SELECT wr.*, u.first_name, u.middle_name, u.family_name, u.username
            FROM withdrawal_requests wr
            JOIN users u ON u.id_number = wr.id_number';
    if ($status !== 'all') {
        $sql .= ' WHERE wr.status = :status';
    }
    $sql .= ' ORDER BY wr.requested_at DESC, wr.id DESC LIMIT ' . $limit;
    $stmt = db()->prepare($sql);
    if ($status !== 'all') {
        $stmt->execute([':status' => $status]);
    } else {
        $stmt->execute();
    }
    return $stmt->fetchAll();
}

function admin_withdrawal_find(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT wr.*, u.first_name, u.middle_name, u.family_name, u.username
         FROM withdrawal_requests wr
         JOIN users u ON u.id_number = wr.id_number
         WHERE wr.id = :id LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function admin_withdrawal_refund(array $request): void
{
    $pdo = db();
    $idNumber = (string) $request['id_number'];

    $create = $pdo->prepare(
        'INSERT IGNORE INTO wallet_accounts (id_number, balance, currency) VALUES (:id, 0.00, :currency)'
    );
    $create->execute([':id' => $idNumber, ':currency' => SIMULATED_CURRENCY]);

    $lock = $pdo->prepare('SELECT * FROM wallet_accounts WHERE id_number = :id FOR UPDATE');
    $lock->execute([':id' => $idNumber]);
    $wallet = $lock->fetch();
    if (!$wallet) {
        throw new RuntimeException('Wallet not found.');
    }

    $refundCents = to_cents($request['amount']);
    $newBalance = from_cents(to_cents($wallet['balance']) + $refundCents);
    $pdo->prepare('UPDATE wallet_accounts SET balance = :balance WHERE id = :id')
        ->execute([':balance' => $newBalance, ':id' => $wallet['id']]);

    $pdo->prepare(
        "INSERT INTO transactions
            (wallet_id, id_number, type, direction, amount, balance_after, reference_no, status, description, created_at)
         VALUES (:wallet, :id, 'adjustment', 'credit', :amount, :after, :ref, 'completed', :description, NOW())"
    )->execute([
        ':wallet' => $wallet['id'],
        ':id' => $idNumber,
        ':amount' => from_cents($refundCents),
        ':after' => $newBalance,
        ':ref' => make_reference('ADJ'),
        ':description' => 'Refund for rejected withdrawal ' . $request['reference_no'],
    ]);

    if ($request['transaction_id'] !== null) {
        $pdo->prepare("UPDATE transactions SET status = 'cancelled' WHERE id = :id AND id_number = :owner")
            ->execute([':id' => $request['transaction_id'], ':owner' => $idNumber]);
    }
}

function admin_withdrawal_approve(int $id, string $adminId): array
{
    $request = admin_withdrawal_find($id);
    if (!$request || $request['status'] !== 'pending') {
        return ['ok' => false, 'error' => 'That request is not pending.'];
    }
    try {
        db()->prepare(
            "UPDATE withdrawal_requests SET status = 'approved', reviewed_at = NOW(), reviewed_by = :admin, remarks = 'Approved'
             WHERE id = :id AND status = 'pending'"
        )->execute([':admin' => $adminId, ':id' => $id]);
        activity_log('WITHDRAWAL_APPROVED', 'Withdrawal ' . $request['reference_no'] . ' approved', (string) $request['username'], $adminId);
        notify((string) $request['id_number'], 'Withdrawal approved', 'Your withdrawal request ' . $request['reference_no'] . ' was approved.', 'transaction', 'history.php');
        return ['ok' => true];
    } catch (Throwable $e) {
        private_log('admin_withdrawal_approve failed: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'The request could not be approved right now.'];
    }
}

function admin_withdrawal_complete(int $id, string $adminId): array
{
    $request = admin_withdrawal_find($id);
    if (!$request || $request['status'] !== 'approved') {
        return ['ok' => false, 'error' => 'That request is not approved yet.'];
    }
    try {
        db()->prepare(
            "UPDATE withdrawal_requests SET status = 'completed', reviewed_at = NOW(), reviewed_by = :admin, remarks = 'Completed'
             WHERE id = :id AND status = 'approved'"
        )->execute([':admin' => $adminId, ':id' => $id]);
        if ($request['transaction_id'] !== null) {
            db()->prepare("UPDATE transactions SET status = 'completed' WHERE id = :id")
                ->execute([':id' => $request['transaction_id']]);
        }
        activity_log('WITHDRAWAL_COMPLETED', 'Withdrawal ' . $request['reference_no'] . ' completed', (string) $request['username'], $adminId);
        notify((string) $request['id_number'], 'Withdrawal completed', 'Your withdrawal request ' . $request['reference_no'] . ' was completed.', 'transaction', 'history.php');
        return ['ok' => true];
    } catch (Throwable $e) {
        private_log('admin_withdrawal_complete failed: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'The request could not be completed right now.'];
    }
}

function admin_withdrawal_reject(int $id, string $adminId, string $reason): array
{
    $request = admin_withdrawal_find($id);
    if (!$request || !in_array($request['status'], ['pending', 'approved'], true)) {
        return ['ok' => false, 'error' => 'That request can no longer be rejected.'];
    }
    $reason = clean_text($reason, 255);
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $lock = $pdo->prepare('SELECT * FROM withdrawal_requests WHERE id = :id FOR UPDATE');
        $lock->execute([':id' => $id]);
        $row = $lock->fetch();
        if (!$row || !in_array($row['status'], ['pending', 'approved'], true)) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'That request can no longer be rejected.'];
        }
        admin_withdrawal_refund($row);
        $pdo->prepare(
            "UPDATE withdrawal_requests SET status = 'rejected', reviewed_at = NOW(), reviewed_by = :admin, remarks = :reason
             WHERE id = :id"
        )->execute([':admin' => $adminId, ':reason' => $reason, ':id' => $id]);
        $pdo->commit();

        activity_log('WITHDRAWAL_REJECTED', 'Withdrawal ' . $row['reference_no'] . ' rejected and refunded', (string) $row['username'], $adminId);
        notify((string) $row['id_number'], 'Withdrawal rejected', 'Your withdrawal request ' . $row['reference_no'] . ' was rejected and the amount was refunded.', 'transaction', 'history.php');
        send_transaction_email_to_user(
            (string) $row['id_number'],
            'Withdrawal rejected',
            'Your withdrawal request <strong>' . e($row['reference_no']) . '</strong> was rejected and the amount was refunded.'
        );
        return ['ok' => true];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        private_log('admin_withdrawal_reject failed: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'The request could not be rejected right now.'];
    }
}
