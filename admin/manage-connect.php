<?php include "header.php"; ?>
<?php include "../includes/church-functions.php"; ?>
<div id="page-wrapper">
  <div class="graphs">
    <h3 class="blank1">Connect Requests (Next Steps)</h3>
    <div class="xs">
      <?php if(get("success")):?><div><?=App::message("success", "Updated.")?></div><?php endif;?>
      <?php
      $f = trim($_GET['type'] ?? '');
      $allowed = ['membership','volunteer','baptism','counselling'];
      if (!in_array($f, $allowed)) $f = '';
      ?>
      <p>
        <a href="manage-connect.php" class="btn <?= $f===''?'btn-primary':'btn-default' ?> btn-sm">All</a>
        <?php foreach ($allowed as $a): ?>
        <a href="manage-connect.php?type=<?= $a ?>" class="btn <?= $f===$a?'btn-primary':'btn-default' ?> btn-sm"><?= ucfirst($a) ?></a>
        <?php endforeach; ?>
      </p>
      <div class="table-responsive">
        <table class="table table-striped">
          <thead><tr><th>#</th><th>Type</th><th>Name</th><th>Contact</th><th>Details</th><th>Status</th><th>Action</th></tr></thead>
          <tbody>
          <?php
          try {
            if ($f !== '') { $q = $db->prepare("SELECT * FROM connect_requests WHERE type=:t ORDER BY id DESC LIMIT 200"); $q->execute([':t'=>$f]); }
            else { $q = $db->query("SELECT * FROM connect_requests ORDER BY id DESC LIMIT 200"); }
            $rows = $q->fetchAll(PDO::FETCH_ASSOC);
          } catch (Exception $e) { $rows = []; }
          foreach ($rows as $r):
          ?>
            <tr>
              <td><?= (int)$r['id'] ?></td>
              <td><?= e(ucfirst($r['type'])) ?></td>
              <td><?= e($r['name']) ?><br><small><?= e($r['created_at']) ?></small></td>
              <td><?= e(trim($r['phone'] . ' / ' . $r['email'], ' /')) ?></td>
              <td><?= e(mb_substr($r['details'],0,160)) ?></td>
              <td><?= e($r['status']) ?></td>
              <td>
                <?= as_post_button('update-connect.php', 'Contacted', ['id' => (int) $r['id'], 'status' => 'contacted'], 'btn btn-success btn-xs') ?>
                <?= as_post_button('update-connect.php', 'Reopen', ['id' => (int) $r['id'], 'status' => 'new'], 'btn btn-default btn-xs') ?>
                <?= as_post_button('delete-connect.php', 'Delete', ['id' => (int) $r['id']], 'btn btn-danger btn-xs', 'Delete this request?') ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$rows): ?><tr><td colspan="7" class="text-center">No requests yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php include "footer.php"; ?>
