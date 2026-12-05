<?php
/**
 * Update Pledge Status Handler
 * CSRF-protected, auth-checked, POST-only.
 */
include '../includes/connect.php';
if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: sign-in.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("location: manage-pledges.php");
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location: manage-pledges.php?failed=csrf");
    exit;
}

$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
$status = trim($_POST['status'] ?? '');

$allowedStatuses = ['pledged', 'confirmed', 'fulfilled', 'cancelled'];
if ($id <= 0 || !in_array($status, $allowedStatuses)) {
    header("location: manage-pledges.php?failed=invalid");
    exit;
}

$stmt = $db->prepare("SELECT * FROM pledges WHERE id = :id");
$stmt->execute([':id' => $id]);
$pledge = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pledge) {
    header("location: manage-pledges.php?failed=invalid");
    exit;
}

$confirmedSoFar = floatval($pledge['amount_confirmed']);
require_once '../includes/giving-entry.php';

/* Putting a pledge back to Pledged or Cancelled means its money is no longer
   claimed. The ledger lines are kept and marked excluded, so a status click
   never deletes a record, and the totals stop counting that money. */
if (in_array($status, ['pledged', 'cancelled'], true)) {
    $excluded = giving_entry_exclude_pledge($db, $id);

    if ($confirmedSoFar > 0) {
        $q = $db->prepare("UPDATE pledges SET status = :status, amount_confirmed = 0, confirmed_by = '', confirmed_date = NULL WHERE id = :id");
    } else {
        $q = $db->prepare("UPDATE pledges SET status = :status WHERE id = :id");
    }
    $q->execute([':status' => $status, ':id' => $id]);

    if ($excluded['lines'] > 0) {
        header("location: manage-pledges.php?success=true&ledger=excluded&lines=" . (int) $excluded['lines']
            . "&amount=" . urlencode(number_format($excluded['total'], 2, '.', '')));
        exit;
    }
    if ($confirmedSoFar > 0) {
        header("location: manage-pledges.php?success=true&ledger=cleared&amount="
            . urlencode(number_format($confirmedSoFar, 2, '.', '')));
        exit;
    }

    header("location: manage-pledges.php?success=true");
    exit;
}

/* Moving a pledge straight to confirmed/fulfilled means the money came in.
   When nothing was confirmed before, that is the whole pledge, so it is
   recorded once in the giving ledger and the pledge keeps the same figure. */
if ($confirmedSoFar <= 0 && in_array($status, ['confirmed', 'fulfilled'], true)) {
    $received = floatval($pledge['amount']);
    $q = $db->prepare("UPDATE pledges SET status = :status, amount_confirmed = :amt, confirmed_by = :by, confirmed_date = NOW() WHERE id = :id");
    $q->execute([
        ':status' => $status,
        ':amt'    => number_format($received, 2, '.', ''),
        ':by'     => (string) ($_SESSION['SESS_FIRST_NAME'] ?? 'Admin'),
        ':id'     => $id,
    ]);

    list($ledgerSource, $ledgerChannel) = giving_entry_channel($pledge['payment_method']);
    $ledgerResult = giving_entry_record($db, [
        'pledge_id'   => $id,
        'key'         => 'status|' . $id . '|' . number_format($received, 2, '.', ''),
        'source'      => $ledgerSource,
        'channel'     => $ledgerChannel,
        'date'        => date('Y-m-d H:i:s'),
        'reference'   => (string) $pledge['mpesa_code'],
        'description' => 'Pledge #' . $id . ' marked ' . $status,
        'name'        => (string) $pledge['name'],
        'phone'       => (string) $pledge['phone'],
        'amount'      => $received,
        'category'    => (string) $pledge['category'],
        'status'      => 'verified',
        'notes'       => 'Pledge #' . $id,
    ]);

    if (in_array($ledgerResult, ['unavailable', 'skipped'], true)) {
        header("location: manage-pledges.php?success=true&ledger=failed");
        exit;
    }
} else {
    $q = $db->prepare("UPDATE pledges SET status = :status WHERE id = :id");
    $q->execute([':status' => $status, ':id' => $id]);
}

header("location: manage-pledges.php?success=true");
exit;
