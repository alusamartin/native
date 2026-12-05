<?php
/**
 * Email a quotation, invoice or receipt to the church as a PDF.
 *
 * Delivery is the newsletter's own SMTP transport — same settings row, same
 * connection code, same error reporting — with one PDF attached. The document
 * itself is immutable once sent, so a send only records who received it; it
 * never changes the numbers.
 */
require_once __DIR__ . '/billing.php';
require_once __DIR__ . '/billing-pdf.php';
require_once __DIR__ . '/newsletter.php';

/** A safe attachment name built from the document reference. */
function billing_email_filename(array $doc)
{
    $reference = preg_replace('/[^A-Za-z0-9._-]/', '-', (string) ($doc['reference'] ?? ''));
    return ($reference !== '' ? $reference : 'document') . '.pdf';
}

/** The subject line the church sees. */
function billing_email_subject(array $doc)
{
    $title = billing_type_label((string) ($doc['doc_type'] ?? 'quote'));
    $subject = $title . ' ' . $doc['reference'] . ' - ' . $doc['church_name'];
    return trim(preg_replace('/[\r\n]+/', ' ', $subject));
}

/** The covering note; the figures live in the PDF, not in the body. */
function billing_email_body(array $doc, array $issuer, $note = '', $credits = 0)
{
    $type = (string) ($doc['doc_type'] ?? 'quote');
    $title = strtolower(billing_type_label($type));
    $total = (float) $doc['total'];
    $paid = (float) $doc['amount_paid'];
    $credits = max(0, (float) $credits);
    $balance = max(0, $total - $paid - $credits);

    $lines = [];
    $lines[] = 'Dear ' . $doc['church_name'] . ' team,';
    $lines[] = '';
    $lines[] = 'Please find attached ' . $title . ' ' . $doc['reference'] . ' for the '
        . ((string) $doc['tier_name'] !== '' ? $doc['tier_name'] : 'website') . ' package.';

    if ($type === 'credit_note') {
        $lines[] = 'It records a credit of ' . billing_kes($total) . ' against the invoice it corrects.';
    } elseif ($type === 'receipt') {
        $lines[] = 'It confirms ' . billing_kes($paid > 0 ? $paid : $total) . ' received with thanks.';
    } elseif ($type === 'invoice') {
        $line = 'The total is ' . billing_kes($total) . '.';
        if ($paid > 0) {
            $line .= ' ' . billing_kes($paid) . ' has been received and ' . billing_kes($balance) . ' is outstanding.';
        }
        $lines[] = $line;
        if ($credits > 0) {
            $lines[] = 'Credit notes of ' . billing_kes($credits) . ' are applied to this invoice.';
        }
    } else {
        $lines[] = 'The total is ' . billing_kes($total) . '.';
        if (!empty($doc['valid_until'])) {
            $lines[] = 'The quotation is valid until ' . date('j F Y', strtotime((string) $doc['valid_until'])) . '.';
        }
    }

    $note = trim((string) $note);
    if ($note !== '') {
        $lines[] = '';
        $lines[] = $note;
    }

    $lines[] = '';
    $contact = trim((string) ($issuer['phone'] ?? '')) !== ''
        ? ' or call ' . $issuer['phone']
        : '';
    $lines[] = 'If anything is unclear, reply to this email' . $contact . '.';
    $lines[] = '';
    $lines[] = 'Kind regards,';
    $lines[] = $issuer['name'] !== '' ? $issuer['name'] : 'The office';

    return implode("\n", $lines) . "\n";
}

/**
 * Render and send one document.
 *
 * @return array{ok:bool,error:string,filename:string,subject:string}
 */
function billing_email_document(PDO $db, array $doc, $to, $note = '')
{
    $result = ['ok' => false, 'error' => '', 'filename' => '', 'subject' => ''];
    $to = trim((string) $to);
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        $result['error'] = 'Enter a valid email address for the church.';
        return $result;
    }

    if (($doc['status'] ?? '') === 'void') {
        $result['error'] = 'A void document cannot be emailed.';
        return $result;
    }

    $settings = billing_settings_row($db);
    if (billing_issuer_missing($settings)) {
        $result['error'] = 'Complete the studio name, phone and email in the price list before emailing a document.';
        return $result;
    }
    $issuer = billing_issuer($db, $settings);
    $siteSettings = newsletter_settings();
    $from = newsletter_from_address($siteSettings);

    $pdf = billing_document_pdf($db, $doc);
    if (strncmp($pdf, '%PDF-', 5) !== 0) {
        $result['error'] = 'The PDF could not be built, so nothing was sent.';
        return $result;
    }

    $filename = billing_email_filename($doc);
    $subject = billing_email_subject($doc);
    $credits = ($doc['doc_type'] ?? '') === 'invoice' ? billing_invoice_credits($db, (int) $doc['id']) : 0.0;
    $body = billing_email_body($doc, $issuer, $note, $credits);

    $GLOBALS['newsletter_smtp_error'] = '';
    $sent = newsletter_smtp_send_file($from, $to, $subject, $body, $filename, $pdf, $siteSettings);
    if (!$sent) {
        $why = trim((string) ($GLOBALS['newsletter_smtp_error'] ?? ''));
        $result['error'] = $why !== '' ? $why : 'The mail server did not accept the message.';
        return $result;
    }

    $result['ok'] = true;
    $result['filename'] = $filename;
    $result['subject'] = $subject;
    return $result;
}
