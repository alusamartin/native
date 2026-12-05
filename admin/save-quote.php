<?php
/**
 * Save a quote (new or draft).
 *
 * Every figure is recomputed here from the tier and add-on keys; the browser's
 * running total is only a preview. A sent quote is never touched: once the
 * church has the document, changing it would change what they were offered.
 */
require_once __DIR__ . '/../includes/connect.php';
require_once __DIR__ . '/../includes/billing.php';

if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header('location: sign-in.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('location: quotes.php');
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
            header('location: quotes.php?error=' . urlencode('Your session expired. Try again.'));
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
$back = 'quote-edit.php' . ($id > 0 ? '?id=' . $id . '&' : '?');

$churchName = trim((string) ($_POST['church_name'] ?? ''));
if ($churchName === '') {
    header('location: ' . $back . 'error=' . urlencode('Give the quote a church name.'));
    exit;
}

$tierKey = trim((string) ($_POST['tier_key'] ?? ''));
$tier = billing_tier_by_key($db, $tierKey);
if (!$tier) {
    header('location: ' . $back . 'error=' . urlencode('Choose one of the four packages.'));
    exit;
}

$featureKeys = billing_clean_features($_POST['features'] ?? []);
$addonMap = billing_addon_map($db);
$addonKeys = [];
foreach ((array) ($_POST['addons'] ?? []) as $key) {
    $key = trim((string) $key);
    if (isset($addonMap[$key]) && !in_array($key, $addonKeys, true)) {
        $addonKeys[] = $key;
    }
}

$size      = max(0, (int) ($_POST['congregation_size'] ?? 0));
$giving    = max(0, billing_number($_POST['monthly_giving'] ?? 0));
$discount  = max(0, billing_number($_POST['discount_amount'] ?? 0));
$vatRate   = min(30, max(0, billing_number($_POST['vat_rate'] ?? 0)));
$months    = min(60, max(1, (int) ($_POST['maintenance_months'] ?? 12)));
$issueDate = trim((string) ($_POST['issue_date'] ?? ''));
$validUntil = trim((string) ($_POST['valid_until'] ?? ''));

$isDate = function ($value) {
    return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $value);
};
if (!$isDate($issueDate)) {
    $issueDate = date('Y-m-d');
}
if (!$isDate($validUntil)) {
    $validUntil = date('Y-m-d', strtotime($issueDate . ' +30 days'));
}

$settings = billing_settings_row($db);

/* Lines, priced from the catalogue rather than from the form. */
$items = [];
$items[] = [
    'kind'        => 'build',
    'item_key'    => $tier['tier_key'],
    'label'       => $tier['name'] . ' — church website build',
    'detail'      => $tier['audience'],
    'qty'         => 1,
    'unit_price'  => (float) $tier['build_fee'],
    'amount'      => (float) $tier['build_fee'],
    'monthly_fee' => 0,
    'sort_order'  => 0,
];

$monthlyFee = (float) $tier['monthly_fee'];
$sort = 1;
foreach ($addonKeys as $key) {
    $addon = $addonMap[$key];
    $items[] = [
        'kind'        => 'addon',
        'item_key'    => $key,
        'label'       => $addon['label'],
        'detail'      => (string) $addon['help'],
        'qty'         => 1,
        'unit_price'  => (float) $addon['price'],
        'amount'      => (float) $addon['price'],
        'monthly_fee' => (float) ($addon['monthly_fee'] ?? 0),
        'sort_order'  => $sort++,
    ];
    $monthlyFee += (float) ($addon['monthly_fee'] ?? 0);
}

$items[] = [
    'kind'        => 'maintenance',
    'item_key'    => 'care_' . $months,
    'label'       => 'Care plan — ' . $months . ' month' . ($months === 1 ? '' : 's'),
    'detail'      => 'Hosting, SSL, backups, security updates and support',
    'qty'         => $months,
    'unit_price'  => round($monthlyFee, 2),
    'amount'      => round($monthlyFee, 2),
    'monthly_fee' => round($monthlyFee, 2),
    'sort_order'  => 99,
];

$totals = billing_totals($items, $discount, $vatRate, (float) $settings['deposit_percent'], $months);

$fields = [
    'church_name'       => $churchName,
    'contact_name'      => trim((string) ($_POST['contact_name'] ?? '')),
    'contact_email'     => trim((string) ($_POST['contact_email'] ?? '')),
    'contact_phone'     => trim((string) ($_POST['contact_phone'] ?? '')),
    'church_location'   => trim((string) ($_POST['church_location'] ?? '')),
    'congregation_size' => $size,
    'monthly_giving'    => $giving,
    'tier_key'          => (string) $tier['tier_key'],
    'tier_name'         => (string) $tier['name'],
    'complexity_score'  => billing_feature_points($featureKeys),
    'features'          => implode(',', $featureKeys),
    'build_fee'         => (float) $tier['build_fee'],
    'maintenance_fee'   => round($monthlyFee, 2),
    'maintenance_months' => $months,
    'subtotal'          => $totals['subtotal'],
    'discount_amount'   => $totals['discount'],
    'vat_rate'          => $vatRate,
    'vat_amount'        => $totals['vat'],
    'total'             => $totals['total'],
    'deposit_amount'    => $totals['deposit'],
    'issue_date'        => $issueDate,
    'valid_until'       => $validUntil,
    'notes'             => trim((string) ($_POST['notes'] ?? '')),
    'terms'             => trim((string) ($_POST['terms'] ?? '')),
];

try {
    $db->beginTransaction();

    if ($id > 0) {
        $existing = billing_document_by_id($db, $id);
        if (!$existing || $existing['doc_type'] !== 'quote') {
            $db->rollBack();
            header('location: quotes.php?error=' . urlencode('That quote no longer exists.'));
            exit;
        }
        if ($existing['status'] !== 'draft') {
            $db->rollBack();
            header('location: quote-view.php?id=' . $id . '&error=' . urlencode('A sent quote cannot be edited. Duplicate it instead.'));
            exit;
        }

        $set = [];
        $params = [':id' => $id];
        foreach ($fields as $column => $value) {
            $set[] = $column . ' = :' . $column;
            $params[':' . $column] = $value;
        }
        $set[] = 'updated_at = NOW()';
        $stmt = $db->prepare('UPDATE billing_documents SET ' . implode(', ', $set) . ' WHERE id = :id');
        $stmt->execute($params);

        $db->prepare('DELETE FROM billing_document_items WHERE document_id = :id')->execute([':id' => $id]);
        $reference = (string) $existing['reference'];
        $action = 'billing.quote_updated';
    } else {
        $reference = billing_next_reference($db, 'quote');
        $columns = array_keys($fields);
        $columns[] = 'doc_type';
        $columns[] = 'reference';
        $columns[] = 'status';
        $columns[] = 'created_by';
        $columns[] = 'created_at';

        $params = [];
        foreach ($fields as $column => $value) {
            $params[':' . $column] = $value;
        }
        $params[':doc_type'] = 'quote';
        $params[':reference'] = $reference;
        $params[':status'] = 'draft';
        $params[':created_by'] = substr((string) $_SESSION['SESS_FIRST_NAME'], 0, 100);
        $params[':created_at'] = date('Y-m-d H:i:s');

        $stmt = $db->prepare(
            'INSERT INTO billing_documents (' . implode(', ', $columns) . ')
             VALUES (:' . implode(', :', $columns) . ')'
        );
        $stmt->execute($params);
        $id = (int) $db->lastInsertId();
        $action = 'billing.quote_created';
    }

    $itemStmt = $db->prepare(
        'INSERT INTO billing_document_items
            (document_id, kind, item_key, label, detail, qty, unit_price, amount, monthly_fee, sort_order)
         VALUES (:document_id, :kind, :item_key, :label, :detail, :qty, :unit_price, :amount, :monthly_fee, :sort_order)'
    );
    foreach ($items as $item) {
        $itemStmt->execute([
            ':document_id' => $id,
            ':kind'        => $item['kind'],
            ':item_key'    => $item['item_key'],
            ':label'       => $item['label'],
            ':detail'      => substr((string) $item['detail'], 0, 255),
            ':qty'         => $item['qty'],
            ':unit_price'  => $item['unit_price'],
            ':amount'      => $item['amount'],
            ':monthly_fee' => $item['monthly_fee'],
            ':sort_order'  => $item['sort_order'],
        ]);
    }

    $db->commit();
} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    header('location: ' . $back . 'error=' . urlencode('The quote could not be saved. ' . $e->getMessage()));
    exit;
}

/* The accountability log is a record, not a gate: the quote is already saved. */
if (function_exists('admin_audit_log')) {
    admin_audit_log($db, [
        'action'      => $action,
        'entity_id'   => $id,
        'entity_label' => $reference . ' — ' . $churchName,
        'summary'     => ($action === 'billing.quote_created' ? 'Quotation created for ' : 'Quotation updated for ')
            . $churchName . ' — ' . $tier['name'] . ', KES ' . number_format($totals['total'], 2),
        'route'       => admin_audit_request_route(),
        'required_permission' => 'billing.quotes',
        'after'       => [
            'reference' => $reference,
            'tier'      => $tier['tier_key'],
            'total'     => $totals['total'],
            'monthly'   => $monthlyFee,
        ],
    ]);
}

header('location: quote-view.php?id=' . $id . '&saved=1');
exit;
