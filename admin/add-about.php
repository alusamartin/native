<?php include "header.php"; ?>
<!-- //header-ends -->
<div id="page-wrapper">
  <div class="graphs">
    <div class="xs">
      <div class="col-md-8 inbox_right">
        <div class="Compose-Message">
          <div class="panel panel-default">
            <div class="panel-heading">
              About Us Content
            </div>
            <?php if(get("success")):?>
              <div>
                <?=App::message("success", "About Us content saved successfully!")?>
              </div>
            <?php endif;?>
            <?php if(get("failed")):?>
              <div>
                <?=App::message("error", "Please correct the errors.")?>
              </div>
            <?php endif;?>
            <?php
            $existingBody = '';
            try {
              $stmt = $db->prepare("SELECT body FROM tbl_about WHERE id = 1");
              $stmt->execute();
              $row = $stmt->fetch(PDO::FETCH_ASSOC);
              if ($row && !empty($row['body'])) {
                $existingBody = $row['body'];
              }
            } catch (Exception $e) {}
            ?>
            <div class="panel-body panel-body-com-m">
              <form class="com-mail" action="save-about.php" method="post">
                <?=csrf_field()?>
                <label>About Us (HTML allowed):</label>
                <textarea rows="8" id="body" name="body" class="form-control1 control2"><?= e($existingBody) ?></textarea>
                <script>CKEDITOR.replace('body');</script>
                <hr>
                <input type="submit" value="Save About Us">
              </form>
            </div>
          </div>
        </div>
      </div>
      <div class="clearfix"></div>
    </div>
  </div>
  <?php include "footer.php"; ?>
