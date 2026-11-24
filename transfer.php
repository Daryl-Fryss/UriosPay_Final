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
$gcash = gcash_account($id);
$defaultRecipient = $gcash ? gcash_number($gcash) : '';
$draft = $_SESSION['transfer_draft'] ?? null;
$errors = [];
$values = ['recipient' => $defaultRecipient, 'amount' => '', 'purpose' => ''];

if (is_post()) {
    csrf_require('transfer');
    $action = post_str('action');

    if ($action === 'cancel') {
        unset($_SESSION['transfer_draft']);
        flash('info', 'Transfer review cancelled.');
        redirect('transfer.php');
    }

    if ($action === 'review') {
        $values['recipient'] = preg_replace('/\s+/', '', post_str('recipient')) ?? '';
        $values['amount'] = post_str('amount');
        $values['purpose'] = post_str('purpose');

        $recipientError = validate_gcash_number($values['recipient']);
        if ($recipientError !== null) { $errors['recipient'] = $recipientError; }

        [$amountError, $amount] = validate_transfer_amount($values['amount'], $balance);
        if ($amountError !== null) { $errors['amount'] = $amountError; }

        $purposeError = validate_purpose($values['purpose']);
        if ($purposeError !== null) { $errors['purpose'] = $purposeError; }

        if ($errors === []) {
            $_SESSION['transfer_draft'] = [
                'recipient' => $values['recipient'],
                'amount' => (string) $amount,
                'purpose' => $values['purpose'],
                'token' => make_client_token(),
                'created' => time(),
            ];
            redirect('transfer.php');
        }
    } elseif ($action === 'confirm') {
        $draft = $_SESSION['transfer_draft'] ?? null;
        $token = post_str('client_token');
        if (!is_array($draft) || !hash_equals((string) ($draft['token'] ?? ''), $token)) {
            $errors['general'] = 'This transfer review expired. Please review the details again.';
            unset($_SESSION['transfer_draft']);
        } else {
            $result = wallet_transfer_gcash($id, (string) $draft['amount'], (string) $draft['recipient'], (string) $draft['purpose'], (string) $draft['token']);
            if ($result['ok']) {
                unset($_SESSION['transfer_draft']);
                flash('success', 'Transfer ' . $result['reference'] . ' completed. GCash ' . mask_number((string) $draft['recipient']) . ' was credited.');
                redirect('history.php');
            }
            $errors['general'] = (string) $result['error'];
            unset($_SESSION['transfer_draft']);
            $draft = null;
        }
    }
}

$draft = $_SESSION['transfer_draft'] ?? null;

layout_start('Transfer', [
    'active' => 'transfer',
    'heading' => 'Transfer to GCash',
    'subtitle' => 'GCash transfer',
]);
?>

<?php page_heading('Transfer to GCash', 'Review the recipient and amount before confirming.',
    '<a class="btn btn-outline btn-sm" href="' . e(url('wallet.php')) . '">' . icon_svg('wallet') . ' Wallet</a>'); ?>

<?php if (isset($errors['general'])): ?>
    <div class="alert alert--error" role="alert"><?= icon_svg('alert', 'icon alert__icon') ?><p><?= e($errors['general']) ?></p></div>
<?php endif; ?>

<div class="grid-main">
    <div class="card">
        <?php if ($draft !== null): ?>
            <div class="review-box">
                <div class="review-box__head">Review transfer details</div>
                <div class="review-box__body">
                    <div class="review-row"><span>GCash account number</span><strong><?= e(mask_number((string) $draft['recipient'])) ?></strong></div>
                    <div class="review-row"><span>Amount</span><strong><?= e(peso($draft['amount'])) ?></strong></div>
                    <div class="review-row"><span>Purpose</span><strong><?= $draft['purpose'] !== '' ? e($draft['purpose']) : 'Not specified' ?></strong></div>
                    <div class="review-row"><span>Transfer fee</span><strong><?= e(peso(SIMULATED_FEE)) ?></strong></div>
                    <div class="review-row"><span>You will send</span><strong><?= e(peso($draft['amount'])) ?></strong></div>
                    <div class="review-row"><span>Balance after transfer</span><strong><?= e(peso($balance - (float) $draft['amount'])) ?></strong></div>
                </div>
            </div>
            <form method="post" action="<?= e(url('transfer.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="confirm">
                <input type="hidden" name="client_token" value="<?= e($draft['token']) ?>">
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Confirm transfer <?= icon_svg('check') ?></button>
                </div>
            </form>
            <form method="post" action="<?= e(url('transfer.php')) ?>" class="mt-2">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="cancel">
                <button type="submit" class="btn-link">Edit or cancel</button>
            </form>
        <?php else: ?>
            <form method="post" action="<?= e(url('transfer.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="review">
                <div class="stack-sm">
                    <div class="field">
                        <label for="recipient">GCash Account Number <span class="req">*</span></label>
                        <input type="tel" id="recipient" name="recipient" maxlength="11" inputmode="numeric"
                               placeholder="09XXXXXXXXX" required value="<?= e($values['recipient']) ?>">
                        <?php if (isset($errors['recipient'])): ?><p class="hint hint--error"><?= e($errors['recipient']) ?></p><?php endif; ?>
                        <p class="hint">Must be a valid GCash number (09XXXXXXXXX).
                            <?php if ($gcash): ?>Prefilled from your linked account.<?php else: ?>
                                <a href="<?= e(url('wallet.php')) ?>#gcash">Link an account</a> to prefill this next time.
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="field">
                        <label for="amount">Amount <span class="req">*</span></label>
                        <input type="text" id="amount" name="amount" inputmode="decimal" maxlength="9"
                               placeholder="0.00" required value="<?= e($values['amount']) ?>">
                        <?php if (isset($errors['amount'])): ?><p class="hint hint--error"><?= e($errors['amount']) ?></p><?php endif; ?>
                        <p class="hint">Available balance: <strong><?= e(peso($balance)) ?></strong>. Maximum per transfer:
                            <?= e(peso(SIMULATED_MAX_TRANSFER)) ?>.</p>
                    </div>
                    <div class="field">
                        <label for="purpose">Purpose <span class="optional">optional</span></label>
                        <input type="text" id="purpose" name="purpose" maxlength="100" placeholder="e.g. Personal savings"
                               value="<?= e($values['purpose']) ?>">
                        <?php if (isset($errors['purpose'])): ?><p class="hint hint--error"><?= e($errors['purpose']) ?></p><?php endif; ?>
                    </div>
                </div>
                <div class="review-box mt-3">
                    <div class="review-box__head">Summary</div>
                    <div class="review-box__body">
                        <div class="review-row"><span>Available balance</span><strong><?= e(peso($balance)) ?></strong></div>
                        <div class="review-row"><span>Transfer fee</span><strong><?= e(peso(SIMULATED_FEE)) ?></strong></div>
                        <div class="review-row"><span>You will send</span><strong data-transfer-total>Enter an amount</strong></div>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Review transfer <?= icon_svg('arrow') ?></button>
                    <span class="form-actions__note">Your balance is checked when you confirm.</span>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <aside class="stack">
        <div class="card">
            <h2>Before you send</h2>
            <ul class="small muted mb-0">
                <li>Check the number twice - a transfer cannot be reversed.</li>
                <li>Make sure your balance covers the amount and fee.</li>
                <li>The transfer is recorded in your history.</li>
            </ul>
        </div>
        <?php if ($gcash): ?>
            <div class="card">
                <div class="card__head"><div><h2>Linked account</h2></div><span class="status status--completed">Active</span></div>
                <div class="gcash-card">
                    <span class="gcash-card__logo">GCash</span>
                    <span class="gcash-card__text">
                        <strong><?= e($gcash['account_name']) ?></strong>
                        <span>09•••••<?= e($gcash['account_number_last4']) ?></span>
                    </span>
                </div>
            </div>
        <?php else: ?>
            <div class="notice">
                <?= icon_svg('info') ?>
                <p>No GCash account is linked. You can still enter a recipient, or <a href="<?= e(url('wallet.php')) ?>#gcash">link one now</a>.</p>
            </div>
        <?php endif; ?>
        <div class="card">
            <h2>Balance</h2>
            <p class="dashboard-amount mb-1"><?= e(peso($balance)) ?></p>
            <p class="tiny muted mb-0"><?= e(SIMULATED_CURRENCY) ?> wallet</p>
        </div>
    </aside>
</div>

<?php layout_end(); ?>
