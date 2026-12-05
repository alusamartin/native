<?php
/**
 * Donation / Pledge Form Handler
 * CSRF-protected, uses PDO exclusively.
 */
include __DIR__ . '/../includes/connect.php';
include __DIR__ . '/../includes/church-functions.php';

$redirectUrl = 'donate.php';

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        header('Location: ../' . $redirectUrl . '?error=1'); exit;
}

$name         = trim($_POST['name'] ?? '');
$phone        = trim($_POST['phone'] ?? '');
$email        = trim($_POST['email'] ?? '');
$amount       = str_replace(',', '', trim($_POST['amount'] ?? ''));
$type         = ($_POST['type'] ?? 'pledge') === 'direct_cash' ? 'direct_cash' : 'pledge';
$category     = trim($_POST['category'] ?? 'Other');
$paymentMethod = trim($_POST['payment_method'] ?? '');
$mpesaCode    = trim($_POST['mpesa_code'] ?? '');
$notes        = trim($_POST['notes'] ?? '');
$isRecurring  = isset($_POST['is_recurring']) ? 1 : 0;
$recurrence   = trim($_POST['recurrence'] ?? '');
$allowedRec   = ['weekly', 'monthly', ''];
if (!in_array($recurrence, $allowedRec)) $recurrence = '';
if (!$isRecurring) $recurrence = '';

$allowedCategories = ['Tithe', 'Offering', 'Seed', 'First-Fruits', 'Sacrifice', 'Thanksgiving',
    'Building Fund', 'Missions', 'Welfare', 'Youth & Children', 'Other'];
if (!in_array($category, $allowedCategories)) {
    $category = 'Other';
}

$allowedMethods = ['mpesa', 'bank', 'cash', 'till', 'paybill', ''];
if (!in_array($paymentMethod, $allowedMethods)) {
    $paymentMethod = '';
}

$status = $type === 'direct_cash' ? 'fulfilled' : 'pledged';

if ($name === '' || $phone === '' || $amount === '' || !is_numeric($amount) || $amount <= 0) {
        header('Location: ../' . $redirectUrl . '?error=1'); exit;
}

$q = $db->prepare(
    "INSERT INTO pledges (name, phone, email, amount, type, category, payment_method, status, notes, mpesa_code, date)
     VALUES (:name, :phone, :email, :amount, :type, :category, :payment_method, :status, :notes, :mpesa_code, CURDATE())"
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
    ':notes'          => $notes,
    ':mpesa_code'     => $mpesaCode,
]);
$pledgeId = (int)$db->lastInsertId();

// Receipt ref + recurring flags (guarded: columns ensured by church-functions above)
$receipt = church_receipt_ref();
try {
    $db->prepare("UPDATE pledges SET receipt_ref=:r, is_recurring=:ir, recurrence=:re WHERE id=:id")
       ->execute([':r' => $receipt, ':ir' => $isRecurring, ':re' => $recurrence, ':id' => $pledgeId]);
} catch (Exception $e) { $receipt = ''; }

/* Money the giver has already sent (direct cash, M-Pesa, bank) is real money,
   so it goes into the giving ledger beside the imported statements. It is left
   "unreviewed" because the office checks it against the statement or receipt,
   and a generic narration is never used to match it. A pledge stays a promise
   until the office confirms it in the admin panel. */
if ($status === 'fulfilled' && $pledgeId > 0) {
    require_once __DIR__ . '/../includes/giving-entry.php';
    list($ledgerSource, $ledgerChannel) = giving_entry_channel($paymentMethod);
    giving_entry_record($db, [
        'pledge_id'   => $pledgeId,
        'key'         => 'web|' . $pledgeId,
        'source'      => $ledgerSource,
        'channel'     => $ledgerChannel,
        'date'        => date('Y-m-d H:i:s'),
        'reference'   => $mpesaCode,
        'description' => 'Gave online - ' . giving_entry_method_label($paymentMethod),
        'name'        => $name,
        'phone'       => $phone,
        'amount'      => $amount,
        'category'    => $category,
        'status'      => 'unreviewed',
        'notes'       => 'Pledge #' . $pledgeId . ' from the website',
    ]);
}

header('Location: ../' . $redirectUrl . '?success=1' . ($receipt !== '' ? '&receipt=' . urlencode($receipt) : ''));
exit;
