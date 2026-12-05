<?php
/**
 * Update the category or review status of one imported giving line.
 *
 * Whatever changes is written to that line's history first, with the old and
 * new value and the admin who made the change.
 */
include '../includes/connect.php';
require_once '../includes/statement-parser.php';
require_once '../includes/giving-audit.php';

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
$category = trim((string) ($_POST['category'] ?? ''));
$status = trim((string) ($_POST['status'] ?? ''));

if ($id <= 0 || !in_array($category, stmt_categories(), true)) {
    header("location: giving-transactions.php");
    exit;
}

$allowedStatuses = ['unreviewed', 'verified', 'excluded'];
if (!in_array($status, $allowedStatuses, true)) {
    $status = 'unreviewed';
}

$before = $db->prepare("SELECT category, status, amount FROM giving_transactions WHERE id = :id");
$before->execute([':id' => $id]);
$old = $before->fetch(PDO::FETCH_ASSOC);

if (!$old) {
    header("location: giving-transactions.php");
    exit;
}

$changes = [];
if ($old['category'] !== $category) {
    $changes[] = 'Category ' . $old['category'] . ' -> ' . $category;
}
if ($old['status'] !== $status) {
    $changes[] = 'Status ' . $old['status'] . ' -> ' . $status;
}

$stmt = $db->prepare("UPDATE giving_transactions SET category = :category, status = :status WHERE id = :id");
$stmt->execute([':category' => $category, ':status' => $status, ':id' => $id]);

if ($changes) {
    $action = 'edited';
    if ($status === 'excluded' && $old['status'] !== 'excluded') {
        $action = 'excluded';
    } elseif ($old['status'] === 'excluded' && $status !== 'excluded') {
        $action = 'restored';
    }

    $summary = $action === 'excluded' ? 'Taken out of the totals'
        : ($action === 'restored' ? 'Put back into the totals' : 'Edited in the ledger');

    giving_audit_log($db, $id, $action, $summary, (float) $old['amount'], implode('; ', $changes) . '.');
}

header("location: giving-transactions.php?ok=updated");
exit;
