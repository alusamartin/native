<?php include "header.php"; ?>
<?php include "../includes/church-functions.php"; ?>
<div id="page-wrapper">
  <div class="graphs">
    <h3 class="blank1">Manage Ministries &amp; Groups</h3>
    <div class="xs">
      <p><a href="add-ministry.php" class="btn btn-primary"><i class="fa fa-plus"></i> Add</a>
      <a href="ministry-joins.php" class="btn btn-default"><i class="fa fa-users"></i> View join requests</a></p>
      <?php if(get("success")):?><div><?=App::message("success", "Done.")?></div><?php endif;?>
      <div class="table-responsive">
        <table class="table table-striped">
          <thead><tr><th>#</th><th>Name</th><th>Type</th><th>Leader</th><th>Meeting</th><th>Status</th><th>Action</th></tr></thead>
          <tbody>
          <?php
          try { $rows = $db->query("SELECT * FROM ministries ORDER BY category, name")->fetchAll(PDO::FETCH_ASSOC); }
          catch (Exception $e) { $rows = []; }
          foreach ($rows as $r):
          ?>
            <tr>
              <td><?= (int)$r['id'] ?></td>
              <td><?= e($r['name']) ?></td>
              <td><?= e($r['category']) ?></td>
              <td><?= e($r['leader']) ?></td>
              <td><?= e(trim($r['meeting_day'].' '.$r['meeting_time'])) ?></td>
              <td><?= e($r['status']) ?></td>
              <td><a href="edit-ministry.php?id=<?= (int)$r['id'] ?>" class="btn btn-default btn-xs">Edit</a>
              <?= as_post_button('delete-ministry.php', 'Delete', ['id' => (int) $r['id']], 'btn btn-danger btn-xs', 'Delete this ministry?') ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$rows): ?><tr><td colspan="7" class="text-center">None yet. <a href="add-ministry.php">Add one</a>.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php include "footer.php"; ?>
