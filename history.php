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

$type = get_str('type');
$from = get_str('from');
$to = get_str('to');
$page = max(1, (int) get_str('page', '1'));
$perPage = 12;

$data = wallet_transactions_page($id, $type, $from, $to, $page, $perPage);
$rows = $data['rows'];
$total = $data['total'];
$pages = max(1, (int) ceil($total / $perPage));

$query = [];
foreach (['type' => $type, 'from' => $from, 'to' => $to] as $key => $value) {
    if ($value !== '') {
        $query[$key] = $value;
    }
}
$pageUrl = static function (int $number) use ($query): string {
    $query['page'] = $number;
    return url('history.php?' . http_build_query($query));
};

layout_start('Transaction History', [
    'active' => 'history',
    'heading' => 'Transaction History',
    'subtitle' => 'Every wallet movement',
]);
?>

<?php page_heading('Transaction History', 'Salary credits, GCash transfers and withdrawal requests — only your own records.',
    '<a class="btn btn-outline btn-sm" href="' . e(url('export.php?type=' . rawurlencode($type) . '&from=' . rawurlencode($from) . '&to=' . rawurlencode($to))) . '">' . icon_svg('download') . ' Export CSV</a>'
    . '<a class="btn btn-outline btn-sm" href="' . e(url('salary.php')) . '">' . icon_svg('salary') . ' Salary history</a>'); ?>

<form method="get" action="<?= e(url('history.php')) ?>" class="filter-bar">
    <div class="field">
        <label for="type">Type</label>
        <select id="type" name="type">
            <option value="">All transactions</option>
            <option value="salary"<?= $type === 'salary' ? ' selected' : '' ?>>Salary deposit</option>
            <option value="transfer"<?= $type === 'transfer' ? ' selected' : '' ?>>Transfer to GCash</option>
            <option value="withdrawal"<?= $type === 'withdrawal' ? ' selected' : '' ?>>Withdrawal</option>
        </select>
    </div>
    <div class="field">
        <label for="from">From</label>
        <input type="date" id="from" name="from" value="<?= e($from) ?>">
    </div>
    <div class="field">
        <label for="to">To</label>
        <input type="date" id="to" name="to" value="<?= e($to) ?>">
    </div>
    <div class="field">
        <label for="per-page-display">Results</label>
        <input type="text" id="per-page-display" value="<?= e((string) $total) ?> record<?= $total === 1 ? '' : 's' ?>" readonly tabindex="-1">
    </div>
    <button type="submit" class="btn btn-primary filter-bar__submit"><?= icon_svg('filter') ?> Apply filters</button>
</form>

<div class="table-wrap">
    <table class="data">
        <thead>
            <tr>
                <th>Date and time</th>
                <th>Description</th>
                <th>Type</th>
                <th class="num">Amount</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($rows === []): ?>
                <tr>
                    <td colspan="5">
                        <div class="empty-state">
                            <span class="empty-state__icon"><?= icon_svg('history') ?></span>
                            <h3>No transactions found</h3>
                            <p><?= $total === 0 ? 'Your wallet has no movements yet.' : 'No transactions match these filters.' ?></p>
                            <?php if ($type !== '' || $from !== '' || $to !== ''): ?>
                                <a class="btn btn-outline btn-sm" href="<?= e(url('history.php')) ?>">Clear filters</a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td class="nowrap">
                            <?= e(pht((string) $row['created_at'], 'M j, Y')) ?><br>
                            <span class="tiny muted"><?= e(pht((string) $row['created_at'], 'g:i A')) ?></span>
                        </td>
                        <td>
                            <div class="table-desc">
                                <strong><?= e(transaction_type_label((string) $row['type'])) ?></strong>
                                <span><?= e($row['description']) ?></span>
                                <span class="ref"><?= e($row['reference_no']) ?></span>
                            </div>
                        </td>
                        <td class="nowrap"><?= e(transaction_type_label((string) $row['type'])) ?></td>
                        <td class="num <?= $row['direction'] === 'credit' ? 'amount-credit' : 'amount-debit' ?>"><?= e(transaction_signed_amount($row)) ?></td>
                        <td><?= status_badge((string) $row['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="pagination">
    <p>Showing <?= e((string) count($rows)) ?> of <?= e((string) $total) ?> transactions · Page <?= e((string) min($page, $pages)) ?> of <?= e((string) $pages) ?></p>
    <div class="pagination__links">
        <a class="pagination__link<?= $page <= 1 ? ' is-disabled' : '' ?>" href="<?= e($pageUrl(max(1, $page - 1))) ?>" aria-label="Previous page">‹</a>
        <?php
        $start = max(1, $page - 2);
        $end = min($pages, $start + 4);
        $start = max(1, $end - 4);
        for ($number = $start; $number <= $end; $number++):
        ?>
            <a class="pagination__link<?= $number === $page ? ' is-active' : '' ?>" href="<?= e($pageUrl($number)) ?>"><?= e((string) $number) ?></a>
        <?php endfor; ?>
        <a class="pagination__link<?= $page >= $pages ? ' is-disabled' : '' ?>" href="<?= e($pageUrl(min($pages, $page + 1))) ?>" aria-label="Next page">›</a>
    </div>
</div>

<div class="notice mt-3">
    <?= icon_svg('info') ?>
    <p>Pending withdrawals have already been deducted from the available balance so they cannot be spent twice.</p>
</div>

<?php layout_end(); ?>
