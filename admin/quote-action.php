<?php
/**
 * Move a billing document through its states, and convert it.
 *
 * Quote → accepted → invoice → paid → receipt. Each conversion writes a new
 * document with its own reference and copies the lines, so an invoice can never
 * quietly disagree with the quote the church signed, and the receipt can always
 * be traced back to both.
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
$do = trim((string) ($_POST['do'] ?? ''));
$doc = billing_document_by_id($db, $id);

if (!$doc) {
    header('location: quotes.php?error=' . urlencode('That document was not found.'));
    exit;
}

$back = 'quote-view.php?id=' . $id;
$fail = function ($message) use ($back, $db) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    header('location: ' . $back . '&error=' . urlencode($message));
    exit;
};

$settings = billing_settings_row($db);

/** Write one audit line; a missing log must never undo a saved document. */
$log = function ($action, $summary, array $after = []) use ($db, &$doc) {
    if (function_exists('admin_audit_log')) {
        admin_audit_log($db, [
            'action'      => $action,
            'entity_id'   => (int) $doc['id'],
            'entity_label' => $doc['reference'] . ' — ' . $doc['church_name'],
            'summary'     => $summary,
            'route'       => admin_audit_request_route(),
            'required_permission' => 'billing.quotes',
            'after'       => $after,
        ]);
    }
};

/** Copy a document's identity and lines onto a new one. */
$copyInto = function ($newType, $newReference, $status, $parentId, array $overrides = []) use ($db, &$doc, $settings) {
    return billing_copy_document(
        $db,
        $doc,
        $newType,
        $newReference,
        $status,
        $parentId,
        $overrides,
        $settings,
        (string) $_SESSION['SESS_FIRST_NAME']
    );
};

try {
    switch ($do) {
        case 'send':
            if ($doc['doc_type'] !== 'quote' || $doc['status'] !== 'draft') {
                $fail('Only a draft quote can be marked as sent.');
            }
            if (billing_issuer_missing($settings)) {
                $fail('Complete the studio name, phone and email in the price list before marking this quote as sent.');
            }
            $db->prepare("UPDATE billing_documents SET status='sent', updated_at=NOW() WHERE id=:id")
               ->execute([':id' => $id]);
            $log('billing.quote_sent', 'Quotation ' . $doc['reference'] . ' marked as sent to ' . $doc['church_name']);
            header('location: ' . $back . '&notice=' . urlencode('Marked as sent. The quote is now locked; duplicate it if you need a new version.'));
            exit;

        case 'accept':
            if ($doc['doc_type'] !== 'quote' || $doc['status'] !== 'sent') {
                $fail('Only a sent quote can be accepted.');
            }
            $db->prepare("UPDATE billing_documents SET status='accepted', updated_at=NOW() WHERE id=:id")
               ->execute([':id' => $id]);
            $log('billing.quote_accepted', 'Quotation ' . $doc['reference'] . ' accepted by ' . $doc['church_name']);
            header('location: ' . $back . '&notice=' . urlencode('Accepted. Raise the invoice, or issue a receipt if they paid on the spot.'));
            exit;

        case 'decline':
            if ($doc['doc_type'] !== 'quote' || $doc['status'] !== 'sent') {
                $fail('Only a sent quote can be declined.');
            }
            $db->prepare("UPDATE billing_documents SET status='declined', updated_at=NOW() WHERE id=:id")
               ->execute([':id' => $id]);
            $log('billing.quote_declined', 'Quotation ' . $doc['reference'] . ' declined by ' . $doc['church_name']);
            header('location: ' . $back . '&notice=' . urlencode('Recorded as declined. Duplicate it when they are ready to talk again.'));
            exit;

        case 'invoice':
            $invoice = billing_convert_quote_to_invoice(
                $db,
                $doc,
                (string) ($_SESSION['SESS_FIRST_NAME'] ?? ''),
                $settings
            );
            if (!$invoice['ok']) {
                $fail($invoice['error']);
            }
            $summary = 'Invoice ' . $invoice['reference'] . ' raised from quote ' . $doc['reference'] . ' for ' . $doc['church_name'];
            $notice = 'Invoice ' . $invoice['reference'] . ' raised. It carries the same lines and totals as the quote.';
            if ($invoice['carried'] > 0) {
                $summary .= '; receipt ' . implode(', ', $invoice['receipts']) . ' carried across';
                $notice .= ' The receipt already issued has been carried across; '
                    . ($invoice['status'] === 'paid' ? 'the invoice is paid.' : 'the balance is still open.');
            }
            $log('billing.invoiced', $summary, ['receipts' => $invoice['receipts']]);
            header('location: quote-view.php?id=' . $invoice['id'] . '&notice=' . urlencode($notice));
            exit;

        case 'pay':
        case 'receipt_full':
            /* Lock the document before checking its balance: two submissions
               must not both read the old balance and each issue a receipt. */
            $db->beginTransaction();
            /* Take the same module lock as retirement before touching any
               document. Payment and retirement then queue in one order; this
               avoids a retirement holding a parent quote while a payment waits
               for it, or the payment holding an invoice while retirement waits.
               It also means a retirement that wins purges the document before
               this payment can lock it, instead of losing a late payment. */
            $db->query('SELECT id FROM billing_settings WHERE id = 1 FOR UPDATE')->fetchColumn();
            $lock = $db->prepare('SELECT * FROM billing_documents WHERE id = :id FOR UPDATE');
            $lock->execute([':id' => $id]);
            $doc = $lock->fetch(PDO::FETCH_ASSOC) ?: null;
            if (!$doc) {
                $fail('That document was not found.');
            }

            $isInvoice = $doc['doc_type'] === 'invoice';
            $isAcceptedQuote = $doc['doc_type'] === 'quote' && $doc['status'] === 'accepted';
            if ($doc['status'] === 'void') {
                $fail('A void document cannot take a payment.');
            }
            if ($doc['doc_type'] === 'receipt') {
                $fail('A receipt is a record of money received; it cannot take another payment.');
            }
            if (!$isInvoice && !$isAcceptedQuote) {
                $fail('A payment can only be recorded against an invoice or an accepted quote.');
            }
            if (!$isInvoice && $do === 'pay') {
                $fail('An accepted quote is paid in full; record part payments against its invoice.');
            }

            $credits = $isInvoice ? billing_invoice_credits($db, $id) : 0.0;
            $balanceBefore = $isInvoice
                ? billing_document_balance($db, $doc)
                : max(0, (float) $doc['total'] - (float) $doc['amount_paid']);
            $amount = $do === 'receipt_full' ? $balanceBefore : billing_number($_POST['amount'] ?? 0);
            if ($amount <= 0) {
                $fail('Enter an amount greater than zero.');
            }
            if ($amount > $balanceBefore + 0.01) {
                $fail('The payment is more than the balance of ' . billing_kes($balanceBefore) . '.');
            }

            $method = trim((string) ($_POST['payment_method'] ?? ($do === 'receipt_full' ? 'Paid in full' : '')));
            $paymentReference = trim((string) ($_POST['payment_reference'] ?? ''));
            $now = date('Y-m-d H:i:s');

            /* A receipt states what was received. It can only itemise the
               package when it is the invoice's one and only payment: two
               instalments of the same invoice must each show their own amount,
               or the lines would not add up to the receipt. */
            $isOnlyPayment = abs($amount - (float) $doc['total']) < 0.005
                && (float) $doc['amount_paid'] <= 0.005;

            /* A part-payment receipt states the VAT inside the money received,
               so the receipts of a VAT invoice add up to its VAT. The payment
               that clears the invoice takes whatever VAT the earlier receipts
               left — including any issued before this rule existed, which
               carry none — so rounding cannot leave a cent behind. */
            $paidAfter = round((float) $doc['amount_paid'] + $amount, 2);
            $settlesInvoice = $paidAfter + $credits + 0.01 >= (float) $doc['total'];

            $share = null;
            if (!$isOnlyPayment) {
                $vatReceipted = 0.0;
                if ($settlesInvoice && (float) $doc['vat_amount'] > 0) {
                    $stmt = $db->prepare(
                        "SELECT COALESCE(SUM(vat_amount), 0) FROM billing_documents
                         WHERE doc_type = 'receipt' AND parent_id = :id AND status <> 'void'"
                    );
                    $stmt->execute([':id' => $id]);
                    $vatReceipted = (float) $stmt->fetchColumn();
                }
                $share = billing_vat_share(
                    $amount,
                    (float) $doc['vat_amount'],
                    (float) $doc['total'],
                    $settlesInvoice,
                    $vatReceipted
                );
            }

            $reference = billing_next_reference($db, 'receipt');
            $receiptFields = [
                'amount_paid'    => round($amount, 2),
                'payment_method' => substr($method, 0, 40),
                'payment_reference' => substr($paymentReference, 0, 80),
                'paid_at'        => $now,
                'valid_until'    => null,
                'issue_date'     => date('Y-m-d'),
            ];
            if (!$isOnlyPayment) {
                $receiptFields['subtotal'] = $share['subtotal'];
                $receiptFields['total'] = $share['total'];
                $receiptFields['vat_amount'] = $share['vat'];
                $receiptFields['discount_amount'] = 0;
                $receiptFields['maintenance_fee'] = 0;
            }
            $receiptId = $copyInto('receipt', $reference, 'paid', $id, $receiptFields);

            if (!$isOnlyPayment) {
                $db->prepare('DELETE FROM billing_document_items WHERE document_id = :id')
                   ->execute([':id' => $receiptId]);
                $db->prepare(
                    'INSERT INTO billing_document_items
                        (document_id, kind, item_key, label, detail, qty, unit_price, amount, monthly_fee, sort_order)
                     VALUES (:document_id, :kind, :item_key, :label, :detail, 1, :unit, :total, 0, 0)'
                )->execute([
                    ':document_id' => $receiptId,
                    ':kind'        => 'payment',
                    ':item_key'    => 'part_payment',
                    ':label'       => 'Part payment received',
                    ':detail'      => substr('Against ' . $doc['reference'] . ' — ' . $doc['tier_name'] . ' package'
                        . ($share['vat'] > 0 ? '; plus ' . billing_kes($share['vat']) . ' VAT shown below' : '')
                        . '; the balance is shown on the invoice.', 0, 255),
                    ':unit'        => $share['subtotal'],
                    ':total'       => $share['subtotal'],
                ]);
            }

            $db->prepare('UPDATE billing_documents SET amount_paid = :paid, status = :status, updated_at = NOW() WHERE id = :id')
               ->execute([
                   ':paid'   => $paidAfter,
                   ':status' => $settlesInvoice ? 'paid' : $doc['status'],
                   ':id'     => $id,
               ]);

            /* Settle the quote behind the invoice too, so the list agrees. */
            if ($isInvoice && $settlesInvoice && (int) $doc['parent_id'] > 0) {
                $db->prepare("UPDATE billing_documents SET status='paid', amount_paid = total, updated_at=NOW()
                              WHERE id = :id AND doc_type = 'quote'")
                   ->execute([':id' => (int) $doc['parent_id']]);
            }

            $db->commit();

            $log('billing.receipt_issued', 'Receipt ' . $reference . ' for ' . billing_kes($amount)
                . ' against ' . $doc['reference'] . ' — ' . $doc['church_name']);
            header('location: quote-view.php?id=' . $receiptId . '&notice='
                . urlencode('Receipt ' . $reference . ' issued for ' . billing_kes($amount) . '.'));
            exit;

        case 'void':
            $reason = trim((string) ($_POST['reason'] ?? ''));
            $voided = billing_void_document(
                $db,
                $doc,
                $reason,
                (string) ($_SESSION['SESS_FIRST_NAME'] ?? '')
            );
            if (!$voided['ok']) {
                $fail($voided['error']);
            }
            $log(
                'billing.document_voided',
                billing_type_label($doc['doc_type']) . ' ' . $doc['reference'] . ' voided: ' . $reason,
                ['reason' => $reason, 'status' => 'void']
            );
            header('location: ' . $back . '&notice=' . urlencode(
                billing_type_label($doc['doc_type']) . ' ' . $doc['reference'] . ' is void. The reason is kept on the document.'
            ));
            exit;

        case 'credit':
            $amount = billing_number($_POST['amount'] ?? 0);
            $reason = trim((string) ($_POST['reason'] ?? ''));
            $credit = billing_issue_credit_note(
                $db,
                $doc,
                $amount,
                $reason,
                (string) ($_SESSION['SESS_FIRST_NAME'] ?? '')
            );
            if (!$credit['ok']) {
                $fail($credit['error']);
            }
            $log(
                'billing.credit_note_issued',
                'Credit note ' . $credit['reference'] . ' for ' . billing_kes($amount)
                    . ' against ' . $doc['reference'] . ': ' . $reason,
                ['credit_note' => $credit['reference'], 'amount' => round((float) $amount, 2), 'reason' => $reason]
            );
            header('location: quote-view.php?id=' . $credit['id'] . '&notice=' . urlencode(
                'Credit note ' . $credit['reference'] . ' issued for ' . billing_kes($amount) . '.'
            ));
            exit;

        case 'duplicate':
            $db->beginTransaction();
            $reference = billing_next_reference($db, 'quote');
            $newId = $copyInto('quote', $reference, 'draft', null, [
                'valid_until' => date('Y-m-d', strtotime('+' . max(1, (int) $settings['validity_days']) . ' days')),
                'terms'       => $settings['quote_terms'],
            ]);
            $db->commit();
            header('location: quote-edit.php?id=' . $newId . '&error=' . urlencode('Copied from ' . $doc['reference'] . '. Change what you need, then save.'));
            exit;

        case 'delete':
            if ($doc['doc_type'] !== 'quote' || $doc['status'] !== 'draft') {
                $fail('Only a draft quote can be deleted. Sent documents are kept.');
            }
            $db->beginTransaction();
            billing_delete_draft($db, $id);
            $db->commit();
            header('location: quotes.php?notice=' . urlencode('Draft deleted.'));
            exit;

        default:
            $fail('Unknown action.');
    }
} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    header('location: ' . $back . '&error=' . urlencode('That did not go through: ' . $e->getMessage()));
    exit;
}
