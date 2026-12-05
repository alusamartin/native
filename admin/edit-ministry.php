<?php include "header.php"; ?>
<?php include "../includes/church-functions.php"; ?>
<?php
$id = (int)($_GET['id'] ?? 0);
try { $q = $db->prepare("SELECT * FROM ministries WHERE id=:id LIMIT 1"); $q->execute([':id'=>$id]); $r = $q->fetch(PDO::FETCH_ASSOC); }
catch (Exception $e) { $r = false; }
if (!$r) { echo '<div id="page-wrapper"><div class="graphs"><p>Not found. <a href="manage-ministries.php">Back</a></p></div></div>'; include "footer.php"; exit; }
?>
<div id="page-wrapper">
  <div class="graphs">
    <div class="xs">
      <div class="col-md-10 inbox_right">
        <div class="Compose-Message">
          <div class="panel panel-default">
            <div class="panel-heading">Edit: <?= e($r['name']) ?></div>
            <div class="panel-body panel-body-com-m">
              <form class="com-mail" action="update-ministry.php" method="post">
                <?=csrf_field()?>
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <label>Name *</label>
                <input type="text" name="name" class="form-control1 control3" required value="<?= e($r['name']) ?>">
                <div class="row">
                  <div class="col-md-6"><label>Type</label>
                    <select name="category" class="form-control1 control3">
                      <option value="ministry" <?= $r['category']==='ministry'?'selected':'' ?>>Ministry</option>
                      <option value="group" <?= $r['category']==='group'?'selected':'' ?>>Small Group</option>
                    </select></div>
                  <div class="col-md-6"><label>Leader</label><input type="text" name="leader" class="form-control1 control3" value="<?= e($r['leader']) ?>"></div>
                </div>
                <div class="row">
                  <div class="col-md-4"><label>Meeting day</label><input type="text" name="meeting_day" class="form-control1 control3" value="<?= e($r['meeting_day']) ?>"></div>
                  <div class="col-md-4"><label>Meeting time</label><input type="text" name="meeting_time" class="form-control1 control3" value="<?= e($r['meeting_time']) ?>"></div>
                  <div class="col-md-4"><label>Venue</label><input type="text" name="venue" class="form-control1 control3" value="<?= e($r['venue']) ?>"></div>
                </div>
                <label>WhatsApp</label>
                <input type="text" name="whatsapp" class="form-control1 control3" value="<?= e($r['whatsapp']) ?>">
                <label>Description</label>
                <textarea rows="5" name="description" class="form-control1 control2"><?= e($r['description']) ?></textarea>
                <label>Status</label>
                <select name="status" class="form-control1 control3">
                  <option value="active" <?= $r['status']==='active'?'selected':'' ?>>Active</option>
                  <option value="inactive" <?= $r['status']==='inactive'?'selected':'' ?>>Inactive</option>
                </select>
                <hr>
                <input type="submit" value="Update">
                <a href="manage-ministries.php" class="btn btn-default">Back</a>
              </form>
            </div>
          </div>
        </div>
      </div>
      <div class="clearfix"></div>
    </div>
  </div>
  <?php include "footer.php"; ?>
