<?php include "header.php"; ?>
<?php include "../includes/church-functions.php"; ?>
<?php
$seriesFilter = trim((string) get('series'));
$seriesOptions = array_column(church_series_list($db, false), 'name');
?>
<div id="page-wrapper">
  <div class="graphs">
    <h3 class="blank1">Manage Sermons</h3>
    <div class="xs">
      <p>
        <a href="add-sermon.php" class="btn btn-primary"><i class="fa fa-plus"></i> Add Sermon</a>
        <a href="series.php" class="btn btn-default"><i class="fa fa-list"></i> Series &amp; archive</a>
      </p>
      <?php if ($seriesOptions): ?>
      <form method="get" class="form-inline" style="margin-bottom:14px;">
        <label for="sermon-series-filter">Series</label>
        <select name="series" id="sermon-series-filter" class="form-control" onchange="this.form.submit()">
          <option value="">All series</option>
          <?php foreach ($seriesOptions as $seriesOption): ?>
          <option value="<?= e($seriesOption) ?>"<?= strcasecmp($seriesOption, $seriesFilter) === 0 ? ' selected' : '' ?>><?= e($seriesOption) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-default">Filter</button>
        <?php if ($seriesFilter !== ''): ?><a href="manage-sermons.php" class="btn btn-link">Clear</a><?php endif; ?>
      </form>
      <?php endif; ?>
      <?php if(get("success")):?><div><?=App::message("success", "Done.")?></div><?php endif;?>
      <?php if(get("failed") && ($failText = church_upload_error_text((string) get("failed"))) !== ''):?>
        <div><?=App::message("error", $failText)?></div>
      <?php endif;?>
      <div class="table-responsive">
        <table class="table table-striped">
          <thead><tr><th>#</th><th>Title</th><th>Series</th><th>Speaker</th><th>Date</th><th>Media</th><th>Status</th><th>Action</th></tr></thead>
          <tbody>
          <?php
          try {
            if ($seriesFilter !== '') {
              $listStmt = $db->prepare("SELECT * FROM sermons WHERE series=:s ORDER BY id DESC");
              $listStmt->execute([':s' => $seriesFilter]);
              $rows = $listStmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
              $rows = $db->query("SELECT * FROM sermons ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
            }
          } catch (Exception $e) { $rows = []; }
          foreach ($rows as $r):
          ?>
            <tr>
              <td><?= (int)$r['id'] ?></td>
              <td><?= e($r['title']) ?></td>
              <td><?= e($r['series']) ?></td>
              <td><?= e($r['speaker']) ?></td>
              <td><?= e($r['sermon_date']) ?></td>
              <td>
                <?php if (church_sermon_video_file($r) !== ''): ?><span class="label label-success" title="Uploaded video"><i class="fa fa-video-camera"></i> video</span><?php endif; ?>
                <?php if (church_sermon_audio_file($r) !== ''): ?><span class="label label-info" title="Uploaded audio"><i class="fa fa-headphones"></i> audio</span><?php endif; ?>
                <?php if (church_youtube_id($r['youtube_id']) !== ''): ?><span class="label label-danger" title="YouTube"><i class="fa fa-youtube-play"></i> YouTube</span><?php endif; ?>
                <?php if (church_sermon_video_file($r) === '' && church_sermon_audio_file($r) === '' && church_youtube_id($r['youtube_id']) === ''): ?>-<?php endif; ?>
              </td>
              <td><?= e($r['status']) ?></td>
              <td><a href="edit-sermon.php?id=<?= (int)$r['id'] ?>" class="btn btn-default btn-xs">Edit</a>
              <?= as_post_button('delete-sermon.php', 'Delete', ['id' => (int) $r['id']], 'btn btn-danger btn-xs', 'Delete this sermon?') ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$rows): ?><tr><td colspan="8" class="text-center"><?php if ($seriesFilter !== ''): ?>No messages in “<?= e($seriesFilter) ?>”. <a href="manage-sermons.php">Show all sermons</a>.<?php else: ?>No sermons yet. <a href="add-sermon.php">Add the first one</a>.<?php endif; ?></td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php include "footer.php"; ?>
