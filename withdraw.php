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
$draft = $_SESSION['withdraw_draft'] ?? null;
$errors = [];
$values = ['amount' => '', 'method' => 'bank', 'details' => ''];

if (is_post()) {
    csrf_require('withdrawal');
    $action = post_str('action');

    if ($action === 'cancel') {
        unset($_SESSION['withdraw_draft']);
        flash('info', 'Withdrawal review cancelled.');
        redirect('withdraw.php');
    }

    if ($action === 'review') {
        $values['amount'] = post_str('amount');
        $values['method'] = post_str('method');
        $values['details'] = post_str('details');

        [$amountError, $amount] = validate_withdrawal_amount($values['amount'], $balance);
        if ($amountError !== null) { $errors['amount'] = $amountError; }
        if (!in_array($values['method'], ['bank', 'cash_pickup'], true)) {
            $errors['method'] = 'Please select a valid withdrawal method.';
        }
        if ($values['details'] === '') {
            $errors['details'] = 'Please enter the account or pick-up details.';
        } elseif (mb_strlen($values['details']) > 150) {
            $errors['details'] = 'Details must be at most 150 characters.';
        } elseif (!preg_match('/^[A-Za-z0-9 .,#\-]+$/', $values['details'])) {
            $errors['details'] = 'Details may contain letters, numbers, spaces and . , # - only.';
        }

        if ($errors === []) {
            $_SESSION['withdraw_draft'] = [
                'amount' => (string) $amount,
                'method' => $values['method'],
                'details' => $values['details'],
                'token' => make_client_token(),
                'created' => time(),
            ];
            redirect('withdraw.php');
        }
    } elseif ($action === 'confirm') {
        $draft = $_SESSION['withdraw_draft'] ?? null;
        $token = post_str('client_token');
        if (!is_array($draft) || !hash_equals((string) ($draft['token'] ?? ''), $token)) {
            $errors['general'] = 'This withdrawal review expired. Please review the details again.';
            unset($_SESSION['withdraw_draft']);
        } else {
            $result = wallet_request_withdrawal($id, (string) $draft['amount'], (string) $draft['method'], (string) $draft['details'], (string) $draft['token']);
            if ($result['ok']) {
                unset($_SESSION['withdraw_draft']);
                flash('success', 'Withdrawal request ' . $result['reference'] . ' submitted. The amount is held until the request is reviewed.');
                redirect('history.php');
            }
            $errors['general'] = (string) $result['error'];
            $draft = null;
            unset($_SESSION['withdraw_draft']);
        }
    }
}

$draft = $_SESSION['withdraw_draft'] ?? null;

layout_start('Withdraw Funds', [
    'active' => 'wallet',
    'heading' => 'Withdraw Funds',
    'subtitle' => 'Submit a withdrawal request',
]);
?>

<?php page_heading('Withdraw Funds', 'The requested amount is reserved while the payroll office reviews it.',
    '<a class="btn btn-outline btn-sm" href="' . e(url('wallet.php')) . '">' . icon_svg('wallet') . ' Back to wallet</a>'); ?>

<?php if (isset($errors['general'])): ?>
    <div class="alert alert--error" role="alert"><?= icon_svg('alert', 'icon alert__icon') ?><p><?= e($errors['general']) ?></p></div>
<?php endif; ?>

<div class="grid-main">
    <div class="card">
        <?php if ($draft !== null): ?>
            <div class="review-box">
                <div class="review-box__head">Review withdrawal request</div>
                <div class="review-box__body">
                    <div class="review-row"><span>Amount</span><strong><?= e(peso($draft['amount'])) ?></strong></div>
                    <div class="review-row"><span>Method</span><strong><?= $draft['method'] === 'bank' ? 'Bank transfer' : 'Cash pick-up' ?></strong></div>
                    <div class="review-row"><span>Details</span><strong><?= e($draft['details']) ?></strong></div>
                    <div class="review-row"><span>Fee</span><strong><?= e(peso(SIMULATED_FEE)) ?></strong></div>
                    <div class="review-row"><span>You will receive</span><strong><?= e(peso($draft['amount'])) ?></strong></div>
                    <div class="review-row"><span>Balance after request</span><strong><?= e(peso($balance - (float) $draft['amount'])) ?></strong></div>
                </div>
            </div>
            <form method="post" action="<?= e(url('withdraw.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="confirm">
                <input type="hidden" name="client_token" value="<?= e($draft['token']) ?>">
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Confirm request <?= icon_svg('check') ?></button>
                </div>
            </form>
            <form method="post" action="<?= e(url('withdraw.php')) ?>" class="mt-2">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="cancel">
                <button type="submit" class="btn-link">Edit or cancel</button>
            </form>
        <?php else: ?>
            <form method="post" action="<?= e(url('withdraw.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="review">
                <div class="stack-sm">
                    <div class="field">
                        <label for="amount">Amount <span class="req">*</span></label>
                        <input type="text" id="amount" name="amount" inputmode="decimal" maxlength="9"
                               placeholder="0.00" required value="<?= e($values['amount']) ?>">
                        <?php if (isset($errors['amount'])): ?><p class="hint hint--error"><?= e($errors['amount']) ?></p><?php endif; ?>
                        <p class="hint">Minimum <?= e(peso(SIMULATED_MIN_WITHDRAWAL)) ?>, maximum <?= e(peso(SIMULATED_MAX_WITHDRAWAL)) ?>.
                            Available: <strong><?= e(peso($balance)) ?></strong>.</p>
                    </div>
                    <div class="field">
                        <label for="method">Withdrawal Method <span class="req">*</span></label>
                        <select id="method" name="method" required>
                            <option value="bank"<?= $values['method'] === 'bank' ? ' selected' : '' ?>>Bank transfer (BDO, BPI, etc.)</option>
                            <option value="cash_pickup"<?= $values['method'] === 'cash_pickup' ? ' selected' : '' ?>>Cash pick-up (Palawan Express)</option>
                        </select>
                        <?php if (isset($errors['method'])): ?><p class="hint hint--error"><?= e($errors['method']) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="details">Account or Pick-up Details <span class="req">*</span></label>
                        <input type="text" id="details" name="details" maxlength="150" required
                               placeholder="Account number and bank, or full name and pick-up branch"
                               value="<?= e($values['details']) ?>">
                        <?php if (isset($errors['details'])): ?><p class="hint hint--error"><?= e($errors['details']) ?></p><?php endif; ?>
                    </div>
                </div>
                <div class="review-box mt-3">
                    <div class="review-box__head">Summary</div>
                    <div class="review-box__body">
                        <div class="review-row"><span>Available balance</span><strong><?= e(peso($balance)) ?></strong></div>
                        <div class="review-row"><span>Transfer fee</span><strong><?= e(peso(SIMULATED_FEE)) ?></strong></div>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Review request <?= icon_svg('arrow') ?></button>
                    <span class="form-actions__note">Your request is recorded in your transaction history.</span>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <aside class="stack">
        <div class="card">
            <h2>How a withdrawal works</h2>
            <ol class="small muted mb-0">
                <li>You review the amount and destination.</li>
                <li>Confirming reserves the amount in your wallet.</li>
                <li>The request appears as <strong>Pending</strong> in your history.</li>
                <li>Your request remains pending until it is reviewed by the payroll office.</li>
            </ol>
        </div>
        <div class="card">
            <h2>Balance after this request</h2>
            <p class="muted small mb-1">Available now</p>
            <p class="dashboard-amount mb-2"><?= e(peso($balance)) ?></p>
            <p class="tiny muted mb-0">The amount and fee are reserved when you confirm.</p>
        </div>
        <div class="notice">
            <?= icon_svg('shield') ?>
            <p>Every request is written to your transaction history with a unique reference number.</p>
        </div>
    </aside>
</div>

<?php layout_end(); ?>
