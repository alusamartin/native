<?php include "header.php"; ?>
<?php include "../includes/church-functions.php"; ?>
<div id="page-wrapper">
  <div class="graphs">
    <h3 class="blank1">Ministry Join Requests</h3>
    <div class="xs">
      <p><a href="manage-ministries.php" class="btn btn-default">Back to ministries</a></p>
      <div class="table-responsive">
        <table class="table table-striped">
          <thead><tr><th>#</th><th>Ministry</th><th>Name</th><th>Phone</th><th>Email</th><th>Message</th><th>Date</th></tr></thead>
          <tbody>
          <?php
          try { $rows = $db->query("SELECT j.*, m.name AS mname FROM ministry_joins j LEFT JOIN ministries m ON m.id=j.ministry_id ORDER BY j.id DESC LIMIT 200")->fetchAll(PDO::FETCH_ASSOC); }
          catch (Exception $e) { $rows = []; }
          foreach ($rows as $r):
          ?>
            <tr>
              <td><?= (int)$r['id'] ?></td>
              <td><?= e($r['mname'] ?: ('#'.$r['ministry_id'])) ?></td>
              <td><?= e($r['name']) ?></td>
              <td><?= e($r['phone']) ?></td>
              <td><?= e($r['email']) ?></td>
              <td><?= e(mb_substr($r['message'],0,120)) ?></td>
              <td><?= e($r['join_date']) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$rows): ?><tr><td colspan="7" class="text-center">No requests yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php include "footer.php"; ?>
