<?php
declare(strict_types=1);

require_once __DIR__ . '/../php/bootstrap.php';
require_once __DIR__ . '/../php/layout.php';
require_once __DIR__ . '/../php/withdrawal_admin.php';

require_admin();
$admin = current_user();
if ($admin === null) {
    redirect('login.php');
}
$adminId = (string) $admin['id_number'];
$status = get_str('status', post_str('status', 'pending'));

if (is_post()) {
    csrf_require('withdrawal review');
    $action = post_str('action');
    $id = (int) post_str('withdrawal_id');

    if ($action === 'approve') {
        $result = admin_withdrawal_approve($id, $adminId);
        flash($result['ok'] ? 'success' : 'error', $result['ok'] ? 'Withdrawal approved.' : (string) $result['error']);
    } elseif ($action === 'complete') {
        $result = admin_withdrawal_complete($id, $adminId);
        flash($result['ok'] ? 'success' : 'error', $result['ok'] ? 'Withdrawal completed.' : (string) $result['error']);
    } elseif ($action === 'reject') {
        $result = admin_withdrawal_reject($id, $adminId, post_str('reason', 'Rejected by payroll office'));
        flash($result['ok'] ? 'success' : 'error', $result['ok'] ? 'Withdrawal rejected and refunded.' : (string) $result['error']);
    }

    redirect('admin/withdrawals.php?status=' . rawurlencode($status));
}

$requests = admin_withdrawals($status, 100);

layout_start('Withdrawal Review', [
    'active' => 'withdrawals',
    'heading' => 'Withdrawal Review',
    'subtitle' => 'Approve, complete or reject employee withdrawal requests',
]);
?>

<?php page_heading('Withdrawal Review', 'Approved requests are released; rejected requests are refunded automatically.'); ?>

<form method="get" action="<?= e(url('admin/withdrawals.php')) ?>" class="filter-bar filter-bar--payroll">
    <div class="field">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="pending"<?= $status === 'pending' ? ' selected' : '' ?>>Pending</option>
            <option value="approved"<?= $status === 'approved' ? ' selected' : '' ?>>Approved</option>
            <option value="completed"<?= $status === 'completed' ? ' selected' : '' ?>>Completed</option>
            <option value="rejected"<?= $status === 'rejected' ? ' selected' : '' ?>>Rejected</option>
            <option value="all"<?= $status === 'all' ? ' selected' : '' ?>>All</option>
        </select>
    </div>
    <button type="submit" class="btn btn-primary filter-bar__submit"><?= icon_svg('filter') ?> Filter</button>
</form>

<div class="table-wrap">
    <table class="data">
        <thead>
            <tr>
                <th>Employee</th>
                <th>Reference</th>
                <th class="num">Amount</th>
                <th>Method</th>
                <th>Details</th>
                <th>Requested</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($requests === []): ?>
                <tr>
                    <td colspan="8">
                        <div class="empty-state">
                            <span class="empty-state__icon"><?= icon_svg('cash') ?></span>
                            <h3>No withdrawal requests</h3>
                            <p>There are no requests in this state.</p>
                        </div>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($requests as $request): ?>
                    <?php
                    $employeeName = trim(($request['first_name'] ?? '') . ' ' . ($request['middle_name'] ?? '') . ' ' . ($request['family_name'] ?? ''));
                    $canApprove = $request['status'] === 'pending';
                    $canComplete = $request['status'] === 'approved';
                    $canReject = in_array($request['status'], ['pending', 'approved'], true);
                    ?>
                    <tr>
                        <td>
                            <div class="table-desc">
                                <strong><?= e($employeeName) ?></strong>
                                <span class="mono"><?= e($request['id_number']) ?></span>
                            </div>
                        </td>
                        <td class="ref"><?= e($request['reference_no']) ?></td>
                        <td class="num strong"><?= e(peso($request['amount'])) ?></td>
                        <td class="nowrap"><?= $request['method'] === 'bank' ? 'Bank transfer' : 'Cash pick-up' ?></td>
                        <td class="tiny">
                            <?php
                            try {
                                $details = decrypt_sensitive((string) $request['account_details_encrypted']);
                            } catch (Throwable $e) {
                                $details = '—';
                            }
                            ?>
                            <span class="mono"><?= e($details) ?></span>
                        </td>
                        <td class="tiny nowrap"><?= e(pht((string) $request['requested_at'], 'M j, Y g:i A')) ?></td>
                        <td><?= status_badge((string) $request['status']) ?></td>
                        <td>
                            <div class="payroll-actions">
                                <?php if ($canApprove): ?>
                                    <form method="post" action="<?= e(url('admin/withdrawals.php')) ?>" data-confirm="Approve this withdrawal request?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="status" value="<?= e($status) ?>">
                                        <input type="hidden" name="withdrawal_id" value="<?= e((string) $request['id']) ?>">
                                        <button type="submit" class="btn btn-outline btn-sm">Approve</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($canComplete): ?>
                                    <form method="post" action="<?= e(url('admin/withdrawals.php')) ?>" data-confirm="Mark this withdrawal as completed?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="complete">
                                        <input type="hidden" name="status" value="<?= e($status) ?>">
                                        <input type="hidden" name="withdrawal_id" value="<?= e((string) $request['id']) ?>">
                                        <button type="submit" class="btn btn-primary btn-sm">Complete</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($canReject): ?>
                                    <form method="post" action="<?= e(url('admin/withdrawals.php')) ?>"
                                          data-confirm="Reject this request and refund the amount to the employee wallet?" class="payroll-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="reject">
                                        <input type="hidden" name="status" value="<?= e($status) ?>">
                                        <input type="hidden" name="withdrawal_id" value="<?= e((string) $request['id']) ?>">
                                        <input type="text" name="reason" maxlength="255" placeholder="Reason (optional)">
                                        <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="notice mt-3">
    <?= icon_svg('info') ?>
    <p>Pending withdrawals already hold the amount in the employee wallet. Rejecting a request refunds it automatically.</p>
</div>

<?php layout_end(); ?>
