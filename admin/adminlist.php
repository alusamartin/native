<?php include "header.php"; ?>
<div id="page-wrapper">
  <div class="graphs">

    <div class="as-card" style="margin-bottom:18px;">
      <div class="as-card-head">
        <h3><i class="lnr lnr-users"></i> Admin users</h3>
        <?php if (admin_can('roles.manage')): ?>
          <a href="roles.php" class="as-btn as-btn-light as-btn-sm"><i class="lnr lnr-lock"></i> Roles &amp; rights</a>
        <?php endif; ?>
      </div>
      <div class="as-card-body">
        <p style="color:#667085;font-size:13.5px;line-height:1.7;margin:0 0 14px;">
          Each person signs in with their own account and one role. Give the smallest role that lets them do their work —
          the role decides which menu items they see and which screens the system will open for them.
        </p>

        <?php if (get("success")): ?>
          <div><?= App::message("success", "Saved.") ?></div>
        <?php endif; ?>
        <?php if (get("failed") === "self"): ?>
          <div><?= App::message("error", "You cannot delete the account you are signed in with.") ?></div>
        <?php endif; ?>
        <?php if (get("failed") === "csrf"): ?>
          <div><?= App::message("error", "Your session expired. Please try again.") ?></div>
        <?php endif; ?>
        <?php if (get("failed") === "lastsuper"): ?>
          <div><?= App::message("error", "That is the last active System Administrator. Give someone else that role first.") ?></div>
        <?php endif; ?>
        <?php if (get("failed") === "denied"): ?>
          <div><?= App::message("error", "You cannot change an account with more rights than your own.") ?></div>
        <?php endif; ?>
        <?php if (get("failed") === "notfound"): ?>
          <div><?= App::message("error", "That account no longer exists.") ?></div>
        <?php endif; ?>
        <?php if (get("failed") === "invalid"): ?>
          <div><?= App::message("error", "That request was not understood.") ?></div>
        <?php endif; ?>
        <?php if (get("failed") === "save"): ?>
          <div><?= App::message("error", "The account could not be saved. Please try again.") ?></div>
        <?php endif; ?>
        <?php if (get("failed") === "audit"): ?>
          <div><?= App::message("error", "Nothing was changed because the audit entry could not be written. Please try again.") ?></div>
        <?php endif; ?>
        <?php if (get("failed") === "reauth"): ?>
          <div><?= App::message("error", "Your current password was not correct. Deleting an account needs a fresh confirmation.") ?></div>
        <?php endif; ?>
        <?php if (get("failed") === "mfa"): ?>
          <div><?= App::message("error", "The authenticator code was not correct.") ?></div>
        <?php endif; ?>
        <?php if (get("failed") === "mfa_setup"): ?>
          <div><?= App::message("error", "Set up two-step verification on your account before deleting admin accounts.") ?></div>
        <?php endif; ?>

        <?php
        $filter = trim((string) get('role'));
        $sql = "SELECT a.*, r.name AS role_name, r.slug AS role_slug, r.permissions AS role_permissions
                FROM table_admin a
                LEFT JOIN roles r ON r.id = a.role_id";
        $params = [];
        if ($filter !== '') {
            $sql .= " WHERE r.slug = :slug";
            $params[':slug'] = $filter;
        }
        $sql .= " ORDER BY r.is_system DESC, a.name ASC";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $selfId = (int) ($_SESSION['SESS_MEMBER_ID'] ?? 0);
        ?>

        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:14px;">
          <a href="add-admin.php" class="btn btn-primary btn-sm"><i class="fa fa-plus"></i> Add admin user</a>
          <?php if ($filter !== ''): ?>
            <span style="font-size:12.5px;color:#667085;">
              Filtered by role. <a href="adminlist.php">Show everyone</a>
            </span>
          <?php endif; ?>
        </div>

        <div class="table-responsive">
          <table class="table">
            <thead>
              <tr>
                <th>#</th>
                <th>Name</th>
                <th>Role</th>
                <th>Email</th>
                <th>Username</th>
                <th>Photo</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($admins) > 0): ?>
                <?php foreach ($admins as $row): ?>
                  <?php $manage = admin_can_manage_user($row, $db); ?>
                  <tr>
                    <th scope="row"><?= (int) $row['id'] ?></th>
                    <td>
                      <?= e($row['name']) ?>
                      <?php if ((int) $row['id'] === $selfId): ?>
                        <span style="color:#98a2b3;font-size:11.5px;">(you)</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if (!empty($row['role_name'])): ?>
                        <span style="display:inline-block;padding:3px 8px;border-radius:999px;background:#f2f4f7;color:#344054;font-size:11.5px;font-weight:600;">
                          <?= e($row['role_name']) ?>
                        </span>
                      <?php else: ?>
                        <span style="color:#b42318;font-size:12px;">No role</span>
                      <?php endif; ?>
                      <?php if (array_key_exists('is_active', $row) && (int) $row['is_active'] !== 1): ?>
                        <span style="display:inline-block;padding:3px 8px;border-radius:999px;background:#fef3f2;color:#b42318;font-size:11.5px;font-weight:600;" title="This account cannot sign in">
                          Disabled
                        </span>
                      <?php endif; ?>
                    </td>
                    <td><?= e($row['email']) ?></td>
                    <td><?= e($row['username']) ?></td>
                    <td>
                      <?php if (!empty($row['file'])): ?>
                        <img src="<?= e(admin_media_url($row['file'])) ?>" alt="Admin" style="max-width:50px; max-height:50px;" onerror="this.style.display='none'">
                      <?php else: ?>
                        <span class="text-muted">No photo</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if ($manage): ?>
                        <a href="edit-admin.php?id=<?= (int) $row['id'] ?>" class="btn btn-xs btn-warning">
                          <i class="fa fa-pencil"></i> Edit
                        </a>
                        <?php if ((int) $row['id'] !== $selfId): ?>
                          <a href="confirm-delete-admin.php?id=<?= (int) $row['id'] ?>" class="btn btn-xs btn-danger delbtn"
                             onclick="return confirm('Delete this admin user?')">
                            <i class="fa fa-eraser"></i> Delete
                          </a>
                        <?php endif; ?>
                      <?php else: ?>
                        <span style="color:#98a2b3;font-size:11.5px;">More rights than you</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="7" class="text-center">No admin users found.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </div>
  <?php include "footer.php"; ?>
