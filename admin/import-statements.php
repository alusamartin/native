<?php
/**
 * Import a giving statement.
 *
 * Step 1 uploads the file and reads it; step 2 shows every line it found so a
 * person can untick anything that is not giving and correct a category before
 * it is saved. Nothing reaches the ledger until "Save to ledger" is pressed.
 */
require_once __DIR__ . '/../includes/statement-parser.php';

$asPageTitle = 'Import a giving statement';
$asPageIntro = 'Upload an M-Pesa or bank statement as CSV or text, or paste the statement text, and every line is read, sorted by category and added to one giving ledger.';
include "header.php";

$preview = $_SESSION['stmt_preview'] ?? null;
$step = get('step');
$error = get('error');
$ok = get('ok');

// Recent batches, for the audit trail at the bottom of the page.
$recentImports = [];
try {
    $recentImports = $db->query("SELECT * FROM giving_imports ORDER BY id DESC LIMIT 8")->fetchAll();
} catch (Exception $e) {
    $recentImports = [];
}
?>
<div class="graphs">

  <?php if ($error === 'csrf'): ?>
    <div class="alert alert-danger">Security token expired. Please try again.</div>
  <?php elseif ($error === 'missing'): ?>
    <div class="alert alert-danger">Choose a statement file to upload.</div>
  <?php elseif ($error === 'size'): ?>
    <div class="alert alert-danger">That file is larger than 8 MB. Upload one month at a time.</div>
  <?php elseif ($error === 'pdf'): ?>
    <div class="alert alert-danger">
      <strong>PDFs are not read.</strong> Export the statement as CSV or text, or paste the statement text below.
    </div>
  <?php elseif ($error === 'type'): ?>
    <div class="alert alert-danger">Only CSV, TSV and TXT statements can be read.</div>
  <?php elseif ($error === 'upload'): ?>
    <div class="alert alert-danger">The file could not be saved. Check that <code>uploads/statements/</code> is writable.</div>
  <?php elseif ($error === 'empty'): ?>
    <div class="alert alert-danger">Paste the statement text first.</div>
  <?php elseif ($error === 'paste_size'): ?>
    <div class="alert alert-danger">That is more than 200 KB of pasted text. Paste one month at a time.</div>
  <?php elseif ($error === 'paste_save'): ?>
    <div class="alert alert-danger">The pasted text could not be saved. Check that <code>uploads/statements/</code> is writable.</div>
  <?php elseif ($error === 'expired'): ?>
    <div class="alert alert-warning">That preview expired. Upload the statement again.</div>
  <?php endif; ?>

  <?php if ($ok === 'imported'): ?>
    <div class="alert alert-success">Statement imported. Every line is now in the <a href="giving-transactions.php">giving ledger</a>.</div>
  <?php endif; ?>

  <?php if ($preview && $step === 'review'): ?>

    <?php
    $rows = $preview['rows'];
    $totalIn = 0.0;
    $totalOut = 0.0;
    $byCategory = [];
    foreach ($rows as $r) {
        if (($r['direction'] ?? 'in') === 'in') {
            $totalIn += (float) $r['amount'];
        } else {
            $totalOut += (float) $r['amount'];
        }
        $byCategory[$r['category']] = ($byCategory[$r['category']] ?? 0) + (float) $r['amount'];
    }
    arsort($byCategory);
    ?>

    <div class="as-page-head" style="padding-left:0;">
      <h2 style="margin-top:0;">Review: <?= e($preview['filename']) ?></h2>
      <p>
        <?= count($rows) ?> line<?= count($rows) === 1 ? '' : 's' ?> read ·
        KES <?= number_format($totalIn, 2) ?> in<?php if ($totalOut > 0): ?> ·
        KES <?= number_format($totalOut, 2) ?> out<?php endif; ?> ·
        <?= count($byCategory) ?> categor<?= count($byCategory) === 1 ? 'y' : 'ies' ?>
      </p>
    </div>

    <?php foreach (($preview['notes'] ?? []) as $note): ?>
      <div class="alert alert-warning"><?= e($note) ?></div>
    <?php endforeach; ?>

    <?php if (!empty($preview['unread'])): ?>
      <div class="as-card" style="margin-bottom:18px; border-left:4px solid #e67e22;">
        <div class="as-card-head">
          <h3><i class="lnr lnr-warning"></i> Lines that could not be read</h3>
        </div>
        <div class="as-card-body">
          <p style="margin-top:0;">
            These lines look like statement entries, but no date, amount or reference could be read from them.
            Nothing here has been saved. Check them against the original statement, or record them by hand from
            <a href="record-contribution.php">Record contribution</a>.
          </p>
          <ul class="as-list">
            <?php foreach ($preview['unread'] as $line): ?>
            <li>
              <div class="as-list-main"><code style="font-size:12px;"><?= e($line) ?></code></div>
            </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    <?php endif; ?>

    <?php if (count($byCategory) > 0): ?>
    <div class="as-card" style="margin-bottom:18px;">
      <div class="as-card-head"><h3><i class="lnr lnr-chart-bars"></i> What was found</h3></div>
      <div class="as-card-body tight">
        <ul class="as-list">
          <?php foreach ($byCategory as $name => $sum): ?>
          <li>
            <div class="as-list-main"><strong><?= e($name) ?></strong></div>
            <div class="as-list-side">KES <?= number_format($sum, 2) ?></div>
          </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
    <?php endif; ?>

    <?php if (count($rows) === 0): ?>
      <div class="as-card">
        <div class="as-card-body">
          <p><strong>No money lines were found in this file.</strong></p>
          <p>If the statement is a PDF, a scan or a photo, it has no text this reader can read. Paste the statement text on the upload screen, or ask M-Pesa or the bank for a CSV export.</p>
          <form method="post" action="save-import.php" style="display:inline;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="discard">
            <button type="submit" class="btn btn-black">Try another file</button>
          </form>
        </div>
      </div>
    <?php else: ?>
      <form method="post" action="save-import.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="commit">

        <div class="panel-body1" style="overflow-x:auto;">
          <table class="table table-bordered table-hover" style="font-size:13px;">
            <thead>
              <tr>
                <th style="width:34px;">Keep</th>
                <th>Date</th>
                <th>Channel</th>
                <th>Reference</th>
                <th>Payer</th>
                <th>Statement wording</th>
                <th style="width:180px;">Category</th>
                <th class="text-right">Amount</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $i => $r): ?>
              <tr<?= ($r['direction'] ?? 'in') === 'out' ? ' style="background:#fff8f0;"' : '' ?>>
                <td><input type="checkbox" name="keep[<?= (int) $i ?>]" value="1" checked></td>
                <td><?= e(date('j M Y', strtotime($r['txn_date']))) ?><br><small class="text-muted"><?= e(date('H:i', strtotime($r['txn_date']))) ?></small></td>
                <td><small><?= e(stmt_channel_labels()[$r['channel']] ?? ucfirst((string) $r['channel'])) ?></small></td>
                <td><small><strong><?= e($r['reference'] !== '' ? $r['reference'] : '—') ?></strong></small></td>
                <td>
                  <strong><?= e($r['payer_name'] !== '' ? $r['payer_name'] : '—') ?></strong>
                  <?php if (!empty($r['payer_phone'])): ?><br><small class="text-muted"><?= e($r['payer_phone']) ?></small><?php endif; ?>
                </td>
                <td style="max-width:300px;"><small><?= e($r['description']) ?></small></td>
                <td>
                  <select name="cat[<?= (int) $i ?>]" class="form-control input-sm">
                    <?php foreach (stmt_categories() as $cat): ?>
                      <option value="<?= e($cat) ?>"<?= $cat === $r['category'] ? ' selected' : '' ?>><?= e($cat) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td class="text-right" style="white-space:nowrap;">
                  <strong<?= ($r['direction'] ?? 'in') === 'out' ? ' class="text-danger"' : '' ?>>
                    <?= ($r['direction'] ?? 'in') === 'out' ? '−' : '' ?>KES <?= number_format((float) $r['amount'], 2) ?>
                  </strong>
                  <?php if (($r['direction'] ?? 'in') === 'out'): ?><br><small class="text-muted">money out</small><?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap; margin-top:16px;">
          <button type="submit" class="btn btn-lg btn-black"><i class="fa fa-check"></i> Save to ledger</button>
          <span class="text-muted">Unticked lines are not saved. Lines already imported are skipped automatically.</span>
        </div>
      </form>

      <form method="post" action="save-import.php" style="margin-top:10px;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="discard">
        <button type="submit" class="btn btn-default btn-sm">Discard this statement</button>
      </form>
    <?php endif; ?>

  <?php else: ?>

    <div class="as-grid as-grid-2">
      <div class="as-card">
        <div class="as-card-head">
          <h2><i class="lnr lnr-cloud-upload"></i> Upload a statement</h2>
        </div>
        <div class="as-card-body">
          <form method="post" action="save-import.php" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="preview">

            <div class="as-field">
              <label class="as-label" for="statement">Statement file</label>
              <input class="as-input" type="file" id="statement" name="statement"
                     accept=".csv,.tsv,.txt,text/csv,text/plain" required>
              <p class="as-hint">A CSV or text export from M-Pesa or the bank. Up to 8 MB. <strong>PDFs are not read</strong> — if you only have a PDF, paste its text below.</p>
            </div>

            <div class="as-field">
              <label class="as-label" for="source">Where did it come from?</label>
              <select class="as-input" id="source" name="source">
                <option value="auto">Detect automatically</option>
                <option value="mpesa">M-Pesa</option>
                <option value="bank">Bank</option>
              </select>
            </div>

            <button type="submit" class="btn btn-black btn-lg"><i class="fa fa-upload"></i> Read statement</button>
            <p class="as-hint" style="margin-top:10px;">You will see every line before anything is saved.</p>
          </form>
        </div>
      </div>

      <div class="as-card">
        <div class="as-card-head">
          <h2><i class="lnr lnr-question-circle"></i> What gets read</h2>
        </div>
        <div class="as-card-body">
          <ul style="padding-left:18px; line-height:1.7;">
            <li><strong>M-Pesa statements</strong> — the CSV export. The M-Pesa receipt number becomes the reference, and failed transactions are skipped.</li>
            <li><strong>Bank statements</strong> — a CSV with date, narrative/reference, credit and debit columns. Deposits come in as giving, withdrawals and bank charges come in as money out so they are visible but not counted as giving.</li>
            <li><strong>Categories</strong> are suggested from the wording: <em>Tithe</em>, <em>Offering</em>, <em>Building Fund</em>, <em>Missions</em>, <em>Welfare</em>, <em>Youth &amp; Children</em>, <em>Thanksgiving</em>, <em>Seed</em>, <em>First-Fruits</em>. Anything unclear is marked <em>Uncategorised</em> for you to decide.</li>
            <li><strong>No double counting</strong> — each line is fingerprinted, so uploading the same statement twice adds nothing the second time.</li>
            <li><strong>PDFs, scans and photos are not read</strong> — not even a text PDF. Paste the statement text below instead: that covers an M-Pesa PDF, a bank e-statement, a photo of a printout, or an SMS.</li>
            <li><strong>Unreadable lines are shown</strong>, never dropped: anything that looks like a transaction but cannot be read is listed on the review screen.</li>
          </ul>
        </div>
      </div>
    </div>

    <div class="as-card" style="margin-top:18px;">
      <div class="as-card-head">
        <h2><i class="lnr lnr-file-empty"></i> Paste the statement text</h2>
      </div>
      <div class="as-card-body">
        <p style="margin-top:0;">
          For a PDF, a scan or a photo, an M-Pesa SMS, or text copied from a bank portal.
          Pasted lines are read exactly like an upload, and nothing is saved until you have seen them.
        </p>
        <form method="post" action="save-import.php">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="paste">

          <div class="as-field">
            <label class="as-label" for="paste-text">Statement text</label>
            <textarea class="as-input" id="paste-text" name="text" rows="7" required
                      placeholder="QGH7B4K2LP 2026-11-20 10:00:00 Jane Wanjiru 0723456789 Completed 3,000.00 12,000.00"></textarea>
          </div>

          <div class="as-field">
            <label class="as-label" for="paste-source">Where did it come from?</label>
            <select class="as-input" id="paste-source" name="source">
              <option value="auto">Detect automatically</option>
              <option value="mpesa">M-Pesa</option>
              <option value="bank">Bank</option>
            </select>
          </div>

          <button type="submit" class="btn btn-black"><i class="lnr lnr-file-empty"></i> Read pasted text</button>
        </form>
      </div>
    </div>

  <?php endif; ?>

  <?php if ($recentImports): ?>
  <div class="as-card" style="margin-top:20px;">
    <div class="as-card-head">
      <h3><i class="lnr lnr-file-empty"></i> Recent imports</h3>
      <a href="giving-transactions.php">Open the ledger &rarr;</a>
    </div>
    <div class="as-card-body tight">
      <ul class="as-list">
        <?php foreach ($recentImports as $imp): ?>
        <li>
          <div class="as-list-main">
            <strong><?= e($imp['filename']) ?></strong>
            <span><?= e(ucfirst((string) $imp['source'])) ?> · <?= (int) $imp['rows_imported'] ?> saved<?= (int) $imp['rows_duplicate'] > 0 ? ', ' . (int) $imp['rows_duplicate'] . ' already there' : '' ?> · KES <?= number_format((float) $imp['total_amount'], 2) ?> · <?= e(date('j M Y H:i', strtotime($imp['created_at']))) ?> by <?= e($imp['imported_by']) ?></span>
          </div>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
  <?php endif; ?>

</div>
<?php include "footer.php"; ?>
