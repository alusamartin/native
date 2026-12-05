<?php
/**
 * Weekly service offering — the ushers' counting sheet.
 *
 * The bag is counted by denomination, the M-Pesa and till totals are read off
 * the phone, and the cash count is posted to the giving ledger as one offering
 * line for the service. Cash is the part that would otherwise never be entered
 * donor by donor; mobile money reaches the ledger when the M-Pesa statement is
 * imported, so it is recorded here for reconciliation but not posted twice.
 */
$asPageTitle = 'Service offering';
$asPageIntro = 'Count the bag by denomination, add the M-Pesa and till totals, and post one offering line for the service.';
include "header.php";

$canLedger = admin_can('giving.ledger');
$canEditOffering = admin_can('giving.edit');
$ready = true;
try {
    $db->query("SELECT 1 FROM giving_transactions LIMIT 1");
} catch (Exception $e) {
    $ready = false;
}

$denominations = [1000, 500, 200, 100, 50, 40, 20, 10, 5, 1];
$services = [
    '1'       => '1st service',
    '2'       => '2nd service',
    'mid'     => 'Midweek service',
    'special' => 'Special service',
    'other'   => 'Other service',
];

$recent = [];
if ($ready) {
    try {
        $recent = $db->query(
            "SELECT id, txn_date, description, amount, status, notes, reference
             FROM giving_transactions
             WHERE source = 'cash' AND description LIKE 'Service offering%'
             ORDER BY txn_date DESC, id DESC LIMIT 10"
        )->fetchAll();
    } catch (Exception $e) {
        $recent = [];
    }
}

$saved   = get('saved');
$updated = get('updated');
$error   = trim((string) get('error'));
$cashOut = (float) str_replace(',', '', (string) get('cash'));
$totalOut = (float) str_replace(',', '', (string) get('total'));
$mobileOut = (float) str_replace(',', '', (string) get('mobile'));
?>
<div class="graphs">

  <?php if ($saved === '1'): ?>
    <div class="alert alert-success">
      <strong>Offering posted.</strong>
      Cash KES <?= number_format($cashOut, 2) ?> is now one line in the
      <?php if ($canLedger): ?><a href="giving-transactions.php">giving ledger</a><?php else: ?>giving ledger<?php endif; ?> for that service.
      <?php if ($mobileOut > 0): ?>
        The M-Pesa and till totals (KES <?= number_format($mobileOut, 2) ?>) are on the sheet for
        reconciliation and will reach the ledger through the statement import.
      <?php endif; ?>
    </div>
  <?php elseif ($updated === '1'): ?>
    <div class="alert alert-success">
      <strong>Offering updated.</strong> The existing line for this service was changed instead of
      adding a second one. Cash KES <?= number_format($cashOut, 2) ?>.
    </div>
  <?php endif; ?>

  <?php if ($error !== ''): ?>
    <div><?= App::message("error", e($error)) ?></div>
  <?php endif; ?>

  <?php if (!$ready): ?>
    <div class="as-card">
      <div class="as-card-body">
        <p><strong>The giving ledger is not installed yet.</strong></p>
        <p>Run <code>database/giving-schema.sql</code> once, then reload this page.</p>
      </div>
    </div>
  <?php else: ?>

  <div class="alert alert-info">
    <strong>One line per service.</strong> The cash count is posted as a single offering line, which is enough
    for the books — nobody has to enter notes donor by donor. M-Pesa and till money is written down here to
    balance the sheet, but it is <em>not</em> posted: it arrives with the M-Pesa statement, and posting it twice
    would double-count the service.
  </div>

  <div class="as-card" style="margin-bottom:18px;">
    <div class="as-card-head">
      <h3><i class="lnr lnr-gift"></i> Count the offering</h3>
      <span>All amounts in KES</span>
    </div>
    <div class="as-card-body">
      <form method="post" action="save-service-offering.php" id="offeringForm">
        <?= csrf_field() ?>

        <div class="row">
          <div class="col-md-4">
            <div class="form-group">
              <label for="service_date">Service date *</label>
              <input type="date" id="service_date" name="date" class="form-control"
                     value="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>" required>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label for="service_type">Service *</label>
              <select id="service_type" name="service" class="form-control" required>
                <?php foreach ($services as $key => $label): ?>
                  <option value="<?= e($key) ?>"><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label for="counted_by">Counted by</label>
              <input type="text" id="counted_by" name="counted_by" class="form-control"
                     value="<?= e($asFirstName) ?>" maxlength="80">
            </div>
          </div>
        </div>

        <h4 style="border-bottom:2px solid #1a1a1a; padding-bottom:8px; margin:18px 0 12px;">Cash in the bag</h4>

        <div class="table-responsive">
          <table class="table table-bordered" style="max-width:640px;">
            <thead>
              <tr>
                <th style="width:38%;">Denomination</th>
                <th style="width:22%;">How many</th>
                <th class="text-right">Amount</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($denominations as $denom): ?>
                <tr>
                  <td>KES <?= number_format($denom) ?><?= $denom <= 40 ? ' <span class="text-muted">(coin)</span>' : '' ?></td>
                  <td>
                    <input type="number" name="count[<?= $denom ?>]" class="form-control input-sm"
                           min="0" max="9999" step="1" value="" placeholder="0"
                           data-denom="<?= $denom ?>" inputmode="numeric">
                  </td>
                  <td class="text-right" id="line_<?= $denom ?>">0.00</td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr>
                <th>Cash total</th>
                <th></th>
                <th class="text-right">KES <span id="cash_total">0.00</span></th>
              </tr>
            </tfoot>
          </table>
        </div>

        <h4 style="border-bottom:2px solid #1a1a1a; padding-bottom:8px; margin:18px 0 12px;">Mobile money in the service</h4>

        <div class="row">
          <div class="col-md-4">
            <div class="form-group">
              <label for="mpesa_total">M-Pesa (paybill) total</label>
              <input type="text" id="mpesa_total" name="mpesa" class="form-control" placeholder="0.00" inputmode="decimal">
              <p class="help-block" style="font-size:12px;">From the M-Pesa messages for this service.</p>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label for="till_total">M-Pesa till total</label>
              <input type="text" id="till_total" name="till" class="form-control" placeholder="0.00" inputmode="decimal">
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label for="notes">Notes (optional)</label>
              <input type="text" id="notes" name="notes" class="form-control" maxlength="120" placeholder="e.g. youth service combined">
            </div>
          </div>
        </div>

        <div class="as-grid as-grid-3" style="margin:8px 0 18px;">
          <div class="as-stat">
            <div class="as-stat-icon tone-green"><i class="lnr lnr-gift"></i></div>
            <div>
              <div class="as-stat-value">KES <span id="grand_total">0.00</span></div>
              <div class="as-stat-label">Whole service (cash + mobile)</div>
            </div>
          </div>
          <div class="as-stat">
            <div class="as-stat-icon tone-blue"><i class="lnr lnr-list"></i></div>
            <div>
              <div class="as-stat-value">KES <span id="post_amount">0.00</span></div>
              <div class="as-stat-label">Will be posted as the offering line</div>
            </div>
          </div>
          <div class="as-stat">
            <div class="as-stat-icon tone-gold"><i class="lnr lnr-cloud-upload"></i></div>
            <div>
              <div class="as-stat-value">KES <span id="awaiting_amount">0.00</span></div>
              <div class="as-stat-label">Awaiting the M-Pesa statement</div>
            </div>
          </div>
        </div>

        <button type="submit" class="btn btn-lg btn-black"><i class="fa fa-save"></i> Post offering to the ledger</button>
        <?php if ($canLedger): ?>
        <a href="giving-transactions.php" class="btn btn-lg btn-default" style="margin-left:10px;">Open ledger</a>
        <?php endif; ?>
      </form>
    </div>
  </div>

  <div class="as-card">
    <div class="as-card-head">
      <h3><i class="lnr lnr-calendar-full"></i> Recent service offerings</h3>
      <?php if ($canLedger): ?>
      <a href="giving-transactions.php?source=cash">All cash in the ledger &rarr;</a>
      <?php endif; ?>
    </div>
    <div class="as-card-body tight" style="overflow-x:auto;">
      <table class="table table-bordered" style="margin:0;">
        <thead>
          <tr>
            <th>Date</th>
            <th>Service</th>
            <th class="text-right">Cash posted</th>
            <th>Status</th>
            <th>Sheet</th>
            <?php if ($canEditOffering): ?><th>Cleanup</th><?php endif; ?>
          </tr>
        </thead>
        <tbody>
          <?php if (!$recent): ?>
            <tr><td colspan="<?= $canEditOffering ? 6 : 5 ?>" class="text-center text-muted">No service offering has been posted yet.</td></tr>
          <?php else: ?>
            <?php foreach ($recent as $row): ?>
              <tr>
                <td><?= e(date('j M Y', strtotime($row['txn_date']))) ?></td>
                <td><?= e(str_replace('Service offering - ', '', $row['description'])) ?></td>
                <td class="text-right"><?= number_format((float) $row['amount'], 2) ?></td>
                <td><?= e(ucfirst((string) $row['status'])) ?></td>
                <td class="text-muted" style="font-size:12px;"><?= e($row['notes']) ?></td>
                <?php if ($canEditOffering): ?>
                <td style="white-space:nowrap;">
                  <?php if ($row['status'] !== 'excluded'): ?>
                    <?= as_post_button(
                        'service-offering-action.php',
                        'Void',
                        ['id' => (int) $row['id'], 'action' => 'void'],
                        'btn btn-xs btn-default',
                        'Void this offering? It stays in the ledger, marked Excluded, and its history is kept.'
                    ) ?>
                  <?php else: ?>
                    <span class="text-muted">Voided</span>
                  <?php endif; ?>
                  <?= as_post_button(
                      'service-offering-action.php',
                      'Delete',
                      ['id' => (int) $row['id'], 'action' => 'delete'],
                      'btn btn-xs btn-danger',
                      'Delete this offering line? Its amount, wording and your name stay in the ledger deleted-lines trail.'
                  ) ?>
                </td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
      <?php if ($canEditOffering): ?>
      <p class="help-block" style="margin:12px 0 0; font-size:12px;">
        <strong>Void</strong> keeps the ledger line but leaves it out of the totals.
        <strong>Delete</strong> removes the line after saving its amount, wording and your name in the ledger deleted-lines trail.
      </p>
      <?php endif; ?>
    </div>
  </div>

  <?php endif; ?>
</div>

<script>
(function () {
  var counts = document.querySelectorAll('input[name^="count["]');
  var mpesa = document.getElementById('mpesa_total');
  var till = document.getElementById('till_total');
  var cashOut = document.getElementById('cash_total');
  var grandOut = document.getElementById('grand_total');
  var postOut = document.getElementById('post_amount');
  var awaitOut = document.getElementById('awaiting_amount');
  if (!counts.length) return;

  function num(el) {
    if (!el) return 0;
    var v = parseFloat((el.value || '0').replace(/,/g, '').replace(/\s/g, ''));
    return isNaN(v) || v < 0 ? 0 : v;
  }
  function money(n) {
    return n.toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  function calc() {
    var cash = 0;
    for (var i = 0; i < counts.length; i++) {
      var input = counts[i];
      var denom = parseFloat(input.getAttribute('data-denom'));
      var c = parseInt(input.value || '0', 10);
      if (isNaN(c) || c < 0) c = 0;
      var line = denom * c;
      cash += line;
      var cell = document.getElementById('line_' + denom);
      if (cell) cell.textContent = money(line);
    }
    var mobile = num(mpesa) + num(till);
    cashOut.textContent = money(cash);
    grandOut.textContent = money(cash + mobile);
    postOut.textContent = money(cash);
    awaitOut.textContent = money(mobile);
  }

  for (var i = 0; i < counts.length; i++) counts[i].addEventListener('input', calc);
  if (mpesa) mpesa.addEventListener('input', calc);
  if (till) till.addEventListener('input', calc);
  calc();
})();
</script>

<?php include "footer.php"; ?>
