<?php
declare(strict_types=1);

require_once __DIR__ . '/../php/bootstrap.php';
require_once __DIR__ . '/../php/layout.php';

require_admin();
$admin = current_user();
if ($admin === null) {
    redirect('login.php');
}
$adminId = (string) $admin['id_number'];
$periodStart = date('Y-m-01');
$queryString = get_str('q', post_str('q'));
$queryString = mb_substr($queryString, 0, 100);

if (is_post()) {
    csrf_require('salary management');
    $action = post_str('action');
    $idNumber = post_str('id_number');

    if ($action === 'set_salary') {
        $result = admin_update_salary($idNumber, post_str('monthly_salary'), $adminId);
        flash($result['ok'] ? 'success' : 'error', $result['ok'] ? 'Monthly salary updated.' : (string) ($result['error'] ?? 'The salary could not be saved.'));
    } elseif ($action === 'credit_salary') {
        $result = admin_credit_salary($idNumber, $adminId);
        if ($result['ok']) {
            flash('success', 'Salary of ' . peso($result['amount'] ?? '0.00') . ' credited. Reference ' . ($result['reference'] ?? '') . '.');
        } else {
            flash('error', (string) ($result['error'] ?? 'The salary could not be credited.'));
        }
    }

    $return = 'admin/payroll.php';
    if ($queryString !== '') {
        $return .= '?q=' . rawurlencode($queryString);
    }
    redirect($return);
}

$sql = "SELECT u.id_number, u.first_name, u.middle_name, u.family_name, u.username,
               u.employee_type, u.job_position, u.monthly_salary_encrypted,
               w.balance,
               (SELECT MAX(sh.period_end) FROM salary_history sh WHERE sh.id_number = u.id_number) AS last_period,
               EXISTS(
                   SELECT 1 FROM salary_history cur
                   WHERE cur.id_number = u.id_number AND cur.period_start = :period_start
               ) AS current_credited
        FROM users u
        LEFT JOIN wallet_accounts w ON w.id_number = u.id_number
        WHERE u.role IN ('teacher','staff') AND u.status = 'active'";
$params = [':period_start' => $periodStart];
if ($queryString !== '') {
    $sql .= ' AND (u.id_number LIKE :q1 OR u.first_name LIKE :q2 OR u.family_name LIKE :q3 OR u.username LIKE :q4)';
    $like = '%' . $queryString . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
}
$sql .= ' ORDER BY u.family_name ASC, u.first_name ASC LIMIT 100';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$employees = $stmt->fetchAll();

activity_log('ADMIN_VIEWED_PAYROLL', 'Administrator opened salary management', (string) $admin['username'], $adminId);

layout_start('Salary Management', [
    'active' => 'payroll',
    'heading' => 'Salary Management',
    'subtitle' => 'Set employee salaries and post monthly credits',
]);
?>

<?php page_heading('Salary Management', 'Only administrators can set salaries or credit a salary to an employee wallet.'); ?>

<form method="get" action="<?= e(url('admin/payroll.php')) ?>" class="filter-bar filter-bar--payroll">
    <div class="field">
        <label for="q">Search employee</label>
        <input type="search" id="q" name="q" value="<?= e($queryString) ?>" placeholder="Name, username or ID number">
    </div>
    <button type="submit" class="btn btn-primary filter-bar__submit"><?= icon_svg('search') ?> Search</button>
    <?php if ($queryString !== ''): ?>
        <a class="btn btn-outline" href="<?= e(url('admin/payroll.php')) ?>">Clear</a>
    <?php endif; ?>
</form>

<div class="table-wrap">
    <table class="data payroll-table">
        <thead>
            <tr>
                <th>Employee</th>
                <th>Position</th>
                <th>Monthly salary</th>
                <th class="num">Wallet balance</th>
                <th>This month</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($employees === []): ?>
                <tr>
                    <td colspan="6">
                        <div class="empty-state">
                            <span class="empty-state__icon"><?= icon_svg('salary') ?></span>
                            <h3>No employee accounts found</h3>
                            <p><?= $queryString !== '' ? 'No active employee matches this search.' : 'Active teacher and staff accounts will appear here.' ?></p>
                        </div>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($employees as $employee): ?>
                    <?php
                    $salary = salary_readable($employee);
                    $salaryValue = number_format((float) $salary, 2, '.', '');
                    $credited = (int) $employee['current_credited'] === 1;
                    $balance = (float) ($employee['balance'] ?? 0);
                    $fullName = trim(($employee['first_name'] ?? '') . ' ' . ($employee['middle_name'] ?? '') . ' ' . ($employee['family_name'] ?? ''));
                    ?>
                    <tr>
                        <td>
                            <div class="table-desc">
                                <strong><?= e($fullName) ?></strong>
                                <span class="mono"><?= e($employee['id_number']) ?> · <?= e($employee['username']) ?></span>
                            </div>
                        </td>
                        <td>
                            <div class="table-desc">
                                <strong><?= e($employee['job_position']) ?></strong>
                                <span><?= e(employee_type_label((string) $employee['employee_type'])) ?></span>
                            </div>
                        </td>
                        <td>
                            <form method="post" action="<?= e(url('admin/payroll.php')) ?>" class="payroll-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="set_salary">
                                <input type="hidden" name="id_number" value="<?= e($employee['id_number']) ?>">
                                <input type="hidden" name="q" value="<?= e($queryString) ?>">
                                <input type="text" name="monthly_salary" inputmode="decimal" maxlength="10"
                                       value="<?= e($salaryValue) ?>" aria-label="Monthly salary for <?= e($fullName) ?>" required>
                                <button type="submit" class="btn btn-outline btn-sm">Save</button>
                            </form>
                        </td>
                        <td class="num strong"><?= e(peso($balance)) ?></td>
                        <td>
                            <?php if ($credited): ?>
                                <span class="status status--completed">Credited</span>
                                <?php if ($employee['last_period'] !== null): ?>
                                    <div class="tiny muted"><?= e(pht((string) $employee['last_period'], 'M j, Y')) ?></div>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="status status--pending">Not credited</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="post" action="<?= e(url('admin/payroll.php')) ?>"
                                  data-confirm="Credit <?= e(peso($salaryValue)) ?> to <?= e($fullName) ?> for this month?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="credit_salary">
                                <input type="hidden" name="id_number" value="<?= e($employee['id_number']) ?>">
                                <input type="hidden" name="q" value="<?= e($queryString) ?>">
                                <button type="submit" class="btn btn-primary btn-sm"
                                        <?= ((float) $salaryValue <= 0 || $credited) ? 'disabled' : '' ?>>
                                    Credit salary
                                </button>
                            </form>
                            <a class="btn btn-outline btn-sm" href="<?= e(url('admin/salary_history.php?id=' . rawurlencode($employee['id_number']))) ?>">History</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="notice mt-3">
    <?= icon_svg('info') ?>
    <p>Save the new amount first, then use <strong>Credit salary</strong> to post it once for the current month. Each credit is recorded in the employee's salary and transaction history.</p>
</div>

<?php layout_end(); ?>
