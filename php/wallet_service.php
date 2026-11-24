<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/crypto.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/activity.php';
require_once __DIR__ . '/notifications_service.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/seed_settings.php';

/**
 * wallet_service.php
 * ---------------------------------------------------------------------
 * Wallet, salary, GCash transfer and withdrawal operations.
 *
 * Every operation that moves money:
 *   - runs inside a database transaction;
 *   - locks the wallet row with SELECT ... FOR UPDATE;
 *   - calculates the balance on the server only;
 *   - refuses a negative or insufficient balance;
 *   - writes a transaction row with a UNIQUE reference;
 *   - uses a UNIQUE client token to block double submissions.
 *
 * Money is moved only inside database transactions with server-side checks.
 * ---------------------------------------------------------------------
 */

/** The owner's wallet row, or null when it has not been created yet. */
function wallet_for(string $idNumber): ?array
{
    $stmt = db()->prepare('SELECT * FROM wallet_accounts WHERE id_number = :id LIMIT 1');
    $stmt->execute([':id' => $idNumber]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function wallet_balance(string $idNumber): float
{
    $wallet = wallet_for($idNumber);
    return $wallet ? (float) $wallet['balance'] : 0.0;
}

/** The owner's monthly salary, decrypted only for the owner's own session. */
function salary_readable(array $user): string
{
    try {
        return decrypt_sensitive((string) $user['monthly_salary_encrypted']);
    } catch (Throwable $e) {
        private_log('Salary decryption failed for user ' . $user['id_number'] . ': ' . $e->getMessage());
        return '0.00';
    }
}

/**
 * Creates the owner's wallet with a zero balance after registration OTP
 * verification. Salary is set separately by the payroll administrator.
 */
function wallet_create_for_user(string $idNumber): bool
{
    try {
        $create = db()->prepare(
            'INSERT IGNORE INTO wallet_accounts (id_number, balance, currency) VALUES (:id, 0.00, :currency)'
        );
        $create->execute([':id' => $idNumber, ':currency' => SIMULATED_CURRENCY]);
        return true;
    } catch (Throwable $e) {
        private_log('wallet_create_for_user failed: ' . $e->getMessage());
        return false;
    }
}

/** Totals shown on the wallet and dashboard. */
function wallet_totals(string $idNumber): array
{
    $stmt = db()->prepare(
        "SELECT
            COALESCE(SUM(CASE WHEN type = 'salary' AND status = 'completed' THEN amount END), 0) AS deposits,
            COALESCE(SUM(CASE WHEN type = 'transfer' AND status = 'completed' THEN amount END), 0) AS transfers,
            COALESCE(SUM(CASE WHEN type = 'withdrawal' AND status IN ('pending','completed') THEN amount END), 0) AS withdrawals
         FROM transactions WHERE id_number = :id"
    );
    $stmt->execute([':id' => $idNumber]);
    $row = $stmt->fetch() ?: ['deposits' => 0, 'transfers' => 0, 'withdrawals' => 0];
    return [
        'deposits' => (float) $row['deposits'],
        'transfers' => (float) $row['transfers'],
        'withdrawals' => (float) $row['withdrawals'],
    ];
}

/** Latest transactions for the owner. */
function wallet_recent_transactions(string $idNumber, int $limit = 5): array
{
    $limit = max(1, min(50, $limit));
    $stmt = db()->prepare(
        'SELECT * FROM transactions WHERE id_number = :id ORDER BY created_at DESC, id DESC LIMIT ' . $limit
    );
    $stmt->execute([':id' => $idNumber]);
    return $stmt->fetchAll();
}

/**
 * Filtered, paginated transactions for the owner only.
 *
 * @return array{rows:array, total:int}
 */
function wallet_transactions_page(string $idNumber, string $type, string $from, string $to, int $page, int $perPage = 12): array
{
    $where = ['id_number = :id'];
    $params = [':id' => $idNumber];

    if (in_array($type, ['salary', 'transfer', 'withdrawal', 'adjustment'], true)) {
        $where[] = 'type = :type';
        $params[':type'] = $type;
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
        $where[] = 'created_at >= :from';
        $params[':from'] = $from . ' 00:00:00';
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        $where[] = 'created_at <= :to';
        $params[':to'] = $to . ' 23:59:59';
    }

    $whereSql = implode(' AND ', $where);
    $count = db()->prepare('SELECT COUNT(*) FROM transactions WHERE ' . $whereSql);
    $count->execute($params);
    $total = (int) $count->fetchColumn();

    $page = max(1, $page);
    $offset = ($page - 1) * $perPage;
    $stmt = db()->prepare(
        'SELECT * FROM transactions WHERE ' . $whereSql
        . ' ORDER BY created_at DESC, id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset
    );
    $stmt->execute($params);

    return ['rows' => $stmt->fetchAll(), 'total' => $total];
}

/** Salary rows for one year (default: every year). */
function salary_rows(string $idNumber, string $year = ''): array
{
    $sql = 'SELECT * FROM salary_history WHERE id_number = :id';
    $params = [':id' => $idNumber];
    if (preg_match('/^\d{4}$/', $year)) {
        $sql .= ' AND YEAR(period_end) = :year';
        $params[':year'] = $year;
    }
    $sql .= ' ORDER BY period_end DESC, id DESC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** Years that have salary rows, newest first. */
function salary_years(string $idNumber): array
{
    $stmt = db()->prepare('SELECT DISTINCT YEAR(period_end) AS y FROM salary_history WHERE id_number = :id ORDER BY y DESC');
    $stmt->execute([':id' => $idNumber]);
    return array_map(static fn(array $row): string => (string) $row['y'], $stmt->fetchAll());
}

/**
 * Payroll administrator action: set a teacher's monthly salary.
 * The amount is validated here again and stored encrypted.
 *
 * @return array{ok:bool, error?:string}
 */
function admin_update_salary(string $idNumber, string $salary, string $adminId): array
{
    [$error, $normalized] = validate_salary($salary);
    if ($error !== null) {
        return ['ok' => false, 'error' => $error];
    }

    try {
        $stmt = db()->prepare("SELECT id_number, username, role, status FROM users WHERE id_number = :id LIMIT 1");
        $stmt->execute([':id' => $idNumber]);
        $target = $stmt->fetch();
        if (!$target || !in_array($target['role'], ['teacher', 'staff'], true) || $target['status'] !== 'active') {
            return ['ok' => false, 'error' => 'That employee account could not be found.'];
        }

        $update = db()->prepare('UPDATE users SET monthly_salary_encrypted = :salary, updated_at = NOW() WHERE id_number = :id');
        $update->execute([
            ':salary' => encrypt_sensitive((string) $normalized),
            ':id' => $idNumber,
        ]);

        activity_log(
            'SALARY_UPDATED',
            'Monthly salary updated for employee ' . $idNumber,
            (string) ($target['username'] ?? ''),
            $adminId
        );
        notify(
            $idNumber,
            'Salary updated',
            'Your monthly salary was updated by the payroll office.',
            'transaction',
            'profile.php'
        );

        return ['ok' => true];
    } catch (Throwable $e) {
        private_log('admin_update_salary failed: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'The salary could not be saved right now.'];
    }
}

/**
 * Payroll administrator action: credit the stored monthly salary to the
 * employee's wallet for the current month. One credit per employee per month.
 *
 * @return array{ok:bool, error?:string, reference?:string, amount?:string}
 */
function admin_credit_salary(string $idNumber, string $adminId): array
{
    $pdo = db();
    try {
        $pdo->beginTransaction();

        $lockUser = $pdo->prepare(
            "SELECT * FROM users
             WHERE id_number = :id AND role IN ('teacher','staff') AND status = 'active'
             LIMIT 1 FOR UPDATE"
        );
        $lockUser->execute([':id' => $idNumber]);
        $target = $lockUser->fetch();
        if (!$target) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'That employee account could not be found.'];
        }

        $amountCents = to_cents(salary_readable($target));
        if ($amountCents <= 0) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Set a monthly salary before crediting it.'];
        }

        $periodStart = date('Y-m-01');
        $periodEnd = date('Y-m-t');
        $already = $pdo->prepare(
            'SELECT id FROM salary_history
             WHERE id_number = :id AND period_start = :start LIMIT 1 FOR UPDATE'
        );
        $already->execute([':id' => $idNumber, ':start' => $periodStart]);
        if ($already->fetch()) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'The salary for this month has already been credited.'];
        }

        $create = $pdo->prepare(
            'INSERT IGNORE INTO wallet_accounts (id_number, balance, currency) VALUES (:id, 0.00, :currency)'
        );
        $create->execute([':id' => $idNumber, ':currency' => SIMULATED_CURRENCY]);

        $lockWallet = $pdo->prepare('SELECT * FROM wallet_accounts WHERE id_number = :id FOR UPDATE');
        $lockWallet->execute([':id' => $idNumber]);
        $wallet = $lockWallet->fetch();
        if (!$wallet) {
            throw new RuntimeException('Wallet could not be created.');
        }

        $newBalance = from_cents(to_cents($wallet['balance']) + $amountCents);
        $pdo->prepare('UPDATE wallet_accounts SET balance = :balance WHERE id = :id')
            ->execute([':balance' => $newBalance, ':id' => $wallet['id']]);

        $reference = make_reference('SAL');
        $description = 'Salary credit for ' . date('F Y');
        $insert = $pdo->prepare(
            "INSERT INTO transactions
                (wallet_id, id_number, type, direction, amount, balance_after, reference_no, status, description, created_at)
             VALUES (:wallet, :id, 'salary', 'credit', :amount, :after, :ref, 'completed', :description, NOW())"
        );
        $insert->execute([
            ':wallet' => $wallet['id'],
            ':id' => $idNumber,
            ':amount' => from_cents($amountCents),
            ':after' => $newBalance,
            ':ref' => $reference,
            ':description' => $description,
        ]);
        $transactionId = (int) $pdo->lastInsertId();

        $salary = $pdo->prepare(
            "INSERT INTO salary_history
                (id_number, reference_no, period_start, period_end, amount, credited_at, status, transaction_id, created_at)
             VALUES (:id, :ref, :start, :end, :amount, NOW(), 'credited', :transaction, NOW())"
        );
        $salary->execute([
            ':id' => $idNumber,
            ':ref' => make_reference('PAY'),
            ':start' => $periodStart,
            ':end' => $periodEnd,
            ':amount' => from_cents($amountCents),
            ':transaction' => $transactionId,
        ]);

        $pdo->commit();

        $amount = from_cents($amountCents);
        notify(
            $idNumber,
            'Salary credited',
            'Your salary of ' . peso($amount) . ' for ' . date('F Y') . ' was credited to your UriosPay wallet.',
            'transaction',
            'salary.php'
        );
        activity_log(
            'SALARY_CREDITED',
            'Salary credited for employee ' . $idNumber . ' for ' . date('F Y'),
            (string) ($target['username'] ?? ''),
            $adminId
        );
        send_transaction_email_to_user(
            $idNumber,
            'Salary credited',
            'Your salary of <strong>' . peso($amount) . '</strong> for ' . e(date('F Y')) . ' was credited to your UriosPay wallet.'
        );

        return ['ok' => true, 'reference' => $reference, 'amount' => $amount];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        private_log('admin_credit_salary failed: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'The salary could not be credited right now.'];
    }
}

function pending_withdrawal_count(string $idNumber): int
{
    $stmt = db()->prepare("SELECT COUNT(*) FROM withdrawal_requests WHERE id_number = :id AND status = 'pending'");
    $stmt->execute([':id' => $idNumber]);
    return (int) $stmt->fetchColumn();
}

/** The active linked GCash account, or null. */
function gcash_account(string $idNumber): ?array
{
    $stmt = db()->prepare(
        "SELECT * FROM linked_accounts WHERE id_number = :id AND provider = 'gcash' AND status = 'active' LIMIT 1"
    );
    $stmt->execute([':id' => $idNumber]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/** The linked account number, decrypted for its owner. */
function gcash_number(?array $account): string
{
    if ($account === null) {
        return '';
    }
    try {
        return decrypt_sensitive((string) $account['account_number_encrypted']);
    } catch (Throwable $e) {
        private_log('GCash number decryption failed: ' . $e->getMessage());
        return '';
    }
}

/** Links or replaces the owner's GCash account. */
function gcash_link(string $idNumber, string $number, string $name): array
{
    $digits = preg_replace('/\s+/', '', $number) ?? '';
    $error = validate_gcash_number($digits);
    if ($error !== null) {
        return ['ok' => false, 'error' => $error];
    }
    $name = trim($name);
    if ($name === '' || mb_strlen($name) > 100) {
        return ['ok' => false, 'error' => 'Account name is required (100 characters at most).'];
    }
    if (!preg_match('/^[A-Za-z .\-]+$/', $name)) {
        return ['ok' => false, 'error' => 'Account name may contain letters, spaces, periods and hyphens only.'];
    }

    try {
        $stmt = db()->prepare(
            "INSERT INTO linked_accounts
                (id_number, provider, account_number_encrypted, account_number_last4, account_name, status, linked_at, unlinked_at)
             VALUES (:id, 'gcash', :encrypted, :last4, :name, 'active', NOW(), NULL)
             ON DUPLICATE KEY UPDATE
                account_number_encrypted = VALUES(account_number_encrypted),
                account_number_last4 = VALUES(account_number_last4),
                account_name = VALUES(account_name),
                status = 'active',
                linked_at = NOW(),
                unlinked_at = NULL"
        );
        $stmt->execute([
            ':id' => $idNumber,
            ':encrypted' => encrypt_sensitive($digits),
            ':last4' => substr($digits, -4),
            ':name' => $name,
        ]);

        activity_log('GCASH_LINKED', 'GCash account ending in ' . substr($digits, -4), null, $idNumber);
        notify($idNumber, 'GCash account linked', 'Your GCash account ending in ' . substr($digits, -4) . ' is now linked.', 'security', 'wallet.php');
        return ['ok' => true];
    } catch (Throwable $e) {
        private_log('gcash_link failed: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'We could not link the account right now. Please try again.'];
    }
}

function gcash_unlink(string $idNumber): bool
{
    try {
        $stmt = db()->prepare(
            "UPDATE linked_accounts SET status = 'unlinked', unlinked_at = NOW()
             WHERE id_number = :id AND provider = 'gcash' AND status = 'active'"
        );
        $stmt->execute([':id' => $idNumber]);
        activity_log('GCASH_UNLINKED', 'GCash account unlinked', null, $idNumber);
        return $stmt->rowCount() > 0;
    } catch (Throwable $e) {
        private_log('gcash_unlink failed: ' . $e->getMessage());
        return false;
    }
}

/**
 * GCash transfer. Amount is a normalised decimal string.
 *
 * @return array{ok:bool, error?:string, reference?:string}
 */
function wallet_transfer_gcash(string $idNumber, string $amount, string $recipient, string $purpose, string $clientToken): array
{
    $amountCents = to_cents($amount);
    if ($amountCents < to_cents(SIMULATED_MIN_TRANSFER) || $amountCents > to_cents(SIMULATED_MAX_TRANSFER)) {
        return ['ok' => false, 'error' => 'The transfer amount is outside the allowed range.'];
    }
    $recipient = preg_replace('/\s+/', '', $recipient) ?? '';
    if (!preg_match('/^09[0-9]{9}$/', $recipient)) {
        return ['ok' => false, 'error' => 'GCash number must be 11 digits and start with 09.'];
    }
    if (!preg_match('/^[a-f0-9]{64}$/', $clientToken)) {
        return ['ok' => false, 'error' => 'Invalid request token. Please reload the form and try again.'];
    }

    $pdo = db();
    try {
        $pdo->beginTransaction();

        $duplicate = $pdo->prepare('SELECT reference_no FROM transactions WHERE client_token = :token LIMIT 1');
        $duplicate->execute([':token' => $clientToken]);
        if ($duplicate->fetch()) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'This transfer was already submitted. Check your transaction history.'];
        }

        $create = $pdo->prepare('INSERT IGNORE INTO wallet_accounts (id_number, balance, currency) VALUES (:id, 0.00, :currency)');
        $create->execute([':id' => $idNumber, ':currency' => SIMULATED_CURRENCY]);

        $lock = $pdo->prepare('SELECT * FROM wallet_accounts WHERE id_number = :id FOR UPDATE');
        $lock->execute([':id' => $idNumber]);
        $wallet = $lock->fetch();
        if (!$wallet) {
            throw new RuntimeException('Wallet not found.');
        }

        $balanceCents = to_cents($wallet['balance']);
        if ($amountCents > $balanceCents) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Insufficient wallet balance.'];
        }
        if ($amountCents <= 0) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Amount must be greater than zero.'];
        }

        $newBalance = from_cents($balanceCents - $amountCents);
        $pdo->prepare('UPDATE wallet_accounts SET balance = :balance WHERE id = :id')
            ->execute([':balance' => $newBalance, ':id' => $wallet['id']]);

        $reference = make_reference('TRF');
        $description = 'Transfer to GCash ' . mask_number($recipient)
            . ($purpose !== '' ? ' — ' . $purpose : '');

        $insert = $pdo->prepare(
            "INSERT INTO transactions
                (wallet_id, id_number, type, direction, amount, balance_after, reference_no, status, description, recipient, client_token, created_at)
             VALUES (:wallet, :id, 'transfer', 'debit', :amount, :after, :ref, 'completed', :description, :recipient, :token, NOW())"
        );
        $insert->execute([
            ':wallet' => $wallet['id'],
            ':id' => $idNumber,
            ':amount' => from_cents($amountCents),
            ':after' => $newBalance,
            ':ref' => $reference,
            ':description' => $description,
            ':recipient' => mask_number($recipient),
            ':token' => $clientToken,
        ]);

        notify(
            $idNumber,
            'Transfer completed',
            'A transfer of ' . peso(from_cents($amountCents)) . ' to GCash ' . mask_number($recipient) . ' was completed.',
            'transaction',
            'history.php'
        );

        $pdo->commit();
        send_transaction_email_to_user(
            $idNumber,
            'Transfer completed',
            'Your transfer of <strong>' . peso(from_cents($amountCents)) . '</strong> to GCash ' . e(mask_number($recipient)) . ' was completed.'
        );
        return ['ok' => true, 'reference' => $reference];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ((string) $e->getCode() === '23000') {
            return ['ok' => false, 'error' => 'This transfer was already submitted. Check your transaction history.'];
        }
        private_log('wallet_transfer_gcash failed: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'The transfer could not be completed. Please try again.'];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        private_log('wallet_transfer_gcash failed: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'The transfer could not be completed. Please try again.'];
    }
}

/**
 * Creates a withdrawal request and holds the amount immediately.
 *
 * @return array{ok:bool, error?:string, reference?:string}
 */
function wallet_request_withdrawal(string $idNumber, string $amount, string $method, string $details, string $clientToken): array
{
    $amountCents = to_cents($amount);
    if ($amountCents < to_cents(SIMULATED_MIN_WITHDRAWAL) || $amountCents > to_cents(SIMULATED_MAX_WITHDRAWAL)) {
        return ['ok' => false, 'error' => 'The withdrawal amount is outside the allowed range.'];
    }
    if (!in_array($method, ['bank', 'cash_pickup'], true)) {
        return ['ok' => false, 'error' => 'Please select a valid withdrawal method.'];
    }
    $details = trim($details);
    if ($details === '' || mb_strlen($details) > 150) {
        return ['ok' => false, 'error' => 'Please enter the account or pick-up details (150 characters at most).'];
    }
    if (!preg_match('/^[A-Za-z0-9 .,#\-]+$/', $details)) {
        return ['ok' => false, 'error' => 'Details may contain letters, numbers, spaces and . , # - only.'];
    }
    if (!preg_match('/^[a-f0-9]{64}$/', $clientToken)) {
        return ['ok' => false, 'error' => 'Invalid request token. Please reload the form and try again.'];
    }

    $pdo = db();
    try {
        $pdo->beginTransaction();

        $duplicate = $pdo->prepare('SELECT reference_no FROM transactions WHERE client_token = :token LIMIT 1');
        $duplicate->execute([':token' => $clientToken]);
        if ($duplicate->fetch()) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'This request was already submitted.'];
        }

        $create = $pdo->prepare('INSERT IGNORE INTO wallet_accounts (id_number, balance, currency) VALUES (:id, 0.00, :currency)');
        $create->execute([':id' => $idNumber, ':currency' => SIMULATED_CURRENCY]);

        $lock = $pdo->prepare('SELECT * FROM wallet_accounts WHERE id_number = :id FOR UPDATE');
        $lock->execute([':id' => $idNumber]);
        $wallet = $lock->fetch();
        if (!$wallet) {
            throw new RuntimeException('Wallet not found.');
        }

        $balanceCents = to_cents($wallet['balance']);
        if ($amountCents > $balanceCents) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Insufficient wallet balance.'];
        }

        $newBalance = from_cents($balanceCents - $amountCents);
        $pdo->prepare('UPDATE wallet_accounts SET balance = :balance WHERE id = :id')
            ->execute([':balance' => $newBalance, ':id' => $wallet['id']]);

        $reference = make_reference('WDR');
        $insert = $pdo->prepare(
            "INSERT INTO transactions
                (wallet_id, id_number, type, direction, amount, balance_after, reference_no, status, description, client_token, created_at)
             VALUES (:wallet, :id, 'withdrawal', 'debit', :amount, :after, :ref, 'pending', :description, :token, NOW())"
        );
        $insert->execute([
            ':wallet' => $wallet['id'],
            ':id' => $idNumber,
            ':amount' => from_cents($amountCents),
            ':after' => $newBalance,
            ':ref' => $reference,
            ':description' => 'Withdrawal request - ' . $details,
            ':token' => $clientToken,
        ]);
        $transactionId = (int) $pdo->lastInsertId();

        $request = $pdo->prepare(
            "INSERT INTO withdrawal_requests
                (id_number, reference_no, amount, method, account_details_encrypted, status, requested_at, transaction_id)
             VALUES (:id, :ref, :amount, :method, :details, 'pending', NOW(), :transaction)"
        );
        $request->execute([
            ':id' => $idNumber,
            ':ref' => $reference,
            ':amount' => from_cents($amountCents),
            ':method' => $method,
            ':details' => encrypt_sensitive($details),
            ':transaction' => $transactionId,
        ]);

        notify(
            $idNumber,
            'Withdrawal request submitted',
            'Your withdrawal of ' . peso(from_cents($amountCents)) . ' is pending. Reference ' . $reference . '.',
            'transaction',
            'history.php'
        );

        $pdo->commit();
        send_transaction_email_to_user(
            $idNumber,
            'Withdrawal request submitted',
            'Your withdrawal request of <strong>' . peso(from_cents($amountCents)) . '</strong> was submitted and is pending.'
        );
        return ['ok' => true, 'reference' => $reference];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ((string) $e->getCode() === '23000') {
            return ['ok' => false, 'error' => 'This request was already submitted.'];
        }
        private_log('wallet_request_withdrawal failed: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'The withdrawal request could not be completed. Please try again.'];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        private_log('wallet_request_withdrawal failed: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'The withdrawal request could not be completed. Please try again.'];
    }
}

/** The owner's withdrawal requests, newest first. */
function wallet_withdrawals(string $idNumber, int $limit = 20): array
{
    $limit = max(1, min(100, $limit));
    $stmt = db()->prepare(
        'SELECT * FROM withdrawal_requests WHERE id_number = :id ORDER BY requested_at DESC, id DESC LIMIT ' . $limit
    );
    $stmt->execute([':id' => $idNumber]);
    return $stmt->fetchAll();
}

/**
 * Cancels a pending withdrawal and refunds the held amount to the wallet.
 * Only the owner can cancel their own request.
 *
 * @return array{ok:bool, error?:string}
 */
function cancel_withdrawal(string $idNumber, int $requestId): array
{
    $pdo = db();
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "SELECT * FROM withdrawal_requests
             WHERE id = :id AND id_number = :owner AND status = 'pending'
             LIMIT 1 FOR UPDATE"
        );
        $stmt->execute([':id' => $requestId, ':owner' => $idNumber]);
        $request = $stmt->fetch();
        if (!$request) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'That request is no longer pending or does not belong to you.'];
        }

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

        $refundReference = make_reference('ADJ');
        $insert = $pdo->prepare(
            "INSERT INTO transactions
                (wallet_id, id_number, type, direction, amount, balance_after, reference_no, status, description, created_at)
             VALUES (:wallet, :id, 'adjustment', 'credit', :amount, :after, :ref, 'completed', :description, NOW())"
        );
        $insert->execute([
            ':wallet' => $wallet['id'],
            ':id' => $idNumber,
            ':amount' => from_cents($refundCents),
            ':after' => $newBalance,
            ':ref' => $refundReference,
            ':description' => 'Refund for cancelled withdrawal ' . $request['reference_no'],
        ]);

        if ($request['transaction_id'] !== null) {
            $pdo->prepare("UPDATE transactions SET status = 'cancelled' WHERE id = :id AND id_number = :owner")
                ->execute([':id' => $request['transaction_id'], ':owner' => $idNumber]);
        }

        $pdo->prepare(
            "UPDATE withdrawal_requests SET status = 'cancelled', reviewed_at = NOW(), remarks = 'Cancelled by employee'
             WHERE id = :id AND id_number = :owner"
        )->execute([':id' => $requestId, ':owner' => $idNumber]);

        $pdo->commit();

        notify(
            $idNumber,
            'Withdrawal cancelled',
            'Your withdrawal request ' . $request['reference_no'] . ' was cancelled and the amount was refunded to your wallet.',
            'transaction',
            'history.php'
        );
        activity_log('WITHDRAWAL_CANCELLED', 'Withdrawal ' . $request['reference_no'] . ' cancelled by employee', null, $idNumber);
        send_transaction_email_to_user(
            $idNumber,
            'Withdrawal cancelled',
            'Your withdrawal request <strong>' . e($request['reference_no']) . '</strong> was cancelled and the amount was refunded.'
        );

        return ['ok' => true];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        private_log('cancel_withdrawal failed: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'The withdrawal could not be cancelled right now.'];
    }
}

/** Readable labels for the transaction table. */
function transaction_type_label(string $type): string
{
    return match ($type) {
        'salary' => 'Salary Deposit',
        'transfer' => 'Transfer to GCash',
        'withdrawal' => 'Withdrawal',
        'adjustment' => 'Adjustment',
        default => ucfirst($type),
    };
}

function transaction_status_label(string $status): string
{
    return match ($status) {
        'completed' => 'Completed',
        'pending' => 'Pending',
        'failed' => 'Failed',
        'cancelled' => 'Cancelled',
        default => ucfirst($status),
    };
}

function transaction_signed_amount(array $row): string
{
    $sign = ($row['direction'] ?? 'debit') === 'credit' ? '+' : '−';
    return $sign . ' ' . peso($row['amount']);
}
