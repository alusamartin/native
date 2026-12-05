<?php
/**
 * Delete one imported giving line.
 *
 * The line is snapshotted into the audit trail (amount, wording, reference)
 * before it goes, so a removal is always visible on the ledger page with the
 * admin who made it.
 */
include '../includes/connect.php';
require_once '../includes/giving-audit.php';
require_once '../includes/statement-parser.php';

if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: sign-in.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("location: giving-transactions.php");
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location: giving-transactions.php?failed=csrf");
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    header("location: giving-transactions.php");
    exit;
}

$find = $db->prepare(
    "SELECT reference, description, payer_name, amount, txn_date, category, status, channel
     FROM giving_transactions WHERE id = :id"
);
$find->execute([':id' => $id]);
$row = $find->fetch(PDO::FETCH_ASSOC);

if ($row) {
    $detail = trim((string) $row['description']);
    if ($row['reference'] !== '') {
        $detail .= ' | ' . $row['reference'];
    }
    if ($row['payer_name'] !== '') {
        $detail .= ' | ' . $row['payer_name'];
    }
    $channelLabels = stmt_channel_labels();
    $detail .= ' | ' . date('j M Y', strtotime($row['txn_date']))
        . ' | was ' . $row['status'] . ' / ' . $row['category']
        . ' / ' . ($channelLabels[$row['channel']] ?? ucfirst((string) $row['channel']));

    giving_audit_log($db, $id, 'deleted', 'Deleted from the ledger', (float) $row['amount'], $detail);
}

$stmt = $db->prepare("DELETE FROM giving_transactions WHERE id = :id");
$stmt->execute([':id' => $id]);

header("location: giving-transactions.php?ok=deleted");
exit;
