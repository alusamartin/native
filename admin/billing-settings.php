<?php
/**
 * The price list behind every quote.
 *
 * Package prices, the extras, VAT and the payment terms live here, not in code,
 * so a studio can raise its rates without a developer. The four tiers are
 * fixed keys — Foundation, Growth, Ministry Pro, Multi-Campus — because a quote
 * stores the key it was priced from.
 */
require_once __DIR__ . '/../includes/connect.php';
require_once __DIR__ . '/../includes/billing.php';

$asPageTitle = 'Billing price list';
$asPageIntro = 'The four packages, the extras, VAT, the deposit and the terms that print on a quote.';
include "header.php";

$ready = billing_boot($db);

$saved = get('saved');
$error = trim((string) get('error'));
?>
<div class="graphs">

  <?php if (!$ready): ?>
    <div class="as-card"><div class="as-card-body">
      <p><strong>The billing tables are not installed yet.</strong></p>
      <p>Run this once with the privileged database account, then reload:</p>
      <pre style="background:#f6f6f6; padding:12px; border-radius:6px;">mysql -u root hillsoft_real &lt; database/billing-schema.sql</pre>
    </div></div>
  <?php else: ?>

    <?php if ($saved === '1'): ?>
      <div class="as-flash success"><i class="lnr lnr-checkmark-circle"></i><div>Price list saved. New quotes use these figures; quotes already sent keep the prices they were sent at.</div></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
      <div class="as-flash error"><i class="lnr lnr-warning"></i><div><?= e($error) ?></div></div>
    <?php endif; ?>

    <?php
    $settings = billing_settings_row($db);
    $tiers = billing_tier_rows($db, false);
    $addons = billing_addon_rows($db, false);
    ?>

    <form method="post" action="save-billing-settings.php">
      <?= csrf_field() ?>

      <div class="as-card" style="margin-bottom:18px;">
        <div class="as-card-head"><h3><i class="lnr lnr-apartment"></i> Who is quoting</h3><span>Prints at the top of every document</span></div>
        <div class="as-card-body">
          <div class="row">
            <div class="col-sm-6">
              <div class="form-group">
                <label>Studio or company name</label>
                <input type="text" name="issuer_name" class="form-control" maxlength="120" value="<?= e($settings['issuer_name']) ?>" placeholder="Required on client documents">
              </div>
            </div>
            <div class="col-sm-6">
              <div class="form-group">
                <label>Tagline</label>
                <input type="text" name="issuer_tagline" class="form-control" maxlength="190" value="<?= e($settings['issuer_tagline']) ?>">
              </div>
            </div>
          </div>
          <div class="row">
            <div class="col-sm-4">
              <div class="form-group">
                <label>Email</label>
                <input type="email" name="issuer_email" class="form-control" maxlength="190" value="<?= e($settings['issuer_email']) ?>" placeholder="Required on client documents">
              </div>
            </div>
            <div class="col-sm-4">
              <div class="form-group">
                <label>Phone</label>
                <input type="text" name="issuer_phone" class="form-control" maxlength="40" value="<?= e($settings['issuer_phone']) ?>" placeholder="Required on client documents">
              </div>
            </div>
            <div class="col-sm-4">
              <div class="form-group">
                <label>Address</label>
                <input type="text" name="issuer_address" class="form-control" maxlength="255" value="<?= e($settings['issuer_address']) ?>">
              </div>
            </div>
          </div>
          <div class="row">
            <div class="col-sm-3">
              <div class="form-group">
                <label>Currency</label>
                <input type="text" name="currency" class="form-control" maxlength="8" value="<?= e($settings['currency']) ?>">
              </div>
            </div>
            <div class="col-sm-3">
              <div class="form-group">
                <label>VAT %</label>
                <input type="number" name="vat_rate" class="form-control" min="0" max="30" step="0.01" value="<?= e((string) $settings['vat_rate']) ?>">
                <p class="help-block" style="font-size:12px;">0 if you are not VAT-registered.</p>
              </div>
            </div>
            <div class="col-sm-3">
              <div class="form-group">
                <label>Deposit %</label>
                <input type="number" name="deposit_percent" class="form-control" min="0" max="100" step="1" value="<?= e((string) $settings['deposit_percent']) ?>">
              </div>
            </div>
            <div class="col-sm-3">
              <div class="form-group">
                <label>Quote valid, days</label>
                <input type="number" name="validity_days" class="form-control" min="1" max="365" value="<?= (int) $settings['validity_days'] ?>">
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="as-card" style="margin-bottom:18px;">
        <div class="as-card-head"><h3><i class="lnr lnr-layers"></i> The four packages</h3><span>One-off build and monthly care</span></div>
        <div class="as-card-body">
          <?php foreach ($tiers as $tier): ?>
            <div style="border:1px solid #ececec; border-radius:8px; padding:14px 16px; margin-bottom:12px;">
              <div class="row">
                <div class="col-sm-3">
                  <div class="form-group" style="margin-bottom:8px;">
                    <label>Name</label>
                    <input type="text" name="tiers[<?= e($tier['tier_key']) ?>][name]" class="form-control" maxlength="80" value="<?= e($tier['name']) ?>">
                  </div>
                  <div class="checkbox" style="margin:0;">
                    <label style="font-weight:400;">
                      <input type="checkbox" name="tiers[<?= e($tier['tier_key']) ?>][is_active]" value="1" <?= !empty($tier['is_active']) ? 'checked' : '' ?>>
                      Offer this package
                    </label>
                  </div>
                </div>
                <div class="col-sm-3">
                  <div class="form-group" style="margin-bottom:8px;">
                    <label>Build fee (<?= e($settings['currency']) ?>)</label>
                    <input type="text" name="tiers[<?= e($tier['tier_key']) ?>][build_fee]" class="form-control" value="<?= e(number_format((float) $tier['build_fee'], 2, '.', '')) ?>">
                  </div>
                  <div class="form-group" style="margin-bottom:0;">
                    <label>Care plan per month</label>
                    <input type="text" name="tiers[<?= e($tier['tier_key']) ?>][monthly_fee]" class="form-control" value="<?= e(number_format((float) $tier['monthly_fee'], 2, '.', '')) ?>">
                  </div>
                </div>
                <div class="col-sm-6">
                  <div class="form-group" style="margin-bottom:8px;">
                    <label>Who it suits</label>
                    <input type="text" name="tiers[<?= e($tier['tier_key']) ?>][audience]" class="form-control" maxlength="190" value="<?= e($tier['audience']) ?>">
                  </div>
                  <div class="form-group" style="margin-bottom:0;">
                    <label>One line of promise</label>
                    <input type="text" name="tiers[<?= e($tier['tier_key']) ?>][tagline]" class="form-control" maxlength="190" value="<?= e($tier['tagline']) ?>">
                  </div>
                </div>
              </div>
              <div class="form-group" style="margin:10px 0 0;">
                <label>What is included — one line each</label>
                <textarea name="tiers[<?= e($tier['tier_key']) ?>][includes]" class="form-control" rows="5"><?= e($tier['includes']) ?></textarea>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="as-card" style="margin-bottom:18px;">
        <div class="as-card-head"><h3><i class="lnr lnr-plus-circle"></i> Extras</h3><span>A monthly figure adds to the care plan</span></div>
        <div class="as-card-body">
          <div style="overflow-x:auto;">
            <table class="table table-bordered" style="margin:0; font-size:13px;">
              <thead>
                <tr>
                  <th style="width:30%;">Label</th>
                  <th style="width:14%;">One-off</th>
                  <th style="width:12%;">Per month</th>
                  <th style="width:34%;">What it means</th>
                  <th style="width:10%;">Offered</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($addons as $addon): ?>
                  <tr>
                    <td><input type="text" class="form-control input-sm" name="addons[<?= e($addon['addon_key']) ?>][label]" maxlength="120" value="<?= e($addon['label']) ?>"></td>
                    <td><input type="text" class="form-control input-sm" name="addons[<?= e($addon['addon_key']) ?>][price]" value="<?= e(number_format((float) $addon['price'], 2, '.', '')) ?>"></td>
                    <td><input type="text" class="form-control input-sm" name="addons[<?= e($addon['addon_key']) ?>][monthly_fee]" value="<?= e(number_format((float) ($addon['monthly_fee'] ?? 0), 2, '.', '')) ?>"></td>
                    <td><input type="text" class="form-control input-sm" name="addons[<?= e($addon['addon_key']) ?>][help]" maxlength="255" value="<?= e($addon['help']) ?>"></td>
                    <td style="text-align:center;">
                      <input type="checkbox" name="addons[<?= e($addon['addon_key']) ?>][is_active]" value="1" <?= !empty($addon['is_active']) ? 'checked' : '' ?>>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="as-card" style="margin-bottom:18px;">
        <div class="as-card-head"><h3><i class="lnr lnr-file-empty"></i> Terms that print</h3><span>One block per document type</span></div>
        <div class="as-card-body">
          <div class="form-group">
            <label>On a quotation</label>
            <textarea name="quote_terms" class="form-control" rows="6"><?= e($settings['quote_terms']) ?></textarea>
          </div>
          <div class="form-group">
            <label>On an invoice</label>
            <textarea name="invoice_terms" class="form-control" rows="4"><?= e($settings['invoice_terms']) ?></textarea>
          </div>
          <div class="form-group" style="margin-bottom:0;">
            <label>On a receipt</label>
            <textarea name="receipt_note" class="form-control" rows="3"><?= e($settings['receipt_note']) ?></textarea>
          </div>
        </div>
      </div>

      <div style="margin-bottom:24px;">
        <button type="submit" class="btn btn-lg btn-black"><i class="fa fa-save"></i> Save price list</button>
        <a href="quotes.php" class="btn btn-lg btn-default" style="margin-left:10px;">Back to quotes</a>
      </div>
    </form>

    <div class="as-card">
      <div class="as-card-head"><h3><i class="lnr lnr-question-circle"></i> Where these numbers come from</h3></div>
      <div class="as-card-body">
        <p style="font-size:13px; color:#555; line-height:1.7; margin:0;">
          Kenyan market rates as at late 2026. A brochure church site quotes at KES 25,000–70,000; a professional custom
          church site at KES 78,000–150,000; a mid-size site with a member portal at KES 300,000–500,000; multi-campus
          work from KES 500,000. Care plans sit at KES 2,500–10,000 a month. The four packages above are priced where
          <em>this</em> system belongs — roles, two-step sign-in, an audit trail and a giving ledger are what separate it
          from a five-page brochure site.
        </p>
        <p style="font-size:12.5px; color:#777; line-height:1.7; margin:10px 0 0;">
          Rule of thumb used on the quote screen: first-year cost should sit under about 1.5% of the church's annual
          giving. Between 1.5% and 3% is a stretch worth naming out loud; above 3%, offer a smaller package, a phased
          build, or a funder.
        </p>
      </div>
    </div>

  <?php endif; ?>
</div>
<?php include "footer.php"; ?>
