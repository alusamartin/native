<?php include "header.php"; ?>
<div id="page-wrapper">
  <div class="graphs">
    <h3 class="blank1">Record Contribution</h3>

    <div class="alert alert-info">
      Money given now (cash, or an M-Pesa or bank payment reported to the office) is also written to the
      <a href="giving-transactions.php">giving ledger</a>, so it counts in the monthly totals beside imported statements.
      A pledge stays a promise until it is confirmed.
    </div>

    <?php if(get("success")): ?>
      <div><?= App::message("success", "Contribution recorded successfully!") ?></div>
    <?php endif; ?>
    <?php if(get("error")): ?>
      <div><?= App::message("error", e(get("error"))) ?></div>
    <?php endif; ?>

    <div class="panel-body">
      <form method="post" action="save-contribution.php" class="form-horizontal">
        <?= csrf_field() ?>

        <div class="row">
          <div class="col-md-6">
            <h4 style="border-bottom:2px solid #1a1a1a; padding-bottom:8px; margin-bottom:15px;">Donor Information</h4>

            <div class="form-group">
              <label>Full Name *</label>
              <input type="text" name="name" class="form-control" placeholder="Donor's full name" required>
            </div>
            <div class="form-group">
              <label>Phone Number *</label>
              <input type="tel" name="phone" class="form-control" placeholder="e.g. 0712345678" required>
            </div>
            <div class="form-group">
              <label>Email Address</label>
              <input type="email" name="email" class="form-control" placeholder="Donor's email (optional)">
            </div>
          </div>

          <div class="col-md-6">
            <h4 style="border-bottom:2px solid #1a1a1a; padding-bottom:8px; margin-bottom:15px;">Contribution Details</h4>

            <div class="form-group">
              <label>Category *</label>
              <select name="category" class="form-control" required>
                <?php foreach (['Tithe', 'Offering', 'Seed', 'First-Fruits', 'Sacrifice', 'Thanksgiving', 'Building Fund', 'Missions', 'Welfare', 'Youth & Children', 'Pledge', 'Other'] as $cat): ?>
                <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Amount (KES) *</label>
              <input type="number" name="amount" class="form-control" min="1" step="1" placeholder="Enter amount" required>
            </div>
            <div class="form-group">
              <label>Payment Method *</label>
              <select name="payment_method" class="form-control" required>
                <option value="">-- Select --</option>
                <option value="cash">Cash</option>
                <option value="mpesa">M-Pesa</option>
                <option value="bank">Bank Transfer</option>
                <option value="till">M-Pesa Till</option>
                <option value="paybill">M-Pesa Paybill</option>
              </select>
            </div>
            <div class="form-group">
              <label>Type *</label>
              <select name="type" class="form-control" required>
                <option value="direct_cash">Direct Cash (given now)</option>
                <option value="pledge">Pledge (promise to give later)</option>
              </select>
            </div>
          </div>
        </div>

        <div class="row">
          <div class="col-md-12">
            <h4 style="border-bottom:2px solid #1a1a1a; padding-bottom:8px; margin-bottom:15px;">Reference &amp; Notes</h4>

            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label>M-Pesa Code / Bank Reference</label>
                  <input type="text" name="mpesa_code" class="form-control" placeholder="e.g. QGH7B4K2LP">
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label>Date *</label>
                  <input type="date" name="date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
              </div>
            </div>
            <div class="form-group">
              <label>Notes</label>
              <textarea name="notes" class="form-control" rows="3" placeholder="Any additional notes..."></textarea>
            </div>
          </div>
        </div>

        <div class="row">
          <div class="col-md-12">
            <div class="checkbox" style="margin-top:0;">
              <label>
                <input type="checkbox" name="auto_confirm" value="1"> Auto-confirm this contribution (skip confirmation step)
              </label>
            </div>
          </div>
        </div>

        <div class="form-group" style="margin-top:20px;">
          <button type="submit" class="btn btn-lg btn-black"><i class="fa fa-save"></i> Record Contribution</button>
          <a href="manage-pledges.php" class="btn btn-lg btn-default" style="margin-left:10px;">Cancel</a>
        </div>
      </form>
    </div>

  </div>
  <?php include "footer.php"; ?>
</div>
