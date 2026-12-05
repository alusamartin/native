<?php include "header.php"; ?>
<div id="page-wrapper">
  <div class="graphs">
    <h3 class="blank1">All Gallery Photos</h3>

    <?php if (get("success")): ?>
      <div><?= App::message("success", "Photo uploaded successfully!") ?></div>
    <?php endif; ?>

    <table class="table">
      <thead>
        <tr>
          <th>#</th>
          <th>Caption</th>
          <th>File</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $stmt = $db->query("SELECT * FROM gallery ORDER BY id DESC");
        $photos = $stmt->fetchAll();
        ?>
        <?php if (count($photos) > 0): ?>
          <?php foreach ($photos as $row): ?>
            <tr>
              <th scope="row"><?= $row['id'] ?></th>
              <td><?= e($row['caption']) ?></td>
              <td>
                <img src="<?= e(admin_media_url($row['file'])) ?>" alt="Photo" style="max-width:80px; max-height:60px;" onerror="this.style.display='none'">
              </td>
              <td>
                <a href="<?= e(admin_media_url($row['file'])) ?>" target="_blank" class="btn btn-xs btn-primary">
                  <i class="fa fa-eye"></i> View
                </a>
                <form method="post" action="delete-photo.php?id=<?= $row['id'] ?>" class="inline-form" style="display:inline;">
                  <?= csrf_field() ?>
                  <button type="submit" class="btn btn-xs btn-danger delbtn" onclick="return confirm('Delete this photo?')">
                    <i class="fa fa-eraser"></i> Delete
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="4" class="text-center">No photos in gallery yet.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php include "footer.php"; ?>
