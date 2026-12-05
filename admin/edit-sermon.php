<?php include "header.php"; ?>
<?php include "../includes/church-functions.php"; ?>
<?php
$id = (int)($_GET['id'] ?? 0);
try { $q = $db->prepare("SELECT * FROM sermons WHERE id=:id LIMIT 1"); $q->execute([':id'=>$id]); $r = $q->fetch(PDO::FETCH_ASSOC); }
catch (Exception $e) { $r = false; }
if (!$r) { echo '<div id="page-wrapper"><div class="graphs"><p>Not found. <a href="manage-sermons.php">Back</a></p></div></div>'; include "footer.php"; exit; }
// Offer the series that already exist, so a spelling fix is not a new series.
$seriesOptions = array_column(church_series_list($db, false), 'name');
?>
<div id="page-wrapper">
  <div class="graphs">
    <div class="xs">
      <div class="col-md-10 inbox_right">
        <div class="Compose-Message">
          <div class="panel panel-default">
            <div class="panel-heading">Edit Sermon #<?= (int)$r['id'] ?></div>
            <?php if(get("failed") && ($failText = church_upload_error_text((string) get("failed"))) !== ''):?>
              <div><?=App::message("error", $failText)?></div>
            <?php endif;?>
            <div class="panel-body panel-body-com-m">
              <form class="com-mail" action="update-sermon.php" method="post" enctype="multipart/form-data">
                <?=csrf_field()?>
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <label>Title *</label>
                <input type="text" name="title" class="form-control1 control3" required value="<?= e($r['title']) ?>">
                <div class="row">
                  <div class="col-md-6"><label>Series</label><input type="text" name="series" class="form-control1 control3" list="sermonSeriesOptions" value="<?= e($r['series']) ?>">
                    <?php if ($seriesOptions): ?><datalist id="sermonSeriesOptions"><?php foreach ($seriesOptions as $seriesOption): ?><option value="<?= e($seriesOption) ?>"><?php endforeach; ?></datalist><?php endif; ?>
                  </div>
                  <div class="col-md-6"><label>Speaker</label><input type="text" name="speaker" class="form-control1 control3" value="<?= e($r['speaker']) ?>"></div>
                </div>
                <div class="row">
                  <div class="col-md-4"><label>Date</label><input type="date" name="date" class="form-control1 control3" value="<?= e($r['sermon_date']) ?>"></div>
                  <div class="col-md-4"><label>Scripture</label><input type="text" name="scripture" class="form-control1 control3" value="<?= e($r['scripture']) ?>"></div>
                  <div class="col-md-4"><label>Duration</label><input type="text" name="duration" class="form-control1 control3" value="<?= e($r['duration']) ?>"></div>
                </div>
                <label>YouTube link or ID</label>
                <input type="text" name="youtube" class="form-control1 control3" value="<?= e($r['youtube_id']) ?>">
                <?php
                // Admin pages live one folder down, so links need admin_media_url().
                $editVideoFile = trim((string)($r['video_file'] ?? '')) !== '' ? admin_media_url($r['video_file'], '') : '';
                $editAudioFile = trim((string)($r['audio_file'] ?? '')) !== '' ? admin_media_url($r['audio_file'], '') : '';
                $editPoster = trim((string)($r['video_poster'] ?? '')) !== '' ? admin_media_url($r['video_poster'], '') : '';
                ?>
                <?php if ($editVideoFile !== ''): ?>
                <label>Uploaded video</label>
                <p class="help-block"><a href="<?= e($editVideoFile) ?>" target="_blank" rel="noopener">Play the current video</a> &middot;
                  <label style="font-weight:normal;"><input type="checkbox" name="remove_video_file" value="1"> remove it</label></p>
                <?php endif; ?>
                <?php if ($editAudioFile !== ''): ?>
                <label>Uploaded audio</label>
                <p class="help-block"><a href="<?= e($editAudioFile) ?>" target="_blank" rel="noopener">Play the current audio</a> &middot;
                  <label style="font-weight:normal;"><input type="checkbox" name="remove_audio_file" value="1"> remove it</label></p>
                <?php endif; ?>
                <label><?= $editVideoFile !== '' ? 'Replace video file' : 'Upload video file' ?> (optional)</label>
                <input type="file" name="video_file" class="form-control1 control3" accept="video/mp4,video/webm,video/ogg,video/x-m4v,.mp4,.m4v,.webm,.ogv">
                <label>Poster image (optional)</label>
                <?php if ($editPoster !== ''): ?>
                <p class="help-block"><a href="<?= e($editPoster) ?>" target="_blank" rel="noopener">View the current poster</a> — choose a file to replace it.</p>
                <?php endif; ?>
                <input type="file" name="video_poster" id="sermonPoster" class="form-control1 control3" accept="image/jpeg,image/png,image/webp">
                <p class="help-block" id="sermonMediaStatus">Choosing a new video fills in the duration and captures a new poster frame.</p>
                <label><?= $editAudioFile !== '' ? 'Replace audio file' : 'Upload audio file' ?> (optional)</label>
                <input type="file" name="audio_file" class="form-control1 control3" accept="audio/mpeg,audio/mp4,audio/wav,audio/ogg,audio/aac,.mp3,.m4a,.wav,.ogg,.aac">
                <p class="help-block">Server limit: <?= e(church_upload_limits_text()) ?>. Larger videos belong on YouTube.</p>
                <label>Audio URL</label>
                <input type="url" name="audio_url" class="form-control1 control3" value="<?= e($r['audio_url']) ?>">
                <label>Video file URL</label>
                <input type="url" name="video_url" class="form-control1 control3" value="<?= e($r['video_url']) ?>">
                <label>Description</label>
                <textarea rows="5" name="description" class="form-control1 control2"><?= e($r['description']) ?></textarea>
                <label>Status</label>
                <select name="status" class="form-control1 control3">
                  <option value="published" <?= $r['status']==='published'?'selected':'' ?>>Published</option>
                  <option value="draft" <?= $r['status']==='draft'?'selected':'' ?>>Draft (hidden)</option>
                </select>
                <hr>
                <input type="submit" value="Update Sermon">
                <a href="manage-sermons.php" class="btn btn-default">Back</a>
              </form>
            </div>
          </div>
        </div>
      </div>
      <div class="clearfix"></div>
    </div>
  </div>
  <script src="../js/sermon-media.js"></script>
  <?php include "footer.php"; ?>
