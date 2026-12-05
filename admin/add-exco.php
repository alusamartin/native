<?php include "header.php"; ?>
<!-- //header-ends -->
<div id="page-wrapper">
  <div class="graphs">
    <div class="xs">
      <div class="col-md-8 inbox_right">
        <div class="Compose-Message">
          <div class="panel panel-default">
            <div class="panel-heading">
              Add New Exco
            </div>
            <?php if(get("success")):?>
              <div>
                <?=App::message("success", "Successfully saved information!")?>
              </div>
            <?php endif;?>
            <?php if(get("failed")):?>
              <div>
                <?=App::message("error", "Please correct the errors below.")?>
              </div>
            <?php endif;?>
            <div class="panel-body panel-body-com-m">
              <form class="com-mail" action="save-exco.php" method="post" enctype="multipart/form-data">
                <?=csrf_field()?>
                <label>Name :</label>
                <input type="text" name="name" class="form-control1 control3" required>
                <label>Office :</label>
                <input type="text" name="office" class="form-control1 control3" required>
                <label>Zone / Diocese :</label>
                <input type="text" name="zone" class="form-control1 control3">
                <label>Phone :</label>
                <input type="text" name="phone" class="form-control1 control3">
                <label>Email :</label>
                <input type="email" name="email" class="form-control1 control3">
                <hr>
                <input type="submit" value="Submit Exco">
              </form>
            </div>
          </div>
        </div>
      </div>
      <div class="clearfix"></div>
    </div>
  </div>
  <?php include "footer.php"; ?>
