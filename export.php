<?php
declare(strict_types=1);

require_once __DIR__ . '/php/bootstrap.php';

/**
 * export.php
 * Streams the signed-in user's own transaction history as CSV.
 * Ownership is enforced server-side; no account ID is read from the request.
 */

require_login();
$user = current_user();
if ($user === null) {
    redirect('login.php');
}
$id = (string) $user['id_number'];

$type = get_str('type');
$from = get_str('from');
$to = get_str('to');

$where = ['id_number = :id'];
$params = [':id' => $id];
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

$stmt = db()->prepare(
    'SELECT type, direction, amount, balance_after, reference_no, status, description, recipient, created_at
     FROM transactions WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC, id DESC'
);
$stmt->execute($params);

$filename = 'urriospay-transactions-' . date('Ymd-His') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store, max-age=0');
header('Pragma: no-cache');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel

fputcsv($out, ['Date', 'Type', 'Direction', 'Amount', 'Balance after', 'Reference', 'Status', 'Description', 'Recipient']);

foreach ($stmt->fetchAll() as $row) {
    fputcsv($out, [
        pht((string) $row['created_at'], 'Y-m-d H:i:s'),
        transaction_type_label((string) $row['type']),
        $row['direction'] === 'credit' ? 'Credit' : 'Debit',
        money_plain($row['amount']),
        money_plain($row['balance_after']),
        $row['reference_no'],
        transaction_status_label((string) $row['status']),
        $row['description'],
        $row['recipient'] ?? '',
    ]);
}

fclose($out);
exit;
