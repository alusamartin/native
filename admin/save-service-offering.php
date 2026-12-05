<?php
/**
 * Save a service offering sheet.
 *
 * Recomputes the cash count from the denominations the browser sent, posts one
 * aggregate offering line to the giving ledger, and keeps the M-Pesa and till
 * totals on that line's notes for reconciliation. Saving the same service again
 * updates its line instead of adding a duplicate. POST only, CSRF protected.
 */
include '../includes/connect.php';
require_once '../includes/giving-entry.php';

$back = 'service-offering.php';

if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: sign-in.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("location: $back");
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location: $back?error=" . urlencode('Your session expired. Please try again.'));
    exit;
}

$denominations = [1000, 500, 200, 100, 50, 40, 20, 10, 5, 1];
$services = [
    '1'       => ['label' => '1st service',      'slug' => 'S1'],
    '2'       => ['label' => '2nd service',      'slug' => 'S2'],
    'mid'     => ['label' => 'Midweek service',   'slug' => 'MID'],
    'special' => ['label' => 'Special service',   'slug' => 'SP'],
    'other'   => ['label' => 'Other service',     'slug' => 'OTH'],
];

$date = trim($_POST['date'] ?? '');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || strtotime($date) === false || strtotime($date) > strtotime('+1 day')) {
    header("location: $back?error=" . urlencode('Choose the date of the service.'));
    exit;
}

$service = (string) ($_POST['service'] ?? '1');
if (!isset($services[$service])) {
    $service = '1';
}

$counts = is_array($_POST['count'] ?? null) ? $_POST['count'] : [];
$cash = 0.0;
$parts = [];
foreach ($denominations as $denom) {
    $n = isset($counts[$denom]) ? (int) $counts[$denom] : 0;
    $n = max(0, min(9999, $n));
    if ($n > 0) {
        $cash += $denom * $n;
        $parts[] = number_format($denom) . ' x ' . $n;
    }
}

$mpesa = (float) str_replace([',', ' '], '', trim((string) ($_POST['mpesa'] ?? '0')));
$till  = (float) str_replace([',', ' '], '', trim((string) ($_POST['till'] ?? '0')));
$mpesa = max(0.0, round($mpesa, 2));
$till  = max(0.0, round($till, 2));
$cash  = round($cash, 2);

if ($cash <= 0) {
    header("location: $back?error=" . urlencode(
        'Enter the cash count first. The ledger line is the cash offering; M-Pesa and till money reaches the ledger through the statement import.'
    ));
    exit;
}

if (!giving_entry_ready($db)) {
    header("location: $back?error=" . urlencode('The giving ledger is not installed yet. Run database/giving-schema.sql first.'));
    exit;
}

$reference   = 'SVC-' . str_replace('-', '', $date) . '-' . $services[$service]['slug'];
$description = 'Service offering - ' . $services[$service]['label'];
$countedBy   = substr(trim((string) ($_POST['counted_by'] ?? '')), 0, 80);
$extra       = substr(trim((string) ($_POST['notes'] ?? '')), 0, 60);

$serviceTotal = $cash + $mpesa + $till;
$notes = 'Cash: ' . ($parts ? implode(', ', $parts) : '0');
if ($mpesa > 0 || $till > 0) {
    $notes .= ' | M-Pesa ' . number_format($mpesa, 2, '.', '') . ' | Till ' . number_format($till, 2, '.', '');
    $notes .= ' | Service total ' . number_format($serviceTotal, 2, '.', '');
} else {
    $notes .= ' | No M-Pesa or till declared';
}
if ($countedBy !== '') {
    $notes .= ' | Counted by ' . $countedBy;
}
if ($extra !== '') {
    $notes .= ' | ' . $extra;
}
$notes = substr($notes, 0, 255);

$txnDate = $date . ' 00:00:00';
$money = number_format($cash, 2, '.', '');

try {
    $find = $db->prepare(
        "SELECT id, amount, notes FROM giving_transactions
         WHERE reference = :ref AND direction = 'in'
         ORDER BY id LIMIT 1"
    );
    $find->execute([':ref' => $reference]);
    $existing = $find->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    header("location: $back?error=" . urlencode('The ledger could not be read. Please try again.'));
    exit;
}

if ($existing) {
    // Same service, same figures: nothing to do, and no second line.
    if (abs((float) $existing['amount'] - $cash) < 0.005 && (string) $existing['notes'] === $notes) {
        header("location: $back?updated=1&cash=" . urlencode($money));
        exit;
    }

    try {
        $update = $db->prepare(
            "UPDATE giving_transactions
             SET amount = :amount, notes = :notes, description = :description,
                 txn_date = :date, category = 'Offering', source = 'cash', channel = 'cash',
                 status = 'unreviewed', fingerprint = :fingerprint
             WHERE id = :id"
        );
        $update->execute([
            ':amount'      => $money,
            ':notes'       => $notes,
            ':description' => $description,
            ':date'        => $txnDate,
            ':fingerprint' => hash('sha256', 'manual|service|' . $reference . '|' . $money),
            ':id'          => (int) $existing['id'],
        ]);

        giving_audit_log(
            $db,
            (int) $existing['id'],
            'edited',
            'Service offering corrected',
            $cash,
            'Cash ' . number_format((float) $existing['amount'], 2, '.', '') . ' â†’ ' . $money
                . '; M-Pesa ' . number_format($mpesa, 2, '.', '') . '; till ' . number_format($till, 2, '.', '')
        );
        header("location: $back?updated=1&cash=" . urlencode($money) . "&total=" . urlencode(number_format($serviceTotal, 2, '.', '')) . "&mobile=" . urlencode(number_format($mpesa + $till, 2, '.', '')));
        exit;
    } catch (Exception $e) {
        header("location: $back?error=" . urlencode('The offering could not be updated. Please try again.'));
        exit;
    }
}

$result = giving_entry_record($db, [
    'key'         => 'service|' . $reference,
    'source'      => 'cash',
    'channel'     => 'cash',
    'date'        => $txnDate,
    'reference'   => $reference,
    'description' => $description,
    'name'        => $countedBy,
    'amount'      => $cash,
    'category'    => 'Offering',
    'status'      => 'unreviewed',
    'notes'       => $notes,
]);

if ($result === 'saved') {
    header("location: $back?saved=1&cash=" . urlencode($money) . "&total=" . urlencode(number_format($serviceTotal, 2, '.', '')) . "&mobile=" . urlencode(number_format($mpesa + $till, 2, '.', '')));
    exit;
}
if ($result === 'already') {
    header("location: $back?updated=1&cash=" . urlencode($money));
    exit;
}

header("location: $back?error=" . urlencode('The offering could not be saved. The ledger is unavailable.'));
exit;
