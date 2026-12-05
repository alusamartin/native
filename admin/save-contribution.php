<?php
/**
 * Save Contribution Handler (Admin manual entry)
 * CSRF-protected, auth-checked, POST-only.
 */
include '../includes/connect.php';

if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: sign-in.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("location: record-contribution.php");
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location: record-contribution.php?failed=csrf");
    exit;
}

$name          = trim($_POST['name'] ?? '');
$phone         = trim($_POST['phone'] ?? '');
$email         = trim($_POST['email'] ?? '');
$amount        = str_replace(',', '', trim($_POST['amount'] ?? ''));
$category      = trim($_POST['category'] ?? 'Other');
$paymentMethod = trim($_POST['payment_method'] ?? '');
$type          = ($_POST['type'] ?? 'direct_cash') === 'pledge' ? 'pledge' : 'direct_cash';
$mpesaCode     = trim($_POST['mpesa_code'] ?? '');
$notes         = trim($_POST['notes'] ?? '');
$date          = trim($_POST['date'] ?? date('Y-m-d'));
$autoConfirm   = isset($_POST['auto_confirm']) ? 1 : 0;

require_once '../includes/statement-parser.php'; // canonical category list
$allowedCategories = stmt_categories();
if (!in_array($category, $allowedCategories)) $category = 'Other';

$allowedMethods = ['mpesa', 'bank', 'cash', 'till', 'paybill', ''];
if (!in_array($paymentMethod, $allowedMethods)) $paymentMethod = '';

if ($name === '' || $phone === '' || $amount === '' || !is_numeric($amount) || $amount <= 0) {
    header("location: record-contribution.php?error=" . urlencode("Please fill in all required fields with valid data."));
    exit;
}

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $date = date('Y-m-d');
}

$status = $type === 'direct_cash' ? 'fulfilled' : 'pledged';
$amountConfirmed = 0;
$confirmedBy = '';
$confirmedDate = null;

if ($autoConfirm) {
    $status = 'confirmed';
    $amountConfirmed = floatval($amount);
    $confirmedBy = $_SESSION['SESS_FIRST_NAME'] ?? 'Admin';
    $confirmedDate = date('Y-m-d H:i:s');
    // If direct cash with auto-confirm, treat as fulfilled
    if ($type === 'direct_cash') {
        $status = 'fulfilled';
        $amountConfirmed = floatval($amount);
    }
}

$q = $db->prepare(
    "INSERT INTO pledges (name, phone, email, amount, type, category, payment_method, status, amount_confirmed, confirmed_by, confirmed_date, notes, mpesa_code, date)
     VALUES (:name, :phone, :email, :amount, :type, :category, :payment_method, :status, :amount_confirmed, :confirmed_by, :confirmed_date, :notes, :mpesa_code, :date)"
);
$q->execute([
    ':name'           => $name,
    ':phone'          => $phone,
    ':email'          => $email,
    ':amount'         => $amount,
    ':type'           => $type,
    ':category'       => $category,
    ':payment_method' => $paymentMethod,
    ':status'         => $status,
    ':amount_confirmed' => $amountConfirmed,
    ':confirmed_by'   => $confirmedBy,
    ':confirmed_date' => $confirmedDate,
    ':notes'          => $notes,
    ':mpesa_code'     => $mpesaCode,
    ':date'           => $date,
]);

/* Manual money is real money: write it into the giving ledger too, so cash and
   hand-entered M-Pesa or bank gifts sit beside the imported statements. A
   pledge on its own is only a promise, so it reaches the ledger once it is
   confirmed. */
require_once '../includes/giving-entry.php';
$pledgeId = (int) $db->lastInsertId();
$ledgerAmount = 0.0;
if ($status === 'fulfilled') {
    $ledgerAmount = $amountConfirmed > 0 ? (float) $amountConfirmed : (float) $amount;
} elseif ($status === 'confirmed') {
    $ledgerAmount = (float) $amountConfirmed;
}
$ledgerResult = 'skipped';
if ($pledgeId > 0 && $ledgerAmount > 0) {
    list($ledgerSource, $ledgerChannel) = giving_entry_channel($paymentMethod);
    $ledgerDescription = 'Recorded in admin - ' . giving_entry_method_label($paymentMethod);
    if ($notes !== '') {
        $ledgerDescription .= ' - ' . $notes;
    }
    $ledgerResult = giving_entry_record($db, [
        'pledge_id'   => $pledgeId,
        'key'         => 'direct|' . $pledgeId,
        'source'      => $ledgerSource,
        'channel'     => $ledgerChannel,
        'date'        => $date . ' ' . date('H:i:s'),
        'reference'   => $mpesaCode,
        'description' => $ledgerDescription,
        'name'        => $name,
        'phone'       => $phone,
        'amount'      => $ledgerAmount,
        'category'    => $category,
        'status'      => 'verified',
        'notes'       => 'Contribution #' . $pledgeId,
    ]);
}

/* The pledge is saved either way, but the admin has to know when the money did
   not reach the ledger: otherwise the monthly totals quietly miss it. */
if ($ledgerAmount > 0 && in_array($ledgerResult, ['unavailable', 'skipped'], true)) {
    header("location: manage-pledges.php?success=true&ledger=failed");
    exit;
}

header("location: manage-pledges.php?success=true");
exit;
