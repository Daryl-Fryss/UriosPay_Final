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
    csrf_require('wallet settings');
    $action = post_str('action');

    if ($action === 'link_gcash') {
        $result = gcash_link($id, post_str('gcash_number'), post_str('account_name'));
        if ($result['ok']) {
            flash('success', 'GCash account linked. Only the last four digits are shown on this page.');
        } else {
            flash('error', (string) $result['error']);
        }
    } elseif ($action === 'unlink_gcash') {
        if (gcash_unlink($id)) {
            flash('success', 'The linked GCash account was removed.');
        } else {
            flash('error', 'No linked account was found to remove.');
        }
    } elseif ($action === 'cancel_withdrawal') {
        $result = cancel_withdrawal($id, (int) post_str('withdrawal_id'));
        if ($result['ok']) {
            flash('success', 'Withdrawal cancelled and the amount was refunded to your wallet.');
        } else {
            flash('error', (string) ($result['error'] ?? 'The withdrawal could not be cancelled.'));
        }
    }
    redirect('wallet.php');
}

$balance = wallet_balance($id);
$totals = wallet_totals($id);
$gcash = gcash_account($id);
$recent = wallet_recent_transactions($id, 6);

$withdrawStmt = db()->prepare('SELECT * FROM withdrawal_requests WHERE id_number = :id ORDER BY requested_at DESC LIMIT 4');
$withdrawStmt->execute([':id' => $id]);
$withdrawals = $withdrawStmt->fetchAll();

layout_start('Wallet', [
    'active' => 'wallet',
    'heading' => 'Wallet',
    'subtitle' => 'Balance, linked account and recent activity',
]);
?>

<?php page_heading('Wallet Balance', 'Your available funds, linked account and recent activity.',
    '<a class="btn btn-outline btn-sm" href="' . e(url('history.php')) . '">' . icon_svg('history') . ' Full history</a>'
    . '<a class="btn btn-primary btn-sm" href="' . e(url('transfer.php')) . '">' . icon_svg('transfer') . ' Transfer</a>'); ?>

<div class="grid-main mb-3">
    <div class="stack">
        <section class="balance-card" aria-labelledby="walletBalance">
            <div class="balance-card__top">
                <p class="balance-card__label" id="walletBalance">Available balance</p>
                <span class="balance-card__wallet-icon"><?= icon_svg('wallet') ?></span>
            </div>
            <div>
                <p class="balance-card__amount"><?= e(peso($balance)) ?></p>
                <p class="balance-card__sub"><?= e(SIMULATED_CURRENCY) ?> wallet · Account <?= e($user['id_number']) ?></p>
            </div>
            <div class="balance-card__actions">
                <a class="btn btn-gold btn-sm" href="<?= e(url('transfer.php')) ?>"><?= icon_svg('transfer') ?> Transfer to GCash</a>
                <a class="btn btn-outline btn-sm" href="<?= e(url('withdraw.php')) ?>"><?= icon_svg('cash') ?> Withdraw</a>
            </div>
        </section>
        <div class="grid-3">
            <div class="mini-stat">
                <span class="mini-stat__icon mini-stat__icon--green"><?= icon_svg('salary') ?></span>
                <span class="mini-stat__text"><span>Total deposits</span><strong><?= e(peso($totals['deposits'])) ?></strong></span>
            </div>
            <div class="mini-stat">
                <span class="mini-stat__icon"><?= icon_svg('transfer') ?></span>
                <span class="mini-stat__text"><span>Total transfers</span><strong><?= e(peso($totals['transfers'])) ?></strong></span>
            </div>
            <div class="mini-stat">
                <span class="mini-stat__icon mini-stat__icon--gold"><?= icon_svg('cash') ?></span>
                <span class="mini-stat__text"><span>Total withdrawals</span><strong><?= e(peso($totals['withdrawals'])) ?></strong></span>
            </div>
        </div>
    </div>

    <div class="stack">
        <div class="card" id="gcash">
            <div class="card__head">
                <div><h2>Linked GCash Account</h2><p>Transfer destination</p></div>
                <?php if ($gcash): ?><span class="status status--completed">Linked</span><?php endif; ?>
            </div>
            <?php if ($gcash): ?>
                <div class="gcash-card mb-2">
                    <span class="gcash-card__logo">GCash</span>
                    <span class="gcash-card__text">
                        <strong><?= e($gcash['account_name']) ?></strong>
                        <span>09•••••<?= e($gcash['account_number_last4']) ?> · linked <?= e(pht((string) $gcash['linked_at'], 'M j, Y')) ?></span>
                    </span>
                </div>
                <p class="hint">Only the last four digits are shown here.</p>
                <form method="post" action="<?= e(url('wallet.php')) ?>" data-confirm="Remove the linked GCash account? You can link it again later.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="unlink_gcash">
                    <button type="submit" class="btn btn-outline btn-sm">Unlink account</button>
                </form>
            <?php endif; ?>

            <form method="post" action="<?= e(url('wallet.php')) ?>" class="mt-2">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="link_gcash">
                <div class="stack-sm">
                    <div class="field">
                        <label for="gcash_number">GCash Number <span class="req">*</span></label>
                        <input type="tel" id="gcash_number" name="gcash_number" maxlength="11" inputmode="numeric"
                               placeholder="09XXXXXXXXX" required value="">
                        <p class="hint">11 digits, starting with 09.</p>
                    </div>
                    <div class="field">
                        <label for="account_name">Account Name <span class="req">*</span></label>
                        <input type="text" id="account_name" name="account_name" maxlength="100" required
                               value="<?= $gcash ? e($gcash['account_name']) : '' ?>">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-sm btn-block mt-2">
                    <?= $gcash ? 'Replace linked account' : 'Link GCash account' ?>
                </button>
            </form>
        </div>
    </div>
</div>

<div class="grid-main">
    <div class="card">
        <div class="card__head">
            <div><h2>Recent transactions</h2><p>Newest first</p></div>
            <a class="card__link" href="<?= e(url('history.php')) ?>">View all <?= icon_svg('arrow') ?></a>
        </div>
        <?php if ($recent === []): ?>
            <div class="empty-state">
                <span class="empty-state__icon"><?= icon_svg('history') ?></span>
                <h3>Nothing here yet</h3>
                <p>Salary credits and transfers will appear in this list.</p>
            </div>
        <?php else: ?>
            <div class="transaction-list">
                <?php foreach ($recent as $row): ?>
                    <div class="transaction-item">
                        <span class="transaction-item__icon transaction-item__icon--<?= e($row['type']) ?>">
                            <?= icon_svg($row['type'] === 'salary' ? 'salary' : ($row['type'] === 'transfer' ? 'transfer' : 'cash')) ?>
                        </span>
                        <span class="transaction-item__main">
                            <strong><?= e(transaction_type_label((string) $row['type'])) ?></strong>
                            <span><?= e(pht((string) $row['created_at'], 'M j, Y · g:i A')) ?> · <?= e($row['reference_no']) ?></span>
                        </span>
                        <span class="transaction-item__side">
                            <span class="transaction-item__amount <?= $row['direction'] === 'credit' ? 'amount-credit' : 'amount-debit' ?>"><?= e(transaction_signed_amount($row)) ?></span>
                            <?= status_badge((string) $row['status']) ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="stack">
        <div class="card">
            <div class="card__head">
                <div><h2>Withdrawal requests</h2><p>Latest requests</p></div>
                <a class="card__link" href="<?= e(url('withdraw.php')) ?>">New <?= icon_svg('arrow') ?></a>
            </div>
            <?php if ($withdrawals === []): ?>
                <p class="muted small mb-0">You have not requested a withdrawal yet.</p>
            <?php else: ?>
                <div class="account-facts">
                    <?php foreach ($withdrawals as $request): ?>
                        <div class="account-fact">
                            <span>
                                <strong class="mono tiny"><?= e($request['reference_no']) ?></strong><br>
                                <?= e(pht((string) $request['requested_at'], 'M j, Y g:i A')) ?>
                            </span>
                            <span class="text-right">
                                <strong><?= e(peso($request['amount'])) ?></strong><br>
                                <?= status_badge((string) $request['status']) ?>
                                <?php if ($request['status'] === 'pending'): ?>
                                    <form method="post" action="<?= e(url('wallet.php')) ?>"
                                          data-confirm="Cancel this withdrawal and refund <?= e(peso($request['amount'])) ?> to your wallet?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="cancel_withdrawal">
                                        <input type="hidden" name="withdrawal_id" value="<?= e((string) $request['id']) ?>">
                                        <button type="submit" class="btn-link tiny">Cancel</button>
                                    </form>
                                <?php endif; ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="notice">
            <?= icon_svg('info') ?>
            <p>Withdrawal requests remain pending until they are reviewed by the payroll office.</p>
        </div>
    </div>
</div>

<?php layout_end(); ?>
