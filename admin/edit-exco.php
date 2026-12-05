<?php include "header.php"; ?>
<div id="page-wrapper">
  <div class="graphs">
    <h3 class="blank1">Edit Exco (Leadership)</h3>
    <?php if (get("success")): ?>
      <div><?= App::message("success", "Exco updated successfully!") ?></div>
    <?php endif; ?>

    <?php
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    if ($id <= 0) {
        echo '<div class="alert alert-danger">Invalid exco ID.</div>';
        include "footer.php";
        exit;
    }

    $stmt = $db->prepare("SELECT * FROM excos WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $exco = $stmt->fetch();
    if (!$exco) {
        echo '<div class="alert alert-danger">Exco not found.</div>';
        include "footer.php";
        exit;
    }
    ?>

    <div class="xs">
      <div class="col-md-8 inbox_right">
        <div class="Compose-Message">
          <div class="panel panel-default">
            <div class="panel-heading">Edit Exco</div>
            <div class="panel-body panel-body-com-m">
              <form class="com-mail" action="update-exco.php" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $exco['id'] ?>">

                <label>Name:</label>
                <input type="text" name="name" class="form-control1 control3" value="<?= e($exco['name']) ?>" required>

                <label>Office:</label>
                <input type="text" name="office" class="form-control1 control3" value="<?= e($exco['office']) ?>" required>

                <label>Zone:</label>
                <input type="text" name="zone" class="form-control1 control3" value="<?= e($exco['zone']) ?>">

                <label>Phone:</label>
                <input type="text" name="phone" class="form-control1 control3" value="<?= e($exco['phone']) ?>">

                <label>Email:</label>
                <input type="email" name="email" class="form-control1 control3" value="<?= e($exco['email']) ?>">

                <hr>
                <input type="submit" value="Update Exco" class="btn btn-primary">
                <a href="all-excos.php" class="btn btn-default">Cancel</a>
              </form>
            </div>
          </div>
        </div>
      </div>
      <div class="clearfix"></div>
    </div>
  </div>
  <?php include "footer.php"; ?>
