<?php
/**
 * Save the price list, extras and payment terms.
 *
 * Package keys and add-on keys are never renamed: a quote points at the key it
 * was priced from, so changing the key would orphan old documents.
 */
require_once __DIR__ . '/../includes/connect.php';
require_once __DIR__ . '/../includes/billing.php';

if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header('location: sign-in.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('location: billing-settings.php');
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header('location: billing-settings.php?error=' . urlencode('Your session expired. Try again.'));
    exit;
}

$text = function ($key, $max, array $source) {
    return substr(trim((string) ($source[$key] ?? '')), 0, $max);
};
$currency = $text('currency', 8, $_POST);

try {
    $db->beginTransaction();

    $db->prepare(
        "UPDATE billing_settings SET
            issuer_name = :issuer_name, issuer_tagline = :issuer_tagline,
            issuer_email = :issuer_email, issuer_phone = :issuer_phone,
            issuer_address = :issuer_address, currency = :currency,
            vat_rate = :vat_rate, deposit_percent = :deposit_percent,
            validity_days = :validity_days, quote_terms = :quote_terms,
            invoice_terms = :invoice_terms, receipt_note = :receipt_note,
            updated_at = NOW()
         WHERE id = 1"
    )->execute([
        ':issuer_name'    => $text('issuer_name', 120, $_POST),
        ':issuer_tagline' => $text('issuer_tagline', 190, $_POST),
        ':issuer_email'   => $text('issuer_email', 190, $_POST),
        ':issuer_phone'   => $text('issuer_phone', 40, $_POST),
        ':issuer_address' => $text('issuer_address', 255, $_POST),
        ':currency'       => $currency !== '' ? $currency : 'KES',
        ':vat_rate'       => min(30, max(0, billing_number($_POST['vat_rate'] ?? 0))),
        ':deposit_percent' => min(100, max(0, billing_number($_POST['deposit_percent'] ?? 50))),
        ':validity_days'  => min(365, max(1, (int) ($_POST['validity_days'] ?? 30))),
        ':quote_terms'    => trim((string) ($_POST['quote_terms'] ?? '')),
        ':invoice_terms'  => trim((string) ($_POST['invoice_terms'] ?? '')),
        ':receipt_note'   => trim((string) ($_POST['receipt_note'] ?? '')),
    ]);

    $tierStmt = $db->prepare(
        "UPDATE billing_tiers SET
            name = :name, tagline = :tagline, audience = :audience,
            build_fee = :build_fee, monthly_fee = :monthly_fee,
            includes = :includes, is_active = :is_active
         WHERE tier_key = :tier_key"
    );
    foreach ((array) ($_POST['tiers'] ?? []) as $key => $row) {
        $key = substr(trim((string) $key), 0, 40);
        if ($key === '' || !is_array($row)) {
            continue;
        }
        $name = $text('name', 80, $row);
        $tierStmt->execute([
            ':name'        => $name !== '' ? $name : ucfirst($key),
            ':tagline'     => $text('tagline', 190, $row),
            ':audience'    => $text('audience', 190, $row),
            ':build_fee'   => max(0, billing_number($row['build_fee'] ?? 0)),
            ':monthly_fee' => max(0, billing_number($row['monthly_fee'] ?? 0)),
            ':includes'    => trim((string) ($row['includes'] ?? '')),
            ':is_active'   => !empty($row['is_active']) ? 1 : 0,
            ':tier_key'    => $key,
        ]);
    }

    $addonStmt = $db->prepare(
        "UPDATE billing_addons SET
            label = :label, price = :price, monthly_fee = :monthly_fee,
            help = :help, is_active = :is_active
         WHERE addon_key = :addon_key"
    );
    foreach ((array) ($_POST['addons'] ?? []) as $key => $row) {
        $key = substr(trim((string) $key), 0, 40);
        if ($key === '' || !is_array($row)) {
            continue;
        }
        $label = $text('label', 120, $row);
        $addonStmt->execute([
            ':label'       => $label !== '' ? $label : ucfirst($key),
            ':price'       => max(0, billing_number($row['price'] ?? 0)),
            ':monthly_fee' => max(0, billing_number($row['monthly_fee'] ?? 0)),
            ':help'        => $text('help', 255, $row),
            ':is_active'   => !empty($row['is_active']) ? 1 : 0,
            ':addon_key'   => $key,
        ]);
    }

    $db->commit();
} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    header('location: billing-settings.php?error=' . urlencode('The price list could not be saved: ' . $e->getMessage()));
    exit;
}

if (function_exists('admin_audit_log')) {
    admin_audit_log($db, [
        'action'      => 'billing.pricing_updated',
        'entity_id'   => 1,
        'entity_label' => 'Billing price list',
        'summary'     => 'Package prices, extras or payment terms changed',
        'route'       => admin_audit_request_route(),
        'required_permission' => 'billing.pricing',
        'after'       => [
            'vat_rate'        => (float) ($_POST['vat_rate'] ?? 0),
            'deposit_percent' => (float) ($_POST['deposit_percent'] ?? 0),
        ],
    ]);
}

header('location: billing-settings.php?saved=1');
exit;
