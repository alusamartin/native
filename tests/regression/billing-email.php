<?php
/**
 * The emailed document: PDF structure, MIME attachment shape and the
 * paper-trail row.
 *
 * No message is sent — that needs a live SMTP server. Everything here is the
 * part that can break silently: an unreadable PDF, a broken MIME envelope, or
 * a send that never reaches the trail.
 *
 *   php tests/regression/billing-email.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This regression test runs from the command line only.\n");
}

require_once __DIR__ . '/../../includes/db-runtime.php';
require_once __DIR__ . '/../../includes/billing-email.php';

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

echo "Billing email\n";

$doc = $db->query("SELECT * FROM billing_documents ORDER BY id LIMIT 1")->fetch();
$check($doc !== false, 'there must be a document to render');

/* ---------------------------------------------------------------------
 *  PDF
 * ------------------------------------------------------------------ */

$pdf = billing_document_pdf($db, $doc);
$check(strncmp($pdf, '%PDF-1.4', 8) === 0, 'the file must start with a PDF header');
$check(substr(rtrim($pdf), -5) === '%%EOF', 'the file must end with %%EOF');
$check(strpos($pdf, '/BaseFont /Helvetica') !== false, 'the standard font must be declared');
$check(strpos($pdf, (string) $doc['reference']) !== false, 'the reference must be printed');
$check(strpos($pdf, (string) $doc['church_name']) !== false, 'the church name must be printed');
$check(strlen($pdf) > 2000, 'the PDF must contain a laid-out page');

$check(preg_match('/startxref\s+(\d+)/', $pdf, $m) === 1, 'startxref must be present');
$check(
    isset($m[1]) && substr($pdf, (int) $m[1], 4) === 'xref',
    'startxref must point at the cross-reference table'
);
$check(
    preg_match('/\/Type \/Page\b/', $pdf) === 1,
    'the PDF must contain a page object'
);

/* A long note must flow onto another page instead of running off the sheet. */
$longDoc = $doc;
$longDoc['notes'] = str_repeat('A long note about the timeline, the content and the launch. ', 120);
$longPdf = billing_document_pdf($db, $longDoc);
$check(preg_match('/\/Count (\d+)/', $longPdf, $pages) === 1, 'the page tree must declare a count');
$check((int) ($pages[1] ?? 0) >= 2, 'a long document must break onto a second page');

/* ---------------------------------------------------------------------
 *  Covering message
 * ------------------------------------------------------------------ */

$issuer = billing_issuer($db, billing_settings_row($db));
$filename = billing_email_filename($doc);
$check(preg_match('/^[A-Za-z0-9._-]+\.pdf$/', $filename) === 1, 'the attachment name must be safe: ' . $filename);
$check(strpos($filename, $doc['reference']) === 0, 'the attachment must be named after the document');

$subject = billing_email_subject($doc);
$check(strpos($subject, $doc['reference']) !== false, 'the subject must name the document');
$check(strpos($subject, $doc['church_name']) !== false, 'the subject must name the church');
$check(strpbrk($subject, "\r\n") === false, 'the subject must be a single line');

$body = billing_email_body($doc, $issuer, 'Here is the copy we discussed.');
$check(strpos($body, $doc['church_name']) !== false, 'the body must greet the church');
$check(strpos($body, $doc['reference']) !== false, 'the body must name the document');
$check(strpos($body, billing_kes($doc['total'])) !== false, 'the body must state the total');
$check(strpos($body, 'Here is the copy we discussed.') !== false, 'the note must be carried through');
$check(strpos(billing_email_body($doc, $issuer), 'Here is the copy') === false, 'no note means no note line');

/* ---------------------------------------------------------------------
 *  MIME envelope
 * ------------------------------------------------------------------ */

$attachment = '%PDF-1.4 test attachment';
$mime = newsletter_mime_with_attachment(
    'office@example.com',
    'church@example.com',
    'Quotation ' . $doc['reference'],
    "Dear church,\n\nAttached.",
    $filename,
    $attachment,
    'billing-test-boundary'
);
$check(strpos($mime, 'Content-Type: multipart/mixed; boundary="billing-test-boundary"') !== false, 'the message must be multipart/mixed');
$check(strpos($mime, 'Content-Type: application/pdf; name="' . $filename . '"') !== false, 'the PDF part must declare its type');
$check(strpos($mime, 'Content-Disposition: attachment; filename="' . $filename . '"') !== false, 'the PDF must be an attachment');
$check(strpos($mime, base64_encode($attachment)) !== false, 'the PDF bytes must be base64 encoded');
$check(strpos($mime, 'Dear church,') !== false, 'the plain-text body must be present');
$check(substr_count($mime, '--billing-test-boundary') === 3, 'two parts and the closing boundary are expected');
$check(substr(rtrim($mime), -strlen('--billing-test-boundary--')) === '--billing-test-boundary--', 'the message must close its boundary');

/* ---------------------------------------------------------------------
 *  Paper trail, inside a transaction that is rolled back
 * ------------------------------------------------------------------ */

try {
    $db->beginTransaction();
    $recorded = billing_record_email(
        $db,
        (int) $doc['id'],
        'office@example.com',
        'Regression subject',
        $filename,
        'Regression Runner'
    );
    $check($recorded === true, 'the send must be written to the paper trail');

    $rows = billing_document_emails($db, (int) $doc['id']);
    $found = null;
    foreach ($rows as $row) {
        if ($row['email'] === 'office@example.com' && $row['subject'] === 'Regression subject') {
            $found = $row;
            break;
        }
    }
    $check($found !== null, 'the trail must return the recorded send');
    $check($found['attachment'] === $filename, 'the trail must keep the attachment name');
    $check($found['sent_by'] === 'Regression Runner', 'the trail must keep who sent it');
    $check((bool) strtotime((string) $found['sent_at']), 'the trail must carry a timestamp');
    $db->rollBack();
} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    throw $e;
}

/* ---------------------------------------------------------------------
 *  Deleting a draft takes its recorded sends with it
 * ------------------------------------------------------------------ */

try {
    $db->beginTransaction();

    $ref = 'QTE-TEST-DEL-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
    $db->prepare(
        "INSERT INTO billing_documents (doc_type, reference, status, church_name, subtotal, total, created_at)
         VALUES ('quote', :ref, 'draft', 'Regression Church', 1000, 1000, NOW())"
    )->execute([':ref' => $ref]);
    $draftId = (int) $db->lastInsertId();

    $db->prepare(
        "INSERT INTO billing_document_items (document_id, kind, item_key, label, qty, unit_price, amount)
         VALUES (:id, 'build', 'regression', 'Regression line', 1, 1000, 1000)"
    )->execute([':id' => $draftId]);

    $check(
        billing_record_email($db, $draftId, 'office@example.com', 'Draft send', 'quote.pdf', 'Regression Runner') === true,
        'the draft must start with a recorded send'
    );

    $check(billing_delete_draft($db, $draftId) === 1, 'deleting a draft must report the deletion');

    $left = $db->prepare('SELECT COUNT(*) FROM billing_documents WHERE id = :id');
    $left->execute([':id' => $draftId]);
    $check((int) $left->fetchColumn() === 0, 'the draft quote must be gone');

    $left = $db->prepare('SELECT COUNT(*) FROM billing_document_items WHERE document_id = :id');
    $left->execute([':id' => $draftId]);
    $check((int) $left->fetchColumn() === 0, 'the draft lines must be gone');

    $left = $db->prepare('SELECT COUNT(*) FROM billing_document_emails WHERE document_id = :id');
    $left->execute([':id' => $draftId]);
    $check((int) $left->fetchColumn() === 0, 'the draft recorded sends must be gone');

    /* A sent quote is not a draft: it and its trail must survive. */
    $db->prepare(
        "INSERT INTO billing_documents (doc_type, reference, status, church_name, subtotal, total, created_at)
         VALUES ('quote', :ref, 'sent', 'Regression Church', 1000, 1000, NOW())"
    )->execute([':ref' => $ref . '-S']);
    $sentId = (int) $db->lastInsertId();
    billing_record_email($db, $sentId, 'office@example.com', 'Sent send', 'quote.pdf', 'Regression Runner');
    $check(billing_delete_draft($db, $sentId) === 0, 'a sent quote must not be deleted');

    $left = $db->prepare('SELECT COUNT(*) FROM billing_document_emails WHERE document_id = :id');
    $left->execute([':id' => $sentId]);
    $check((int) $left->fetchColumn() === 1, 'a sent quote must keep its recorded sends');

    $db->rollBack();
} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    throw $e;
}

/* An invalid address must stop before any transport is opened. */
$refused = billing_email_document($db, $doc, 'not-an-address');
$check($refused['ok'] === false, 'an invalid address must be refused');
$check($refused['error'] !== '', 'the refusal must explain itself');

echo 'OK: ' . $assertions . " assertions; PDF, MIME attachment, paper trail and draft cleanup verified.\n";
