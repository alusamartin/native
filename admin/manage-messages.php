<?php
$asPageTitle = 'Contact messages';
$asPageIntro = 'Every submission from the contact form and the plan-your-visit form is saved here.';
include "header.php";
include_once "../includes/church-functions.php";

$filter = get('filter') === 'all' ? 'all' : 'new';

try {
    $newCount = (int) $db->query("SELECT COUNT(*) FROM contact_messages WHERE status='new'")->fetchColumn();
    $totalCount = (int) $db->query("SELECT COUNT(*) FROM contact_messages")->fetchColumn();
    $sql = "SELECT * FROM contact_messages";
    if ($filter === 'new') {
        $sql .= " WHERE status='new'";
    }
    $sql .= " ORDER BY id DESC LIMIT 300";
    $rows = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $newCount = 0;
    $totalCount = 0;
    $rows = [];
}

function message_type_label($type)
{
    return $type === 'visit' ? 'Visit request' : 'Contact';
}
?>
<div id="page-wrapper">
  <div class="graphs">
    <h3 class="blank1">Contact messages</h3>
    <div class="xs">

      <?php if (get('failed') === 'csrf'): ?>
      <div class="alert alert-danger">Your session expired. Please try again.</div>
      <?php endif; ?>

      <p style="margin-bottom:16px;">
        <a href="manage-messages.php" class="btn <?= $filter === 'new' ? 'btn-primary' : 'btn-default' ?> btn-sm">Unread (<?= $newCount ?>)</a>
        <a href="manage-messages.php?filter=all" class="btn <?= $filter === 'all' ? 'btn-primary' : 'btn-default' ?> btn-sm">All (<?= $totalCount ?>)</a>
      </p>

      <div class="table-responsive">
        <table class="table table-striped">
          <thead>
            <tr><th>#</th><th>Received</th><th>From</th><th>Contact</th><th>Type</th><th>Subject</th><th>Message</th><th>Status</th><th>Action</th></tr>
          </thead>
          <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= (int) $r['id'] ?></td>
              <td><?= e($r['created_at']) ?></td>
              <td><?= e($r['name']) ?></td>
              <td><?= e(trim($r['email'] . ' / ' . $r['phone'], ' /')) ?></td>
              <td><?= e(message_type_label($r['form_type'])) ?></td>
              <td><?= e($r['subject']) ?></td>
              <td>
                <details>
                  <summary><?= e(mb_substr($r['message'], 0, 100)) ?></summary>
                  <div style="margin-top:8px;"><?= nl2br(e($r['message'])) ?></div>
                  <?php if (!empty($r['service']) || !empty($r['visit_date']) || !empty($r['guests'])): ?>
                  <div style="margin-top:8px;font-size:12px;color:#666;">
                    <?php if (!empty($r['service'])): ?>Service: <?= e($r['service']) ?><br><?php endif; ?>
                    <?php if (!empty($r['visit_date'])): ?>Date: <?= e($r['visit_date']) ?><br><?php endif; ?>
                    <?php if (!empty($r['guests'])): ?>Guests: <?= e($r['guests']) ?><?php endif; ?>
                  </div>
                  <?php endif; ?>
                </details>
              </td>
              <td><span class="label label-<?= $r['status'] === 'new' ? 'warning' : 'default' ?>"><?= e($r['status']) ?></span></td>
              <td>
                <?php if ($r['status'] === 'new'): ?>
                  <?= as_post_button('update-message.php', 'Mark read', ['id' => (int) $r['id'], 'status' => 'read'], 'btn btn-success btn-xs') ?>
                <?php else: ?>
                  <?= as_post_button('update-message.php', 'Mark new', ['id' => (int) $r['id'], 'status' => 'new'], 'btn btn-default btn-xs') ?>
                <?php endif; ?>
                <?= as_post_button('delete-message.php', 'Delete', ['id' => (int) $r['id']], 'btn btn-danger btn-xs', 'Delete this message?') ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$rows): ?><tr><td colspan="9" class="text-center">No messages <?= $filter === 'new' ? 'waiting' : 'yet' ?>.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php include "footer.php"; ?>
