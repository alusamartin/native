<?php
/**
 * Build a quote.
 *
 * The top of the page asks what the church can afford and what it needs; the
 * right-hand panel prices it as you go and names the tier those answers point
 * at. Nothing is charged here: this page only fills in the offer.
 */
require_once __DIR__ . '/../includes/connect.php';
require_once __DIR__ . '/../includes/billing.php';

$editId = (int) get('id');
$asPageTitle = $editId ? 'Edit quote' : 'New quote';
$asPageIntro = 'Choose the package that matches the church\'s budget and the work they need, then save it as a quotation you can send.';
include "header.php";

$ready = billing_boot($db);

$error = trim((string) get('error'));
if (!$ready) {
    ?>
    <div class="graphs">
      <div class="as-card">
        <div class="as-card-body">
          <p><strong>The billing tables are not installed yet.</strong></p>
          <p>Run <code>billing-schema.sql</code> once with the privileged database account, then reload this page.</p>
          <pre style="background:#f6f6f6; padding:12px; border-radius:6px;">mysql -u root hillsoft_real &lt; database/billing-schema.sql</pre>
        </div>
      </div>
    </div>
    <?php
    include "footer.php";
    exit;
}

$settings = billing_settings_row($db);
$tiers = billing_tier_rows($db);
$addons = billing_addon_rows($db);
$features = billing_features();

$doc = $editId ? billing_document_by_id($db, $editId) : null;
if ($editId && (!$doc || $doc['doc_type'] !== 'quote')) {
    ?>
    <div class="graphs">
      <div class="as-card"><div class="as-card-body">
        <p><strong>That quote was not found.</strong></p>
        <p><a href="quotes.php">Back to quotes</a></p>
      </div></div>
    </div>
    <?php
    include "footer.php";
    exit;
}
if ($doc && $doc['status'] !== 'draft') {
    ?>
    <div class="graphs">
      <div class="as-card"><div class="as-card-body">
        <p><strong>This quote has already been sent.</strong></p>
        <p>A sent quote is a record of what the church was offered, so it is no longer editable.
           Open it and use <em>Duplicate as new quote</em> to work from a copy.</p>
        <p><a href="quote-view.php?id=<?= (int) $doc['id'] ?>" class="btn btn-black">Open <?= e($doc['reference']) ?></a></p>
      </div></div>
    </div>
    <?php
    include "footer.php";
    exit;
}

/* Features that a package normally covers, ticked for a new quote so the
   recommendation starts from what the package really includes. */
$tierFeatureDefaults = billing_tier_feature_defaults();

$allowedTierKeys = array_column($tiers, 'tier_key');
$requestedTier = trim((string) get('tier'));
$tierKey = in_array($requestedTier, $allowedTierKeys, true) ? $requestedTier : 'growth';
if ($doc && in_array($doc['tier_key'], $allowedTierKeys, true)) {
    $tierKey = $doc['tier_key'];
}

$selectedFeatures = $doc ? billing_clean_features(explode(',', (string) $doc['features'])) : ($tierFeatureDefaults[$tierKey] ?? []);
$selectedAddons = [];
if ($doc) {
    foreach (billing_document_items($db, (int) $doc['id']) as $item) {
        if ($item['kind'] === 'addon' && $item['item_key'] !== '') {
            $selectedAddons[] = $item['item_key'];
        }
    }
}

$value = function ($key, $default = '') use ($doc) {
    if (is_array($doc) && isset($doc[$key]) && $doc[$key] !== null) {
        return $doc[$key];
    }
    return $default;
};
$issueDate = $doc && $doc['issue_date'] ? $doc['issue_date'] : date('Y-m-d');
$validUntil = $doc && $doc['valid_until'] ? $doc['valid_until'] : date('Y-m-d', strtotime('+' . max(1, (int) $settings['validity_days']) . ' days'));
$terms = $doc && trim((string) $doc['terms']) !== '' ? $doc['terms'] : $settings['quote_terms'];

/* What the browser needs to do the same arithmetic the server will redo. */
$jsTiers = [];
foreach ($tiers as $tier) {
    $jsTiers[$tier['tier_key']] = [
        'name'    => $tier['name'],
        'build'   => (float) $tier['build_fee'],
        'monthly' => (float) $tier['monthly_fee'],
    ];
}
$jsAddons = [];
foreach ($addons as $addon) {
    $jsAddons[$addon['addon_key']] = [
        'price'   => (float) $addon['price'],
        'monthly' => (float) ($addon['monthly_fee'] ?? 0),
    ];
}
$jsFeaturePoints = [];
foreach ($features as $key => $meta) {
    $jsFeaturePoints[$key] = (int) $meta[1];
}
?>

<style>
  .tier-card { position: relative; display: block; border: 2px solid #e2e2e2; border-radius: 10px; padding: 14px 16px; cursor: pointer; background: #fff; height: 100%; margin-bottom: 12px; }
  .tier-card input { position: absolute; opacity: 0; width: 0; height: 0; }
  .tier-card.is-selected { border-color: #1a1a1a; background: #fafafa; }
  .tier-card .tier-badge { display: none; position: absolute; top: 10px; right: 10px; background: #27ae60; color: #fff; font-size: 10px; font-weight: 700; letter-spacing: .05em; padding: 3px 8px; border-radius: 999px; text-transform: uppercase; }
  .tier-card.is-recommended .tier-badge { display: inline-block; }
  .tier-card .tier-price { font-size: 21px; font-weight: 700; }
  .summary-panel { position: sticky; top: 70px; }
  .summary-row { display: flex; justify-content: space-between; gap: 10px; padding: 5px 0; font-size: 13px; }
  .summary-row.total { border-top: 2px solid #1a1a1a; margin-top: 8px; padding-top: 10px; font-size: 17px; font-weight: 700; }
  .feature-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 4px 16px; }
  .feature-grid label { font-weight: 400; font-size: 13px; display: flex; gap: 7px; align-items: flex-start; padding: 4px 0; }
  .feature-grid small { color: #999; }
  .band-pill { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
  .band-comfortable { background: #e8f6ec; color: #1e7a3c; }
  .band-stretch { background: #fff4e0; color: #9a6200; }
  .band-high { background: #fdeaea; color: #a12020; }
  .band-unknown { background: #eee; color: #666; }
</style>

<div class="graphs">

  <?php if ($error !== ''): ?>
    <div><?= App::message('error', $error) ?></div>
  <?php endif; ?>

  <form method="post" action="save-quote.php" id="quoteForm">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) ($doc['id'] ?? 0) ?>">

    <div class="row">
      <div class="col-md-8">

        <div class="as-card" style="margin-bottom:16px;">
          <div class="as-card-head">
            <h3><i class="lnr lnr-apartment"></i> The church</h3>
            <span>What goes on the document</span>
          </div>
          <div class="as-card-body">
            <div class="row">
              <div class="col-sm-6">
                <div class="form-group">
                  <label for="church_name">Church name *</label>
                  <input type="text" id="church_name" name="church_name" class="form-control" required maxlength="150"
                         value="<?= e((string) $value('church_name')) ?>" placeholder="e.g. Ruiru Baptist Church">
                </div>
              </div>
              <div class="col-sm-6">
                <div class="form-group">
                  <label for="church_location">Town or area</label>
                  <input type="text" id="church_location" name="church_location" class="form-control" maxlength="120"
                         value="<?= e((string) $value('church_location')) ?>" placeholder="e.g. Ruiru, Kiambu">
                </div>
              </div>
            </div>
            <div class="row">
              <div class="col-sm-4">
                <div class="form-group">
                  <label for="contact_name">Contact person</label>
                  <input type="text" id="contact_name" name="contact_name" class="form-control" maxlength="120"
                         value="<?= e((string) $value('contact_name')) ?>" placeholder="Pastor or administrator">
                </div>
              </div>
              <div class="col-sm-4">
                <div class="form-group">
                  <label for="contact_phone">Phone</label>
                  <input type="tel" id="contact_phone" name="contact_phone" class="form-control" maxlength="40"
                         value="<?= e((string) $value('contact_phone')) ?>">
                </div>
              </div>
              <div class="col-sm-4">
                <div class="form-group">
                  <label for="contact_email">Email</label>
                  <input type="email" id="contact_email" name="contact_email" class="form-control" maxlength="190"
                         value="<?= e((string) $value('contact_email')) ?>">
                </div>
              </div>
            </div>
            <div class="row">
              <div class="col-sm-6">
                <div class="form-group">
                  <label for="congregation_size">Members, roughly</label>
                  <input type="number" id="congregation_size" name="congregation_size" class="form-control" min="0" max="200000" step="10"
                         value="<?= (int) $value('congregation_size', 0) ?: '' ?>" placeholder="e.g. 320">
                  <p class="help-block" style="font-size:12px;">Size sets the floor on the tier: 150+ cannot run on Foundation.</p>
                </div>
              </div>
              <div class="col-sm-6">
                <div class="form-group">
                  <label for="monthly_giving">Monthly giving, KES</label>
                  <input type="text" id="monthly_giving" name="monthly_giving" class="form-control" inputmode="decimal"
                         value="<?= $value('monthly_giving', 0) > 0 ? e(number_format((float) $value('monthly_giving'), 0, '.', '')) : '' ?>" placeholder="e.g. 450000">
                  <p class="help-block" style="font-size:12px;">Used only to test affordability. It never appears on the quote.</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="as-card" style="margin-bottom:16px;">
          <div class="as-card-head">
            <h3><i class="lnr lnr-layers"></i> Package</h3>
            <span id="recHint">Recommendation appears on the package it fits</span>
          </div>
          <div class="as-card-body">
            <div class="row">
              <?php foreach ($tiers as $tier): ?>
                <div class="col-sm-6">
                  <label class="tier-card<?= $tier['tier_key'] === $tierKey ? ' is-selected' : '' ?>" data-tier="<?= e($tier['tier_key']) ?>">
                    <span class="tier-badge">Recommended</span>
                    <input type="radio" name="tier_key" value="<?= e($tier['tier_key']) ?>"
                           <?= $tier['tier_key'] === $tierKey ? 'checked' : '' ?>>
                    <div style="font-size:11px; text-transform:uppercase; letter-spacing:.08em; color:#8a8a8a;"><?= e($tier['name']) ?></div>
                    <div class="tier-price"><?= billing_kes($tier['build_fee']) ?></div>
                    <div style="font-size:12px; color:#666;">build · <?= billing_kes($tier['monthly_fee']) ?>/month care</div>
                    <p style="font-size:12px; color:#777; margin:8px 0 0; line-height:1.4;"><?= e($tier['audience']) ?></p>
                  </label>
                </div>
              <?php endforeach; ?>
            </div>
            <p class="help-block" style="font-size:12px; margin:4px 0 0;">
              Prices come from the <?php if (admin_can('billing.pricing')): ?><a href="billing-settings.php">price list</a><?php else: ?>price list<?php endif; ?>. Change a package there and every new quote follows it.
            </p>
          </div>
        </div>

        <div class="as-card" style="margin-bottom:16px;">
          <div class="as-card-head">
            <h3><i class="lnr lnr-checkmark-circle"></i> What they need</h3>
            <span>Complexity score <strong id="scoreOut">0</strong></span>
          </div>
          <div class="as-card-body">
            <div class="feature-grid">
              <?php foreach ($features as $key => $meta): ?>
                <label>
                  <input type="checkbox" name="features[]" value="<?= e($key) ?>" data-points="<?= (int) $meta[1] ?>"
                         <?= in_array($key, $selectedFeatures, true) ? 'checked' : '' ?>>
                  <span><?= e($meta[0]) ?> <small>(<?= (int) $meta[1] ?>)</small></span>
                </label>
              <?php endforeach; ?>
            </div>
            <p class="help-block" style="font-size:12px; margin:12px 0 0;">
              The recommendation is the smallest package whose own list already covers everything ticked here —
              so a church wanting the giving ledger lands on Growth, SMS and office roles on Ministry Pro, and a second
              campus on Multi-Campus. The points are effort and risk, not pages.
            </p>
          </div>
        </div>

        <div class="as-card" style="margin-bottom:16px;">
          <div class="as-card-head">
            <h3><i class="lnr lnr-plus-circle"></i> Extras</h3>
            <span>Optional, priced per line</span>
          </div>
          <div class="as-card-body">
            <?php foreach ($addons as $addon): ?>
              <label style="display:flex; gap:10px; align-items:flex-start; font-weight:400; padding:8px 0; border-bottom:1px solid #f1f1f1;">
                <input type="checkbox" name="addons[]" value="<?= e($addon['addon_key']) ?>"
                       <?= in_array($addon['addon_key'], $selectedAddons, true) ? 'checked' : '' ?>>
                <span style="flex:1;">
                  <strong><?= e($addon['label']) ?></strong><br>
                  <small class="text-muted"><?= e($addon['help']) ?></small>
                </span>
                <span style="white-space:nowrap; text-align:right;">
                  <?= billing_kes($addon['price']) ?>
                  <?php if ((float) ($addon['monthly_fee'] ?? 0) > 0): ?>
                    <br><small class="text-muted">+ <?= billing_kes($addon['monthly_fee']) ?>/mo</small>
                  <?php endif; ?>
                </span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="as-card" style="margin-bottom:16px;">
          <div class="as-card-head">
            <h3><i class="lnr lnr-file-empty"></i> The offer</h3>
            <span>Dates, discount and terms</span>
          </div>
          <div class="as-card-body">
            <div class="row">
              <div class="col-sm-3">
                <div class="form-group">
                  <label for="discount_amount">Discount (KES)</label>
                  <input type="text" id="discount_amount" name="discount_amount" class="form-control" inputmode="decimal"
                         value="<?= (float) $value('discount_amount', 0) > 0 ? e(number_format((float) $value('discount_amount'), 0, '.', '')) : '' ?>" placeholder="0">
                </div>
              </div>
              <div class="col-sm-3">
                <div class="form-group">
                  <label for="vat_rate">VAT %</label>
                  <input type="number" id="vat_rate" name="vat_rate" class="form-control" min="0" max="30" step="0.01"
                         value="<?= e((string) ($doc ? $doc['vat_rate'] : $settings['vat_rate'])) ?>">
                </div>
              </div>
              <div class="col-sm-3">
                <div class="form-group">
                  <label for="maintenance_months">Care plan, months</label>
                  <input type="number" id="maintenance_months" name="maintenance_months" class="form-control" min="1" max="60"
                         value="<?= (int) $value('maintenance_months', 12) ?>">
                </div>
              </div>
              <div class="col-sm-3">
                <div class="form-group">
                  <label for="issue_date">Issue date</label>
                  <input type="date" id="issue_date" name="issue_date" class="form-control" value="<?= e($issueDate) ?>">
                </div>
              </div>
            </div>
            <div class="row">
              <div class="col-sm-6">
                <div class="form-group">
                  <label for="valid_until">Valid until</label>
                  <input type="date" id="valid_until" name="valid_until" class="form-control" value="<?= e($validUntil) ?>">
                </div>
              </div>
              <div class="col-sm-6">
                <div class="form-group">
                  <label for="notes">Note to the church</label>
                  <input type="text" id="notes" name="notes" class="form-control" maxlength="255"
                         value="<?= e((string) $value('notes')) ?>" placeholder="e.g. includes moving their old sermon audio">
                </div>
              </div>
            </div>
            <div class="form-group">
              <label for="terms">Terms printed on the quote</label>
              <textarea id="terms" name="terms" class="form-control" rows="6"><?= e((string) $terms) ?></textarea>
            </div>
          </div>
        </div>

      </div>

      <div class="col-md-4">
        <div class="as-card summary-panel">
          <div class="as-card-head">
            <h3><i class="lnr lnr-calculator"></i> Live total</h3>
          </div>
          <div class="as-card-body">
            <div class="summary-row"><span>Package build</span><span id="outBuild">0.00</span></div>
            <div class="summary-row"><span>Extras</span><span id="outAddons">0.00</span></div>
            <div class="summary-row"><span>Subtotal</span><span id="outSubtotal">0.00</span></div>
            <div class="summary-row"><span>Discount</span><span id="outDiscount">0.00</span></div>
            <div class="summary-row"><span>VAT</span><span id="outVat">0.00</span></div>
            <div class="summary-row total"><span>Total</span><span id="outTotal">0.00</span></div>
            <div class="summary-row"><span>Deposit to start</span><span id="outDeposit">0.00</span></div>

            <hr style="margin:14px 0;">
            <div class="summary-row"><span>Care plan</span><span id="outMonthly">0.00</span></div>
            <div class="summary-row"><span>First year in all</span><span id="outFirstYear">0.00</span></div>

            <hr style="margin:14px 0;">
            <div style="font-size:12px; color:#666; margin-bottom:6px;">Share of annual giving</div>
            <div style="font-size:22px; font-weight:700;" id="outRatio">—</div>
            <div style="margin-top:6px;"><span class="band-pill band-unknown" id="outBand">no figure</span></div>
            <p style="font-size:11.5px; color:#777; line-height:1.5; margin:10px 0 0;" id="outBandNote">
              Add the church's monthly giving to test whether this price is affordable.
            </p>

            <hr style="margin:14px 0;">
            <div style="font-size:12px; color:#666;">Suggested package</div>
            <div style="font-size:16px; font-weight:700;" id="outTier">—</div>
            <p style="font-size:11.5px; color:#777; line-height:1.5; margin:6px 0 0;" id="outTierNote"></p>

            <button type="submit" class="btn btn-lg btn-black" style="width:100%; margin-top:16px;">
              <i class="fa fa-save"></i> <?= $doc ? 'Save changes' : 'Save quotation' ?>
            </button>
            <a href="quotes.php" class="btn btn-default" style="width:100%; margin-top:8px;">Cancel</a>
          </div>
        </div>
      </div>
    </div>
  </form>
</div>

<script>
(function () {
  var tiers = <?= json_encode($jsTiers) ?>;
  var addons = <?= json_encode($jsAddons) ?>;
  var points = <?= json_encode($jsFeaturePoints) ?>;
  var tierFeatures = <?= json_encode($tierFeatureDefaults) ?>;
  var depositPercent = <?= json_encode((float) $settings['deposit_percent']) ?>;

  var form = document.getElementById('quoteForm');
  if (!form) return;

  var order = ['foundation', 'growth', 'ministry_pro', 'multi_campus'];
  var names = {};
  order.forEach(function (key) { names[key] = tiers[key] ? tiers[key].name : key; });

  function num(id) {
    var el = document.getElementById(id);
    if (!el) return 0;
    var v = parseFloat(String(el.value || '0').replace(/,/g, '').replace(/\s/g, ''));
    return isNaN(v) || v < 0 ? 0 : v;
  }
  function fmt(n) {
    return n.toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  function selectedTier() {
    var r = form.querySelector('input[name="tier_key"]:checked');
    return r ? r.value : '';
  }
  function score() {
    var total = 0;
    form.querySelectorAll('input[name="features[]"]:checked').forEach(function (box) {
      total += parseInt(box.getAttribute('data-points') || '0', 10) || 0;
    });
    return total;
  }
  function recommended() {
    var picked = [];
    form.querySelectorAll('input[name="features[]"]:checked').forEach(function (box) { picked.push(box.value); });

    var byScore = 'multi_campus';
    for (var i = 0; i < order.length; i++) {
      var covered = tierFeatures[order[i]] || [];
      var missing = picked.some(function (feature) { return covered.indexOf(feature) === -1; });
      if (!missing) { byScore = order[i]; break; }
    }

    var size = num('congregation_size');
    var bySize = size >= 1500 ? 'multi_campus' : (size >= 500 ? 'ministry_pro' : (size >= 150 ? 'growth' : 'foundation'));
    return order[Math.max(order.indexOf(byScore), order.indexOf(bySize))];
  }
  function band(ratio) {
    if (ratio === null) return ['unknown', 'no figure', 'Add the church\'s monthly giving to test whether this price is affordable.'];
    if (ratio <= 1.5) return ['comfortable', 'comfortable', 'Under 1.5% of annual giving — inside the band churches can usually sustain.'];
    if (ratio <= 3) return ['stretch', 'stretch', 'Between 1.5% and 3% of annual giving — workable, but name it in the meeting.'];
    return ['high', 'too high', 'Above 3% of annual giving — offer a smaller package, a phased build or a funder.'];
  }

  function calc() {
    var tier = tiers[selectedTier()] || { build: 0, monthly: 0 };
    var addonOneOff = 0, addonMonthly = 0;
    form.querySelectorAll('input[name="addons[]"]:checked').forEach(function (box) {
      var a = addons[box.value];
      if (!a) return;
      addonOneOff += a.price;
      addonMonthly += a.monthly;
    });

    var subtotal = tier.build + addonOneOff;
    var discount = Math.min(num('discount_amount'), subtotal);
    var vatRate = Math.min(num('vat_rate'), 30);
    var vat = (subtotal - discount) * vatRate / 100;
    var total = subtotal - discount + vat;
    var deposit = total * depositPercent / 100;
    var monthly = tier.monthly + addonMonthly;
    var months = Math.max(1, parseInt(document.getElementById('maintenance_months').value || '12', 10) || 12);
    var firstYear = total + monthly * months;

    document.getElementById('outBuild').textContent = fmt(tier.build);
    document.getElementById('outAddons').textContent = fmt(addonOneOff);
    document.getElementById('outSubtotal').textContent = fmt(subtotal);
    document.getElementById('outDiscount').textContent = fmt(discount);
    document.getElementById('outVat').textContent = fmt(vat);
    document.getElementById('outTotal').textContent = fmt(total);
    document.getElementById('outDeposit').textContent = fmt(deposit);
    document.getElementById('outMonthly').textContent = fmt(monthly);
    document.getElementById('outFirstYear').textContent = fmt(firstYear);

    var giving = num('monthly_giving');
    var ratio = giving > 0 ? (firstYear / (giving * 12)) * 100 : null;
    document.getElementById('outRatio').textContent = ratio === null ? '—' : ratio.toFixed(2) + '%';
    var b = band(ratio);
    var pill = document.getElementById('outBand');
    pill.className = 'band-pill band-' + b[0];
    pill.textContent = b[1];
    document.getElementById('outBandNote').textContent = b[2];

    var rec = recommended();
    document.getElementById('outTier').textContent = names[rec] || rec;
    document.getElementById('scoreOut').textContent = score();
    document.getElementById('outTierNote').textContent =
      'Complexity score ' + score() + '. You have ' + (names[selectedTier()] || 'nothing') + ' selected.';
    document.getElementById('recHint').textContent = 'Recommends ' + (names[rec] || rec);

    form.querySelectorAll('.tier-card').forEach(function (card) {
      card.classList.toggle('is-recommended', card.getAttribute('data-tier') === rec);
      var input = card.querySelector('input');
      card.classList.toggle('is-selected', !!(input && input.checked));
    });
  }

  form.addEventListener('input', calc);
  form.addEventListener('change', calc);
  form.querySelectorAll('.tier-card').forEach(function (card) {
    card.addEventListener('click', function () {
      var input = card.querySelector('input');
      if (input) { input.checked = true; calc(); }
    });
  });
  calc();
})();
</script>

<?php include "footer.php"; ?>
