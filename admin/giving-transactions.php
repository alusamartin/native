<?php
/**
 * Giving ledger — everything imported from M-Pesa and bank statements, in one
 * uniform structure, filtered and totalled by month, category and channel.
 */
require_once __DIR__ . '/../includes/statement-parser.php';

$asPageTitle = 'Giving ledger';
$asPageIntro = 'Money received from M-Pesa and bank statements, sorted into tithes, offerings and the other funds.';
include "header.php";

$ready = true;
$canEditLedger = admin_can('giving.edit');
$canExportLedger = admin_can('giving.export');
$canImportLedger = admin_can('giving.import');
$canRecordLedger = admin_can('giving.record');
try {
    $db->query("SELECT 1 FROM giving_transactions LIMIT 1");
} catch (Exception $e) {
    $ready = false;
}

$ok = get('ok');
$importedCount = (int) get('imported');
$dupeCount = (int) get('dupes');

$month    = trim((string) get('month'));
$category = trim((string) get('category'));
$source   = trim((string) get('source'));
$status   = trim((string) get('status'));
$search   = trim((string) get('q'));

$monthOptions = [];
$filteredCount = 0;
$filteredIn = 0.0;
$rows = [];
$byCategory = [];
$cardMonth = 0.0;
$cardYear = 0.0;
$cardAll = 0.0;
$unreviewed = 0;

if ($ready) {
    $monthOptions = $db->query("SELECT DISTINCT DATE_FORMAT(txn_date, '%Y-%m') AS m FROM giving_transactions ORDER BY m DESC")->fetchAll(PDO::FETCH_COLUMN);

    if ($month === '' && !in_array(date('Y-m'), $monthOptions, true) && $monthOptions) {
        $month = 'all';
    } elseif ($month === '') {
        $month = 'all';
    }

    $where = ["1=1"];
    $params = [];
    if ($month !== 'all' && preg_match('/^\d{4}-\d{2}$/', $month)) {
        $where[] = "DATE_FORMAT(txn_date, '%Y-%m') = :month";
        $params[':month'] = $month;
    }
    if ($category !== '' && in_array($category, stmt_categories(), true)) {
        $where[] = "category = :category";
        $params[':category'] = $category;
    }
    if (in_array($source, ['mpesa', 'bank', 'cash'], true)) {
        $where[] = "source = :source";
        $params[':source'] = $source;
    }
    if (in_array($status, ['unreviewed', 'verified', 'excluded'], true)) {
        $where[] = "status = :status";
        $params[':status'] = $status;
    }
    if ($search !== '') {
        $where[] = "(payer_name LIKE :q OR payer_phone LIKE :q2 OR reference LIKE :q3 OR description LIKE :q4)";
        $params[':q'] = "%$search%";
        $params[':q2'] = "%$search%";
        $params[':q3'] = "%$search%";
        $params[':q4'] = "%$search%";
    }
    $whereSql = implode(' AND ', $where);

    $stmt = $db->prepare("SELECT COUNT(*) AS n, COALESCE(SUM(CASE WHEN direction = 'in' THEN amount ELSE 0 END), 0) AS total
                          FROM giving_transactions WHERE $whereSql");
    $stmt->execute($params);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);
    $filteredCount = (int) ($summary['n'] ?? 0);
    $filteredIn = (float) ($summary['total'] ?? 0);

    $listStmt = $db->prepare("SELECT * FROM giving_transactions WHERE $whereSql ORDER BY txn_date DESC, id DESC LIMIT 400");
    $listStmt->execute($params);
    $rows = $listStmt->fetchAll();

    $catStmt = $db->prepare("SELECT category, COALESCE(SUM(amount), 0) AS total, COUNT(*) AS n
                             FROM giving_transactions WHERE $whereSql AND direction = 'in'
                             GROUP BY category ORDER BY total DESC");
    $catStmt->execute($params);
    $byCategory = $catStmt->fetchAll();

    $cardMonth = (float) $db->query("SELECT COALESCE(SUM(amount),0) FROM giving_transactions
        WHERE direction='in' AND status<>'excluded' AND DATE_FORMAT(txn_date, '%Y-%m') = '" . date('Y-m') . "'")->fetchColumn();
    $cardYear = (float) $db->query("SELECT COALESCE(SUM(amount),0) FROM giving_transactions
        WHERE direction='in' AND status<>'excluded' AND YEAR(txn_date) = " . (int) date('Y'))->fetchColumn();
    $cardAll = (float) $db->query("SELECT COALESCE(SUM(amount),0) FROM giving_transactions
        WHERE direction='in' AND status<>'excluded'")->fetchColumn();
    $unreviewed = (int) $db->query("SELECT COUNT(*) FROM giving_transactions WHERE status='unreviewed'")->fetchColumn();

    // Who created, edited, excluded or deleted each visible line, plus the
    // removals that no longer have a row to sit against.
    $auditByTxn = [];
    $deletions = [];
    try {
        $ids = array_map('intval', array_column($rows, 'id'));
        if ($ids) {
            $in = implode(',', array_fill(0, count($ids), '?'));
            $auditStmt = $db->prepare("SELECT * FROM giving_audit WHERE txn_id IN ($in) ORDER BY created_at ASC, id ASC");
            $auditStmt->execute($ids);
            foreach ($auditStmt->fetchAll() as $entry) {
                $auditByTxn[(int) $entry['txn_id']][] = $entry;
            }
        }
        $deletions = $db->query("SELECT * FROM giving_audit WHERE action = 'deleted' ORDER BY created_at DESC, id DESC LIMIT 20")->fetchAll();
    } catch (Exception $e) {
        $auditByTxn = [];
        $deletions = [];
    }
}

function ledger_query(array $overrides = [])
{
    $base = [
        'month'    => $_GET['month'] ?? '',
        'category' => $_GET['category'] ?? '',
        'source'   => $_GET['source'] ?? '',
        'status'   => $_GET['status'] ?? '',
        'q'        => $_GET['q'] ?? '',
    ];
    return http_build_query(array_filter(array_merge($base, $overrides), function ($v) {
        return $v !== '' && $v !== null;
    }));
}
?>
<style>
  .txn-audit summary { cursor: pointer; font-size: 12px; color: #1a1a1a; }
  .txn-audit ul { list-style: none; margin: 6px 0 0; padding: 0; font-size: 11.5px; line-height: 1.5; }
  .txn-audit li { padding: 6px 0; border-top: 1px solid #eee; }
  .txn-audit li:first-child { border-top: 0; }
</style>
<div class="graphs">

  <?php if ($ok === 'updated'): ?>
    <div class="alert alert-success">Record updated.</div>
  <?php elseif ($ok === 'deleted'): ?>
    <div class="alert alert-success">Record removed from the ledger.</div>
  <?php endif; ?>

  <?php if ($importedCount > 0): ?>
    <div class="alert alert-success">
      <?= $importedCount ?> line<?= $importedCount === 1 ? '' : 's' ?> saved to the ledger<?php if ($dupeCount > 0): ?>, <?= $dupeCount ?> already there and skipped<?php endif; ?>.
    </div>
  <?php endif; ?>

  <?php if (!$ready): ?>
    <div class="as-card">
      <div class="as-card-body">
        <p><strong>The giving ledger table is not installed yet.</strong></p>
        <p>Run <code>database/giving-schema.sql</code> against the database once, then reload this page.</p>
        <pre style="background:#f6f6f6; padding:12px; border-radius:6px;">mysql -u root hillsoft_real &lt; database/giving-schema.sql</pre>
      </div>
    </div>
  <?php else: ?>

  <div class="as-grid as-grid-4" style="margin-bottom:20px;">
    <div class="as-stat">
      <div class="as-stat-icon tone-green"><i class="lnr lnr-gift"></i></div>
      <div>
        <div class="as-stat-value">KES <?= number_format($cardMonth) ?></div>
        <div class="as-stat-label">Received in <?= e(date('F Y')) ?></div>
      </div>
    </div>
    <div class="as-stat">
      <div class="as-stat-icon tone-blue"><i class="lnr lnr-calendar-full"></i></div>
      <div>
        <div class="as-stat-value">KES <?= number_format($cardYear) ?></div>
        <div class="as-stat-label">Received in <?= e(date('Y')) ?></div>
      </div>
    </div>
    <div class="as-stat">
      <div class="as-stat-icon tone-gold"><i class="lnr lnr-chart-bars"></i></div>
      <div>
        <div class="as-stat-value">KES <?= number_format($cardAll) ?></div>
        <div class="as-stat-label">All time</div>
      </div>
    </div>
    <a class="as-stat" href="giving-transactions.php?status=unreviewed&amp;month=all">
      <div class="as-stat-icon tone-amber"><i class="lnr lnr-warning"></i></div>
      <div>
        <div class="as-stat-value"><?= $unreviewed ?></div>
        <div class="as-stat-label">Waiting for review</div>
      </div>
    </a>
  </div>

  <?php if ($canImportLedger): ?>
  <div class="as-card" style="margin-bottom:18px;">
    <div class="as-card-head">
      <h3><i class="lnr lnr-cloud-upload"></i> Statement import</h3>
      <a href="import-statements.php">Upload a statement &rarr;</a>
    </div>
    <div class="as-card-body">
      <p style="margin:0;">Upload an M-Pesa or bank statement as CSV or text, or paste the statement text. PDFs are not read. Each line is read, categorised and shown to you before it is saved, and re-uploading the same statement never double counts.</p>
    </div>
  </div>
  <?php endif; ?>

  <div class="panel-body1">
    <form method="get" class="form-inline" style="margin-bottom:14px; display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
      <select name="month" class="form-control input-sm">
        <option value="all"<?= $month === 'all' ? ' selected' : '' ?>>All months</option>
        <?php foreach ($monthOptions as $m): ?>
          <option value="<?= e($m) ?>"<?= $month === $m ? ' selected' : '' ?>><?= e(date('F Y', strtotime($m . '-01'))) ?></option>
        <?php endforeach; ?>
      </select>

      <select name="category" class="form-control input-sm">
        <option value="">All categories</option>
        <?php foreach (stmt_categories() as $cat): ?>
          <option value="<?= e($cat) ?>"<?= $category === $cat ? ' selected' : '' ?>><?= e($cat) ?></option>
        <?php endforeach; ?>
      </select>

      <select name="source" class="form-control input-sm">
        <option value="">All channels</option>
        <option value="mpesa"<?= $source === 'mpesa' ? ' selected' : '' ?>>M-Pesa</option>
        <option value="bank"<?= $source === 'bank' ? ' selected' : '' ?>>Bank</option>
        <option value="cash"<?= $source === 'cash' ? ' selected' : '' ?>>Cash / manual entry</option>
      </select>

      <select name="status" class="form-control input-sm">
        <option value="">Any status</option>
        <option value="unreviewed"<?= $status === 'unreviewed' ? ' selected' : '' ?>>Unreviewed</option>
        <option value="verified"<?= $status === 'verified' ? ' selected' : '' ?>>Verified</option>
        <option value="excluded"<?= $status === 'excluded' ? ' selected' : '' ?>>Excluded</option>
      </select>

      <input type="text" name="q" class="form-control input-sm" placeholder="Name, phone, reference…" value="<?= e($search) ?>">
      <button type="submit" class="btn btn-sm btn-black"><i class="fa fa-filter"></i> Filter</button>
      <?php if ($canExportLedger): ?>
      <a href="export-transactions.php?<?= e(ledger_query()) ?>" class="btn btn-sm btn-default"><i class="fa fa-download"></i> Export CSV</a>
      <?php endif; ?>
      <span class="text-muted" style="margin-left:auto;">
        <?= $filteredCount ?> record<?= $filteredCount === 1 ? '' : 's' ?> · KES <?= number_format($filteredIn, 2) ?> in
      </span>
    </form>

    <?php if ($byCategory): ?>
    <div style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:16px;">
      <?php foreach ($byCategory as $cat): ?>
        <div style="background:#fff; border:1px solid #e6e6e6; border-radius:8px; padding:10px 14px; min-width:150px;">
          <div style="font-size:11px; text-transform:uppercase; letter-spacing:.06em; color:#888;"><?= e($cat['category']) ?></div>
          <div style="font-size:18px; font-weight:600;">KES <?= number_format((float) $cat['total'], 2) ?></div>
          <div style="font-size:11px; color:#999;"><?= (int) $cat['n'] ?> line<?= (int) $cat['n'] === 1 ? '' : 's' ?></div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div style="overflow-x:auto;">
      <table class="table table-bordered table-hover" style="font-size:13px;">
        <thead>
          <tr>
            <th>Date</th>
            <th>Channel</th>
            <th>Reference</th>
            <th>Payer</th>
            <th>Statement wording</th>
            <th>Category / status</th>
            <th class="text-right">Amount</th>
            <th>History</th>
            <?php if ($canEditLedger): ?><th></th><?php endif; ?>
          </tr>
        </thead>
        <tbody>
          <?php if ($rows): ?>
            <?php foreach ($rows as $row): ?>
              <?php
                $isOut = ($row['direction'] ?? 'in') === 'out';
                $statusTone = $row['status'] === 'verified' ? 'success' : ($row['status'] === 'excluded' ? 'default' : 'warning');
              ?>
              <tr<?= $isOut ? ' style="background:#fff8f0;"' : '' ?>>
                <td style="white-space:nowrap;"><?= e(date('j M Y', strtotime($row['txn_date']))) ?><br><small class="text-muted"><?= e(date('H:i', strtotime($row['txn_date']))) ?></small></td>
                <td><small><?= e(stmt_channel_labels()[$row['channel']] ?? ucfirst((string) $row['channel'])) ?></small></td>
                <td><small><strong><?= e($row['reference'] !== '' ? $row['reference'] : '—') ?></strong></small></td>
                <td>
                  <strong><?= e($row['payer_name'] !== '' ? $row['payer_name'] : '—') ?></strong>
                  <?php if ($row['payer_phone'] !== ''): ?><br><small class="text-muted"><?= e($row['payer_phone']) ?></small><?php endif; ?>
                </td>
                <td style="max-width:280px;"><small><?= e($row['description']) ?></small></td>
                <td style="min-width:210px;">
                  <?php if ($canEditLedger): ?>
                  <form method="post" action="update-transaction.php" class="as-inline-form" style="display:flex; gap:4px; align-items:center;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                    <select name="category" class="form-control input-sm" style="width:130px;">
                      <?php foreach (stmt_categories() as $cat): ?>
                        <option value="<?= e($cat) ?>"<?= $cat === $row['category'] ? ' selected' : '' ?>><?= e($cat) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <select name="status" class="form-control input-sm" style="width:105px;">
                      <option value="unreviewed"<?= $row['status'] === 'unreviewed' ? ' selected' : '' ?>>Unreviewed</option>
                      <option value="verified"<?= $row['status'] === 'verified' ? ' selected' : '' ?>>Verified</option>
                      <option value="excluded"<?= $row['status'] === 'excluded' ? ' selected' : '' ?>>Excluded</option>
                    </select>
                    <button type="submit" class="btn btn-xs btn-default" title="Save"><i class="fa fa-check"></i></button>
                  </form>
                  <?php else: ?>
                  <small><?= e((string) $row['category']) ?></small>
                  <?php endif; ?>
                  <span class="label label-<?= $statusTone ?>"><?= e(ucfirst((string) $row['status'])) ?></span>
                </td>
                <td class="text-right" style="white-space:nowrap;">
                  <strong<?= $isOut ? ' class="text-danger"' : '' ?>><?= $isOut ? '−' : '' ?>KES <?= number_format((float) $row['amount'], 2) ?></strong>
                </td>
                <td style="min-width:130px;">
                  <?php $entries = $auditByTxn[(int) $row['id']] ?? []; ?>
                  <?php if (!$entries): ?>
                    <small class="text-muted">—</small>
                  <?php else: ?>
                    <details class="txn-audit">
                      <summary><?= count($entries) ?> <?= count($entries) === 1 ? 'entry' : 'entries' ?></summary>
                      <ul>
                        <?php foreach ($entries as $entry): ?>
                          <li>
                            <strong><?= e(ucfirst((string) $entry['action'])) ?></strong>
                            <span class="text-muted">· <?= e($entry['actor']) ?> · <?= e(date('j M Y H:i', strtotime($entry['created_at']))) ?></span>
                            <?php if (trim((string) $entry['detail']) !== ''): ?><br><?= e($entry['detail']) ?><?php endif; ?>
                          </li>
                        <?php endforeach; ?>
                      </ul>
                    </details>
                  <?php endif; ?>
                </td>
                <?php if ($canEditLedger): ?>
                <td>
                  <form method="post" action="delete-transaction.php" style="display:inline;" onsubmit="return confirm('Remove this line from the ledger? It will stay in the deleted-lines trail.')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                    <button type="submit" class="btn btn-xs btn-danger"><i class="fa fa-trash"></i></button>
                  </form>
                </td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="<?= $canEditLedger ? 9 : 8 ?>" class="text-center text-muted" style="padding:26px;">
              Nothing in the ledger yet.
              <?php if ($canImportLedger): ?><a href="import-statements.php">Upload a statement</a><?php endif; ?>
              <?php if ($canImportLedger && $canRecordLedger): ?> or <?php endif; ?>
              <?php if ($canRecordLedger): ?><a href="record-contribution.php">record a contribution</a><?php endif; ?>
              <?php if (!$canImportLedger && !$canRecordLedger): ?><span class="text-muted">Ask the finance office to add the first line.</span><?php endif; ?>
            </td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <?php if ($filteredCount > count($rows)): ?>
      <p class="text-muted"><small>Showing the latest <?= count($rows) ?> of <?= $filteredCount ?> records. <?= $canExportLedger ? 'Narrow the filter or export the CSV for the full list.' : 'Narrow the filter to see more.' ?></small></p>
    <?php endif; ?>

    <div class="as-card" style="margin-top:22px;">
      <div class="as-card-head">
        <h3><i class="lnr lnr-trash"></i> Deleted lines</h3>
        <span>Kept here even after the line is gone</span>
      </div>
      <div class="as-card-body tight" style="overflow-x:auto;">
        <table class="table table-bordered" style="margin:0; font-size:13px;">
          <thead>
            <tr>
              <th>When</th>
              <th>What was removed</th>
              <th class="text-right">Amount</th>
              <th>Removed by</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$deletions): ?>
              <tr><td colspan="4" class="text-center text-muted" style="padding:18px;">Nothing has been deleted from the ledger.</td></tr>
            <?php else: ?>
              <?php foreach ($deletions as $gone): ?>
                <tr>
                  <td style="white-space:nowrap;"><?= e(date('j M Y H:i', strtotime($gone['created_at']))) ?></td>
                  <td><small><?= e($gone['detail'] !== '' ? $gone['detail'] : $gone['summary']) ?></small></td>
                  <td class="text-right"><?= $gone['amount'] === null ? '—' : 'KES ' . number_format((float) $gone['amount'], 2) ?></td>
                  <td><?= e($gone['actor']) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <?php endif; ?>

</div>
<?php include "footer.php"; ?>
