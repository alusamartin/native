<?php
/**
 * Confirm Contribution Handler
 * Supports partial confirmation (pledge 10k, confirm 5k).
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

$id              = intval($_POST['id'] ?? 0);
$amountConfirmed = floatval($_POST['amount_confirmed'] ?? 0);
$mpesaCode       = trim($_POST['mpesa_code'] ?? '');
$confirmedBy     = trim($_POST['confirmed_by'] ?? '');

if ($id <= 0 || $amountConfirmed <= 0 || $confirmedBy === '') {
    header("location: manage-pledges.php?failed=invalid");
    exit;
}

// Fetch current pledge
$stmt = $db->prepare("SELECT * FROM pledges WHERE id = :id");
$stmt->execute([':id' => $id]);
$pledge = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pledge) {
    header("location: manage-pledges.php?failed=invalid");
    exit;
}

// Cap confirmed amount at pledged amount
$totalPledged = floatval($pledge['amount']);
if ($amountConfirmed > $totalPledged) {
    $amountConfirmed = $totalPledged;
}

// What was already recorded for this pledge, so only the new increment reaches
// the ledger on a partial confirmation.
$previousConfirmed = floatval($pledge['amount_confirmed']);

// Update: add to existing confirmed amount (supports multiple partial confirmations)
$newConfirmedTotal = floatval($pledge['amount_confirmed']) + $amountConfirmed;
if ($newConfirmedTotal > $totalPledged) {
    $newConfirmedTotal = $totalPledged;
}

// Determine new status
$newStatus = 'confirmed';
if ($newConfirmedTotal >= $totalPledged) {
    $newStatus = 'fulfilled';
}

// Build mpesa_code - append if already has one
$newMpesaCode = $mpesaCode;
if (!empty($pledge['mpesa_code']) && $mpesaCode !== '' && $pledge['mpesa_code'] !== $mpesaCode) {
    $newMpesaCode = $pledge['mpesa_code'] . ', ' . $mpesaCode;
} elseif (!empty($pledge['mpesa_code']) && $mpesaCode === '') {
    $newMpesaCode = $pledge['mpesa_code'];
}

$q = $db->prepare(
    "UPDATE pledges SET
        amount_confirmed = :amt,
        confirmed_by = :by,
        confirmed_date = NOW(),
        mpesa_code = :mpesa,
        status = :status
     WHERE id = :id"
);
$q->execute([
    ':amt'    => $newConfirmedTotal,
    ':by'     => $confirmedBy,
    ':mpesa'  => $newMpesaCode,
    ':status' => $newStatus,
    ':id'     => $id,
]);

/* The confirmed amount is money actually received, so it belongs in the giving
   ledger. Only the increment of this confirmation is written, and its
   fingerprint carries the running total, so partial confirmations add up
   without ever being counted twice. */
$ledgerIncrement = round($newConfirmedTotal - $previousConfirmed, 2);
$ledgerResult = 'skipped';
if ($ledgerIncrement > 0.005) {
    require_once '../includes/giving-entry.php';
    list($ledgerSource, $ledgerChannel) = giving_entry_channel($pledge['payment_method']);
    $ledgerResult = giving_entry_record($db, [
        'pledge_id'   => $id,
        'key'         => 'confirm|' . $id . '|' . number_format($newConfirmedTotal, 2, '.', ''),
        'source'      => $ledgerSource,
        'channel'     => $ledgerChannel,
        'date'        => date('Y-m-d H:i:s'),
        'reference'   => $previousConfirmed <= 0 ? $mpesaCode : '',
        'description' => 'Pledge #' . $id . ' confirmed by ' . $confirmedBy,
        'name'        => (string) $pledge['name'],
        'phone'       => (string) $pledge['phone'],
        'amount'      => $ledgerIncrement,
        'category'    => (string) $pledge['category'],
        'status'      => 'verified',
        'notes'       => 'Pledge #' . $id . ', confirmed total ' . number_format($newConfirmedTotal, 2),
    ]);
}

if ($ledgerIncrement > 0.005 && in_array($ledgerResult, ['unavailable', 'skipped'], true)) {
    header("location: manage-pledges.php?success=true&ledger=failed");
    exit;
}

header("location: manage-pledges.php?success=true");
exit;
