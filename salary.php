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

$year = get_str('year');
if ($year !== '' && !preg_match('/^\d{4}$/', $year)) {
    $year = '';
}
$years = salary_years($id);
$rows = salary_rows($id, $year);
$total = 0.0;
foreach ($rows as $row) {
    $total += (float) $row['amount'];
}
$latest = $rows[0] ?? null;

layout_start('Salary History', [
    'active' => 'salary',
    'heading' => 'Salary History',
    'subtitle' => 'Monthly salary credits',
]);
?>

<?php page_heading('Salary History', 'Only your own salary records are shown.',
    '<a class="btn btn-outline btn-sm" href="' . e(url('history.php')) . '">' . icon_svg('history') . ' Transaction history</a>'); ?>

<div class="grid-main mb-3">
    <div class="balance-card">
        <div class="balance-card__top">
            <p class="balance-card__label"><?= $year !== '' ? 'Total for ' . e($year) : 'Total salary credited' ?></p>
            <span class="balance-card__wallet-icon"><?= icon_svg('salary') ?></span>
        </div>
        <div>
            <p class="balance-card__amount"><?= e(peso($total)) ?></p>
            <p class="balance-card__sub"><?= e((string) count($rows)) ?> salary record<?= count($rows) === 1 ? '' : 's' ?>
                <?= $year !== '' ? 'in ' . e($year) : 'in total' ?></p>
        </div>
    </div>

    <div class="card">
        <div class="card__head"><div><h2>Filter</h2><p>Salary period year</p></div></div>
        <form method="get" action="<?= e(url('salary.php')) ?>" class="stack-sm">
            <div class="field">
                <label for="year">Year</label>
                <select id="year" name="year">
                    <option value="">All years</option>
                    <?php foreach (array_unique(array_merge($years, $year !== '' ? [$year] : [])) as $option): ?>
                        <option value="<?= e($option) ?>"<?= $year === $option ? ' selected' : '' ?>><?= e($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Apply filter</button>
        </form>
        <?php if ($latest !== null): ?>
            <div class="account-facts mt-2">
                <div class="account-fact"><span>Latest credit</span><strong><?= e(peso($latest['amount'])) ?></strong></div>
                <div class="account-fact"><span>Credited</span><strong><?= $latest['credited_at'] ? e(pht((string) $latest['credited_at'], 'M j, Y')) : '—' ?></strong></div>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="table-wrap">
    <table class="data">
        <thead>
            <tr>
                <th>Salary reference</th>
                <th>Salary period</th>
                <th class="num">Amount</th>
                <th>Date credited</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($rows === []): ?>
                <tr>
                    <td colspan="5">
                        <div class="empty-state">
                            <span class="empty-state__icon"><?= icon_svg('salary') ?></span>
                            <h3>No salary records</h3>
                            <p><?= $year !== '' ? 'There are no salary credits for ' . e($year) . '.' : 'Your salary history appears here after your account is verified.' ?></p>
                        </div>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td class="ref"><?= e($row['reference_no']) ?></td>
                        <td>
                            <div class="table-desc">
                                <strong><?= e(pht((string) $row['period_start'], 'M j')) ?> – <?= e(pht((string) $row['period_end'], 'M j, Y')) ?></strong>
                                <span><?= e(pht((string) $row['period_end'], 'F Y')) ?></span>
                            </div>
                        </td>
                        <td class="num strong"><?= e(peso($row['amount'])) ?></td>
                        <td class="nowrap"><?= $row['credited_at'] ? e(pht((string) $row['credited_at'], 'M j, Y g:i A')) : '—' ?></td>
                        <td><?= status_badge((string) $row['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php layout_end(); ?>
