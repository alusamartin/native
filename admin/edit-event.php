<?php include "header.php"; ?>
<div id="page-wrapper">
  <div class="graphs">
    <h3 class="blank1">Edit Event</h3>
    <?php if (get("success")): ?>
      <div><?= App::message("success", "Event updated successfully!") ?></div>
    <?php endif; ?>
    <?php if (get("failed")): ?>
      <div><?= App::message("error", "Unable to update event.") ?></div>
    <?php endif; ?>

    <?php
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    if ($id <= 0) {
        echo '<div class="alert alert-danger">Invalid event ID.</div>';
        include "footer.php";
        exit;
    }

    $stmt = $db->prepare("SELECT * FROM events WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $event = $stmt->fetch();
    if (!$event) {
        echo '<div class="alert alert-danger">Event not found.</div>';
        include "footer.php";
        exit;
    }
    ?>

    <div class="xs">
      <div class="col-md-8 inbox_right">
        <div class="Compose-Message">
          <div class="panel panel-default">
            <div class="panel-heading">Edit Event</div>
            <div class="panel-body panel-body-com-m">
              <form class="com-mail" action="update-event.php" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $event['id'] ?>">

                <label>Event Title:</label>
                <input type="text" name="title" class="form-control1 control3" value="<?= e($event['title']) ?>" required>

                <label>Event Start Date:</label>
                <input type="date" name="date" class="form-control1 control3" value="<?= e($event['date']) ?>">

                <label>Event End Date:</label>
                <input type="date" name="end_date" class="form-control1 control3" value="<?= e($event['end_date']) ?>">

                <label>Event Time:</label>
                <input type="text" name="time" class="form-control1 control3" placeholder="3PM" value="<?= e($event['time']) ?>">

                <label>Calendar Start (optional — enables Google/Apple add-to-calendar):</label>
                <input type="datetime-local" name="start_datetime" class="form-control1 control3" value="<?= e(isset($event['start_datetime']) ? str_replace(' ', 'T', substr($event['start_datetime'], 0, 16)) : '') ?>">

                <label>Calendar End (optional):</label>
                <input type="datetime-local" name="end_datetime" class="form-control1 control3" value="<?= e(isset($event['end_datetime']) ? str_replace(' ', 'T', substr($event['end_datetime'], 0, 16)) : '') ?>">

                <label>Event Venue:</label>
                <input type="text" name="venue" class="form-control1 control3" value="<?= e($event['venue']) ?>">

                <label>Contact Phone:</label>
                <input type="text" name="phone" class="form-control1 control3" value="<?= e($event['phone']) ?>">

                <label>Event Photo:</label>
                <?php if (!empty($event['image'])): ?>
                <div style="margin-bottom:8px;">
                  <img src="<?= e(media_url($event['image'], '')) ?>" alt="Current event photo" style="max-width:220px; height:auto; border:1px solid #ddd;">
                </div>
                <?php endif; ?>
                <input type="file" name="image" class="form-control1 control3" accept="image/jpeg,image/png,image/gif">
                <p class="help-block" style="margin:6px 0 12px; color:#777;">Upload a new photo to replace the current one. JPG, PNG or GIF up to 10&nbsp;MB.</p>

                <label>Event Detail:</label>
                <textarea rows="3" id="body" name="detail" class="form-control1 control2"><?= e($event['detail']) ?></textarea>
                <script>CKEDITOR.replace('body');</script>

                <hr>
                <input type="submit" value="Update Event" class="btn btn-primary">
                <a href="all-events.php" class="btn btn-default">Cancel</a>
              </form>
            </div>
          </div>
        </div>
      </div>
      <div class="clearfix"></div>
    </div>
  </div>
  <?php include "footer.php"; ?>
