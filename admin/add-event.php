<?php include "header.php"; ?>
<div id="page-wrapper">
  <div class="graphs">
    <div class="xs">
      <div class="col-md-8 inbox_right">
        <div class="Compose-Message">
          <div class="panel panel-default">
            <div class="panel-heading">
              Add New Event
            </div>
            <?php if(get("success")):?>
              <div>
                <?=App::message("success", "Event saved Successfully!")?>
              </div>
            <?php endif;?>
            <?php if(get("failed")):?>
              <div>
                <?=App::message("error", "Please correct the errors below.")?>
              </div>
            <?php endif;?>
            <div class="panel-body panel-body-com-m">
              <form class="com-mail" action="save-event.php" method="post" enctype="multipart/form-data">
                <?=csrf_field()?>
                <label>Event Title :</label>
                <input type="text" name="title" class="form-control1 control3" required>
                <label>Event Start Date :</label>
                <input type="date" name="date" class="form-control1 control3">
                <label>Event End Date :</label>
                <input type="date" name="end_date" class="form-control1 control3">
                <label>Event Time :</label>
                <input type="text" name="time" class="form-control1 control3" placeholder="3PM">
                <label>Calendar Start (optional — enables Google/Apple add-to-calendar) :</label>
                <input type="datetime-local" name="start_datetime" class="form-control1 control3">
                <label>Calendar End (optional) :</label>
                <input type="datetime-local" name="end_datetime" class="form-control1 control3">
                <label>Event Venue :</label>
                <input type="text" name="venue" class="form-control1 control3">
                <label>Contact Phone :</label>
                <input type="text" name="phone" class="form-control1 control3">
                <label>Event Photo (optional) :</label>
                <input type="file" name="image" class="form-control1 control3" accept="image/jpeg,image/png,image/gif">
                <p class="help-block" style="margin:6px 0 12px; color:#777;">JPG, PNG or GIF up to 10&nbsp;MB. Shown on the events list and the event page; leave empty to use the shared photo for this event.</p>
                <label>Event Detail :</label>
                <textarea rows="3" id="body" name="detail" class="form-control1 control2"></textarea>
                <script>
                  CKEDITOR.replace( 'body' );
                </script>
                <hr>
                <input type="submit" value="Save Event">
              </form>
            </div>
          </div>
        </div>
      </div>
      <div class="clearfix"></div>
    </div>
  </div>
  <?php include "footer.php"; ?>
