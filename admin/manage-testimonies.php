<?php include "header.php"; ?>
<?php include "../includes/church-functions.php"; ?>
<div id="page-wrapper">
  <div class="graphs">
    <h3 class="blank1">Testimonies (moderation)</h3>
    <div class="xs">
      <?php if(get("success")):?><div><?=App::message("success", "Updated.")?></div><?php endif;?>
      <div class="table-responsive">
        <table class="table table-striped">
          <thead><tr><th>#</th><th>Name</th><th>Title</th><th>Body</th><th>Status</th><th>Action</th></tr></thead>
          <tbody>
          <?php
          try { $rows = $db->query("SELECT * FROM testimonies ORDER BY id DESC LIMIT 200")->fetchAll(PDO::FETCH_ASSOC); }
          catch (Exception $e) { $rows = []; }
          foreach ($rows as $r):
          ?>
            <tr>
              <td><?= (int)$r['id'] ?></td>
              <td><?= e($r['name']) ?><br><small><?= e($r['created_at']) ?></small></td>
              <td><?= e($r['title']) ?></td>
              <td><?= e(mb_substr($r['body'],0,160)) ?></td>
              <td><?= e($r['status']) ?></td>
              <td>
                <?= as_post_button('update-testimony.php', 'Approve', ['id' => (int) $r['id'], 'status' => 'approved'], 'btn btn-success btn-xs') ?>
                <?= as_post_button('update-testimony.php', 'Hide', ['id' => (int) $r['id'], 'status' => 'pending'], 'btn btn-default btn-xs') ?>
                <?= as_post_button('delete-testimony.php', 'Delete', ['id' => (int) $r['id']], 'btn btn-danger btn-xs', 'Delete this testimony?') ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$rows): ?><tr><td colspan="6" class="text-center">No testimonies yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php include "footer.php"; ?>
