<?php
$asPageTitle = 'Newsletter sends';
$asPageIntro = 'Every newsletter the office has confirmed, newest first.';
include "header.php";
include_once __DIR__ . '/../includes/church-functions.php';

$perPage = 50;
$page = max(1, (int) get('page'));
$total = 0;
$rows = [];
try {
    $total = (int) $db->query("SELECT COUNT(*) FROM newsletter_sends")->fetchColumn();
    $pageCount = max(1, (int) ceil($total / $perPage));
    $page = min($page, $pageCount);
    $stmt = $db->prepare("SELECT id, subject, recipients, sent_count, failed_count, sent_by, sent_by_email, sent_at
        FROM newsletter_sends ORDER BY id DESC LIMIT :limit OFFSET :offset");
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $rows = [];
    $pageCount = 1;
}
?>
<div class="graphs">
  <div class="as-card">
    <div class="as-card-head">
      <h2><i class="lnr lnr-clock"></i> All sends</h2>
      <span class="as-badge"><?= $total ?> total</span>
    </div>
    <div class="as-card-body">
      <p class="as-hint" style="margin:0 0 16px;">
        Each confirmed send is recorded with its subject, how many addresses it was for, how many were delivered or failed, who sent it, and the message itself.
        Click a subject to read exactly what was sent. Test copies are not listed.
      </p>
      <?php if (!$rows): ?>
      <div class="as-empty"><i class="lnr lnr-clock"></i>Nothing sent yet. Confirmed sends will appear here.</div>
      <?php else: ?>
      <div class="table-responsive">
        <table class="table table-striped">
          <thead><tr><th>When</th><th>Subject</th><th>Recipients</th><th>Delivered</th><th>Failed</th><th>Sent by</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= e(date('j M Y, H:i', strtotime((string) $r['sent_at']))) ?></td>
              <td><a href="newsletter-send.php?id=<?= (int) $r['id'] ?>" title="Read exactly what was sent"><?= e($r['subject']) ?></a></td>
              <td><?= (int) $r['recipients'] ?></td>
              <td><?= (int) $r['sent_count'] ?></td>
              <td<?= (int) $r['failed_count'] > 0 ? ' style="color:#b42318;font-weight:600;"' : '' ?>><?= (int) $r['failed_count'] ?></td>
              <td<?= $r['sent_by_email'] !== '' ? ' title="' . e($r['sent_by_email']) . '"' : '' ?>><?= e($r['sent_by']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php if ($pageCount > 1): ?>
      <nav style="display:flex; gap:10px; align-items:center; justify-content:center; margin-top:16px;">
        <?php if ($page > 1): ?><a class="btn btn-default btn-sm" href="newsletter-history.php?page=<?= $page - 1 ?>">&larr; Newer</a><?php endif; ?>
        <span class="as-hint" style="margin:0;">Page <?= $page ?> of <?= $pageCount ?></span>
        <?php if ($page < $pageCount): ?><a class="btn btn-default btn-sm" href="newsletter-history.php?page=<?= $page + 1 ?>">Older &rarr;</a><?php endif; ?>
      </nav>
      <?php endif; ?>
      <?php endif; ?>
      <p style="margin:16px 0 0;"><a href="newsletter.php" class="btn btn-default btn-sm"><i class="lnr lnr-envelope"></i> Back to writing</a></p>
    </div>
  </div>
</div>
<?= admin_query_profile_report() ?>
<?php include "footer.php"; ?>
