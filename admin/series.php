<?php
$asPageTitle = 'Sermon series';
$asPageIntro = 'One name per series keeps the archive easy to follow. Rename a series to fix a spelling, or merge two names that mean the same thing.';
include "header.php";
include_once __DIR__ . '/../includes/church-functions.php';
include_once __DIR__ . '/../includes/content.php';

$seriesList = church_series_list($db, false);
$seriesDetails = church_series_details_map($db, array_column($seriesList, 'name'));

$unfiled = [];
$unfiledTotal = 0;
$messageTotal = 0;
try {
    $unfiled = $db->query(
        "SELECT id, title, COALESCE(sermon_date,'') AS sermon_date FROM sermons
         WHERE series='' OR series IS NULL ORDER BY id DESC LIMIT 40"
    )->fetchAll(PDO::FETCH_ASSOC);
    $unfiledTotal = (int) $db->query("SELECT COUNT(*) FROM sermons WHERE series='' OR series IS NULL")->fetchColumn();
    $messageTotal = (int) $db->query("SELECT COUNT(*) FROM sermons")->fetchColumn();
} catch (Exception $e) {
    $unfiled = [];
}

// The handler reports what it actually moved, so the page never guesses.
$done = (string) get('done');
$moved = (int) get('n');
$movedTo = trim((string) get('to'));
$flashText = '';
$flashType = 'success';
$messageCount = $moved . ' message' . ($moved === 1 ? '' : 's');
switch ($done) {
    case 'renamed':
        $flashText = 'Renamed — ' . $messageCount . ' moved to “' . $movedTo . '”.';
        break;
    case 'merged':
        $flashText = 'Merged — ' . $messageCount . ' moved into “' . $movedTo . '”.';
        break;
    case 'filed':
        $flashText = 'Filed — the message now sits under “' . $movedTo . '”.';
        break;
    case 'saved':
        $flashText = 'Saved — the cover and short description now show on the site.';
        break;
    case 'badimage':
        $flashText = 'Pick a picture from the media library, not a web address.';
        $flashType = 'error';
        break;
    case 'empty':
        $flashText = 'Type the series name first.';
        $flashType = 'error';
        break;
    case 'toolong':
        $flashText = 'A series name can be at most 150 characters.';
        $flashType = 'error';
        break;
    case 'same':
        $flashText = 'That is already the series name.';
        $flashType = 'error';
        break;
    case 'none':
        $flashText = 'Nothing matched — the series may have been renamed on another screen.';
        $flashType = 'error';
        break;
    case 'missing':
        $flashText = 'That series or message no longer exists. Refresh the page and try again.';
        $flashType = 'error';
        break;
    case 'csrf':
        $flashText = 'Your session expired before the form was sent. Please try again.';
        $flashType = 'error';
        break;
    case 'denied':
        $flashText = 'Your role cannot change sermon series.';
        $flashType = 'error';
        break;
    case 'failed':
        $flashText = 'Nothing was changed. Please try again.';
        $flashType = 'error';
        break;
}
?>
<div class="graphs">

  <?php if ($flashText !== ''): ?><div><?= App::message($flashType, $flashText) ?></div><?php endif; ?>

  <div class="as-card">
    <div class="as-card-head">
      <h2><i class="lnr lnr-volume"></i> Every series</h2>
      <span class="as-badge <?= $unfiledTotal > 0 ? 'amber' : 'green' ?>"><?= count($seriesList) ?> series</span>
    </div>
    <div class="as-card-body">
      <p class="as-hint" style="margin:0;">
        <?= (int) $messageTotal ?> message<?= $messageTotal === 1 ? '' : 's' ?> in total.
        <?php if ($unfiledTotal > 0): ?>
          <?= (int) $unfiledTotal ?> still <?= $unfiledTotal === 1 ? 'has' : 'have' ?> no series.
        <?php else: ?>
          Every message belongs to a series.
        <?php endif; ?>
        Visitors browse these on <a href="../sermons.php" target="_blank" rel="noopener">the sermons page</a>.
      </p>
    </div>
  </div>

  <?php if (!$seriesList): ?>
  <div class="as-card">
    <div class="as-card-body">
      <div class="as-empty"><i class="lnr lnr-volume"></i>No series yet. Type a series name when you add or edit a sermon, and it appears here.</div>
    </div>
  </div>
  <?php endif; ?>

  <?php foreach ($seriesList as $index => $seriesRow):
      $seriesInfo = $seriesDetails[$seriesRow['name']] ?? ['description' => '', 'image' => ''];
      // Merging only makes sense into another existing series.
      $others = [];
      foreach ($seriesList as $candidate) {
          if ($candidate['name'] !== $seriesRow['name']) {
              $others[] = $candidate['name'];
          }
      }
  ?>
  <div class="as-card">
    <div class="as-card-head">
      <h3><i class="lnr lnr-tag"></i> <?= e($seriesRow['name']) ?></h3>
      <span class="as-badge blue"><?= (int) $seriesRow['count'] ?> message<?= $seriesRow['count'] === 1 ? '' : 's' ?></span>
    </div>
    <div class="as-card-body">
      <p class="as-hint" style="margin:0 0 12px;">
        <?php if ($seriesRow['first'] !== ''): ?><i class="lnr lnr-calendar-full"></i> <?= e($seriesRow['first']) ?><?php if ($seriesRow['last'] !== $seriesRow['first']): ?> – <?= e($seriesRow['last']) ?><?php endif; ?><?php endif; ?>
        <?php if ($seriesRow['speakers'] !== ''): ?> &middot; <?= e($seriesRow['speakers']) ?><?php endif; ?>
        &middot; <a href="../<?= e(church_series_url($seriesRow['name'])) ?>" target="_blank" rel="noopener">view on site</a>
      </p>

      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;">
        <form method="post" action="save-series.php" style="margin:0;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="rename">
          <input type="hidden" name="from" value="<?= e($seriesRow['name']) ?>">
          <label for="rename-<?= (int) $index ?>" style="display:block;font-size:12px;color:#667085;margin-bottom:5px;font-weight:600;">Rename this series</label>
          <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <input type="text" id="rename-<?= (int) $index ?>" name="to" value="<?= e($seriesRow['name']) ?>" maxlength="150" required class="form-control1 control3" style="flex:1 1 160px;max-width:260px;">
            <button type="submit" class="btn btn-primary btn-sm">Rename</button>
          </div>
        </form>

        <?php if ($others): ?>
        <form method="post" action="save-series.php" style="margin:0;" onsubmit="return confirm('Merge these messages into the chosen series? This cannot be undone.');">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="merge">
          <input type="hidden" name="from" value="<?= e($seriesRow['name']) ?>">
          <label for="merge-<?= (int) $index ?>" style="display:block;font-size:12px;color:#667085;margin-bottom:5px;font-weight:600;">Merge into another series</label>
          <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <select id="merge-<?= (int) $index ?>" name="to" required class="form-control1 control3" style="flex:1 1 160px;max-width:260px;">
              <?php foreach ($others as $other): ?>
              <option value="<?= e($other) ?>"><?= e($other) ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-default btn-sm">Merge</button>
          </div>
        </form>
        <?php endif; ?>

        <form method="post" action="save-series.php" style="margin:0;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="details">
          <input type="hidden" name="name" value="<?= e($seriesRow['name']) ?>">
          <label for="cover-<?= (int) $index ?>" style="display:block;font-size:12px;color:#667085;margin-bottom:5px;font-weight:600;">Cover image &amp; short description</label>
          <input type="text" id="cover-<?= (int) $index ?>" name="image" list="seriesImages" value="<?= e($seriesInfo['image']) ?>" maxlength="255" placeholder="images/photos/…" class="form-control1 control3" style="width:100%;margin-bottom:8px;">
          <textarea name="description" maxlength="300" rows="2" placeholder="One line about this series (max 300)" class="form-control1 control3" style="width:100%;margin-bottom:8px;"><?= e($seriesInfo['description']) ?></textarea>
          <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <button type="submit" class="btn btn-primary btn-sm">Save cover</button>
            <?php if ($seriesInfo['image'] !== '' || $seriesInfo['description'] !== ''): ?>
            <a href="../<?= e(church_series_url($seriesRow['name'])) ?>" target="_blank" rel="noopener" style="font-size:12px;">see it on site</a>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>
  </div>
  <?php endforeach; ?>

  <?php if ($unfiledTotal > 0): ?>
  <div class="as-card">
    <div class="as-card-head">
      <h3><i class="lnr lnr-question-circle"></i> Messages with no series</h3>
      <span class="as-badge amber"><?= (int) $unfiledTotal ?></span>
    </div>
    <div class="as-card-body">
      <p class="as-hint" style="margin:0 0 12px;">Pick a series for each message, or type a new name. A message belongs to one series.</p>
      <ul class="as-list">
        <?php foreach ($unfiled as $row): ?>
        <li>
          <div class="as-list-main">
            <strong><?= e($row['title']) ?></strong>
            <span><?= $row['sermon_date'] !== '' ? e($row['sermon_date']) : 'No date' ?></span>
          </div>
          <div class="as-list-side">
            <form method="post" action="save-series.php" style="margin:0;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="file">
              <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
              <input type="text" name="to" list="seriesNames" placeholder="Series name" required maxlength="150" class="form-control1 control3" style="max-width:200px;" aria-label="Series for <?= e($row['title']) ?>">
              <button type="submit" class="btn btn-primary btn-sm">File</button>
            </form>
          </div>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php if ($unfiledTotal > count($unfiled)): ?>
      <p class="as-hint" style="margin:12px 0 0;">Showing the newest <?= count($unfiled) ?> of <?= (int) $unfiledTotal ?>. File these and the rest appear.</p>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <datalist id="seriesNames">
    <?php foreach ($seriesList as $seriesRow): ?><option value="<?= e($seriesRow['name']) ?>"></option><?php endforeach; ?>
  </datalist>

  <datalist id="seriesImages">
    <?php foreach (content_image_options() as $seriesImage): ?><option value="<?= e($seriesImage) ?>"></option><?php endforeach; ?>
  </datalist>

</div>
<?php include "footer.php"; ?>
