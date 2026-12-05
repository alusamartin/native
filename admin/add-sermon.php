<?php include "header.php"; ?>
<?php include "../includes/church-functions.php"; ?>
<?php
// Reuse an existing series name rather than typing a new spelling: one typo
// splits a series in two on the public archive.
$seriesOptions = array_column(church_series_list($db, false), 'name');
?>
<div id="page-wrapper">
  <div class="graphs">
    <div class="xs">
      <div class="col-md-10 inbox_right">
        <div class="Compose-Message">
          <div class="panel panel-default">
            <div class="panel-heading">Add New Sermon</div>
            <?php if(get("success")):?><div><?=App::message("success", "Sermon saved successfully!")?></div><?php endif;?>
            <?php if(get("failed")):?>
              <div><?=App::message("error", get("failed") === 'validation'
                ? 'Please enter at least a title.'
                : (church_upload_error_text((string) get("failed")) ?: 'The sermon could not be saved. Please try again.'))?></div>
            <?php endif;?>
            <div class="panel-body panel-body-com-m">
              <form class="com-mail" action="save-sermon.php" method="post" enctype="multipart/form-data">
                <?=csrf_field()?>
                <label>Title *</label>
                <input type="text" name="title" class="form-control1 control3" required placeholder="e.g. Walking in Grace">
                <div class="row">
                  <div class="col-md-6"><label>Series</label><input type="text" name="series" class="form-control1 control3" list="sermonSeriesOptions" placeholder="e.g. Faith Foundations">
                    <?php if ($seriesOptions): ?><datalist id="sermonSeriesOptions"><?php foreach ($seriesOptions as $seriesOption): ?><option value="<?= e($seriesOption) ?>"><?php endforeach; ?></datalist><?php endif; ?>
                  </div>
                  <div class="col-md-6"><label>Speaker</label><input type="text" name="speaker" class="form-control1 control3" placeholder="e.g. Senior Pastor"></div>
                </div>
                <div class="row">
                  <div class="col-md-4"><label>Date</label><input type="date" name="date" class="form-control1 control3"></div>
                  <div class="col-md-4"><label>Scripture</label><input type="text" name="scripture" class="form-control1 control3" placeholder="e.g. Eph 2:8-10"></div>
                  <div class="col-md-4"><label>Duration</label><input type="text" name="duration" class="form-control1 control3" placeholder="e.g. 45 min"></div>
                </div>
                <label>YouTube link or ID (optional)</label>
                <input type="text" name="youtube" class="form-control1 control3" placeholder="https://www.youtube.com/watch?v=...">
                <p class="help-block">A normal, unlisted or live YouTube link. YouTube hosts long recordings for free, so it is the easiest home for full services.</p>
                <label>Upload video file (optional)</label>
                <input type="file" name="video_file" class="form-control1 control3" accept="video/mp4,video/webm,video/ogg,video/x-m4v,.mp4,.m4v,.webm,.ogv">
                <label>Poster image (optional)</label>
                <input type="file" name="video_poster" id="sermonPoster" class="form-control1 control3" accept="image/jpeg,image/png,image/webp">
                <p class="help-block" id="sermonMediaStatus">Choosing a video fills in the duration and captures a poster frame; choose an image here to use that instead.</p>
                <label>Upload audio file (optional)</label>
                <input type="file" name="audio_file" class="form-control1 control3" accept="audio/mpeg,audio/mp4,audio/wav,audio/ogg,audio/aac,.mp3,.m4a,.wav,.ogg,.aac">
                <p class="help-block">Video: mp4 or webm. Audio: mp3, m4a or wav. This server accepts <?= e(church_upload_limits_text()) ?>; anything larger stays on YouTube (video) or is linked below.</p>
                <label>Audio URL (optional)</label>
                <input type="url" name="audio_url" class="form-control1 control3" placeholder="https://...mp3">
                <label>Video file URL (optional)</label>
                <input type="url" name="video_url" class="form-control1 control3" placeholder="https://...mp4">
                <label>Description / outline</label>
                <textarea rows="5" name="description" class="form-control1 control2"></textarea>
                <hr>
                <input type="submit" value="Save Sermon">
                <a href="manage-sermons.php" class="btn btn-default">Manage sermons</a>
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
