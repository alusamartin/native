<?php
/**
 * Quotes, invoices and receipts — the list.
 *
 * This is the page the studio opens when a church asks "what would it cost?".
 * The four tiers sit at the top with their real prices, so the answer starts
 * from a package rather than a blank page, and every document raised so far
 * sits underneath with its state.
 */
require_once __DIR__ . '/../includes/billing.php';

$asPageTitle = 'Quotes & invoices';
$asPageIntro = 'Price a church from four packages, then turn the quote into an invoice or a receipt when they say yes.';
include "header.php";

$ready = billing_boot($db);
$tiers = billing_tier_rows($db);
$settings = billing_settings_row($db);
$canPrice = admin_can('billing.pricing');

$rows = [];
$kpi = [
    'open_n' => 0, 'open_value' => 0.0,
    'accepted_n' => 0, 'accepted_value' => 0.0,
    'unpaid_n' => 0, 'unpaid_value' => 0.0,
    'paid_year' => 0.0,
];
$notice = trim((string) get('notice'));
$error = trim((string) get('error'));
$typeOptions = ['quote' => 'Quotations', 'invoice' => 'Invoices', 'receipt' => 'Receipts', 'credit_note' => 'Credit notes'];
$statusOptions = ['draft', 'sent', 'accepted', 'declined', 'invoiced', 'issued', 'paid', 'void'];
$statusFilter = trim((string) get('status'));
$typeFilter = trim((string) get('type'));
if (!isset($typeOptions[$typeFilter])) {
    $typeFilter = 'quote';
}
$typeLabel = $typeOptions[$typeFilter];

if ($ready) {
    $where = 'doc_type = :type';
    $params = [':type' => $typeFilter];
    if (in_array($statusFilter, $statusOptions, true)) {
        $where .= ' AND status = :status';
        $params[':status'] = $statusFilter;
    }
    try {
        $stmt = $db->prepare("SELECT * FROM billing_documents WHERE $where ORDER BY id DESC LIMIT 200");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $rows = [];
    }

    try {
        $open = $db->query("SELECT COUNT(*) AS n, COALESCE(SUM(total),0) AS v
            FROM billing_documents WHERE doc_type='quote' AND status IN ('draft','sent')")->fetch();
        $kpi['open_n'] = (int) ($open['n'] ?? 0);
        $kpi['open_value'] = (float) ($open['v'] ?? 0);

        $accepted = $db->query("SELECT COUNT(*) AS n, COALESCE(SUM(total),0) AS v
            FROM billing_documents WHERE doc_type='quote' AND status='accepted'")->fetch();
        $kpi['accepted_n'] = (int) ($accepted['n'] ?? 0);
        $kpi['accepted_value'] = (float) ($accepted['v'] ?? 0);

        $unpaid = $db->query("SELECT COUNT(*) AS n, COALESCE(SUM(balance),0) AS v FROM (
                SELECT GREATEST(d.total - d.amount_paid - COALESCE((
                    SELECT SUM(c.total) FROM billing_documents c
                    WHERE c.doc_type='credit_note' AND c.parent_id=d.id AND c.status <> 'void'
                ), 0), 0) AS balance
                FROM billing_documents d
                WHERE d.doc_type='invoice' AND d.status IN ('invoiced','paid')
            ) x WHERE balance > 0")->fetch();
        $kpi['unpaid_n'] = (int) ($unpaid['n'] ?? 0);
        $kpi['unpaid_value'] = (float) ($unpaid['v'] ?? 0);

        $kpi['paid_year'] = (float) $db->query(
            "SELECT COALESCE(SUM(amount_paid),0) FROM billing_documents
             WHERE doc_type='receipt' AND status <> 'void' AND YEAR(paid_at) = " . (int) date('Y')
        )->fetchColumn();
    } catch (Exception $e) {
        // Leave the zeros.
    }
}
?>

<style>
  /* .as-card-head a is tuned for plain text links; a button there needs its
     own colours back, or it prints blue text on a black fill. */
  .as-card-head a.btn { font-size: 12px; font-weight: 600; padding: 5px 11px; border-radius: 6px; }
  .as-card-head a.btn-black { color: #fff; background: #1a1a1a; }
  .as-card-head a.btn-default { color: #333; }
</style>

<div class="graphs">

  <?php if ($notice !== ''): ?>
    <div class="as-flash success"><i class="lnr lnr-checkmark-circle"></i><div><?= e($notice) ?></div></div>
  <?php endif; ?>
  <?php if ($error !== ''): ?>
    <div class="as-flash error"><i class="lnr lnr-warning"></i><div><?= e($error) ?></div></div>
  <?php endif; ?>

  <?php if (!$ready): ?>
    <div class="as-card">
      <div class="as-card-body">
        <p><strong>The billing tables are not installed yet.</strong></p>
        <p>Run this once with the privileged database account, then reload the page:</p>
        <pre style="background:#f6f6f6; padding:12px; border-radius:6px;">mysql -u root hillsoft_real &lt; database/billing-schema.sql</pre>
      </div>
    </div>
  <?php else: ?>

  <div class="as-grid as-grid-4" style="margin-bottom:20px;">
    <div class="as-stat">
      <div class="as-stat-icon tone-blue"><i class="lnr lnr-file-empty"></i></div>
      <div>
        <div class="as-stat-value"><?= $kpi['open_n'] ?></div>
        <div class="as-stat-label">Quotes open · <?= billing_kes($kpi['open_value']) ?></div>
      </div>
    </div>
    <div class="as-stat">
      <div class="as-stat-icon tone-green"><i class="lnr lnr-thumbs-up"></i></div>
      <div>
        <div class="as-stat-value"><?= $kpi['accepted_n'] ?></div>
        <div class="as-stat-label">Accepted, not yet invoiced · <?= billing_kes($kpi['accepted_value']) ?></div>
      </div>
    </div>
    <div class="as-stat">
      <div class="as-stat-icon tone-amber"><i class="lnr lnr-warning"></i></div>
      <div>
        <div class="as-stat-value"><?= billing_kes($kpi['unpaid_value']) ?></div>
        <div class="as-stat-label"><?= $kpi['unpaid_n'] === 1 ? '1 invoice awaiting' : $kpi['unpaid_n'] . ' invoices awaiting' ?> payment</div>
      </div>
    </div>
    <div class="as-stat">
      <div class="as-stat-icon tone-gold"><i class="lnr lnr-checkmark-circle"></i></div>
      <div>
        <div class="as-stat-value"><?= billing_kes($kpi['paid_year']) ?></div>
        <div class="as-stat-label">Received in <?= e(date('Y')) ?></div>
      </div>
    </div>
  </div>

  <div class="as-card" style="margin-bottom:18px;">
    <div class="as-card-head">
      <h3><i class="lnr lnr-layers"></i> Pick a package to start</h3>
      <span>Prices in <?= e($settings['currency']) ?>, Kenyan market rates for 2026</span>
    </div>
    <div class="as-card-body">
      <div class="row">
        <?php foreach ($tiers as $tier): ?>
          <div class="col-md-6 col-lg-3" style="margin-bottom:14px;">
            <div style="border:1px solid #e2e2e2; border-radius:10px; padding:16px; height:100%; display:flex; flex-direction:column;">
              <div style="font-size:11px; text-transform:uppercase; letter-spacing:.08em; color:#8a8a8a;"><?= e($tier['name']) ?></div>
              <div style="font-size:22px; font-weight:700; margin:6px 0 2px;"><?= billing_kes($tier['build_fee']) ?></div>
              <div style="font-size:12px; color:#666;">one-off build</div>
              <div style="font-size:13px; margin-top:6px;"><?= billing_kes($tier['monthly_fee']) ?> a month care</div>
              <p style="font-size:12px; color:#666; line-height:1.45; margin:10px 0 12px;"><?= e($tier['tagline']) ?></p>
              <p style="font-size:11.5px; color:#8a8a8a; margin:0 0 12px;"><?= e($tier['audience']) ?></p>
              <a href="quote-edit.php?tier=<?= e($tier['tier_key']) ?>" class="btn btn-sm btn-black" style="margin-top:auto;">
                Quote this tier
              </a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <p class="help-block" style="margin:12px 0 0; font-size:12px;">
        Choosing a tier only fills in the starting price — the builder lets you add extras, change the care plan and record what the church can actually afford.
      </p>
    </div>
  </div>

  <div class="as-card">
    <div class="as-card-head">
      <h3><i class="lnr lnr-list"></i> <?= e($typeLabel) ?></h3>
      <div style="display:flex; gap:8px; align-items:center;">
        <?php if ($canPrice): ?>
          <a href="billing-settings.php" class="btn btn-xs btn-default"><i class="lnr lnr-cog"></i> Price list</a>
        <?php endif; ?>
        <a href="quote-edit.php" class="btn btn-xs btn-black"><i class="lnr lnr-plus-circle"></i> New quote</a>
      </div>
    </div>
    <div class="as-card-body">
      <form method="get" class="form-inline" style="margin-bottom:14px; display:flex; gap:8px; flex-wrap:wrap;">
        <select name="type" class="form-control input-sm" onchange="this.form.submit()">
          <?php foreach ($typeOptions as $value => $label): ?>
            <option value="<?= e($value) ?>"<?= $typeFilter === $value ? ' selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
        <select name="status" class="form-control input-sm" onchange="this.form.submit()">
          <option value="">Any status</option>
          <?php foreach ($statusOptions as $option): ?>
            <option value="<?= e($option) ?>"<?= $statusFilter === $option ? ' selected' : '' ?>><?= e(billing_status_label($option)) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-sm btn-black"><i class="fa fa-filter"></i> Filter</button>
      </form>

      <div style="overflow-x:auto;">
        <table class="table table-bordered table-hover" style="margin:0; font-size:13px;">
          <thead>
            <tr>
              <th>Reference</th>
              <th>Church / client</th>
              <th>Package</th>
              <th class="text-right">Build</th>
              <th class="text-right">Care / month</th>
              <th class="text-right">Total</th>
              <th>Status</th>
              <th>Issued</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$rows): ?>
              <tr>
                <td colspan="9" class="text-center text-muted" style="padding:26px;">
                  Nothing here yet. <?= $typeFilter === 'quote' ? 'Start from a package above.' : ($typeFilter === 'credit_note' ? 'Issue one from an invoice.' : 'Convert a quote first.') ?>
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($rows as $row): ?>
                <tr>
                  <td><strong><?= e($row['reference']) ?></strong></td>
                  <td>
                    <?= e($row['church_name']) ?>
                    <?php if (trim((string) $row['contact_name']) !== ''): ?>
                      <br><small class="text-muted"><?= e($row['contact_name']) ?></small>
                    <?php endif; ?>
                  </td>
                  <td><small><?= e($row['tier_name'] !== '' ? $row['tier_name'] : ucfirst((string) $row['tier_key'])) ?></small></td>
                  <td class="text-right"><?= number_format((float) $row['build_fee'], 2) ?></td>
                  <td class="text-right"><?= number_format((float) $row['maintenance_fee'], 2) ?></td>
                  <td class="text-right"><strong><?= number_format((float) $row['total'], 2) ?></strong></td>
                  <td><span class="label label-<?= e(billing_status_tone($row['status'])) ?>"><?= e(billing_status_label($row['status'])) ?></span></td>
                  <td style="white-space:nowrap;"><?= e($row['issue_date'] ? date('j M Y', strtotime($row['issue_date'])) : '—') ?></td>
                  <td style="white-space:nowrap;">
                    <a href="quote-view.php?id=<?= (int) $row['id'] ?>" class="btn btn-xs btn-default">Open</a>
                    <?php if ($row['status'] === 'draft'): ?>
                      <a href="quote-edit.php?id=<?= (int) $row['id'] ?>" class="btn btn-xs btn-default">Edit</a>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
      <p class="help-block" style="margin:12px 0 0; font-size:12px;">
        Opening a quote shows the document as the church receives it, plus the buttons to send it, mark it accepted, raise the invoice or issue a receipt.
        Invoices and receipts keep their own reference and point back to the quote, so the paper trail stays intact.
      </p>
    </div>
  </div>

  <?php endif; ?>
</div>

<?php include "footer.php"; ?>
