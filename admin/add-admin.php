<?php include "header.php"; ?>
<!-- //header-ends -->
<div id="page-wrapper">
  <div class="graphs">
    <div class="xs">
      <div class="col-md-8 inbox_right">
        <div class="Compose-Message">
          <div class="panel panel-default">
            <div class="panel-heading">
              Add New Admin User
            </div>
            <?php
            $failed = (string) get("failed");
            $failText = [
                'csrf'       => 'Your session expired before you saved. Please try again.',
                'validation' => 'Give the account a name.',
                'username'   => 'Usernames are 3–45 characters and may only use letters, numbers, dots, dashes and underscores.',
                'email'      => 'That does not look like an email address.',
                'password'   => 'Choose a password of at least 10 characters. Three unrelated words is an easy way to make it long.',
                'role'       => 'Choose a role you are allowed to hand out.',
                'reauth'     => 'Your current password was not correct. Creating an admin account needs a fresh confirmation.',
                'mfa'        => 'The authenticator code was not correct.',
                'mfa_setup'  => 'Set up two-step verification on your account before creating admin accounts.',
                'audit'      => 'Nothing was created because the audit entry could not be written. Please try again.',
                'taken'      => 'That username is already used by another account.',
                'filetype'   => 'The photo must be a jpg, jpeg, png or gif file.',
                'size'       => 'That photo is too large. Keep it under 5 MB.',
                'mime'       => 'That file is not really an image, so it was not accepted.',
                'upload'     => 'The photo could not be saved. Try again.',
                'save'       => 'The account could not be saved. Please try again.',
            ];
            ?>
            <?php if(get("success")):?>
              <div>
                <?=App::message("success", "Admin user added successfully!")?>
              </div>
            <?php endif;?>
            <?php if ($failed !== ''): ?>
              <div>
                <?= App::message("error", $failText[$failed] ?? 'Please correct the errors below.') ?>
              </div>
            <?php endif; ?>
            <div class="panel-body panel-body-com-m">
              <form class="com-mail" action="save-admin.php" method="post" enctype="multipart/form-data">
                <?=csrf_field()?>
                <label>Name :</label>
                <input type="text" name="name" class="form-control1 control3" maxlength="100" required>
                <label>Email :</label>
                <input type="email" name="email" class="form-control1 control3" maxlength="190">
                <label>Username :</label>
                <input type="text" name="username" class="form-control1 control3" maxlength="45"
                       autocomplete="username" autocapitalize="off" autocorrect="off" spellcheck="false" required>
                <label>Password :</label>
                <input type="password" name="password" class="form-control1 control3"
                       autocomplete="new-password" minlength="10" maxlength="255" required>
                <p class="help-block" style="font-size:12px;color:#667085;">
                  At least 10 characters. Three unrelated words is an easy way to make it long.
                </p>
                <label>Role :</label>
                <select name="role_id" class="form-control1 control3" required>
                  <option value="">Choose a role…</option>
                  <?php foreach (admin_assignable_roles($db) as $role): ?>
                    <option value="<?= (int) $role['id'] ?>"><?= e($role['name']) ?></option>
                  <?php endforeach; ?>
                </select>
                <p class="help-block" style="font-size:12px;color:#667085;">
                  You can only hand out roles whose rights you hold yourself. The role can be changed later.
                </p>
                <label>Add Photo</label>
                <input type="file" name="file" class="form-control1 control3">
                <label>Your current password :</label>
                <input type="password" name="current_password" class="form-control1 control3"
                       autocomplete="current-password" maxlength="255" required>
                <p class="help-block" style="font-size:12px;color:#667085;">
                  Confirm it is you before creating another account with access.
                </p>
                <label>Authenticator code:</label>
                <input type="text" name="mfa_code" class="form-control1 control3" inputmode="numeric"
                       pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="000000" required>
                <p class="help-block" style="font-size:12px;color:#667085;">
                  The six-digit code from your authenticator app. Set up two-step verification first if you have not.
                </p>
                <hr>
                <input type="submit" value="Submit Admin">
              </form>
            </div>
          </div>
        </div>
      </div>
      <div class="clearfix"></div>
    </div>
  </div>
  <?php include "footer.php"; ?>
