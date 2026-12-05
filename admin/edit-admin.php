<?php include "header.php"; ?>
<div id="page-wrapper">
  <div class="graphs">
    <h3 class="blank1">Edit Admin User</h3>
    <?php
    $failed = (string) get("failed");
    $failText = [
        'csrf'      => 'Your session expired before you saved. Please try again.',
        'validation' => 'Give the account a name.',
        'username'  => 'Usernames are 3–45 characters and may only use letters, numbers, dots, dashes and underscores.',
        'email'     => 'That does not look like an email address.',
        'password'  => 'A password must be at least 10 characters, or left blank to keep the current one.',
        'role'      => 'Choose a role you are allowed to hand out.',
        'reauth'    => 'Your current password was not correct. Changing access or sign-in details needs a fresh confirmation.',
        'mfa'       => 'The authenticator code was not correct.',
        'mfa_setup' => 'Set up two-step verification on your account before changing access or sign-in details.',
        'revoke'    => 'Nothing was changed because the old sessions could not be revoked. Please try again.',
        'audit'     => 'Nothing was changed because the audit entry could not be written. Please try again.',
        'lastsuper' => 'That is the last active System Administrator. Give someone else that role first.',
        'taken'     => 'That username is already used by another account.',
        'selflock'  => 'You cannot switch off the account you are signed in with.',
        'filetype'  => 'The photo must be a jpg, jpeg, png or gif file.',
        'size'      => 'That photo is too large. Keep it under 5 MB.',
        'mime'      => 'That file is not really an image, so it was not accepted.',
        'upload'    => 'The photo could not be saved. Try again.',
        'save'      => 'The account could not be saved. Please try again.',
    ];
    ?>
    <?php if (get("success")): ?>
      <div><?= App::message("success", "Admin updated successfully!") ?></div>
    <?php endif; ?>
    <?php if ($failed !== ''): ?>
      <div><?= App::message("error", $failText[$failed] ?? 'Please check the details and try again.') ?></div>
    <?php endif; ?>

    <?php
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    if ($id <= 0) {
        echo '<div class="alert alert-danger">Invalid admin ID.</div>';
        include "footer.php";
        exit;
    }

    $stmt = $db->prepare(
        "SELECT a.*, r.name AS role_name, r.permissions AS role_permissions
         FROM table_admin a LEFT JOIN roles r ON r.id = a.role_id
         WHERE a.id = :id"
    );
    $stmt->execute([':id' => $id]);
    $admin = $stmt->fetch();
    if (!$admin) {
        echo '<div class="alert alert-danger">Admin not found.</div>';
        include "footer.php";
        exit;
    }
    if (!admin_can_manage_user($admin, $db)) {
        echo '<div class="alert alert-danger">This account holds more rights than yours, so you cannot change it.</div>';
        include "footer.php";
        exit;
    }

    $currentId = (int) ($_SESSION['SESS_MEMBER_ID'] ?? 0);
    $isSelf = ($id === $currentId);
    $assignable = admin_assignable_roles($db);
    $currentRoleId = (int) ($admin['role_id'] ?? 0);
    ?>

    <div class="xs">
      <div class="col-md-8 inbox_right">
        <div class="Compose-Message">
          <div class="panel panel-default">
            <div class="panel-heading">Edit Admin: <?= e($admin['name']) ?></div>
            <div class="panel-body panel-body-com-m">
              <form class="com-mail" action="update-admin.php" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $admin['id'] ?>">

                <label>Name:</label>
                <input type="text" name="name" class="form-control1 control3" maxlength="100" value="<?= e($admin['name']) ?>" required>

                <label>Email:</label>
                <input type="email" name="email" class="form-control1 control3" maxlength="190" value="<?= e($admin['email']) ?>">

                <label>Username:</label>
                <input type="text" name="username" class="form-control1 control3" maxlength="45"
                       value="<?= e($admin['username']) ?>"
                       autocomplete="username" autocapitalize="off" autocorrect="off" spellcheck="false" required>

                <label>Role:</label>
                <select name="role_id" class="form-control1 control3" required>
                  <option value="">Choose a role…</option>
                  <?php foreach ($assignable as $role): ?>
                    <option value="<?= (int) $role['id'] ?>"<?= (int) $role['id'] === $currentRoleId ? ' selected' : '' ?>>
                      <?= e($role['name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <p class="help-block" style="font-size:12px;color:#667085;">
                  The role decides which screens this person can open. A role change signs them out everywhere so the new access is confirmed.
                </p>

                <label>Password: <span class="text-muted">(leave blank to keep the current one)</span></label>
                <input type="password" name="password" class="form-control1 control3"
                       autocomplete="new-password" minlength="10" maxlength="255"
                       placeholder="New password">
                <p class="help-block" style="font-size:12px;color:#667085;">
                  Only type here to change it. At least 10 characters.
                </p>

                <label>Account status</label>
                <?php if ($isSelf): ?>
                  <input type="hidden" name="is_active" value="1">
                  <label class="checkbox" style="opacity:.65;">
                    <input type="checkbox" checked disabled> Active — you cannot switch off the account you are signed in with
                  </label>
                <?php else: ?>
                  <label class="checkbox">
                    <input type="checkbox" name="is_active" value="1"<?= (int) ($admin['is_active'] ?? 1) === 1 ? ' checked' : '' ?>>
                    Active — this person can sign in
                  </label>
                <?php endif; ?>

                <label>Photo:</label>
                <?php if (!empty($admin['file'])): ?>
                  <img src="<?= e(admin_media_url($admin['file'])) ?>" alt="Admin" style="max-width:100px;" onerror="this.style.display='none'">
                  <br>
                  <label class="checkbox">
                    <input type="checkbox" name="delete_photo" value="1"> Remove photo
                  </label>
                <?php endif; ?>
                <input type="file" name="file" class="form-control1 control3">

                <label>Your current password:</label>
                <input type="password" name="current_password" class="form-control1 control3"
                       autocomplete="current-password" maxlength="255"
                       placeholder="Required for a role, sign-in detail or status change">
                <p class="help-block" style="font-size:12px;color:#667085;">
                  Confirm it is you before changing this person's access. Name and photo edits do not need it.
                </p>

                <label>Authenticator code:</label>
                <input type="text" name="mfa_code" class="form-control1 control3" inputmode="numeric"
                       pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code"
                       placeholder="Required for a role, sign-in detail or status change">
                <p class="help-block" style="font-size:12px;color:#667085;">
                  Use the six-digit code from your authenticator app for the same changes.
                </p>

                <hr>
                <input type="submit" value="Update Admin" class="btn btn-primary">
                <a href="adminlist.php" class="btn btn-default">Cancel</a>
              </form>
            </div>
          </div>
        </div>
      </div>
      <div class="clearfix"></div>
    </div>
  </div>
  <?php include "footer.php"; ?>
