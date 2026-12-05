<?php
/**
 * Export the giving ledger as CSV, honouring the filters on the ledger page.
 */
include '../includes/connect.php';
require_once '../includes/statement-parser.php';

if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: sign-in.php");
    exit;
}

$month    = trim((string) ($_GET['month'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));
$source   = trim((string) ($_GET['source'] ?? ''));
$status   = trim((string) ($_GET['status'] ?? ''));
$search   = trim((string) ($_GET['q'] ?? ''));

$where = ["1=1"];
$params = [];
if (preg_match('/^\d{4}-\d{2}$/', $month)) {
    $where[] = "DATE_FORMAT(txn_date, '%Y-%m') = :month";
    $params[':month'] = $month;
}
if ($category !== '' && in_array($category, stmt_categories(), true)) {
    $where[] = "category = :category";
    $params[':category'] = $category;
}
if ($source === 'mpesa' || $source === 'bank') {
    $where[] = "source = :source";
    $params[':source'] = $source;
}
if (in_array($status, ['unreviewed', 'verified', 'excluded'], true)) {
    $where[] = "status = :status";
    $params[':status'] = $status;
}
if ($search !== '') {
    $where[] = "(payer_name LIKE :q OR payer_phone LIKE :q2 OR reference LIKE :q3 OR description LIKE :q4)";
    $params[':q'] = "%$search%";
    $params[':q2'] = "%$search%";
    $params[':q3'] = "%$search%";
    $params[':q4'] = "%$search%";
}

$stmt = $db->prepare("SELECT txn_date, channel, direction, category, amount, reference, payer_name,
                             payer_phone, account_ref, description, status, balance
                      FROM giving_transactions
                      WHERE " . implode(' AND ', $where) . "
                      ORDER BY txn_date ASC, id ASC");
$stmt->execute($params);

$filename = 'giving-ledger-' . ($month !== '' && $month !== 'all' ? $month : date('Y-m-d')) . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('X-Content-Type-Options: nosniff');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // Excel opens UTF-8 correctly with this
fputcsv($out, ['Date', 'Channel', 'Direction', 'Category', 'Amount (KES)', 'Reference', 'Payer', 'Phone', 'Account', 'Statement wording', 'Status', 'Balance']);

$channels = stmt_channel_labels();
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($out, [
        date('Y-m-d H:i', strtotime($row['txn_date'])),
        $channels[$row['channel']] ?? $row['channel'],
        $row['direction'] === 'out' ? 'Money out' : 'Received',
        $row['category'],
        number_format((float) $row['amount'], 2, '.', ''),
        $row['reference'],
        $row['payer_name'],
        $row['payer_phone'],
        $row['account_ref'],
        $row['description'],
        $row['status'],
        $row['balance'] === null ? '' : number_format((float) $row['balance'], 2, '.', ''),
    ]);
}
fclose($out);
exit;
