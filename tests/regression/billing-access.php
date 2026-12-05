<?php
/**
 * Regression: billing pages are guarded, the two billing rights stay separate,
 * and every audit action the module writes is whitelisted.
 *
 * Run from the project root:
 *   php tests/regression/billing-access.php
 *
 * Runs inside one transaction and rolls it back, so it may be run repeatedly.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This regression test runs from the command line only.\n");
}

require_once __DIR__ . '/../../includes/db-runtime.php';
require_once __DIR__ . '/../../includes/admin-auth.php';
require_once __DIR__ . '/../../includes/billing.php';

$config = require __DIR__ . '/../../includes/db-config.php';
$db = new PDO(
    'mysql:host=' . $config['host'] . ';dbname=' . $config['database'] . ';charset=utf8mb4',
    $config['user'],
    $config['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$assertions = 0;
$check = function ($condition, $message) use (&$assertions) {
    $assertions++;
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }
};

/* ---------------------------------------------------------------------
 *  Every page in the module is mapped, and mapped to a real right
 * ------------------------------------------------------------------ */

$pages = [
    'quotes.php'               => 'billing.quotes',
    'quote-edit.php'           => 'billing.quotes',
    'save-quote.php'           => 'billing.quotes',
    'quote-view.php'           => 'billing.quotes',
    'quote-action.php'         => 'billing.quotes',
    'quote-email.php'          => 'billing.quotes',
    'billing-settings.php'     => 'billing.pricing',
    'save-billing-settings.php' => 'billing.pricing',
];

foreach ($pages as $file => $expected) {
    $check(admin_permission_for($file) === $expected, $file . ' must require ' . $expected);
    $check(!in_array($file, admin_public_pages(), true), $file . ' must never be public');
}

$rights = admin_permissions();
$check(isset($rights['billing.quotes']), 'billing.quotes must be a declared right');
$check(isset($rights['billing.pricing']), 'billing.pricing must be a declared right');
$check($rights['billing.quotes']['group'] === 'Client billing', 'billing.quotes belongs to Client billing');
$check($rights['billing.pricing']['group'] === 'Client billing', 'billing.pricing belongs to Client billing');

/* A role with only the quoting right must not be able to change prices. */
$quoteOnly = admin_role_permissions(['role_permissions' => json_encode(['billing.quotes'])]);
$check(in_array('billing.quotes', $quoteOnly, true), 'a quoting role keeps billing.quotes');
$check(!in_array('billing.pricing', $quoteOnly, true), 'a quoting role must not gain billing.pricing');

$priceOnly = admin_role_permissions(['role_permissions' => json_encode(['billing.pricing'])]);
$check(in_array('billing.pricing', $priceOnly, true), 'a pricing role keeps billing.pricing');
$check(!in_array('billing.quotes', $priceOnly, true), 'a pricing role must not gain billing.quotes');

/* ---------------------------------------------------------------------
 *  Every audit action the module writes is whitelisted
 * ------------------------------------------------------------------ */

$actions = admin_audit_actions();
foreach ([
    'billing.quote_created', 'billing.quote_updated', 'billing.quote_sent',
    'billing.quote_accepted', 'billing.quote_declined', 'billing.invoiced',
    'billing.receipt_issued', 'billing.document_voided', 'billing.credit_note_issued',
    'billing.document_emailed', 'billing.pricing_updated',
] as $action) {
    $check(isset($actions[$action]), $action . ' must be an allowed audit action');
    $check($actions[$action]['entity'] === 'quote', $action . ' must record against a quote');
}
$check(isset(admin_audit_entities()['quote']), 'the audit filter must offer Quotes & invoices');

/* ---------------------------------------------------------------------
 *  Package invariants
 * ------------------------------------------------------------------ */

$defaults = billing_tier_feature_defaults();
$order = ['foundation', 'growth', 'ministry_pro', 'multi_campus'];
for ($i = 1; $i < count($order); $i++) {
    $missing = array_diff($defaults[$order[$i - 1]], $defaults[$order[$i]]);
    $check(!$missing, 'package ' . $order[$i] . ' must cover everything in ' . $order[$i - 1]);
    $check(
        billing_recommend(0, $defaults[$order[$i]])['tier'] === $order[$i],
        'a package must be recommended for its own feature list: ' . $order[$i]
    );
}

$tiers = billing_default_tiers();
foreach ($tiers as $tier) {
    $check($tier['build_fee'] > 0 && $tier['monthly_fee'] > 0, $tier['tier_key'] . ' must be priced');
    $check(count(billing_tier_includes($tier)) >= 8, $tier['tier_key'] . ' must list its deliverables');
}

/* ---------------------------------------------------------------------
 *  Reference numbering and stored totals, inside a transaction
 * ------------------------------------------------------------------ */

try {
    $db->beginTransaction();

    $first = billing_next_reference($db, 'quote');
    $check((bool) preg_match('/^QTE-\d{4}-\d{4}$/', $first), 'a quote reference looks like QTE-2026-0001, got ' . $first);

    $db->prepare(
        "INSERT INTO billing_documents (doc_type, reference, status, church_name, created_at)
         VALUES ('quote', :ref, 'draft', 'Test Church', NOW())"
    )->execute([':ref' => $first]);

    $second = billing_next_reference($db, 'quote');
    $check($second !== $first, 'the next quote must get a different number');
    $check(
        (int) substr($second, -4) === (int) substr($first, -4) + 1,
        'numbering must increase by one: ' . $first . ' then ' . $second
    );
    $check(billing_next_reference($db, 'invoice') !== $first, 'invoices use their own series');

    $db->rollBack();
} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    throw $e;
}

/* A receipt reversal, a credit note and a void, all rolled back. */
try {
    $db->beginTransaction();
    $suffix = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));

    $db->prepare(
        "INSERT INTO billing_documents (doc_type, reference, status, church_name, total, amount_paid, issue_date, created_at)
         VALUES ('quote', :ref, 'paid', 'Correction Church', 1000, 1000, CURDATE(), NOW())"
    )->execute([':ref' => 'QTE-COR-' . $suffix]);
    $quoteId = (int) $db->lastInsertId();

    $db->prepare(
        "INSERT INTO billing_documents (doc_type, reference, parent_id, status, church_name, total, amount_paid, issue_date, created_at)
         VALUES ('invoice', :ref, :parent, 'paid', 'Correction Church', 1000, 1000, CURDATE(), NOW())"
    )->execute([':ref' => 'INV-COR-' . $suffix, ':parent' => $quoteId]);
    $invoiceId = (int) $db->lastInsertId();

    $db->prepare(
        "INSERT INTO billing_documents
            (doc_type, reference, parent_id, status, church_name, total, amount_paid, payment_method, paid_at, issue_date, created_at)
         VALUES ('receipt', :ref, :parent, 'paid', 'Correction Church', 1000, 1000, 'Cash', NOW(), CURDATE(), NOW())"
    )->execute([':ref' => 'RCT-COR-' . $suffix, ':parent' => $invoiceId]);
    $receiptId = (int) $db->lastInsertId();

    $invoice = billing_document_by_id($db, $invoiceId);
    $receipt = billing_document_by_id($db, $receiptId);

    $noReason = billing_void_document($db, $receipt, '   ', 'Regression Runner');
    $check($noReason['ok'] === false, 'a void must need a reason');

    $voided = billing_void_document($db, $receipt, 'Wrong payment method', 'Regression Runner');
    $check($voided['ok'] === true, 'a receipt must be voidable with a reason');
    $invoiceAfter = billing_document_by_id($db, $invoiceId);
    $check($invoiceAfter['status'] === 'invoiced', 'voiding a receipt must reopen the invoice');
    $check(abs((float) $invoiceAfter['amount_paid']) < 0.005, 'voiding a receipt must take its money off the invoice');
    $check(billing_status_label('void') === 'Void', 'void must have a status label');

    $tooMuch = billing_issue_credit_note($db, $invoiceAfter, 1200, 'Too much', 'Regression Runner');
    $check($tooMuch['ok'] === false, 'a credit cannot exceed the invoice total');

    $credit = billing_issue_credit_note($db, $invoiceAfter, 100, 'Goodwill correction', 'Regression Runner');
    $check($credit['ok'] === true, 'a credit note must be issued against an invoice');
    $check(strpos($credit['reference'], 'CRN-') === 0, 'credit notes use their own reference series: ' . $credit['reference']);
    $check(abs(billing_invoice_credits($db, $invoiceId) - 100) < 0.005, 'the live credit must reduce the invoice');
    $check(abs(billing_document_balance($db, $invoiceAfter) - 900) < 0.005, 'the invoice balance must subtract the credit');

    $creditDoc = billing_document_by_id($db, (int) $credit['id']);
    $check($creditDoc['status'] === 'issued', 'a credit note starts issued');
    $check(billing_type_label('credit_note') === 'Credit note', 'credit notes must have a type label');

    $voidCredit = billing_void_document($db, $creditDoc, 'Issued in error', 'Regression Runner');
    $check($voidCredit['ok'] === true, 'a wrong credit note must be voidable');
    $check(abs(billing_invoice_credits($db, $invoiceId)) < 0.005, 'voiding the credit must restore the balance');

    $voidInvoice = billing_void_document($db, billing_document_by_id($db, $invoiceId), 'Wrong amount', 'Regression Runner');
    $check($voidInvoice['ok'] === true, 'an unpaid, unreceipted invoice must be voidable');
    $check(billing_document_by_id($db, $invoiceId)['status'] === 'void', 'the voided invoice must keep its row');
    $check(billing_document_by_id($db, $quoteId)['status'] === 'accepted', 'voiding the invoice must return its quote to accepted');

    $db->rollBack();
} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    throw $e;
}

/* A quote paid on acceptance must become a paid invoice with its receipt. */
try {
    $db->beginTransaction();
    $suffix = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));

    $db->prepare(
        "INSERT INTO billing_documents
            (doc_type, reference, status, church_name, subtotal, total, amount_paid, issue_date, created_at)
         VALUES ('quote', :ref, 'paid', 'Paid On Acceptance Church', 1000, 1000, 1000, CURDATE(), NOW())"
    )->execute([':ref' => 'QTE-POA-' . $suffix]);
    $poaQuoteId = (int) $db->lastInsertId();

    $db->prepare(
        "INSERT INTO billing_documents
            (doc_type, reference, parent_id, status, church_name, subtotal, total, amount_paid, payment_method, paid_at, issue_date, created_at)
         VALUES ('receipt', :ref, :parent, 'paid', 'Paid On Acceptance Church', 1000, 1000, 1000, 'M-Pesa paybill', NOW(), CURDATE(), NOW())"
    )->execute([':ref' => 'RCT-POA-' . $suffix, ':parent' => $poaQuoteId]);
    $poaReceiptId = (int) $db->lastInsertId();

    $converted = billing_convert_quote_to_invoice($db, billing_document_by_id($db, $poaQuoteId), 'Regression Runner');
    $check($converted['ok'] === true, 'a paid quote must become an invoice');
    $check($converted['carried'] === 1, 'the paid receipt must be carried across');

    $poaInvoice = billing_document_by_id($db, (int) $converted['id']);
    $check($poaInvoice['status'] === 'paid', 'the carried invoice must start paid');
    $check(abs((float) $poaInvoice['amount_paid'] - 1000) < 0.005, 'the carried invoice must keep the paid amount');
    $check((int) $poaInvoice['parent_id'] === $poaQuoteId, 'the invoice must point back at its quote');

    $poaReceipt = billing_document_by_id($db, $poaReceiptId);
    $check((int) $poaReceipt['parent_id'] === (int) $converted['id'], 'the receipt must move to the tax invoice');
    $poaQuote = billing_document_by_id($db, $poaQuoteId);
    $check($poaQuote['status'] === 'invoiced', 'the paid quote must become invoiced after conversion');
    $check(abs((float) $poaQuote['amount_paid'] - 1000) < 0.005, 'the quote must keep its paid history');

    $again = billing_convert_quote_to_invoice($db, $poaQuote, 'Regression Runner');
    $check($again['ok'] === false, 'a quote must not be invoiced twice');

    $db->prepare(
        "INSERT INTO billing_documents
            (doc_type, reference, status, church_name, subtotal, total, amount_paid, issue_date, created_at)
         VALUES ('quote', :ref, 'paid', 'No Receipt Church', 500, 500, 500, CURDATE(), NOW())"
    )->execute([':ref' => 'QTE-NRC-' . $suffix]);
    $noReceiptQuoteId = (int) $db->lastInsertId();
    $noReceipt = billing_convert_quote_to_invoice($db, billing_document_by_id($db, $noReceiptQuoteId), 'Regression Runner');
    $check($noReceipt['ok'] === false, 'a paid quote without its receipt must not silently produce a paid invoice');

    $db->prepare(
        "INSERT INTO billing_documents
            (doc_type, reference, status, church_name, subtotal, total, amount_paid, issue_date, created_at)
         VALUES ('quote', :ref, 'paid', 'Already Invoiced Church', 300, 300, 300, CURDATE(), NOW())"
    )->execute([':ref' => 'QTE-DUP-' . $suffix]);
    $duplicateQuoteId = (int) $db->lastInsertId();
    $db->prepare(
        "INSERT INTO billing_documents
            (doc_type, reference, parent_id, status, church_name, subtotal, total, amount_paid, issue_date, created_at)
         VALUES ('invoice', :ref, :parent, 'paid', 'Already Invoiced Church', 300, 300, 300, CURDATE(), NOW())"
    )->execute([':ref' => 'INV-DUP-' . $suffix, ':parent' => $duplicateQuoteId]);
    $duplicate = billing_convert_quote_to_invoice($db, billing_document_by_id($db, $duplicateQuoteId), 'Regression Runner');
    $check($duplicate['ok'] === false, 'a quote with a live invoice must not produce a second invoice');

    $db->rollBack();
} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    throw $e;
}

/* The ordinary accepted-quote conversion still creates an open invoice. */
try {
    $db->beginTransaction();
    $suffix = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
    $db->prepare(
        "INSERT INTO billing_documents
            (doc_type, reference, status, church_name, subtotal, total, amount_paid, issue_date, created_at)
         VALUES ('quote', :ref, 'accepted', 'Accepted Church', 750, 750, 0, CURDATE(), NOW())"
    )->execute([':ref' => 'QTE-ACC-' . $suffix]);
    $acceptedQuoteId = (int) $db->lastInsertId();

    $accepted = billing_convert_quote_to_invoice($db, billing_document_by_id($db, $acceptedQuoteId), 'Regression Runner');
    $check($accepted['ok'] === true, 'an accepted quote must still become an invoice');
    $check($accepted['status'] === 'invoiced', 'an unpaid converted invoice must stay invoiced');
    $check($accepted['carried'] === 0, 'an accepted quote has no receipt to carry');
    $acceptedInvoice = billing_document_by_id($db, (int) $accepted['id']);
    $check(abs((float) $acceptedInvoice['amount_paid']) < 0.005, 'an accepted quote must not create a paid invoice');
    $check(billing_document_by_id($db, $acceptedQuoteId)['status'] === 'invoiced', 'the accepted quote must become invoiced');

    $db->rollBack();
} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    throw $e;
}

/* A stored document's total must still equal its own arithmetic. */
$docs = $db->query("SELECT * FROM billing_documents WHERE total > 0")->fetchAll();
$check(count($docs) > 0, 'there is at least one priced document to check');
foreach ($docs as $doc) {
    $expected = round((float) $doc['subtotal'] - (float) $doc['discount_amount']
        + (float) $doc['vat_amount'], 2);
    $check(
        abs($expected - (float) $doc['total']) < 0.005,
        $doc['reference'] . ' total must equal subtotal - discount + VAT'
    );

    $items = billing_document_items($db, (int) $doc['id']);
    $check(count($items) > 0, $doc['reference'] . ' must keep its lines');
    $buildLines = 0.0;
    $careLines = 0.0;
    foreach ($items as $item) {
        if ($item['kind'] === 'maintenance') {
            $careLines += (float) $item['unit_price'];
        } elseif (in_array($item['kind'], ['build', 'addon', 'payment', 'credit'], true)) {
            $buildLines += (float) $item['amount'];
        }
    }
    $check(
        abs($buildLines - (float) $doc['subtotal']) < 0.005,
        $doc['reference'] . ' lines must add up to the subtotal'
    );
    $check(
        abs($careLines - (float) $doc['maintenance_fee']) < 0.005,
        $doc['reference'] . ' care plan must match its line'
    );

    /* Every conversion keeps a pointer back to what it came from. */
    if ($doc['doc_type'] !== 'quote') {
        $check((int) $doc['parent_id'] > 0, $doc['reference'] . ' must point at its parent document');
    }
}

echo "OK: {$assertions} assertions; billing access, numbering and totals verified.\n";
