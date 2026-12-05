<?php include "header.php"; ?>
<!-- //header-ends -->
<div id="page-wrapper">
  <div class="graphs">
    <div class="xs">
      <div class="col-md-8 inbox_right">
        <div class="Compose-Message">
          <div class="panel panel-default">
            <div class="panel-heading">
              Add Church Programmes
            </div>
            <?php if(get("success")):?>
              <div>
                <?=App::message("success", "Programme saved successfully!")?>
              </div>
            <?php endif;?>
            <?php if(get("failed")):?>
              <div>
                <?=App::message("error", "Please correct the errors.")?>
              </div>
            <?php endif;?>
            <div class="panel-body panel-body-com-m">
              <form class="com-mail" action="save-programs.php" method="post">
                <?=csrf_field()?>
                <label>Programme Name:</label>
                <input type="text" name="name" class="form-control1 control3" required>
                <label>Programme Description (HTML allowed):</label>
                <textarea rows="6" id="body" name="body" class="form-control1 control2"></textarea>
                <script>CKEDITOR.replace('body');</script>
                <label>Programme Schedule:</label>
                <input type="text" name="schedule" class="form-control1 control3" placeholder="e.g. Sundays 9:00 AM">
                <hr>
                <input type="submit" value="Save Programme">
              </form>
            </div>
          </div>
        </div>
      </div>
      <div class="clearfix"></div>
    </div>
  </div>
  <?php include "footer.php"; ?>
