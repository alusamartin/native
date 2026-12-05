<?php
include "header.php";
$canLedger = admin_can('giving.ledger');
$canRecordGiving = admin_can('giving.record');
?>
<div id="page-wrapper">
  <div class="graphs">
    <h3 class="blank1">Manage Pledges &amp; Contributions</h3>

    <?php if(get("success")): ?>
      <div><?= App::message("success", "Action completed successfully!") ?></div>
    <?php endif; ?>

    <?php if(get("ledger") === 'excluded'): ?>
      <div class="alert alert-warning">
        <strong>Money taken out of the giving totals.</strong>
        KES <?= number_format((float) get("amount"), 2) ?> from
        <?= (int) get("lines") ?> ledger line<?= (int) get("lines") === 1 ? '' : 's' ?>
        was marked <em>excluded</em>, not deleted, because this pledge is no longer marked as received.
        <?php if ($canLedger): ?>
        Restore it from <a href="giving-transactions.php?status=excluded&amp;month=all">Giving ledger</a>
        if the money did arrive.
        <?php else: ?>
        Ask a Finance Officer or Church Administrator to restore it from the Giving ledger if the money did arrive.
        <?php endif; ?>
      </div>
    <?php elseif(get("ledger") === 'cleared'): ?>
      <div class="alert alert-warning">
        KES <?= number_format((float) get("amount"), 2) ?> was cleared from this pledge's confirmed total.
        No giving-ledger line was found for it, so the totals did not change.
      </div>
    <?php elseif(get("ledger") === 'failed'): ?>
      <div class="alert alert-danger">
        <strong>The pledge was saved, but its money did not reach the giving ledger.</strong>
        The monthly totals and the board report will miss it until it is recorded.
        Check that the ledger is installed (<code>database/giving-schema.sql</code>), then
        <?php if ($canRecordGiving || $canLedger): ?>
          <?php if ($canRecordGiving): ?><a href="record-contribution.php">record the contribution</a> again<?php endif; ?>
          <?php if ($canRecordGiving && $canLedger): ?> or <?php endif; ?>
          <?php if ($canLedger): ?>correct it in the <a href="giving-transactions.php">giving ledger</a><?php endif; ?>.
        <?php else: ?>
          ask a Finance Officer or Church Administrator to record or correct it in the giving ledger.
        <?php endif; ?>
      </div>
    <?php endif; ?>
    <?php if(get("failed") === 'csrf'): ?>
      <div><?= App::message("error", "Security token expired.") ?></div>
    <?php endif; ?>
    <?php if(get("failed") === 'invalid'): ?>
      <div><?= App::message("error", "Invalid request.") ?></div>
    <?php endif; ?>

    <?php
    $filter = get("filter") ?: 'all';
    $search = trim(get("q"));
    $allowedFilters = ['all', 'pledged', 'confirmed', 'fulfilled', 'cancelled'];
    if (!in_array($filter, $allowedFilters)) $filter = 'all';

    $where = "1=1";
    $params = [];
    // receipt_ref may not exist on installs that never loaded the public site; check first
    $hasReceipt = false;
    try {
        foreach ($db->query("SHOW COLUMNS FROM pledges")->fetchAll(PDO::FETCH_ASSOC) as $c) {
            if ($c['Field'] === 'receipt_ref') { $hasReceipt = true; break; }
        }
    } catch (Exception $e) {}
    if ($filter !== 'all') {
        $where .= " AND status = :status";
        $params[':status'] = $filter;
    }
    if ($search !== '') {
        $where .= " AND (name LIKE :q OR phone LIKE :q2 OR email LIKE :q3" . ($hasReceipt ? " OR receipt_ref LIKE :q4" : "") . ")";
        $params[':q'] = "%$search%";
        $params[':q2'] = "%$search%";
        $params[':q3'] = "%$search%";
        if ($hasReceipt) $params[':q4'] = "%$search%";
    }

    $sql = "SELECT * FROM pledges WHERE $where ORDER BY id DESC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $pledges = $stmt->fetchAll();

    $sumSql = "SELECT
        COUNT(*) as total_count,
        COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN CAST(amount AS DECIMAL(12,2)) ELSE 0 END), 0) as total_amount,
        COALESCE(SUM(CASE WHEN status IN ('confirmed','fulfilled') THEN amount_confirmed ELSE 0 END), 0) as confirmed_total,
        COALESCE(SUM(CASE WHEN status IN ('pledged','confirmed')
            THEN GREATEST(CAST(amount AS DECIMAL(12,2)) - COALESCE(amount_confirmed, 0), 0)
            ELSE 0 END), 0) as outstanding_total
        FROM pledges WHERE 1=1";
    $sumStmt = $db->query($sumSql);
    $totals = $sumStmt->fetch(PDO::FETCH_ASSOC);
    ?>

    <!-- Summary Cards -->
    <div class="row" style="margin-bottom:20px;">
      <div class="col-md-3">
        <div style="background:#1a1a1a; color:#fff; padding:20px; border-radius:8px; text-align:center;">
          <h4 style="margin:0; font-size:28px;">KES <?= number_format($totals['total_amount']) ?></h4>
          <p style="margin:5px 0 0; opacity:0.8;">Total Pledged</p>
        </div>
      </div>
      <div class="col-md-3">
        <div style="background:#27ae60; color:#fff; padding:20px; border-radius:8px; text-align:center;">
          <h4 style="margin:0; font-size:28px;">KES <?= number_format($totals['confirmed_total']) ?></h4>
          <p style="margin:5px 0 0; opacity:0.8;">Confirmed</p>
        </div>
      </div>
      <div class="col-md-3">
        <div style="background:#e67e22; color:#fff; padding:20px; border-radius:8px; text-align:center;">
          <h4 style="margin:0; font-size:28px;">KES <?= number_format($totals['outstanding_total']) ?></h4>
          <p style="margin:5px 0 0; opacity:0.8;">Outstanding</p>
        </div>
      </div>
      <div class="col-md-3">
        <div style="background:#2980b9; color:#fff; padding:20px; border-radius:8px; text-align:center;">
          <h4 style="margin:0; font-size:28px;"><?= $totals['total_count'] ?></h4>
          <p style="margin:5px 0 0; opacity:0.8;">Total Records</p>
        </div>
      </div>
    </div>

    <!-- Filters & Search -->
    <div class="row" style="margin-bottom:15px;">
      <div class="col-md-6">
        <div class="btn-group">
          <a href="?filter=all&q=<?= urlencode($search) ?>" class="btn btn-sm <?= $filter==='all' ? 'btn-black' : 'btn-default' ?>">All</a>
          <a href="?filter=pledged&q=<?= urlencode($search) ?>" class="btn btn-sm <?= $filter==='pledged' ? 'btn-black' : 'btn-default' ?>">Pledged</a>
          <a href="?filter=confirmed&q=<?= urlencode($search) ?>" class="btn btn-sm <?= $filter==='confirmed' ? 'btn-black' : 'btn-default' ?>">Confirmed</a>
          <a href="?filter=fulfilled&q=<?= urlencode($search) ?>" class="btn btn-sm <?= $filter==='fulfilled' ? 'btn-black' : 'btn-default' ?>">Fulfilled</a>
          <a href="?filter=cancelled&q=<?= urlencode($search) ?>" class="btn btn-sm <?= $filter==='cancelled' ? 'btn-black' : 'btn-default' ?>">Cancelled</a>
        </div>
      </div>
      <div class="col-md-6 text-right">
        <form method="get" class="form-inline">
          <input type="hidden" name="filter" value="<?= e($filter) ?>">
          <div class="input-group input-group-sm">
            <input type="text" name="q" class="form-control" placeholder="Search name, phone, email..." value="<?= e($search) ?>">
            <span class="input-group-btn">
              <button class="btn btn-black" type="submit"><i class="fa fa-search"></i></button>
            </span>
          </div>
        </form>
      </div>
    </div>

    <!-- Pledges Table -->
    <div class="panel-body1">
      <?php $pledgeModals = ''; ?>
      <table class="table table-bordered table-hover" style="font-size:13px;">
        <thead>
          <tr>
            <th>#</th>
            <th>Name</th>
            <th>Phone</th>
            <th>Receipt</th>
            <th>Amount</th>
            <th>Category</th>
            <th>Type</th>
            <th>Payment</th>
            <th>Confirmed</th>
            <th>Status</th>
            <th>Date</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (count($pledges) > 0): ?>
            <?php foreach ($pledges as $row): ?>
              <?php
                $statusClass = 'default';
                if ($row['status'] === 'confirmed') $statusClass = 'success';
                elseif ($row['status'] === 'fulfilled') $statusClass = 'info';
                elseif ($row['status'] === 'pledged') $statusClass = 'warning';
                elseif ($row['status'] === 'cancelled') $statusClass = 'danger';

                $methodLabels = ['mpesa'=>'M-Pesa','bank'=>'Bank','cash'=>'Cash','till'=>'Till','paybill'=>'Paybill'];
                $methodLabel = isset($methodLabels[$row['payment_method']]) ? $methodLabels[$row['payment_method']] : '-';
              ?>
              <tr>
                <td><?= $row['id'] ?></td>
                <td><strong><?= e($row['name']) ?></strong></td>
                <td><?= e($row['phone']) ?></td>
                <td><small><strong><?= e($row['receipt_ref'] ?? '') ?></strong></small><?php if (!empty($row['is_recurring'])): ?><br><span class="label label-info">Recurring<?= $row['recurrence'] ? ' · ' . e($row['recurrence']) : '' ?></span><?php endif; ?></td>
                <td><strong>KES <?= number_format($row['amount']) ?></strong></td>
                <td><?= e($row['category']) ?></td>
                <td><?= $row['type'] === 'pledge' ? 'Pledge' : 'Direct' ?></td>
                <td><?= $methodLabel ?></td>
                <td>
                  <?php if ($row['status'] === 'confirmed'): ?>
                    <span class="text-success"><strong>KES <?= number_format($row['amount_confirmed']) ?></strong></span>
                    <br><small>by <?= e($row['confirmed_by']) ?></small>
                  <?php else: ?>
                    <span class="text-muted">-</span>
                  <?php endif; ?>
                </td>
                <td><span class="label label-<?= $statusClass ?>"><?= ucfirst($row['status']) ?></span></td>
                <td><?= e($row['date']) ?></td>
                <td style="white-space:nowrap;">
                  <?php if ($row['status'] === 'pledged'): ?>
                    <button class="btn btn-xs btn-success" data-toggle="modal" data-target="#confirmModal<?= $row['id'] ?>">
                      <i class="fa fa-check"></i> Confirm
                    </button>
                  <?php endif; ?>
                  <button class="btn btn-xs btn-info" data-toggle="modal" data-target="#statusModal<?= $row['id'] ?>">
                    <i class="fa fa-pencil"></i> Status
                  </button>
                  <form method="post" action="delete-pledge.php?id=<?= $row['id'] ?>" style="display:inline;" onsubmit="return confirm('Delete this record?')">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-xs btn-danger"><i class="fa fa-trash"></i></button>
                  </form>
                </td>
              </tr>

              <?php ob_start(); ?>
              <!-- Confirm Modal (Partial Confirmation) -->
              <div class="modal fade" id="confirmModal<?= $row['id'] ?>" tabindex="-1" role="dialog">
                <div class="modal-dialog" role="document">
                  <div class="modal-content">
                    <form method="post" action="confirm-contribution.php">
                      <?= csrf_field() ?>
                      <input type="hidden" name="id" value="<?= $row['id'] ?>">
                      <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Confirm Contribution</h4>
                      </div>
                      <div class="modal-body">
                        <p><strong>Donor:</strong> <?= e($row['name']) ?> (<?= e($row['phone']) ?>)</p>
                        <p><strong>Total Pledged:</strong> KES <?= number_format($row['amount']) ?></p>
                        <p><strong>Category:</strong> <?= e($row['category']) ?></p>
                        <div class="form-group">
                          <label>Amount to Confirm (KES)</label>
                          <input type="number" name="amount_confirmed" class="form-control" min="1" step="1" max="<?= $row['amount'] ?>" value="<?= $row['amount'] ?>" required>
                          <small class="text-muted">You can confirm a partial amount (e.g. person pledged 10,000 but only 5,000 confirmed so far)</small>
                        </div>
                        <div class="form-group">
                          <label>M-Pesa Code / Bank Reference</label>
                          <input type="text" name="mpesa_code" class="form-control" placeholder="e.g. QGH7B4K2LP" value="<?= e($row['mpesa_code']) ?>">
                        </div>
                        <div class="form-group">
                          <label>Confirmed By (your name)</label>
                          <input type="text" name="confirmed_by" class="form-control" placeholder="Admin name" required>
                        </div>
                      </div>
                      <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Confirm Payment</button>
                      </div>
                    </form>
                  </div>
                </div>
              </div>

              <!-- Status Change Modal -->
              <div class="modal fade" id="statusModal<?= $row['id'] ?>" tabindex="-1" role="dialog">
                <div class="modal-dialog" role="document">
                  <div class="modal-content">
                    <form method="post" action="update-pledge.php">
                      <?= csrf_field() ?>
                      <input type="hidden" name="id" value="<?= $row['id'] ?>">
                      <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Change Status</h4>
                      </div>
                      <div class="modal-body">
                        <p><strong><?= e($row['name']) ?> - KES <?= number_format($row['amount']) ?></strong></p>
                        <div class="form-group">
                          <label>Status</label>
                          <select name="status" class="form-control">
                            <option value="pledged" <?= $row['status']==='pledged' ? 'selected' : '' ?>>Pledged</option>
                            <option value="confirmed" <?= $row['status']==='confirmed' ? 'selected' : '' ?>>Confirmed</option>
                            <option value="fulfilled" <?= $row['status']==='fulfilled' ? 'selected' : '' ?>>Fulfilled</option>
                            <option value="cancelled" <?= $row['status']==='cancelled' ? 'selected' : '' ?>>Cancelled</option>
                          </select>
                        </div>
                      </div>
                      <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Status</button>
                      </div>
                    </form>
                  </div>
                </div>
              </div>

              <?php $pledgeModals .= ob_get_clean(); ?>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="12" class="text-center text-muted">No records found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
      <?= $pledgeModals ?>
    </div>

  </div>
  <?php include "footer.php"; ?>
</div>
