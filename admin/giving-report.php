<?php
/**
 * Printable monthly giving report.
 *
 * One page for the treasurer and the board: what came in, by category and
 * channel, against the month before, how pledges are doing, what still needs
 * review, and which statement batches the figures came from. Nothing here
 * writes to the database.
 */
require_once __DIR__ . '/../includes/statement-parser.php';

$month = trim((string) ($_GET['month'] ?? ''));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
    $month = date('Y-m');
}

$startDate = $month . '-01';
$nextDate  = date('Y-m-01', strtotime($startDate . ' +1 month'));
$prevMonth = date('Y-m', strtotime($startDate . ' -1 month'));
$prevDate  = $prevMonth . '-01';

$start     = $startDate . ' 00:00:00';
$next      = $nextDate . ' 00:00:00';
$prevStart = $prevDate . ' 00:00:00';

$asPageTitle = 'Monthly giving report';
$asPageIntro = 'What came in this month, by category and channel, against the month before — with pledges, review flags and the statements behind the numbers.';
include "header.php";

/* ---------------------------------------------------------------------
 *  Figures
 * ------------------------------------------------------------------ */

$ready = true;
try {
    $db->query("SELECT 1 FROM giving_transactions LIMIT 1");
} catch (Exception $e) {
    $ready = false;
}

$church = ['site_name' => 'Grace Fellowship Church Kenya', 'email' => '', 'phone' => ''];
try {
    $row = $db->query("SELECT site_name, email, phone FROM settings LIMIT 1")->fetch();
    if ($row) {
        $church = $row;
    }
} catch (Exception $e) {
    // Keep the fallback name.
}

$monthOptions = [$month];
$totalIn = 0.0;
$totalOut = 0.0;
$prevIn = 0.0;
$byCategory = [];
$byChannel = [];
$flags = [
    'unreviewed' => ['n' => 0, 'amount' => 0.0],
    'excluded'   => ['n' => 0, 'amount' => 0.0],
];
$pledges = [
    'n' => 0, 'pledged' => 0.0, 'confirmed' => 0.0,
    'fulfilled_n' => 0, 'confirmed_n' => 0, 'pledged_n' => 0, 'cancelled_n' => 0,
];
$outstandingAll = 0.0;
$batches = [];

if ($ready) {
    try {
        $monthOptions = $db->query("SELECT DISTINCT DATE_FORMAT(txn_date, '%Y-%m') AS m FROM giving_transactions ORDER BY m DESC")->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {
        $monthOptions = [];
    }
    if (!in_array($month, $monthOptions, true)) {
        $monthOptions[] = $month;
        rsort($monthOptions);
    }

    $totals = $db->prepare(
        "SELECT
            COALESCE(SUM(CASE WHEN direction = 'in' THEN amount ELSE 0 END), 0) AS money_in,
            COALESCE(SUM(CASE WHEN direction = 'out' THEN amount ELSE 0 END), 0) AS money_out
         FROM giving_transactions
         WHERE status <> 'excluded' AND txn_date >= :a AND txn_date < :b"
    );
    $totals->execute([':a' => $start, ':b' => $next]);
    $row = $totals->fetch(PDO::FETCH_ASSOC);
    $totalIn = (float) ($row['money_in'] ?? 0);
    $totalOut = (float) ($row['money_out'] ?? 0);

    $totals->execute([':a' => $prevStart, ':b' => $start]);
    $row = $totals->fetch(PDO::FETCH_ASSOC);
    $prevIn = (float) ($row['money_in'] ?? 0);

    $catNow = $db->prepare(
        "SELECT category, COUNT(*) AS n, COALESCE(SUM(amount), 0) AS total
         FROM giving_transactions
         WHERE direction = 'in' AND status <> 'excluded' AND txn_date >= :a AND txn_date < :b
         GROUP BY category ORDER BY total DESC"
    );
    $catNow->execute([':a' => $start, ':b' => $next]);
    foreach ($catNow->fetchAll() as $cat) {
        $byCategory[$cat['category']] = ['now' => (float) $cat['total'], 'n' => (int) $cat['n'], 'prev' => 0.0];
    }

    $catPrev = $db->prepare(
        "SELECT category, COALESCE(SUM(amount), 0) AS total
         FROM giving_transactions
         WHERE direction = 'in' AND status <> 'excluded' AND txn_date >= :a AND txn_date < :b
         GROUP BY category"
    );
    $catPrev->execute([':a' => $prevStart, ':b' => $start]);
    foreach ($catPrev->fetchAll() as $cat) {
        if (!isset($byCategory[$cat['category']])) {
            $byCategory[$cat['category']] = ['now' => 0.0, 'n' => 0, 'prev' => 0.0];
        }
        $byCategory[$cat['category']]['prev'] = (float) $cat['total'];
    }
    uasort($byCategory, function ($a, $b) {
        return $b['now'] <=> $a['now'];
    });

    $chan = $db->prepare(
        "SELECT channel, COUNT(*) AS n, COALESCE(SUM(amount), 0) AS total
         FROM giving_transactions
         WHERE direction = 'in' AND status <> 'excluded' AND txn_date >= :a AND txn_date < :b
         GROUP BY channel ORDER BY total DESC"
    );
    $chan->execute([':a' => $start, ':b' => $next]);
    $byChannel = $chan->fetchAll();

    $flagStmt = $db->prepare(
        "SELECT status, COUNT(*) AS n,
                COALESCE(SUM(CASE WHEN direction = 'in' THEN amount ELSE 0 END), 0) AS amount
         FROM giving_transactions
         WHERE status IN ('unreviewed', 'excluded') AND txn_date >= :a AND txn_date < :b
         GROUP BY status"
    );
    $flagStmt->execute([':a' => $start, ':b' => $next]);
    foreach ($flagStmt->fetchAll() as $flag) {
        if (isset($flags[$flag['status']])) {
            $flags[$flag['status']] = ['n' => (int) $flag['n'], 'amount' => (float) $flag['amount']];
        }
    }

    try {
        $pledgeStmt = $db->prepare(
            "SELECT COUNT(*) AS n,
                    COALESCE(SUM(CAST(amount AS DECIMAL(12,2))), 0) AS pledged,
                    COALESCE(SUM(amount_confirmed), 0) AS confirmed,
                    SUM(status = 'fulfilled') AS fulfilled_n,
                    SUM(status = 'confirmed') AS confirmed_n,
                    SUM(status = 'pledged') AS pledged_n,
                    SUM(status = 'cancelled') AS cancelled_n
             FROM pledges WHERE date >= :a AND date < :b"
        );
        $pledgeStmt->execute([':a' => $startDate, ':b' => $nextDate]);
        $pledges = array_merge($pledges, array_map(function ($v) {
            return is_numeric($v) ? (float) $v : 0;
        }, $pledgeStmt->fetch(PDO::FETCH_ASSOC) ?: []));
        $pledges['n'] = (int) $pledges['n'];

        $outstandingAll = (float) $db->query(
            "SELECT COALESCE(SUM(GREATEST(CAST(amount AS DECIMAL(12,2)) - COALESCE(amount_confirmed, 0), 0)), 0)
             FROM pledges WHERE status IN ('pledged', 'confirmed')"
        )->fetchColumn();
    } catch (Exception $e) {
        // Pledges table missing: leave the section empty.
    }

    try {
        $batchStmt = $db->prepare("SELECT * FROM giving_imports WHERE created_at >= :a AND created_at < :b ORDER BY created_at");
        $batchStmt->execute([':a' => $start, ':b' => $next]);
        $batches = $batchStmt->fetchAll();
    } catch (Exception $e) {
        $batches = [];
    }
}

$fulfilment = $pledges['pledged'] > 0
    ? min(100, ($pledges['confirmed'] / $pledges['pledged']) * 100)
    : 0.0;

$channelLabels = stmt_channel_labels();

/** Progress-vs-last-month cell. */
function report_change($now, $prev)
{
    if ($prev <= 0) {
        return '<span class="text-muted">—</span>';
    }
    $diff = $now - $prev;
    $pct = ($diff / $prev) * 100;
    $tone = $diff >= 0 ? 'text-success' : 'text-danger';
    $sign = $diff >= 0 ? '+' : '&minus;';
    return '<span class="' . $tone . '">' . $sign . number_format(abs($diff), 2)
        . ' (' . $sign . number_format(abs($pct), 1) . '%)</span>';
}
?>
<style>
  .report-head {
    display: flex; justify-content: space-between; align-items: flex-start;
    gap: 18px; flex-wrap: wrap; margin-bottom: 18px;
  }
  .report-head h2 { margin: 0 0 4px; font-size: 22px; }
  .report-meta { color: #6b7280; font-size: 12.5px; line-height: 1.7; }
  .report-table th, .report-table td { font-size: 12.5px; vertical-align: middle; }
  .report-table td.num, .report-table th.num { text-align: right; white-space: nowrap; }
  .report-table tfoot td { font-weight: 600; background: #fafafa; }
  .report-note { color: #6b7280; font-size: 11.5px; margin-top: 10px; }
  .report-bar { height: 6px; background: #eee; border-radius: 999px; overflow: hidden; }
  .report-bar span { display: block; height: 100%; background: #27ae60; }

  @media print {
    @page { margin: 14mm; }
    body { background: #fff !important; }
    .left-side, .header-section, footer, .as-page-head,
    .no-print, .as-nav-backdrop, .as-flash { display: none !important; }
    .main-content, .as-shell { margin: 0 !important; padding: 0 !important; }
    .as-card { box-shadow: none !important; border: 1px solid #ddd !important; margin-bottom: 12px !important; }
    .as-card, .as-stat, .report-table, tr { break-inside: avoid; }
    a { color: #000 !important; text-decoration: none !important; }
    .as-grid { display: block !important; }
  }
</style>

<div class="graphs">

  <?php if (!$ready): ?>
    <div class="as-card">
      <div class="as-card-body">
        <p><strong>The giving ledger is not installed yet.</strong></p>
        <p>Run <code>database/giving-schema.sql</code> once, then reload this report.</p>
      </div>
    </div>
  <?php else: ?>

  <div class="report-head">
    <div>
      <h2><?= e($church['site_name']) ?></h2>
      <div class="report-meta">
        <strong>Monthly giving report — <?= e(date('F Y', strtotime($startDate))) ?></strong><br>
        Prepared by <?= e($asFirstName) ?> on <?= e(date('j F Y, H:i')) ?>
        <?php if (!empty($church['phone']) || !empty($church['email'])): ?>
          <br><?= e(trim(($church['phone'] ?? '') . '  ' . ($church['email'] ?? ''))) ?>
        <?php endif; ?>
      </div>
    </div>

    <div class="no-print" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
      <form method="get" class="form-inline" style="display:flex; gap:8px; align-items:center;">
        <select name="month" class="form-control input-sm" onchange="this.form.submit()">
          <?php foreach ($monthOptions as $option): ?>
            <option value="<?= e($option) ?>"<?= $option === $month ? ' selected' : '' ?>>
              <?= e(date('F Y', strtotime($option . '-01'))) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-sm btn-black"><i class="fa fa-eye"></i> View</button>
      </form>
      <button type="button" class="btn btn-sm btn-black" onclick="window.print()">
        <i class="fa fa-print"></i> Print / save as PDF
      </button>
      <a href="giving-transactions.php" class="btn btn-sm btn-default">Open ledger</a>
    </div>
  </div>

  <div class="as-grid as-grid-4" style="margin-bottom:18px;">
    <div class="as-stat">
      <div class="as-stat-icon tone-green"><i class="lnr lnr-gift"></i></div>
      <div>
        <div class="as-stat-value">KES <?= number_format($totalIn, 2) ?></div>
        <div class="as-stat-label">Received in <?= e(date('F', strtotime($startDate))) ?></div>
      </div>
    </div>
    <div class="as-stat">
      <div class="as-stat-icon tone-blue"><i class="lnr lnr-calendar-full"></i></div>
      <div>
        <div class="as-stat-value">KES <?= number_format($prevIn, 2) ?></div>
        <div class="as-stat-label"><?= e(date('F', strtotime($prevDate))) ?> (month before)</div>
      </div>
    </div>
    <div class="as-stat">
      <div class="as-stat-icon tone-gold"><i class="lnr lnr-chart-bars"></i></div>
      <div>
        <div class="as-stat-value"><?= $prevIn > 0 ? report_change($totalIn, $prevIn) : '—' ?></div>
        <div class="as-stat-label">Change on last month</div>
      </div>
    </div>
    <div class="as-stat">
      <div class="as-stat-icon tone-amber"><i class="lnr lnr-warning"></i></div>
      <div>
        <div class="as-stat-value">KES <?= number_format($totalOut, 2) ?></div>
        <div class="as-stat-label">Money out (charges, withdrawals)</div>
      </div>
    </div>
  </div>

  <div class="as-card" style="margin-bottom:18px;">
    <div class="as-card-head">
      <h3><i class="lnr lnr-list"></i> Totals by category</h3>
      <span class="report-meta"><?= e(date('F Y', strtotime($startDate))) ?> against <?= e(date('F Y', strtotime($prevDate))) ?></span>
    </div>
    <div class="as-card-body tight" style="overflow-x:auto;">
      <table class="table table-bordered report-table">
        <thead>
          <tr>
            <th>Category</th>
            <th class="num">This month</th>
            <th class="num">Lines</th>
            <th class="num">Last month</th>
            <th class="num">Change</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$byCategory): ?>
            <tr><td colspan="5" class="text-center text-muted">No giving was recorded in <?= e(date('F Y', strtotime($startDate))) ?>.</td></tr>
          <?php else: ?>
            <?php foreach ($byCategory as $name => $cat): ?>
              <tr>
                <td><?= e($name) ?></td>
                <td class="num"><strong><?= number_format($cat['now'], 2) ?></strong></td>
                <td class="num"><?= (int) $cat['n'] ?></td>
                <td class="num"><?= $cat['prev'] > 0 ? number_format($cat['prev'], 2) : '—' ?></td>
                <td class="num"><?= report_change($cat['now'], $cat['prev']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
        <tfoot>
          <tr>
            <td>Total received</td>
            <td class="num"><?= number_format($totalIn, 2) ?></td>
            <td class="num"></td>
            <td class="num"><?= number_format($prevIn, 2) ?></td>
            <td class="num"><?= report_change($totalIn, $prevIn) ?></td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>

  <div class="as-grid as-grid-2" style="margin-bottom:18px;">
    <div class="as-card">
      <div class="as-card-head"><h3><i class="lnr lnr-cloud-upload"></i> By channel</h3></div>
      <div class="as-card-body tight">
        <table class="table report-table">
          <thead>
            <tr><th>Channel</th><th class="num">Lines</th><th class="num">Amount</th><th class="num">Share</th></tr>
          </thead>
          <tbody>
            <?php if (!$byChannel): ?>
              <tr><td colspan="4" class="text-muted">Nothing received this month.</td></tr>
            <?php else: ?>
              <?php foreach ($byChannel as $channel): ?>
                <?php $label = $channelLabels[$channel['channel']] ?? ucfirst((string) $channel['channel']); ?>
                <?php $share = $totalIn > 0 ? ((float) $channel['total'] / $totalIn) * 100 : 0; ?>
                <tr>
                  <td><?= e($label) ?></td>
                  <td class="num"><?= (int) $channel['n'] ?></td>
                  <td class="num"><?= number_format((float) $channel['total'], 2) ?></td>
                  <td class="num"><?= number_format($share, 1) ?>%</td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="as-card">
      <div class="as-card-head"><h3><i class="lnr lnr-warning"></i> Needs attention</h3></div>
      <div class="as-card-body">
        <table class="table report-table">
          <tbody>
            <tr>
              <td>Waiting for review</td>
              <td class="num"><?= (int) $flags['unreviewed']['n'] ?> line<?= (int) $flags['unreviewed']['n'] === 1 ? '' : 's' ?></td>
              <td class="num">KES <?= number_format($flags['unreviewed']['amount'], 2) ?></td>
            </tr>
            <tr>
              <td>Excluded from totals</td>
              <td class="num"><?= (int) $flags['excluded']['n'] ?> line<?= (int) $flags['excluded']['n'] === 1 ? '' : 's' ?></td>
              <td class="num">KES <?= number_format($flags['excluded']['amount'], 2) ?></td>
            </tr>
          </tbody>
        </table>
        <p class="report-note" style="margin:0;">
          Unreviewed money is included in the totals above until someone verifies it.
          Excluded money is left out of every total on this page.
        </p>
      </div>
    </div>
  </div>

  <div class="as-card" style="margin-bottom:18px;">
    <div class="as-card-head">
      <h3><i class="lnr lnr-gift"></i> Pledges recorded in <?= e(date('F Y', strtotime($startDate))) ?></h3>
      <span class="report-meta"><?= (int) $pledges['n'] ?> pledge<?= (int) $pledges['n'] === 1 ? '' : 's' ?></span>
    </div>
    <div class="as-card-body">
      <div class="as-grid as-grid-4" style="margin-bottom:14px;">
        <div class="as-stat">
          <div>
            <div class="as-stat-value">KES <?= number_format($pledges['pledged'], 2) ?></div>
            <div class="as-stat-label">Promised</div>
          </div>
        </div>
        <div class="as-stat">
          <div>
            <div class="as-stat-value">KES <?= number_format($pledges['confirmed'], 2) ?></div>
            <div class="as-stat-label">Confirmed as received</div>
          </div>
        </div>
        <div class="as-stat">
          <div>
            <div class="as-stat-value"><?= number_format($fulfilment, 1) ?>%</div>
            <div class="as-stat-label">Fulfilment</div>
          </div>
        </div>
        <div class="as-stat">
          <div>
            <div class="as-stat-value">KES <?= number_format($outstandingAll, 2) ?></div>
            <div class="as-stat-label">Outstanding, all open pledges</div>
          </div>
        </div>
      </div>

      <div class="report-bar" style="margin-bottom:14px;"><span style="width:<?= number_format($fulfilment, 1, '.', '') ?>%"></span></div>

      <table class="table report-table">
        <thead>
          <tr><th>Status</th><th class="num">Count</th></tr>
        </thead>
        <tbody>
          <tr><td>Pledged, not yet confirmed</td><td class="num"><?= (int) $pledges['pledged_n'] ?></td></tr>
          <tr><td>Partly or fully confirmed</td><td class="num"><?= (int) $pledges['confirmed_n'] ?></td></tr>
          <tr><td>Fulfilled</td><td class="num"><?= (int) $pledges['fulfilled_n'] ?></td></tr>
          <tr><td>Cancelled</td><td class="num"><?= (int) $pledges['cancelled_n'] ?></td></tr>
        </tbody>
      </table>
      <p class="report-note" style="margin:0;">
        Fulfilment compares the confirmed amount with the amount promised for pledges dated in this month.
        A pledge only reaches the giving totals when it is confirmed.
      </p>
    </div>
  </div>

  <div class="as-card" style="margin-bottom:18px;">
    <div class="as-card-head">
      <h3><i class="lnr lnr-file-empty"></i> Statements behind these figures</h3>
      <span class="report-meta"><?= count($batches) ?> batch<?= count($batches) === 1 ? '' : 'es' ?> imported this month</span>
    </div>
    <div class="as-card-body tight" style="overflow-x:auto;">
      <table class="table table-bordered report-table">
        <thead>
          <tr>
            <th>Imported</th>
            <th>File</th>
            <th>Source</th>
            <th class="num">Lines saved</th>
            <th class="num">Already there</th>
            <th class="num">Value</th>
            <th>By</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$batches): ?>
            <tr><td colspan="7" class="text-center text-muted">No statements were imported in <?= e(date('F Y', strtotime($startDate))) ?>.</td></tr>
          <?php else: ?>
            <?php foreach ($batches as $batch): ?>
              <tr>
                <td><?= e(date('j M Y H:i', strtotime($batch['created_at']))) ?></td>
                <td><strong><?= e($batch['filename']) ?></strong></td>
                <td><?= e(ucfirst((string) $batch['source'])) ?></td>
                <td class="num"><?= (int) $batch['rows_imported'] ?></td>
                <td class="num"><?= (int) $batch['rows_duplicate'] ?></td>
                <td class="num"><?= number_format((float) $batch['total_amount'], 2) ?></td>
                <td><?= e($batch['imported_by']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
      <p class="report-note" style="padding:0 12px 12px;">
        Totals count money in and exclude lines marked excluded; bank charges and withdrawals are shown separately as money out.
        Each figure can be traced to a line in <a href="giving-transactions.php?month=<?= e($month) ?>">the giving ledger</a>.
      </p>
    </div>
  </div>

  <?php endif; ?>

</div>
<?php include "footer.php"; ?>
