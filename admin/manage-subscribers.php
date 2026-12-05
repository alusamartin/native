<?php include "header.php"; ?>
<?php include "../includes/church-functions.php"; ?>
<div id="page-wrapper">
  <div class="graphs">
    <h3 class="blank1">Newsletter Subscribers</h3>
    <div class="xs">
      <?php if(get("success")):?><div><?=App::message("success", "Updated.")?></div><?php endif;?>
      <?php
      // Campaigns mail only status='active'. Count that separately from
      // pending signups, so the headline is not larger than the real audience.
      $confirmed = 0;
      $pending = 0;
      try {
        $confirmed = (int) $db->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status='active'")->fetchColumn();
        $pending = (int) $db->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status<>'active'")->fetchColumn();
      } catch (Exception $e) {}
      try { $rows = $db->query("SELECT * FROM newsletter_subscribers ORDER BY id DESC LIMIT 1000")->fetchAll(PDO::FETCH_ASSOC); }
      catch (Exception $e) { $rows = []; }
      ?>
      <p>
        <span class="label label-primary" style="font-size:14px;"><?= $confirmed ?> confirmed subscriber<?= $confirmed === 1 ? '' : 's' ?></span>
        <?php if ($pending > 0): ?>
        <span class="label label-warning" style="font-size:14px;"><?= $pending ?> pending confirmation</span>
        <?php endif; ?>
        <a href="export-subscribers.php" class="btn btn-default btn-sm"><i class="fa fa-download"></i> Export CSV</a>
      </p>
      <div class="table-responsive">
        <table class="table table-striped">
          <thead><tr><th>#</th><th>Email</th><th>Name</th><th>Status</th><th>Confirmation sent</th><th>Joined</th><th>Action</th></tr></thead>
          <tbody>
          <?php foreach ($rows as $r): ?>
            <?php
            $status = strtolower((string) ($r['status'] ?? ''));
            $isConfirmed = $status === 'active';
            $isPending = $status === 'pending';
            ?>
            <tr>
              <td><?= (int)$r['id'] ?></td>
              <td><?= e($r['email']) ?></td>
              <td><?= e($r['name']) ?></td>
              <td><?php if ($isConfirmed): ?><span class="label label-success">Confirmed</span><?php elseif ($isPending): ?><span class="label label-warning">Pending confirmation</span><?php else: ?><span class="label label-default"><?= e(ucfirst($status !== '' ? $status : 'Unknown')) ?></span><?php endif; ?></td>
              <td>
                <?php if ($isPending): ?>
                  <?= trim((string) ($r['confirm_sent_at'] ?? '')) !== '' ? e($r['confirm_sent_at']) : '<span class="text-muted">Not sent</span>' ?>
                <?php else: ?>
                  <span class="text-muted">—</span>
                <?php endif; ?>
              </td>
              <td><?= e($r['created_at']) ?></td>
              <td>
                <?php if ($isPending): ?>
                  <?= as_post_button('resend-confirmation.php', 'Resend confirmation', ['id' => (int) $r['id']], 'btn btn-default btn-xs') ?>
                <?php endif; ?>
                <?= as_post_button('delete-subscriber.php', 'Remove', ['id' => (int) $r['id']], 'btn btn-danger btn-xs', 'Remove this subscriber?') ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$rows): ?><tr><td colspan="7" class="text-center">No subscribers yet — the footer form on the public site feeds this list.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?= admin_query_profile_report() ?>
  <?php include "footer.php"; ?>
