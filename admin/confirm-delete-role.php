<?php
$asPageTitle = 'Delete role';
$asPageIntro = 'This is a destructive rights change. Confirm it with your password and authenticator code.';
include 'header.php';

$id = (int) get('id');
$find = $db->prepare("SELECT * FROM roles WHERE id = :id LIMIT 1");
$find->execute([':id' => $id]);
$role = $find->fetch(PDO::FETCH_ASSOC);
$problem = '';

if (!$role) {
    $problem = 'That role no longer exists.';
} elseif ((int) $role['is_system'] === 1) {
    $problem = 'The locked System Administrator role cannot be deleted.';
} else {
    $count = $db->prepare("SELECT COUNT(*) FROM table_admin WHERE role_id = :id");
    $count->execute([':id' => $id]);
    $people = (int) $count->fetchColumn();
    if ($people > 0) {
        $problem = 'That role still has ' . $people . ' ' . ($people === 1 ? 'person' : 'people') . ' in it. Move them to another role first.';
    } elseif (!admin_is_super($db)) {
        $mine = admin_role_permissions(admin_current($db) ?: []);
        if (array_diff(admin_role_permissions($role), $mine)) {
            $problem = 'You cannot delete a role that holds rights you do not hold yourself.';
        }
    }
}

$failed = (string) get('failed');
$failText = [
    'reauth' => 'Your current password was not correct.',
    'mfa' => 'The authenticator code was not correct.',
    'mfa_setup' => 'Set up two-step verification on your own account before deleting a role.',
    'csrf' => 'Your session expired. Please try again.',
];
?>
<div class="graphs">
  <div class="as-card" style="max-width:680px;">
    <div class="as-card-head">
      <h3><i class="lnr lnr-trash"></i> Delete role</h3>
    </div>
    <div class="as-card-body">
      <?php if ($problem !== ''): ?>
        <div><?= App::message('error', $problem) ?></div>
        <a href="roles.php" class="btn btn-default">Back to roles</a>
      <?php else: ?>
        <?php if (isset($failText[$failed])): ?><div><?= App::message('error', $failText[$failed]) ?></div><?php endif; ?>
        <p style="color:#475467;font-size:14px;line-height:1.7;margin:0 0 14px;">
          Delete <strong><?= e($role['name']) ?></strong>? This removes the role and its rights list permanently.
          It has no people in it.
        </p>
        <?php if (!admin_mfa_is_enrolled(admin_current($db) ?: [])): ?>
          <div class="alert alert-warning">
            Your own account does not have two-step verification yet.
            <a href="security.php">Set it up first</a>, then come back to delete this role.
          </div>
        <?php else: ?>
          <form method="post" action="delete-role.php">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $role['id'] ?>">
            <div style="max-width:420px;">
              <label for="current-password">Your current password</label>
              <input type="password" id="current-password" name="current_password" class="form-control"
                     autocomplete="current-password" maxlength="255" required>
              <label for="mfa-code" style="margin-top:14px;">Authenticator code</label>
              <input type="text" id="mfa-code" name="mfa_code" class="form-control" inputmode="numeric"
                     pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="000000" required>
            </div>
            <div style="margin-top:18px;display:flex;gap:8px;flex-wrap:wrap;">
              <button type="submit" class="btn btn-danger"><i class="fa fa-eraser"></i> Delete role</button>
              <a href="roles.php" class="btn btn-default">Cancel</a>
            </div>
          </form>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php include 'footer.php'; ?>
