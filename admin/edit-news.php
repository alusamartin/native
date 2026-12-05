<?php include "header.php"; ?>
<div id="page-wrapper">
  <div class="graphs">
    <h3 class="blank1">Edit News</h3>
    <?php if (get("success")): ?>
      <div><?= App::message("success", "News updated successfully!") ?></div>
    <?php endif; ?>
    <?php if (get("failed")): ?>
      <div><?= App::message("error", "Unable to update news.") ?></div>
    <?php endif; ?>

    <?php
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    if ($id <= 0) {
        echo '<div class="alert alert-danger">Invalid news ID.</div>';
        include "footer.php";
        exit;
    }

    $stmt = $db->prepare("SELECT * FROM news WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $news = $stmt->fetch();
    if (!$news) {
        echo '<div class="alert alert-danger">News item not found.</div>';
        include "footer.php";
        exit;
    }
    ?>

    <div class="xs">
      <div class="col-md-8 inbox_right">
        <div class="Compose-Message">
          <div class="panel panel-default">
            <div class="panel-heading">Edit News</div>
            <div class="panel-body panel-body-com-m">
              <form class="com-mail" action="update-news.php" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $news['id'] ?>">

                <label>News Title:</label>
                <input type="text" name="news_title" class="form-control1 control3" value="<?= e($news['news_title']) ?>" required>

                <label>News Detail:</label>
                <textarea rows="6" id="body" name="news_detail" class="form-control1 control2"><?= e($news['news_detail']) ?></textarea>
                <script>CKEDITOR.replace('body');</script>

                <div class="margin-20">
                  <label>Current Image:</label>
                  <?php if (!empty($news['file'])): ?>
                    <img src="<?= e(admin_media_url($news['file'])) ?>" alt="News image" style="max-width:200px; max-height:150px;" onerror="this.style.display='none'">
                    <br>
                    <label class="checkbox">
                      <input type="checkbox" name="delete_image" value="1"> Remove current image
                    </label>
                  <?php endif; ?>
                </div>

                <label>Replace Image (optional):</label>
                <input type="file" name="file" class="form-control1 control3">

                <hr>
                <input type="submit" value="Update News" class="btn btn-primary">
                <a href="all-news.php" class="btn btn-default">Cancel</a>
              </form>
            </div>
          </div>
        </div>
      </div>
      <div class="clearfix"></div>
    </div>
  </div>
  <?php include "footer.php"; ?>
