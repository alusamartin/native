<?php
/**
 * One document, as the church receives it.
 *
 * The same page prints a quotation, an invoice and a receipt: they carry the
 * same lines and totals, and differ only in title, what is due, and whether
 * payment has been recorded. The buttons along the top move it through those
 * states without retyping anything.
 */
require_once __DIR__ . '/../includes/connect.php';
require_once __DIR__ . '/../includes/billing.php';

$id = (int) get('id');
$doc = billing_document_by_id($db, $id);

$asPageTitle = $doc ? billing_type_label($doc['doc_type']) . ' ' . $doc['reference'] : 'Document';
include "header.php";

if (!billing_ready($db) || !$doc) {
    ?>
    <div class="graphs">
      <div class="as-card"><div class="as-card-body">
        <p><strong><?= $doc ? 'The billing tables are not installed yet.' : 'That document was not found.' ?></strong></p>
        <p>
          <?php if ($doc): ?>
            Run <code>database/billing-schema.sql</code> once, then reload.
          <?php else: ?>
            <a href="quotes.php">Back to quotes</a>
          <?php endif; ?>
        </p>
      </div></div>
    </div>
    <?php
    include "footer.php";
    exit;
}

$settings = billing_settings_row($db);
$items = billing_document_items($db, (int) $doc['id']);

$issuer = billing_issuer($db, $settings);
$issuerName = $issuer['name'];
$issuerEmail = $issuer['email'];
$issuerPhone = $issuer['phone'];
$issuerAddress = $issuer['address'];
$issuerMissing = billing_issuer_missing($settings);

$isQuote = $doc['doc_type'] === 'quote';
$isInvoice = $doc['doc_type'] === 'invoice';
$isReceipt = $doc['doc_type'] === 'receipt';
$isCredit = $doc['doc_type'] === 'credit_note';

$credits = $isInvoice ? billing_invoice_credits($db, (int) $doc['id']) : 0.0;
$balance = $isInvoice
    ? billing_document_balance($db, $doc)
    : max(0, (float) $doc['total'] - (float) $doc['amount_paid']);
$parentDoc = ($isInvoice || $isCredit) && (int) $doc['parent_id'] > 0
    ? billing_document_by_id($db, (int) $doc['parent_id'])
    : null;
$features = billing_clean_features(explode(',', (string) $doc['features']));
$recommendation = billing_recommend((int) $doc['congregation_size'], $features);
$firstYear = (float) $doc['total'] + (float) $doc['maintenance_fee'] * max(1, (int) $doc['maintenance_months']);
$affordability = billing_affordability($firstYear, (float) $doc['monthly_giving']);

$children = [];
$related = [];
try {
    $stmt = $db->prepare("SELECT * FROM billing_documents WHERE parent_id = :id ORDER BY id");
    $stmt->execute([':id' => (int) $doc['id']]);
    $children = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $childIds = array_map('intval', array_column($children, 'id'));
    if ($childIds) {
        $in = implode(',', array_fill(0, count($childIds), '?'));
        $gstmt = $db->prepare("SELECT * FROM billing_documents WHERE parent_id IN ($in) ORDER BY id");
        $gstmt->execute($childIds);
        $related = $gstmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    $children = [];
    $related = [];
}
$trail = array_merge($children, $related);
$emails = billing_document_emails($db, (int) $doc['id']);
$hasLiveInvoice = false;
foreach ($children as $child) {
    if ($child['doc_type'] === 'invoice' && $child['status'] !== 'void') {
        $hasLiveInvoice = true;
        break;
    }
}

$title = billing_type_label((string) $doc['doc_type']);
$saved = get('saved');
$error = trim((string) get('error'));
$notice = trim((string) get('notice'));
?>

<style>
  .doc-wrap { background:#fff; border:1px solid #e4e4e4; border-radius:10px; padding:34px 38px; max-width:920px; margin:0 auto 18px; }
  .doc-head { display:flex; justify-content:space-between; gap:24px; align-items:flex-start; border-bottom:3px solid #1a1a1a; padding-bottom:16px; margin-bottom:22px; }
  .doc-issuer { font-size:22px; font-weight:700; line-height:1.2; }
  .doc-issuer small { display:block; font-size:12px; font-weight:400; color:#777; margin-top:4px; }
  .doc-title { text-align:right; }
  .doc-title h2 { margin:0 0 4px; font-size:30px; letter-spacing:.06em; text-transform:uppercase; }
  .doc-meta { font-size:12.5px; color:#666; line-height:1.7; }
  .doc-parties { display:flex; gap:30px; flex-wrap:wrap; margin-bottom:2px; }
  .doc-parties > div { flex:1 1 240px; }
  .doc-label { font-size:10.5px; text-transform:uppercase; letter-spacing:.09em; color:#999; margin-bottom:4px; }
  .doc-table { width:100%; border-collapse:collapse; margin:14px 0 0; }
  .doc-table th { background:#f6f6f6; font-size:11px; text-transform:uppercase; letter-spacing:.06em; color:#666; padding:8px 10px; text-align:left; border-bottom:2px solid #ddd; }
  .doc-table td { padding:9px 10px; border-bottom:1px solid #eee; font-size:13px; vertical-align:top; }
  .doc-table td.num, .doc-table th.num { text-align:right; white-space:nowrap; }
  .doc-totals { margin-left:auto; width:320px; margin-top:14px; }
  .doc-totals .row { display:flex; justify-content:space-between; padding:5px 0; font-size:13px; }
  .doc-totals .row.grand { border-top:2px solid #1a1a1a; margin-top:6px; padding-top:10px; font-size:18px; font-weight:700; }
  .doc-note { background:#fafafa; border-left:3px solid #ccc; padding:12px 14px; font-size:12.5px; color:#555; line-height:1.65; white-space:pre-line; margin-top:20px; }
  .doc-warning { border:2px solid #b00020; background:#fff5f5; color:#7a0016; padding:11px 14px; font-size:12.5px; line-height:1.6; margin:0 0 18px; }
  .doc-warning strong { display:block; margin-bottom:2px; }
  .doc-void { border:3px solid #1a1a1a; color:#1a1a1a; padding:12px 14px; font-size:13px; line-height:1.6; margin:0 0 18px; }
  .doc-void strong { display:block; font-size:18px; letter-spacing:.12em; margin-bottom:2px; }
  .doc-sign { display:flex; gap:40px; margin-top:34px; font-size:12px; color:#666; }
  .doc-sign > div { flex:1; border-top:1px solid #bbb; padding-top:6px; }
  .doc-actions { max-width:920px; margin:0 auto 18px; display:flex; gap:8px; flex-wrap:wrap; align-items:center; }
  .trail-list { list-style:none; margin:0; padding:0; font-size:13px; }
  .trail-list li { padding:8px 0; border-top:1px solid #f0f0f0; display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
  .trail-list li:first-child { border-top:0; }
  .internal-panel { max-width:920px; margin:0 auto 18px; }
  @page { size: A4 portrait; margin: 16mm; }
  @media print {
    html, body { background:#fff !important; }
    .left-side, .header-section, footer, .as-page-head, .doc-actions, .internal-panel,
    .as-flash, .as-nav-backdrop, .no-print { display:none !important; }
    .main-content, .as-shell { margin:0 !important; padding:0 !important; }
    .doc-wrap { border:0; box-shadow:none; max-width:none; padding:0; margin:0; }
    .doc-table tr, .doc-totals, .doc-note, .doc-terms, .doc-sign, .doc-warning, .doc-void {
      break-inside: avoid;
      page-break-inside: avoid;
    }
    .doc-terms { break-after: avoid; page-break-after: avoid; orphans:3; widows:3; }
    .doc-sign { break-before: avoid; page-break-before: avoid; }
    .doc-sign > div { break-inside: avoid; page-break-inside: avoid; }
    .doc-warning {
      display:block !important;
      visibility:visible !important;
      opacity:1 !important;
      border:2px solid #000;
      background:#fff;
      color:#000;
    }
    .doc-warning a::after { content:"" !important; }
    .doc-void { border:3px solid #000; color:#000; }
    a { color:#000 !important; text-decoration:none !important; }
  }
</style>

<div class="graphs">

  <?php if ($saved === '1'): ?>
    <div class="as-flash success no-print"><i class="lnr lnr-checkmark-circle"></i><div>Saved. The document below is what the church receives.</div></div>
  <?php endif; ?>
  <?php if ($notice !== ''): ?>
    <div class="as-flash success no-print"><i class="lnr lnr-checkmark-circle"></i><div><?= e($notice) ?></div></div>
  <?php endif; ?>
  <?php if ($error !== ''): ?>
    <div class="as-flash error no-print"><i class="lnr lnr-warning"></i><div><?= e($error) ?></div></div>
  <?php endif; ?>

  <div class="doc-actions no-print">
    <button type="button" class="btn btn-black" onclick="window.print()"><i class="fa fa-print"></i> Print / save as PDF</button>
    <?php if ($doc['status'] !== 'void'): ?>
      <button type="button" class="btn btn-default" data-toggle="collapse" data-target="#emailBox">
        <i class="fa fa-envelope"></i> Email PDF
      </button>
    <?php endif; ?>

    <?php if ($isQuote && $doc['status'] === 'draft'): ?>
      <a href="quote-edit.php?id=<?= (int) $doc['id'] ?>" class="btn btn-default"><i class="fa fa-pencil"></i> Edit</a>
      <?= as_post_button('quote-action.php', 'Mark as sent', ['id' => (int) $doc['id'], 'do' => 'send'], 'btn btn-default', 'Mark this quote as sent? It stops being editable.') ?>
      <?= as_post_button('quote-action.php', 'Delete draft', ['id' => (int) $doc['id'], 'do' => 'delete'], 'btn btn-danger', 'Delete this draft? Nothing has been sent yet.') ?>
    <?php elseif ($isQuote && $doc['status'] === 'sent'): ?>
      <?= as_post_button('quote-action.php', 'Church accepted', ['id' => (int) $doc['id'], 'do' => 'accept'], 'btn btn-success', 'Record that the church accepted this quote?') ?>
      <?= as_post_button('quote-action.php', 'Declined', ['id' => (int) $doc['id'], 'do' => 'decline'], 'btn btn-default', 'Record that the church declined this quote?') ?>
    <?php elseif ($isQuote && $doc['status'] === 'accepted' && !$hasLiveInvoice): ?>
      <?= as_post_button('quote-action.php', 'Convert to invoice', ['id' => (int) $doc['id'], 'do' => 'invoice'], 'btn btn-success', 'Raise an invoice from this quote? It gets its own invoice number and the same lines.') ?>
      <?= as_post_button('quote-action.php', 'Paid — issue receipt', ['id' => (int) $doc['id'], 'do' => 'receipt_full'], 'btn btn-black', 'Record payment in full and issue a receipt?') ?>
    <?php elseif ($isQuote && $doc['status'] === 'paid' && !$hasLiveInvoice): ?>
      <?= as_post_button('quote-action.php', 'Convert to tax invoice', ['id' => (int) $doc['id'], 'do' => 'invoice'], 'btn btn-success', 'Raise the tax invoice for this paid quote? The receipt already issued will be carried across and the invoice will be paid.') ?>
    <?php elseif ($isInvoice && $balance > 0 && $doc['status'] !== 'void'): ?>
      <button type="button" class="btn btn-success" data-toggle="collapse" data-target="#payBox">
        <i class="fa fa-money"></i> Record payment
      </button>
    <?php endif; ?>

    <?php if (in_array($doc['doc_type'], ['invoice', 'receipt', 'credit_note'], true) && $doc['status'] !== 'void'): ?>
      <button type="button" class="btn btn-danger" data-toggle="collapse" data-target="#voidBox">
        <i class="fa fa-ban"></i> Void
      </button>
    <?php endif; ?>
    <?php if ($isInvoice && $doc['status'] !== 'void'): ?>
      <button type="button" class="btn btn-default" data-toggle="collapse" data-target="#creditBox">
        <i class="lnr lnr-undo"></i> Credit note
      </button>
    <?php endif; ?>

    <?php if ((!$isQuote || $doc['status'] !== 'draft') && !$isCredit): ?>
      <?= as_post_button('quote-action.php', 'Duplicate', ['id' => (int) $doc['id'], 'do' => 'duplicate'], 'btn btn-default', 'Copy this document into a new draft quote?') ?>
    <?php endif; ?>

    <a href="quotes.php" class="btn btn-default">All quotes</a>
  </div>

  <?php if ($isInvoice && $balance > 0 && $doc['status'] !== 'void'): ?>
    <div class="collapse no-print" id="payBox" style="max-width:920px; margin:0 auto 18px;">
      <div class="as-card">
        <div class="as-card-head"><h3><i class="lnr lnr-wallet"></i> Record a payment</h3><span>Balance <?= billing_kes($balance) ?></span></div>
        <div class="as-card-body">
          <form method="post" action="quote-action.php" class="form-inline" style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end;">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $doc['id'] ?>">
            <input type="hidden" name="do" value="pay">
            <div class="form-group" style="margin:0;">
              <label class="small">Amount (KES)</label>
              <input type="text" name="amount" class="form-control input-sm" value="<?= e(number_format($balance, 2, '.', '')) ?>" required>
            </div>
            <div class="form-group" style="margin:0;">
              <label class="small">Method</label>
              <select name="payment_method" class="form-control input-sm">
                <option value="M-Pesa paybill">M-Pesa paybill</option>
                <option value="M-Pesa till">M-Pesa till</option>
                <option value="Bank transfer">Bank transfer</option>
                <option value="Cash">Cash</option>
                <option value="Cheque">Cheque</option>
              </select>
            </div>
            <div class="form-group" style="margin:0;">
              <label class="small">Reference / code</label>
              <input type="text" name="payment_reference" class="form-control input-sm" maxlength="80" placeholder="e.g. RJ45KLM9PQ">
            </div>
            <button type="submit" class="btn btn-sm btn-black"><i class="fa fa-check"></i> Save and issue receipt</button>
          </form>
          <p class="help-block" style="font-size:12px; margin:10px 0 0;">
            A part payment keeps the invoice open and issues a receipt for what was received; the balance stays visible here and on the list.
          </p>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <?php if (in_array($doc['doc_type'], ['invoice', 'receipt', 'credit_note'], true) && $doc['status'] !== 'void'): ?>
    <div class="collapse no-print" id="voidBox" style="max-width:920px; margin:0 auto 18px;">
      <div class="as-card">
        <div class="as-card-head"><h3><i class="fa fa-ban"></i> Void this <?= e(strtolower($title)) ?></h3><span>Kept, not deleted</span></div>
        <div class="as-card-body">
          <p style="font-size:13px; color:#555; line-height:1.6;">
            The document stays in the list and paper trail with a VOID mark and the reason below.
            <?php if ($isInvoice): ?>Void its receipts first if any payment was recorded; voiding a receipt puts the money back on this invoice.<?php endif; ?>
            <?php if ($isReceipt): ?>Voiding this receipt reverses its payment, reopening the balance for a corrected payment.<?php endif; ?>
          </p>
          <form method="post" action="quote-action.php">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $doc['id'] ?>">
            <input type="hidden" name="do" value="void">
            <div class="form-group">
              <label class="small">Why is it void? (printed on the document)</label>
              <textarea name="reason" class="form-control" rows="2" maxlength="255" required></textarea>
            </div>
            <button type="submit" class="btn btn-sm btn-danger"><i class="fa fa-ban"></i> Void <?= e($doc['reference']) ?></button>
          </form>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($isInvoice && $doc['status'] !== 'void'): ?>
    <div class="collapse no-print" id="creditBox" style="max-width:920px; margin:0 auto 18px;">
      <div class="as-card">
        <div class="as-card-head"><h3><i class="lnr lnr-undo"></i> Issue a credit note</h3><span>Corrects the balance</span></div>
        <div class="as-card-body">
          <p style="font-size:13px; color:#555; line-height:1.6;">
            The invoice keeps its original total; the credit note reduces what is still due and appears in the paper trail.
            Credit available: <strong><?= billing_kes(max(0, (float) $doc['total'] - $credits)) ?></strong>.
          </p>
          <form method="post" action="quote-action.php" class="form-inline" style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end;">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $doc['id'] ?>">
            <input type="hidden" name="do" value="credit">
            <div class="form-group" style="margin:0;">
              <label class="small">Credit amount (KES)</label>
              <input type="text" name="amount" class="form-control input-sm" value="<?= e(number_format(max(0, (float) $doc['total'] - $credits), 2, '.', '')) ?>" required>
            </div>
            <div class="form-group" style="margin:0; flex:1; min-width:260px;">
              <label class="small">Reason</label>
              <input type="text" name="reason" class="form-control input-sm" maxlength="255" required>
            </div>
            <button type="submit" class="btn btn-sm btn-default"><i class="lnr lnr-undo"></i> Issue credit note</button>
          </form>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($doc['status'] !== 'void'): ?>
  <div class="collapse no-print" id="emailBox" style="max-width:920px; margin:0 auto 18px;">
    <div class="as-card">
      <div class="as-card-head">
        <h3><i class="lnr lnr-envelope"></i> Email this <?= e(strtolower($title)) ?></h3>
        <span>PDF attached</span>
      </div>
      <div class="as-card-body">
        <form method="post" action="quote-email.php" class="form-inline" style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end;">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $doc['id'] ?>">
          <div class="form-group" style="margin:0;">
            <label class="small" for="emailTo">Send to</label>
            <input type="email" id="emailTo" name="email" class="form-control input-sm" style="min-width:260px;"
                   value="<?= e((string) $doc['contact_email']) ?>" required>
          </div>
          <div class="form-group" style="margin:0; flex:1;">
            <label class="small" for="emailNote">Short note (optional)</label>
            <input type="text" id="emailNote" name="note" class="form-control input-sm" maxlength="500"
                   placeholder="e.g. Here is the quotation we discussed">
          </div>
          <button type="submit" class="btn btn-sm btn-black"><i class="fa fa-paper-plane"></i> Send with PDF</button>
        </form>
        <p class="help-block" style="font-size:12px; margin:10px 0 0;">
          Goes through the SMTP settings in Settings, with the document as a PDF attachment.
          The send is recorded in the paper trail below; it does not change the document's status.
        </p>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="doc-wrap">

    <?php if ($doc['status'] === 'void'): ?>
      <div class="doc-void">
        <strong>Void</strong>
        <?= e($doc['void_reason']) ?>
        <?php if (!empty($doc['voided_at'])): ?>
          <br>Voided <?= e(date('j F Y H:i', strtotime((string) $doc['voided_at']))) ?><?php if (trim((string) $doc['voided_by']) !== ''): ?> by <?= e($doc['voided_by']) ?><?php endif; ?>.
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if ($issuerMissing): ?>
      <div class="doc-warning">
        <strong>Not ready to send: studio details are missing.</strong>
        Missing: <?= e(implode(', ', $issuerMissing)) ?>.
        This document shows a placeholder instead of your business identity and cannot be marked as sent or emailed.
        <?php if (admin_can('billing.pricing')): ?>Add the studio name, phone and email in the <a href="billing-settings.php">price list</a> before sending it.<?php else: ?>Ask an administrator to add the studio name, phone and email in the price list before sending it.<?php endif; ?>
      </div>
    <?php endif; ?>

    <div class="doc-head">
      <div>
        <div class="doc-issuer">
          <?= e($issuerName !== '' ? $issuerName : 'Your studio name') ?>
          <small><?= e($settings['issuer_tagline']) ?></small>
        </div>
        <div class="doc-meta" style="margin-top:8px;">
          <?php if ($issuerAddress !== ''): ?><?= e($issuerAddress) ?><br><?php endif; ?>
          <?php if ($issuerPhone !== ''): ?><?= e($issuerPhone) ?><?php endif; ?>
          <?php if ($issuerPhone !== '' && $issuerEmail !== ''): ?> · <?php endif; ?>
          <?php if ($issuerEmail !== ''): ?><?= e($issuerEmail) ?><?php endif; ?>
        </div>
      </div>
      <div class="doc-title">
        <h2><?= e($title) ?></h2>
        <div class="doc-meta">
          <strong><?= e($doc['reference']) ?></strong><br>
          Issued <?= e(date('j F Y', strtotime((string) $doc['issue_date']))) ?><br>
          <?php if ($isQuote): ?>Valid until <?= e(date('j F Y', strtotime((string) $doc['valid_until']))) ?><br><?php endif; ?>
          <span class="label label-<?= e(billing_status_tone($doc['status'])) ?>"><?= e(billing_status_label($doc['status'])) ?></span>
        </div>
      </div>
    </div>

    <div class="doc-parties">
      <div>
        <div class="doc-label">Prepared for</div>
        <strong style="font-size:16px;"><?= e($doc['church_name']) ?></strong><br>
        <div class="doc-meta">
          <?php if (trim((string) $doc['church_location']) !== ''): ?><?= e($doc['church_location']) ?><br><?php endif; ?>
          <?php if (trim((string) $doc['contact_name']) !== ''): ?>Attn: <?= e($doc['contact_name']) ?><br><?php endif; ?>
          <?php if (trim((string) $doc['contact_phone']) !== ''): ?><?= e($doc['contact_phone']) ?><br><?php endif; ?>
          <?php if (trim((string) $doc['contact_email']) !== ''): ?><?= e($doc['contact_email']) ?><?php endif; ?>
        </div>
      </div>
      <div>
        <?php if ($isCredit): ?>
          <div class="doc-label">Credit against</div>
          <strong style="font-size:16px;"><?= e($parentDoc ? $parentDoc['reference'] : 'Invoice') ?></strong><br>
          <div class="doc-meta"><?= $parentDoc ? e($parentDoc['church_name']) : '' ?></div>
        <?php else: ?>
          <div class="doc-label">Package</div>
          <strong style="font-size:16px;"><?= e($doc['tier_name']) ?></strong><br>
          <div class="doc-meta">
            <?php if ($isReceipt && $doc['paid_at']): ?>
              Paid <?= e(date('j F Y', strtotime((string) $doc['paid_at']))) ?><br>
              <?= e($doc['payment_method'] !== '' ? $doc['payment_method'] : 'Payment') ?>
              <?php if (trim((string) $doc['payment_reference']) !== ''): ?> · <?= e($doc['payment_reference']) ?><?php endif; ?>
            <?php else: ?>
              <?= billing_kes($doc['maintenance_fee']) ?> a month care plan<br>
              Deposit to start <?= billing_kes($doc['deposit_amount']) ?>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <table class="doc-table">
      <thead>
        <tr>
          <th style="width:52%;">What is included</th>
          <th class="num" style="width:14%;">Qty</th>
          <th class="num" style="width:17%;">Unit</th>
          <th class="num" style="width:17%;">Amount</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $item): ?>
          <?php if ($item['kind'] === 'maintenance') { continue; } ?>
          <tr>
            <td>
              <strong><?= e($item['label']) ?></strong>
              <?php if (trim((string) $item['detail']) !== ''): ?>
                <br><small class="text-muted"><?= e($item['detail']) ?></small>
              <?php endif; ?>
            </td>
            <td class="num"><?= (float) $item['qty'] == 1 ? '1' : e(number_format((float) $item['qty'], 2)) ?></td>
            <td class="num"><?= number_format((float) $item['unit_price'], 2) ?></td>
            <td class="num"><?= number_format((float) $item['amount'], 2) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div class="doc-totals">
      <div class="row"><span>Subtotal</span><span><?= billing_kes($doc['subtotal']) ?></span></div>
      <?php if ((float) $doc['discount_amount'] > 0): ?>
        <div class="row"><span>Discount</span><span>&minus;<?= billing_kes($doc['discount_amount']) ?></span></div>
      <?php endif; ?>
      <?php if ((float) $doc['vat_rate'] > 0): ?>
        <div class="row"><span>VAT at <?= e(rtrim(rtrim(number_format((float) $doc['vat_rate'], 2, '.', ''), '0'), '.')) ?>%</span><span><?= billing_kes($doc['vat_amount']) ?></span></div>
      <?php endif; ?>
      <div class="row grand"><span><?= $isCredit ? 'Credit total' : ($isReceipt ? 'Amount paid' : 'Total due') ?></span><span><?= billing_kes($doc['total']) ?></span></div>
      <?php if ($isInvoice && $credits > 0): ?>
        <div class="row"><span>Credit notes</span><span>&minus;<?= billing_kes($credits) ?></span></div>
      <?php endif; ?>
      <?php if ($isInvoice || ($isQuote && (float) $doc['amount_paid'] > 0)): ?>
        <div class="row"><span>Received</span><span><?= billing_kes($doc['amount_paid']) ?></span></div>
        <div class="row"><span><strong>Balance</strong></span><span><strong><?= billing_kes($balance) ?></strong></span></div>
      <?php endif; ?>
    </div>

    <div style="clear:both;"></div>

    <?php if ((float) $doc['maintenance_fee'] > 0): ?>
    <div class="doc-note" style="border-left-color:#1a1a1a;">
      <strong>Ongoing care — <?= billing_kes($doc['maintenance_fee']) ?> a month</strong>
      <?= (int) $doc['maintenance_months'] ?> month<?= (int) $doc['maintenance_months'] === 1 ? '' : 's' ?> at <?= billing_kes($doc['maintenance_fee']) ?>
      = <?= billing_kes((float) $doc['maintenance_fee'] * max(1, (int) $doc['maintenance_months'])) ?>.
      Covers hosting, SSL, backups, security updates, uptime monitoring and the support hours in this package.
      First year in all, build plus care: <strong><?= billing_kes($firstYear) ?></strong>.
    </div>
    <?php endif; ?>

    <?php $packageLines = billing_tier_includes(billing_tier_by_key($db, $doc['tier_key']) ?: ['includes' => '']); ?>
    <?php if ($packageLines && $isQuote): ?>
      <div style="margin-top:22px;">
        <div class="doc-label">What the <?= e($doc['tier_name']) ?> package covers</div>
        <ul style="columns:2; column-gap:32px; font-size:12.5px; line-height:1.75; color:#444; margin:8px 0 0; padding-left:18px;">
          <?php foreach ($packageLines as $line): ?>
            <li><?= e($line) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <?php if (trim((string) $doc['notes']) !== ''): ?>
      <div class="doc-note"><strong><?= $isCredit ? 'Reason' : 'Note' ?></strong><br><?= nl2br(e($doc['notes'])) ?></div>
    <?php endif; ?>

    <?php if ($isReceipt): ?>
      <div class="doc-note"><?= nl2br(e((string) $settings['receipt_note'])) ?></div>
    <?php elseif (trim((string) $doc['terms']) !== ''): ?>
      <div class="doc-note doc-terms"><?= nl2br(e((string) $doc['terms'])) ?></div>
    <?php endif; ?>

    <div class="doc-sign">
      <div>For <?= e($issuerName !== '' ? $issuerName : 'us') ?> — name, signature and date</div>
      <div>For <?= e($doc['church_name']) ?> — name, signature and date</div>
    </div>
  </div>

  <div class="internal-panel no-print">
    <div class="as-card">
      <div class="as-card-head">
        <h3><i class="lnr lnr-lock"></i> Your working notes</h3>
        <span>Not printed on the document</span>
      </div>
      <div class="as-card-body">
        <div class="as-grid as-grid-3">
          <div class="as-stat">
            <div>
              <div class="as-stat-value"><?= e(ucfirst($recommendation['tier'])) ?></div>
              <div class="as-stat-label">Tier the answers suggest (score <?= (int) $recommendation['score'] ?>)</div>
            </div>
          </div>
          <div class="as-stat">
            <div>
              <div class="as-stat-value"><?= $affordability['ratio'] === null ? '—' : number_format($affordability['ratio'], 2) . '%' ?></div>
              <div class="as-stat-label">First year as a share of annual giving</div>
            </div>
          </div>
          <div class="as-stat">
            <div>
              <div class="as-stat-value"><?= billing_kes($firstYear) ?></div>
              <div class="as-stat-label">First year in all (build + <?= (int) $doc['maintenance_months'] ?> months care)</div>
            </div>
          </div>
        </div>
        <p style="font-size:12.5px; color:#666; margin:12px 0 0; line-height:1.6;">
          <?= e($affordability['note']) ?>
          <?php if ($recommendation['tier'] !== $doc['tier_key']): ?>
            <br><strong>You quoted <?= e($doc['tier_name']) ?>; the answers point at <?= e(ucfirst($recommendation['tier'])) ?>.</strong>
            That may be deliberate — a discount, or work they already have is fine. Worth a note in the meeting.
          <?php endif; ?>
        </p>
        <?php if ($doc['created_by'] !== ''): ?>
          <p style="font-size:12px; color:#999; margin:8px 0 0;">Prepared by <?= e($doc['created_by']) ?> on <?= e(date('j M Y H:i', strtotime((string) $doc['created_at']))) ?>.</p>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($trail || $emails): ?>
      <div class="as-card">
        <div class="as-card-head"><h3><i class="lnr lnr-link"></i> Paper trail</h3><span>Documents raised and emails sent</span></div>
        <div class="as-card-body">
          <?php if ($trail): ?>
            <ul class="trail-list">
              <?php foreach ($trail as $link): ?>
                <li>
                  <a href="quote-view.php?id=<?= (int) $link['id'] ?>"><strong><?= e($link['reference']) ?></strong></a>
                  <span><?= e(billing_type_label($link['doc_type'])) ?></span>
                  <span class="label label-<?= e(billing_status_tone($link['status'])) ?>"><?= e(billing_status_label($link['status'])) ?></span>
                  <span><?= billing_kes($link['total']) ?></span>
                  <?php if ((float) $link['amount_paid'] > 0 && $link['status'] !== 'void'): ?>
                    <span class="text-muted">received <?= billing_kes($link['amount_paid']) ?></span>
                  <?php endif; ?>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>

          <?php if ($emails): ?>
            <div class="doc-label" style="margin:<?= $trail ? '14px' : '0' ?> 0 0;">Emailed to the church</div>
            <ul class="trail-list">
              <?php foreach ($emails as $mail): ?>
                <li>
                  <i class="lnr lnr-envelope" aria-hidden="true"></i>
                  <strong><?= e($mail['email']) ?></strong>
                  <span><?= e(date('j M Y H:i', strtotime((string) $mail['sent_at']))) ?></span>
                  <span class="text-muted"><?= e($mail['attachment']) ?></span>
                  <?php if (trim((string) $mail['sent_by']) !== ''): ?>
                    <span class="text-muted">by <?= e($mail['sent_by']) ?></span>
                  <?php endif; ?>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>

</div>

<?php include "footer.php"; ?>
