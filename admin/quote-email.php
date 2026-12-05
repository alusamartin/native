<?php
/**
 * Email one quotation, invoice or receipt with its PDF attached.
 *
 * Sending never changes the document: a draft quote stays a draft, an invoice
 * stays unpaid. The send itself is written to the paper trail so the office can
 * see when the church was last given a copy.
 */
require_once __DIR__ . '/../includes/connect.php';
require_once __DIR__ . '/../includes/billing.php';
require_once __DIR__ . '/../includes/billing-email.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('location: quotes.php');
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header('location: quotes.php?error=' . urlencode('Your session expired. Try again.'));
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
$back = 'quote-view.php?id=' . $id;

if (!billing_ready($db)) {
    header('location: quotes.php?error=' . urlencode('The billing tables are not installed yet.'));
    exit;
}

$doc = billing_document_by_id($db, $id);
if (!$doc) {
    header('location: quotes.php?error=' . urlencode('That document was not found.'));
    exit;
}

$to = trim((string) ($_POST['email'] ?? ''));
if ($to === '') {
    $to = trim((string) $doc['contact_email']);
}
$note = substr(trim((string) ($_POST['note'] ?? '')), 0, 500);

$result = billing_email_document($db, $doc, $to, $note);
if (!$result['ok']) {
    header('location: ' . $back . '&error=' . urlencode('The email was not sent. ' . $result['error']));
    exit;
}

$by = (string) ($_SESSION['SESS_FIRST_NAME'] ?? '');
$recorded = billing_record_email($db, $id, $to, $result['subject'], $result['filename'], $by);

if (function_exists('admin_audit_log')) {
    admin_audit_log($db, [
        'action'      => 'billing.document_emailed',
        'entity_id'   => $id,
        'entity_label' => $doc['reference'] . ' — ' . $doc['church_name'],
        'summary'     => billing_type_label($doc['doc_type']) . ' ' . $doc['reference']
            . ' emailed to ' . $to . ' with ' . $result['filename'] . ' attached',
        'route'       => admin_audit_request_route(),
        'required_permission' => 'billing.quotes',
        'after'       => [
            'email'      => $to,
            'attachment' => $result['filename'],
        ],
    ]);
}

$notice = billing_type_label($doc['doc_type']) . ' ' . $doc['reference'] . ' emailed to ' . $to
    . ' with the PDF attached.';
if (!$recorded) {
    $notice .= ' The send could not be added to the paper trail.';
}

header('location: ' . $back . '&notice=' . urlencode($notice));
exit;
