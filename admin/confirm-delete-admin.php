<?php
$asPageTitle = 'Delete admin account';
$asPageIntro = 'This is a destructive account change. Confirm it with your password and authenticator code.';
include 'header.php';

$id = (int) get('id');
$find = $db->prepare(
    "SELECT a.*, r.slug AS role_slug, r.name AS role_name, r.permissions AS role_permissions
     FROM table_admin a LEFT JOIN roles r ON r.id = a.role_id
     WHERE a.id = :id LIMIT 1"
);
$find->execute([':id' => $id]);
$target = $find->fetch(PDO::FETCH_ASSOC);
$currentId = (int) ($_SESSION['SESS_MEMBER_ID'] ?? 0);
$problem = '';

if (!$target) {
    $problem = 'That account no longer exists.';
} elseif ($id === $currentId) {
    $problem = 'You cannot delete the account you are signed in with.';
} elseif (!admin_can_manage_user($target, $db)) {
    $problem = 'You cannot delete an account that holds more rights than your own.';
} elseif (admin_removes_last_active_super($target, null, 0, $db)) {
    $problem = 'That is the last active System Administrator. Give someone else that role first.';
}

$failed = (string) get('failed');
$failText = [
    'reauth' => 'Your current password was not correct.',
    'mfa' => 'The authenticator code was not correct.',
    'mfa_setup' => 'Set up two-step verification on your own account before deleting an admin.',
    'csrf' => 'Your session expired. Please try again.',
];
?>
<div class="graphs">
  <div class="as-card" style="max-width:680px;">
    <div class="as-card-head">
      <h3><i class="lnr lnr-trash"></i> Delete admin account</h3>
    </div>
    <div class="as-card-body">
      <?php if ($problem !== ''): ?>
        <div><?= App::message('error', $problem) ?></div>
        <a href="adminlist.php" class="btn btn-default">Back to admin users</a>
      <?php else: ?>
        <?php if (isset($failText[$failed])): ?><div><?= App::message('error', $failText[$failed]) ?></div><?php endif; ?>
        <p style="color:#475467;font-size:14px;line-height:1.7;margin:0 0 14px;">
          Delete <strong><?= e($target['name']) ?></strong>
          (<code><?= e($target['username']) ?></code>)?
          They will be signed out and will not be able to sign in again.
        </p>
        <?php if (!admin_mfa_is_enrolled(admin_current($db) ?: [])): ?>
          <div class="alert alert-warning">
            Your own account does not have two-step verification yet.
            <a href="security.php">Set it up first</a>, then come back to delete this account.
          </div>
        <?php else: ?>
          <form method="post" action="delete-admin.php">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $target['id'] ?>">
            <div style="max-width:420px;">
              <label for="current-password">Your current password</label>
              <input type="password" id="current-password" name="current_password" class="form-control"
                     autocomplete="current-password" maxlength="255" required>
              <label for="mfa-code" style="margin-top:14px;">Authenticator code</label>
              <input type="text" id="mfa-code" name="mfa_code" class="form-control" inputmode="numeric"
                     pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="000000" required>
            </div>
            <div style="margin-top:18px;display:flex;gap:8px;flex-wrap:wrap;">
              <button type="submit" class="btn btn-danger"><i class="fa fa-eraser"></i> Delete account</button>
              <a href="adminlist.php" class="btn btn-default">Cancel</a>
            </div>
          </form>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php include 'footer.php'; ?>
