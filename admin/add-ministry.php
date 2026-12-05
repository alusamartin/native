<?php include "header.php"; ?>
<?php include "../includes/church-functions.php"; ?>
<div id="page-wrapper">
  <div class="graphs">
    <div class="xs">
      <div class="col-md-10 inbox_right">
        <div class="Compose-Message">
          <div class="panel panel-default">
            <div class="panel-heading">Add Ministry / Small Group</div>
            <?php if(get("success")):?><div><?=App::message("success", "Saved successfully!")?></div><?php endif;?>
            <?php if(get("failed")):?><div><?=App::message("error", "Please enter a name.")?></div><?php endif;?>
            <div class="panel-body panel-body-com-m">
              <form class="com-mail" action="save-ministry.php" method="post">
                <?=csrf_field()?>
                <label>Name *</label>
                <input type="text" name="name" class="form-control1 control3" required placeholder="e.g. Women of Grace">
                <div class="row">
                  <div class="col-md-6"><label>Type</label>
                    <select name="category" class="form-control1 control3"><option value="ministry">Ministry</option><option value="group">Small Group</option></select>
                  </div>
                  <div class="col-md-6"><label>Leader</label><input type="text" name="leader" class="form-control1 control3"></div>
                </div>
                <div class="row">
                  <div class="col-md-4"><label>Meeting day</label><input type="text" name="meeting_day" class="form-control1 control3" placeholder="e.g. Friday"></div>
                  <div class="col-md-4"><label>Meeting time</label><input type="text" name="meeting_time" class="form-control1 control3" placeholder="e.g. 5:00 PM"></div>
                  <div class="col-md-4"><label>Venue</label><input type="text" name="venue" class="form-control1 control3"></div>
                </div>
                <label>WhatsApp number (optional)</label>
                <input type="text" name="whatsapp" class="form-control1 control3">
                <label>Description</label>
                <textarea rows="5" name="description" class="form-control1 control2"></textarea>
                <hr>
                <input type="submit" value="Save">
                <a href="manage-ministries.php" class="btn btn-default">Manage</a>
              </form>
            </div>
          </div>
        </div>
      </div>
      <div class="clearfix"></div>
    </div>
  </div>
  <?php include "footer.php"; ?>
