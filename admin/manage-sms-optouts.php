<?php
$asPageTitle = 'SMS opt-outs';
$asPageIntro = 'Numbers that asked the church to stop sending bulk SMS messages. They are excluded from every SMS audience.';
include "header.php";
require_once __DIR__ . '/../includes/messaging.php';

$ready = messaging_sms_optout_install($db);
$rows = $ready ? messaging_sms_optout_rows($db, 1000) : [];

$names = [];
foreach (messaging_contacts($db, 'all') as $contact) {
    $phone = messaging_normalize_phone($contact['phone'] ?? '');
    $name = trim((string) ($contact['name'] ?? ''));
    if ($phone !== '' && $name !== '' && $name !== 'Member' && !isset($names[$phone])) {
        $names[$phone] = $name;
    }
}
?>
<div id="page-wrapper">
  <div class="graphs">
    <h3 class="blank1">SMS opt-outs</h3>
    <div class="xs">
      <?php if (!$ready): ?>
      <div class="alert alert-danger">
        <i class="fa fa-exclamation-circle"></i>
        The SMS opt-out list could not be opened. Broadcasts will not send until this is fixed.
      </div>
      <?php endif; ?>

      <div class="alert alert-info">
        <i class="fa fa-info-circle"></i>
        A number here is removed from every SMS audience, even if it appears in event RSVPs, giving records, contact messages or another list.
        The send form checks this list again immediately before delivery.
      </div>

      <p>
        <span class="label label-primary" style="font-size:14px;"><?= count($rows) ?> number<?= count($rows) === 1 ? '' : 's' ?> opted out</span>
        <a href="messaging.php?tab=sms" class="btn btn-default btn-sm"><i class="fa fa-bullhorn"></i> Open SMS broadcast</a>
      </p>

      <div class="table-responsive">
        <table class="table table-striped">
          <thead>
            <tr><th>#</th><th>Phone</th><th>Name on record</th><th>Opted out</th><th>Action</th></tr>
          </thead>
          <tbody>
          <?php foreach ($rows as $row): ?>
            <?php
            $phone = (string) ($row['phone'] ?? '');
            $when = trim((string) ($row['created_at'] ?? ''));
            if ($when !== '') {
                $stamp = strtotime($when);
                $when = $stamp ? date('j M Y, H:i', $stamp) : $when;
            }
            ?>
            <tr>
              <td><?= (int) ($row['id'] ?? 0) ?></td>
              <td><strong><?= e($phone) ?></strong><br><small class="text-muted">Website request</small></td>
              <td><?= e($names[$phone] ?? 'Not in a contact list') ?></td>
              <td><?= e($when) ?></td>
              <td>
                <?= as_post_button('remove-sms-optout.php', 'Allow SMS again', ['id' => (int) ($row['id'] ?? 0)], 'btn btn-default btn-xs', 'Allow SMS broadcasts to this number again?') ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$rows): ?>
            <tr><td colspan="5" class="text-center">No one has opted out of SMS broadcasts yet.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php include "footer.php"; ?>
</div>
