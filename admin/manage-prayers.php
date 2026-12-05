<?php include "header.php"; ?>
<?php include "../includes/church-functions.php"; ?>
<div id="page-wrapper">
  <div class="graphs">
    <h3 class="blank1">Prayer Requests</h3>
    <div class="xs">
      <?php if(get("success")):?><div><?=App::message("success", "Updated.")?></div><?php endif;?>
      <div class="table-responsive">
        <table class="table table-striped">
          <thead><tr><th>#</th><th>Name</th><th>Contact</th><th>Category</th><th>Request</th><th>Privacy</th><th>Status</th><th>Action</th></tr></thead>
          <tbody>
          <?php
          try { $rows = $db->query("SELECT * FROM prayer_requests ORDER BY id DESC LIMIT 200")->fetchAll(PDO::FETCH_ASSOC); }
          catch (Exception $e) { $rows = []; }
          foreach ($rows as $r):
          ?>
            <tr>
              <td><?= (int)$r['id'] ?></td>
              <td><?= e($r['name']) ?><br><small><?= e($r['created_at']) ?></small></td>
              <td><?= e(trim($r['email'].' / '.$r['phone'], ' /')) ?></td>
              <td><?= e($r['category']) ?></td>
              <td><?= e(mb_substr($r['request_text'],0,160)) ?></td>
              <td><?= $r['is_private'] ? 'private' : 'may share' ?></td>
              <td><?= e($r['status']) ?></td>
              <td>
                <?= as_post_button('update-prayer.php', 'Prayed', ['id' => (int) $r['id'], 'status' => 'prayed'], 'btn btn-success btn-xs') ?>
                <?= as_post_button('update-prayer.php', 'Reopen', ['id' => (int) $r['id'], 'status' => 'new'], 'btn btn-default btn-xs') ?>
                <?= as_post_button('delete-prayer.php', 'Delete', ['id' => (int) $r['id']], 'btn btn-danger btn-xs', 'Delete this request?') ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$rows): ?><tr><td colspan="8" class="text-center">No prayer requests yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php include "footer.php"; ?>
