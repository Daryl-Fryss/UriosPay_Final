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
$balance = wallet_balance($id);
$totals = wallet_totals($id);
$recent = wallet_recent_transactions($id, 5);
$salaries = salary_rows($id);
$latestSalary = $salaries[0] ?? null;
$unread = unread_notification_count($id);
$notifications = latest_notifications($id, 4);
$gcash = gcash_account($id);
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
$firstName = (string) $user['first_name'];

layout_start('Dashboard', [
    'active' => 'home',
    'heading' => 'Home',
    'subtitle' => 'Your wallet at a glance',
]);
?>

<div class="greeting mb-3">
    <div class="greeting__text">
        <h2><?= e($greeting) ?>, <?= e($firstName) ?>!</h2>
        <p><?= e(role_label((string) $user['role'])) ?> · <?= e($user['job_position']) ?> · <?= e(pht(date('Y-m-d H:i:s'), 'l, F j, Y')) ?></p>
    </div>
</div>

<div class="grid-main">
    <div class="stack">
        <section class="balance-card" aria-labelledby="balanceLabel">
            <div class="balance-card__top">
                <p class="balance-card__label" id="balanceLabel">Available balance</p>
                <span class="balance-card__wallet-icon"><?= icon_svg('wallet') ?></span>
            </div>
            <div>
                <p class="balance-card__amount"><?= e(peso($balance)) ?></p>
                <p class="balance-card__sub">Wallet · <?= e(SIMULATED_CURRENCY) ?> · Updated <?= e(pht(date('Y-m-d H:i:s'), 'M j, g:i A')) ?></p>
            </div>
            <div class="balance-card__actions">
                <a class="btn btn-gold btn-sm" href="<?= e(url('transfer.php')) ?>"><?= icon_svg('transfer') ?> Transfer to GCash</a>
                <a class="btn btn-outline btn-sm" href="<?= e(url('withdraw.php')) ?>"><?= icon_svg('cash') ?> Withdraw funds</a>
            </div>
        </section>

        <div class="grid-2">
            <div class="mini-stat">
                <span class="mini-stat__icon mini-stat__icon--green"><?= icon_svg('salary') ?></span>
                <span class="mini-stat__text"><span>Total salary credits</span><strong><?= e(peso($totals['deposits'])) ?></strong></span>
            </div>
            <div class="mini-stat">
                <span class="mini-stat__icon mini-stat__icon--gold"><?= icon_svg('transfer') ?></span>
                <span class="mini-stat__text"><span>Transferred to GCash</span><strong><?= e(peso($totals['transfers'])) ?></strong></span>
            </div>
        </div>

        <div class="card">
            <div class="card__head">
                <div><h2>Recent transactions</h2><p>Your five latest wallet movements</p></div>
                <a class="card__link" href="<?= e(url('history.php')) ?>">View all <?= icon_svg('arrow') ?></a>
            </div>
            <?php if ($recent === []): ?>
                <div class="empty-state empty-state--compact">
                    <span class="empty-state__icon"><?= icon_svg('history') ?></span>
                    <h3>No transactions yet</h3>
                    <p>Your salary credit will appear here after your wallet is active.</p>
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

        <div class="card">
            <div class="card__head">
                <div><h2>Latest salary</h2><p>Most recent credit</p></div>
                <a class="card__link" href="<?= e(url('salary.php')) ?>">History <?= icon_svg('arrow') ?></a>
            </div>
            <?php if ($latestSalary !== null): ?>
                <p class="mb-1"><span class="balance-card__label">Net amount</span></p>
                <p class="mb-1"><strong class="dashboard-amount"><?= e(peso($latestSalary['amount'])) ?></strong></p>
                <div class="account-facts">
                    <div class="account-fact"><span>Period</span><strong><?= e(pht((string) $latestSalary['period_start'], 'M j')) ?> – <?= e(pht((string) $latestSalary['period_end'], 'M j, Y')) ?></strong></div>
                    <div class="account-fact"><span>Credited</span><strong><?= $latestSalary['credited_at'] ? e(pht((string) $latestSalary['credited_at'], 'M j, Y g:i A')) : '—' ?></strong></div>
                    <div class="account-fact"><span>Reference</span><strong class="mono"><?= e($latestSalary['reference_no']) ?></strong></div>
                </div>
            <?php else: ?>
                <p class="muted small mb-0">No salary credit has been recorded yet.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <div class="card__head">
                <div><h2>Quick actions</h2></div>
            </div>
            <div class="quick-actions">
                <a class="quick-action" href="<?= e(url('transfer.php')) ?>">
                    <span class="quick-action__icon"><?= icon_svg('transfer') ?></span>Transfer
                </a>
                <a class="quick-action quick-action--gold" href="<?= e(url('withdraw.php')) ?>">
                    <span class="quick-action__icon"><?= icon_svg('cash') ?></span>Withdraw
                </a>
                <a class="quick-action" href="<?= e(url('salary.php')) ?>">
                    <span class="quick-action__icon"><?= icon_svg('salary') ?></span>Salary
                </a>
                <a class="quick-action" href="<?= e(url('settings.php')) ?>">
                    <span class="quick-action__icon"><?= icon_svg('settings') ?></span>Settings
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card__head">
                <div><h2>Linked GCash</h2><p>Used as the default transfer destination</p></div>
                <a class="card__link" href="<?= e(url('wallet.php')) ?>">Manage <?= icon_svg('arrow') ?></a>
            </div>
            <?php if ($gcash !== null): ?>
                <div class="gcash-card">
                    <span class="gcash-card__logo">GCash</span>
                    <span class="gcash-card__text">
                        <strong><?= e($gcash['account_name']) ?></strong>
                        <span>•••• <?= e($gcash['account_number_last4']) ?> · Linked</span>
                    </span>
                    <span class="status status--completed">Active</span>
                </div>
            <?php else: ?>
                <div class="empty-state empty-state--compact">
                    <span class="empty-state__icon"><?= icon_svg('link') ?></span>
                    <h3>No GCash account linked</h3>
                    <p>Link a GCash number to speed up transfers.</p>
                    <a class="btn btn-outline btn-sm" href="<?= e(url('wallet.php')) ?>#gcash">Link account</a>
                </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card__head">
                <div><h2>Notifications</h2><p><?= e((string) $unread) ?> unread</p></div>
                <a class="card__link" href="<?= e(url('notifications.php')) ?>">Open <?= icon_svg('arrow') ?></a>
            </div>
            <?php if ($notifications === []): ?>
                <p class="muted small mb-0">You have no notifications yet.</p>
            <?php else: ?>
                <div class="stack-sm">
                    <?php foreach ($notifications as $note): ?>
                        <div class="notification-mini">
                            <span class="notification__icon notification__icon--<?= e($note['type']) ?>"><?= icon_svg(notification_icon((string) $note['type'])) ?></span>
                            <span class="notification-mini__text">
                                <strong><?= e($note['title']) ?></strong><br>
                                <span><?= e(pht((string) $note['created_at'], 'M j, g:i A')) ?></span>
                            </span>
                            <?php if ((int) $note['is_read'] === 0): ?><span class="badge badge--gold">New</span><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php layout_end(); ?>
