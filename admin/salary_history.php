<?php
declare(strict_types=1);

require_once __DIR__ . '/../php/bootstrap.php';
require_once __DIR__ . '/../php/layout.php';

require_admin();
$admin = current_user();
if ($admin === null) {
    redirect('login.php');
}
$id = get_str('id');
$id = preg_match('/^\d{4}-\d{4}$/', $id) ? $id : '';

$target = null;
if ($id !== '') {
    $stmt = db()->prepare("SELECT id_number, first_name, middle_name, family_name, username, job_position, role FROM users WHERE id_number = :id AND role IN ('teacher','staff') LIMIT 1");
    $stmt->execute([':id' => $id]);
    $target = $stmt->fetch() ?: null;
}

$rows = $target ? salary_rows($id) : [];

layout_start('Salary History', [
    'active' => 'payroll',
    'heading' => 'Employee Salary History',
    'subtitle' => $target ? trim(($target['first_name'] ?? '') . ' ' . ($target['middle_name'] ?? '') . ' ' . ($target['family_name'] ?? '')) : 'Select an employee',
]);
?>

<?php page_heading('Employee Salary History', $target ? 'Salary credits posted to this employee.' : 'Choose an employee from the Payroll page.',
    '<a class="btn btn-outline btn-sm" href="' . e(url('admin/payroll.php')) . '">' . icon_svg('salary') . ' Back to Payroll</a>'); ?>

<?php if ($target === null): ?>
    <div class="card">
        <div class="empty-state">
            <span class="empty-state__icon"><?= icon_svg('salary') ?></span>
            <h3>No employee selected</h3>
            <p>Open the <a href="<?= e(url('admin/payroll.php')) ?>">Payroll</a> page and click “History” beside an employee.</p>
        </div>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>Salary reference</th>
                    <th>Period</th>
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
                                <h3>No salary credits</h3>
                                <p>This employee has no salary records yet.</p>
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
                            <td class="nowrap tiny"><?= $row['credited_at'] ? e(pht((string) $row['credited_at'], 'M j, Y g:i A')) : '—' ?></td>
                            <td><?= status_badge((string) $row['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php layout_end(); ?>
