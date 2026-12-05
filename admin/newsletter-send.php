<?php
$asPageTitle = 'Newsletter send';
$asPageIntro = 'Exactly what was mailed to the list.';
include "header.php";
include_once __DIR__ . '/../includes/church-functions.php';

$id = (int) get('id');
$row = null;
try {
    $stmt = $db->prepare("SELECT * FROM newsletter_sends WHERE id=:id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $row = null;
}
$body = trim((string) ($row['body'] ?? ''));
?>
<div class="graphs">
  <div class="as-card">
    <div class="as-card-head">
      <h2><i class="lnr lnr-envelope"></i> <?= $row ? 'Sent message' : 'Send not found' ?></h2>
      <?php if ($row): ?><span class="as-badge"><?= e(date('j M Y, H:i', strtotime((string) $row['sent_at']))) ?></span><?php endif; ?>
    </div>
    <div class="as-card-body">
      <?php if (!$row): ?>
      <div class="as-empty"><i class="lnr lnr-question-circle"></i>That send is not in the history. It may have been removed.</div>
      <?php else: ?>
      <div class="table-responsive">
        <table class="table">
          <tbody>
            <tr><th style="width:160px;">Subject</th><td style="font-weight:600;"><?= e($row['subject']) ?></td></tr>
            <tr><th>Recipients</th><td><?= (int) $row['recipients'] ?></td></tr>
            <tr><th>Delivered</th><td><?= (int) $row['sent_count'] ?></td></tr>
            <tr><th>Failed</th><td<?= (int) $row['failed_count'] > 0 ? ' style="color:#b42318;font-weight:600;"' : '' ?>><?= (int) $row['failed_count'] ?></td></tr>
            <tr><th>Sent by</th><td><?= e($row['sent_by']) ?><?= $row['sent_by_email'] !== '' ? ' &lt;' . e($row['sent_by_email']) . '&gt;' : '' ?></td></tr>
            <tr><th>When</th><td><?= e(date('j M Y, H:i', strtotime((string) $row['sent_at']))) ?></td></tr>
            <?php if (trim((string) ($row['error'] ?? '')) !== ''): ?>
            <tr><th>Mail server said</th><td><div style="white-space:pre-wrap;color:#8a1c1c;"><?= e($row['error']) ?></div></td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
      <div class="form-group" style="margin-top:16px;">
        <span class="form-label">Message as sent</span>
        <?php if ($body !== ''): ?>
        <div style="white-space:pre-wrap;border:1px solid #e3e6ef;border-radius:10px;padding:14px;background:#fafbff;max-height:480px;overflow:auto;"><?= e($body) ?></div>
        <p class="as-hint" style="margin:8px 0 0;">Each reader also received their own “Unsubscribe: …” line below this text.</p>
        <?php else: ?>
        <div class="as-empty"><i class="lnr lnr-clock"></i>This send was recorded before the message body was saved, so only its subject and counts remain.</div>
        <?php endif; ?>
      </div>
      <?php endif; ?>
      <p style="margin:16px 0 0;">
        <a href="newsletter-history.php" class="btn btn-default btn-sm"><i class="lnr lnr-arrow-left"></i> All sends</a>
        <a href="newsletter.php" class="btn btn-default btn-sm"><i class="lnr lnr-envelope"></i> Write another</a>
      </p>
    </div>
  </div>
</div>
<?php include "footer.php"; ?>
