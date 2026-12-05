<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/church-functions.php'; ?>

<?php
$givingSettings = null;
try {
    $result = $db->prepare("SELECT * FROM settings LIMIT 1");
    $result->execute();
    $givingSettings = $result->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $givingSettings = null;
}

$paybill         = ($givingSettings && !empty($givingSettings['paybill'])) ? e($givingSettings['paybill']) : '123456';
$paybillAccount  = ($givingSettings && !empty($givingSettings['paybill_account'])) ? e($givingSettings['paybill_account']) : 'Grace Fellowship';
$tillNumber      = ($givingSettings && !empty($givingSettings['till_number'])) ? e($givingSettings['till_number']) : '';
$givingPhone     = ($givingSettings && !empty($givingSettings['phone'])) ? e($givingSettings['phone']) : '+254 712 345 678';
$givingEmail     = ($givingSettings && !empty($givingSettings['email'])) ? e($givingSettings['email']) : 'info@gracefellowship.co.ke';
// The numbers the office can change live in Settings. This page used to print
// hardcoded M-Pesa details that ignored them, so the site could advertise
// different numbers from the ones the church had saved.
$sendMoneyNumber   = $givingPhone;
$givingPaybill     = $paybill;
$givingPaybillAcct = $paybillAccount;
$buyGoodsTill      = $tillNumber !== '' ? $tillNumber : '—';
$bankAccountName   = ($givingSettings && !empty($givingSettings['site_name'])) ? e($givingSettings['site_name']) : 'Grace Fellowship Church Kenya';
$bankName         = 'Equity Bank (Kenya) Limited';
$bankAccountNumber = '0010290889194';
$bankSwiftCode    = 'EQBLKENA';
$targetAmount    = ($givingSettings && isset($givingSettings['target_amount'])) ? (float) str_replace(',', '', (string) $givingSettings['target_amount']) : 0.0;
$collectedAmount = ($givingSettings && isset($givingSettings['collected_amount'])) ? (float) str_replace(',', '', (string) $givingSettings['collected_amount']) : 0.0;
$targetDate      = ($givingSettings && !empty($givingSettings['target_date'])) ? (string) $givingSettings['target_date'] : '';
$targetPercent   = $targetAmount > 0 ? min(100, max(0, ($collectedAmount / $targetAmount) * 100)) : 0.0;
$targetRemaining = max(0.0, $targetAmount - $collectedAmount);
?>

<?php
$pageTitle = "Give / Support";
$pageEyebrow = "Generosity changes lives";
$pageBg = "images/photos/banner-giving.jpg";
$pageBannerKey = 'donate';
include __DIR__ . '/includes/page-banner.php';
?>

<main id="main-content">
  <div class="container">
    <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success animate-fade-in-up" role="alert">
      <i class="fa fa-check-circle"></i>
      <div>
        <strong>Thank you!</strong> Your giving details have been received successfully.
        <?php if (!empty($_GET['receipt'])): ?>
        <br><strong>Your receipt reference: <?= e($_GET['receipt']) ?></strong>
        <br><small>Save it — you can track your giving anytime on the <a href="my-giving.php">My Giving</a> page.</small>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>
    <?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger animate-fade-in-up" role="alert">
      <i class="fa fa-exclamation-circle"></i> Please enter your name, phone number, and a valid amount before submitting.
    </div>
    <?php endif; ?>

    <!-- Giving Hero -->
    <section class="mb-10 animate-fade-in-up" aria-labelledby="giving-hero-title">
      <article class="card card-elevated overflow-hidden">
        <div class="giving-hero">
          <span class="section-eyebrow" style="color:var(--gfc-accent);"><?php echo e(content('page.donate.hero_eyebrow')); ?></span>
          <h2 id="giving-hero-title" class="giving-hero-title"><?php echo e(content('page.donate.hero_title')); ?></h2>
          <p class="giving-hero-subtitle"><?php echo e(content('page.donate.hero_text')); ?></p>
          <blockquote class="giving-verse">&ldquo;<?php echo e(content('page.donate.hero_verse')); ?>&rdquo;</blockquote>
          <button type="button" class="btn btn-accent btn-lg" data-bs-toggle="modal" data-bs-target="#givingModal"><i class="fa fa-heart"></i> Give Online</button>
        </div>

        <div class="p-5">
          <?php if ($targetAmount > 0): ?>
          <div class="card card-bordered mb-8">
            <div class="card-body">
              <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
                <div>
                  <span class="section-eyebrow" style="color:var(--gfc-accent);">Our giving target</span>
                  <h3 class="mb-1">KES <?= number_format($collectedAmount) ?> of KES <?= number_format($targetAmount) ?></h3>
                  <p class="small text-muted mb-0">KES <?= number_format($targetRemaining) ?> still needed<?= $targetDate !== '' && strtotime($targetDate) !== false ? ' by ' . e(date('j M Y', strtotime($targetDate))) : '' ?>.</p>
                </div>
                <strong style="font-size:1.5rem; color:var(--gfc-primary);"><?= number_format($targetPercent, 1) ?>%</strong>
              </div>
              <div class="progress" role="progressbar" aria-valuenow="<?= e(number_format($targetPercent, 1, '.', '')) ?>" aria-valuemin="0" aria-valuemax="100" style="height:10px;">
                <div class="progress-bar" style="width:<?= e(number_format($targetPercent, 1, '.', '')) ?>%; background:var(--gfc-accent);"></div>
              </div>
            </div>
          </div>
          <?php endif; ?>

          <!-- Why We Give -->
          <div class="row g-5 align-items-center mb-8">
            <div class="col-lg-7">
              <img src="<?php echo e(asset_versioned('images/photos/giving.jpg')); ?>" class="img-fluid rounded-xl shadow-lg" alt="Support Our Ministry" loading="lazy">
            </div>
            <div class="col-lg-5">
              <div class="card card-flat h-100">
                <div class="card-body">
                  <h3 class="section-title mb-4">Why We Give</h3>
                  <ul class="list-unstyled">
                    <li class="d-flex align-items-start gap-3 mb-3"><i class="fa fa-check text-success mt-1"></i> <span>Spread the Gospel across Kenya</span></li>
                    <li class="d-flex align-items-start gap-3 mb-3"><i class="fa fa-check text-success mt-1"></i> <span>Support community outreach programmes</span></li>
                    <li class="d-flex align-items-start gap-3 mb-3"><i class="fa fa-check text-success mt-1"></i> <span>Maintain our church facilities</span></li>
                    <li class="d-flex align-items-start gap-3 mb-3"><i class="fa fa-check text-success mt-1"></i> <span>Help the needy and vulnerable</span></li>
                    <li class="d-flex align-items-start gap-3"><i class="fa fa-check text-success mt-1"></i> <span>Train future church leaders</span></li>
                  </ul>
                </div>
              </div>
            </div>
          </div>

          <!-- Giving Methods -->
          <div class="section-header mb-6">
            <span class="section-eyebrow">Ways to give</span>
            <h3 class="section-title">Choose Your Giving Method</h3>
            <div class="section-divider"></div>
            <p class="section-subtitle">Using the options below, you can give your <strong>offerings, tithes, seeds, first-fruits, sacrifices, and pledges.</strong></p>
          </div>

          <div class="giving-methods">
            <!-- M-Pesa -->
            <article class="giving-method">
              <div class="giving-method-icon"><i class="fa fa-mobile-alt"></i></div>
              <h3 class="giving-method-title">M-Pesa</h3>
              <p class="giving-method-desc">Fast, secure mobile giving from anywhere in Kenya.</p>
              <div class="giving-method-details">
                <div class="giving-method-detail"><span class="giving-method-label">Send Money</span><span class="giving-method-value"><?= $sendMoneyNumber ?></span></div>
                <div class="giving-method-detail"><span class="giving-method-label">Paybill Number</span><span class="giving-method-value"><?= $givingPaybill ?></span></div>
                <div class="giving-method-detail"><span class="giving-method-label">Paybill Account</span><span class="giving-method-value"><?= $givingPaybillAcct ?></span></div>
                <div class="giving-method-detail"><span class="giving-method-label">Buy Goods / Till</span><span class="giving-method-value"><?= $buyGoodsTill ?></span></div>
              </div>
            </article>

            <!-- Bank Transfer -->
            <article class="giving-method">
              <div class="giving-method-icon"><i class="fa fa-university"></i></div>
              <h3 class="giving-method-title">Bank Transfer</h3>
              <p class="giving-method-desc">Direct bank transfer for larger gifts and international giving.</p>
              <div class="giving-method-details">
                <div class="giving-method-detail"><span class="giving-method-label">Account Name</span><span class="giving-method-value"><?= $bankAccountName ?></span></div>
                <div class="giving-method-detail"><span class="giving-method-label">Bank</span><span class="giving-method-value"><?= $bankName ?></span></div>
                <div class="giving-method-detail"><span class="giving-method-label">Account Number</span><span class="giving-method-value"><?= $bankAccountNumber ?></span></div>
                <div class="giving-method-detail"><span class="giving-method-label">SWIFT Code</span><span class="giving-method-value"><?= $bankSwiftCode ?></span></div>
              </div>
            </article>

            <!-- In Person -->
            <article class="giving-method">
              <div class="giving-method-icon"><i class="fa fa-hand-holding-heart"></i></div>
              <h3 class="giving-method-title">In Person</h3>
              <p class="giving-method-desc">Bring your offering during any service. Offering boxes at the entrance.</p>
              <div class="giving-method-details">
                <?php for ($slot = 1; $slot <= 4; $slot++): ?>
                <div class="giving-method-detail"><span class="giving-method-label"><?php echo e(content("home.services.{$slot}.day")); ?></span><span class="giving-method-value"><?php echo e(content("home.services.{$slot}.time")); ?></span></div>
                <?php endfor; ?>
                <div class="giving-method-detail"><span class="giving-method-label">Office Hours</span><span class="giving-method-value">Mon-Fri 9AM-5PM</span></div>
              </div>
            </article>
          </div>

          <!-- Quick Reference Cards -->
          <div class="mt-10">
            <h3 class="section-title text-center mb-6">Quick Reference</h3>
            <div class="row g-4">
              <div class="col-md-4">
                <div class="card card-bordered h-100 text-center">
                  <div class="card-body">
                    <div class="feature-icon mx-auto mb-3"><i class="fa fa-mobile-alt"></i></div>
                    <h4 class="giving-method-title mb-3">M-Pesa</h4>
                    <p class="small mb-1"><strong>Send Money:</strong> <?= $sendMoneyNumber ?></p>
                    <p class="small mb-1"><strong>Paybill:</strong> <?= $givingPaybill ?></p>
                    <p class="small mb-1"><strong>Account:</strong> <?= $givingPaybillAcct ?></p>
                    <p class="small mb-0"><strong>Till:</strong> <?= $buyGoodsTill ?></p>
                  </div>
                </div>
              </div>
              <div class="col-md-4">
                <div class="card card-bordered h-100 text-center">
                  <div class="card-body">
                    <div class="feature-icon mx-auto mb-3"><i class="fa fa-university"></i></div>
                    <h4 class="giving-method-title mb-3">Bank Transfer</h4>
                    <p class="small mb-1"><strong>Bank:</strong> <?= $bankName ?></p>
                    <p class="small mb-1"><strong>Account:</strong> <?= $bankAccountNumber ?></p>
                    <p class="small mb-1"><strong>Name:</strong> <?= $bankAccountName ?></p>
                    <p class="small mb-0"><strong>SWIFT:</strong> <?= $bankSwiftCode ?></p>
                  </div>
                </div>
              </div>
              <div class="col-md-4">
                <div class="card card-bordered h-100 text-center">
                  <div class="card-body">
                    <div class="feature-icon mx-auto mb-3"><i class="fa fa-hand-holding-heart"></i></div>
                    <h4 class="giving-method-title mb-3">In Person</h4>
                    <?php for ($slot = 1; $slot <= 4; $slot++): ?>
                    <p class="small mb-1"><strong><?php echo e(content("home.services.{$slot}.day")); ?>:</strong> <?php echo e(content("home.services.{$slot}.time")); ?></p>
                    <?php endfor; ?>
                    <p class="small mb-0"><strong>Office:</strong> Mon-Fri 9AM-5PM</p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </article>
    </section>

    <!-- Giving Modal -->
    <div class="modal fade" id="givingModal" tabindex="-1" aria-labelledby="givingModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-2xl">
          <div class="modal-header border-0 pb-0">
            <h5 class="modal-title" id="givingModalLabel">Give to: <span class="text-accent"><?= $churchName ?></span></h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <form method="post" action="handlers/save-pledge.php">
              <?= csrf_field() ?>
              <div class="mb-4">
                <label class="form-label fw-semibold">Choose how you want to give online</label>
                <div class="giving-choice-group row g-3">
                  <div class="col-md-6">
                    <label class="giving-choice w-100 h-100 d-flex flex-column p-4 border rounded-xl" style="cursor:pointer;">
                      <input type="radio" name="type" value="pledge" checked class="d-none">
                      <div class="text-center">
                        <div class="feature-icon mx-auto mb-2" style="background:rgba(196,162,101,0.15); color:var(--gfc-accent);"><i class="fa fa-calendar-plus"></i></div>
                        <strong>Pledge</strong>
                        <p class="small text-muted mt-1 mb-0">Promise an amount now and fulfil it later</p>
                      </div>
                    </label>
                  </div>
                  <div class="col-md-6">
                    <label class="giving-choice w-100 h-100 d-flex flex-column p-4 border rounded-xl" style="cursor:pointer;">
                      <input type="radio" name="type" value="direct_cash" class="d-none">
                      <div class="text-center">
                        <div class="feature-icon mx-auto mb-2" style="background:rgba(30,125,50,0.15); color:var(--gfc-success);"><i class="fa fa-money-bill-wave"></i></div>
                        <strong>Direct Cash</strong>
                        <p class="small text-muted mt-1 mb-0">Record money you are giving now by M-Pesa, bank, or cash</p>
                      </div>
                    </label>
                  </div>
                </div>
              </div>

              <div class="row g-3">
                <div class="col-md-6">
                  <label for="giving-category" class="form-label">Category <span class="required">*</span></label>
                  <div class="select-wrapper">
                    <select name="category" id="giving-category" class="form-control" required>
                      <?php foreach (['Tithe', 'Offering', 'Seed', 'First-Fruits', 'Sacrifice', 'Thanksgiving', 'Building Fund', 'Missions', 'Welfare', 'Youth & Children', 'Other'] as $givingCategory): ?>
                      <option value="<?= e($givingCategory) ?>"><?= e($givingCategory) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
                <div class="col-md-6">
                  <label for="giving-payment-method" class="form-label">Payment Method <span class="required">*</span></label>
                  <div class="select-wrapper">
                    <select name="payment_method" id="giving-payment-method" class="form-control" required>
                      <option value="">-- Select --</option>
                      <option value="mpesa">M-Pesa</option>
                      <option value="bank">Bank Transfer</option>
                      <option value="cash">Cash</option>
                      <option value="till">M-Pesa Till</option>
                      <option value="paybill">M-Pesa Paybill</option>
                    </select>
                  </div>
                </div>
              </div>

              <div class="row g-3">
                <div class="col-md-6">
                  <label for="giving-amount" class="form-label">Amount <span class="required">*</span></label>
                  <div class="input-group">
                    <span class="input-group-text">KES</span>
                    <input type="number" min="1" step="1" name="amount" id="giving-amount" class="form-control" placeholder="Enter amount" required>
                  </div>
                </div>
                <div class="col-md-6">
                  <label for="giving-name" class="form-label">Your Name <span class="required">*</span></label>
                  <input type="text" name="name" id="giving-name" class="form-control" placeholder="Full name" required>
                </div>
              </div>

              <div class="row g-3">
                <div class="col-md-6">
                  <label for="giving-email" class="form-label">Email</label>
                  <input type="email" name="email" id="giving-email" class="form-control" placeholder="Your email">
                </div>
                <div class="col-md-6">
                  <label for="giving-phone" class="form-label">Phone <span class="required">*</span></label>
                  <input type="tel" name="phone" id="giving-phone" class="form-control" placeholder="Your phone" required>
                </div>
              </div>

              <div class="row g-3">
                <div class="col-12">
                  <label for="giving-mpesa-code" class="form-label">M-Pesa Transaction Code (if applicable)</label>
                  <input type="text" name="mpesa_code" id="giving-mpesa-code" class="form-control" placeholder="e.g. QGH7B4K2LP">
                </div>
              </div>

              <div class="row g-3">
                <div class="col-12">
                  <label for="giving-notes" class="form-label">Notes</label>
                  <textarea name="notes" id="giving-notes" rows="3" class="form-control" placeholder="Purpose, or any additional notes"></textarea>
                </div>
              </div>

              <div class="alert alert-info mb-4">
                <i class="fa fa-info-circle"></i> For direct cash, use Send Money <strong><?= $sendMoneyNumber ?></strong>, Paybill <strong><?= $givingPaybill ?></strong>, Account <strong><?= $givingPaybillAcct ?></strong>, or Till <strong><?= $buyGoodsTill ?></strong>.
              </div>

              <div class="card card-flat mb-4">
                <div class="card-body">
                  <div class="form-check">
                    <input type="checkbox" name="is_recurring" value="1" id="giving-recurring" class="form-check-input">
                    <label class="form-check-label fw-medium" for="giving-recurring">Make this a recurring gift</label>
                  </div>
                  <div class="mt-3" id="giving-recurrence-field" style="display:none;">
                    <label for="giving-recurrence" class="form-label">Frequency</label>
                    <div class="select-wrapper">
                      <select name="recurrence" id="giving-recurrence" class="form-control">
                        <option value="">One-time</option>
                        <option value="weekly">Weekly</option>
                        <option value="monthly">Monthly</option>
                      </select>
                    </div>
                  </div>
                </div>
              </div>

              <button type="submit" name="donate" class="btn btn-accent btn-lg btn-block"><i class="fa fa-heart"></i> Submit Giving Details</button>
              <p class="small text-center mt-3 mb-0">Lost your receipt? <a href="my-giving.php">Look up your giving</a>.</p>
            </form>
          </div>
          <div class="modal-footer border-0 pt-0">
            <p class="small text-muted mb-0">For inquiries about giving, please call <?= $givingPhone ?> or email <?= $givingEmail ?></p>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>

<script>
// Giving modal: toggle recurrence field
document.addEventListener('DOMContentLoaded', () => {
  const recurringCheckbox = document.getElementById('giving-recurring');
  const recurrenceField = document.getElementById('giving-recurrence-field');
  if (recurringCheckbox && recurrenceField) {
    recurringCheckbox.addEventListener('change', () => {
      recurrenceField.style.display = recurringCheckbox.checked ? 'block' : 'none';
    });
  }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>