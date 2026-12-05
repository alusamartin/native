<?php
/**
 * Roles & rights.
 *
 * One page for the two questions a church office asks: who is this person, and
 * what may they touch? The eight roles shipped with the church are listed here,
 * and a System Administrator can add a new one or adjust any role except the
 * locked System Administrator role.
 */
$asPageTitle = 'Roles & rights';
include "header.php";

$roles = $db->query(
    "SELECT r.*, (SELECT COUNT(*) FROM table_admin a WHERE a.role_id = r.id) AS people
     FROM roles r
     ORDER BY r.is_system DESC, r.name ASC"
)->fetchAll(PDO::FETCH_ASSOC);

$editId  = (int) get('id');
$editing = null;
foreach ($roles as $role) {
    if ((int) $role['id'] === $editId) {
        $editing = $role;
    }
}
$locked   = $editing && (int) $editing['is_system'] === 1;
$selected = $editing ? admin_role_permissions($editing) : [];
$mine     = admin_role_permissions(admin_current($db) ?: []);
$isSuper  = admin_is_super($db);
$groups   = admin_permission_groups();
$people   = $editing ? (int) $editing['people'] : 0;
$critical = admin_critical_permissions();
?>

<style>
  .role-intro { color: #667085; font-size: 13.5px; line-height: 1.7; margin: 0; }
  .role-name { font-weight: 600; color: #101828; }
  .role-desc { color: #667085; font-size: 12.5px; line-height: 1.6; }
  .role-badge { display: inline-block; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 600; }
  .role-badge-locked { background: #eef2ff; color: #3730a3; }
  .role-badge-open { background: #ecfdf3; color: #067647; }
  .rights-group { border: 1px solid #eef1f5; border-radius: 12px; padding: 14px 16px; margin-bottom: 14px; background: #fff; }
  .rights-group h4 { font-size: 12px; text-transform: uppercase; letter-spacing: .06em; color: #667085; margin: 0 0 10px; }
  .rights-row { display: flex; gap: 10px; align-items: flex-start; padding: 6px 0; border-top: 1px dashed #f2f4f7; }
  .rights-row:first-of-type { border-top: 0; }
  .rights-row input { margin-top: 3px; }
  .rights-row label { font-weight: 500; color: #344054; font-size: 13px; margin: 0; }
  .rights-row small { display: block; color: #98a2b3; font-size: 11.5px; font-weight: 400; }
  .rights-locked { color: #98a2b3; font-size: 13px; }
  .role-actions { display: flex; gap: 8px; flex-wrap: wrap; }
  .role-impact { border: 1px solid #e6e9ee; border-radius: 12px; padding: 14px 16px; margin: 0 0 18px; background: #f8fafc; }
  .role-impact-head { display: flex; justify-content: space-between; gap: 10px; align-items: baseline; flex-wrap: wrap; }
  .role-impact-head strong { color: #101828; font-size: 13px; }
  .role-impact-people { color: #0e7c7b; font-size: 12px; font-weight: 600; margin-left: 6px; }
  .role-impact-live { color: #98a2b3; font-size: 11px; }
  .role-impact-summary { color: #667085; font-size: 12.5px; line-height: 1.6; margin: 7px 0 10px; }
  .role-impact-row { display: flex; gap: 5px; flex-wrap: wrap; align-items: center; margin-top: 6px; }
  .role-impact-chip { display: inline-block; padding: 2px 7px; border-radius: 999px; font-size: 10.5px; font-weight: 600; }
  .role-impact-chip.add { background: #ecfdf3; color: #067647; }
  .role-impact-chip.remove { background: #fef3f2; color: #b42318; }
  .role-impact-chip.right { background: #fff; color: #344054; border: 1px solid #e4e7ec; font-family: ui-monospace, SFMono-Regular, Consolas, monospace; font-weight: 500; }
  .role-impact-quiet { color: #98a2b3; font-size: 11.5px; }
  .role-impact-warning { margin-top: 12px; padding: 12px 14px; border: 1px solid #fedf89; border-radius: 10px; background: #fffaeb; color: #b54708; font-size: 12.5px; line-height: 1.6; }
  .role-impact-warning strong { color: #93370d; }
  .role-impact-warning p { margin: 4px 0 6px; }
  .role-impact-warning ul { margin: 0 0 4px 18px; padding: 0; }
  .role-impact-warning li { margin: 4px 0; }
  .role-impact-warning code { background: #fff7e6; border-radius: 4px; padding: 1px 4px; color: #93370d; }
  .role-impact-foot { font-size: 11.5px; color: #b54708; }
</style>

<div class="graphs">

  <div class="as-card">
    <div class="as-card-head">
      <h3><i class="lnr lnr-lock"></i> Roles in this church</h3>
      <span style="color:#667085;font-size:12.5px;"><?= count($roles) ?> role<?= count($roles) === 1 ? '' : 's' ?></span>
    </div>
    <div class="as-card-body">
      <p class="role-intro" style="margin-bottom:16px;">
        A role is a job in the office, not a person. Give each person the smallest role that lets them do their work.
        A rights change applies immediately and signs out everyone in the role, so they confirm the new access with a fresh sign-in.
      </p>

      <?php if (get('saved')): ?><div><?= App::message('success', 'Role updated. Everyone with this role has the new rights now.') ?></div><?php endif; ?>
      <?php if (get('created')): ?><div><?= App::message('success', 'Role created.') ?></div><?php endif; ?>
      <?php if (get('deleted')): ?><div><?= App::message('success', 'Role deleted.') ?></div><?php endif; ?>
      <?php if (get('error') === 'locked'): ?><div><?= App::message('error', 'The System Administrator role is locked so the church cannot lock itself out.') ?></div><?php endif; ?>
      <?php if (get('error') === 'inuse'): ?><div><?= App::message('error', 'That role still has people in it. Move them to another role first.') ?></div><?php endif; ?>
      <?php if (get('error') === 'rights'): ?><div><?= App::message('error', 'You cannot give a role a right you do not hold yourself.') ?></div><?php endif; ?>
      <?php if (get('error') === 'name'): ?><div><?= App::message('error', 'Give the role a name.') ?></div><?php endif; ?>
      <?php if (get('error') === 'reauth'): ?><div><?= App::message('error', 'Your current password was not correct. Role and permission changes need a fresh confirmation.') ?></div><?php endif; ?>
      <?php if (get('error') === 'mfa'): ?><div><?= App::message('error', 'The authenticator code was not correct.') ?></div><?php endif; ?>
      <?php if (get('error') === 'mfa_setup'): ?><div><?= App::message('error', 'Set up two-step verification on your account before changing roles.') ?></div><?php endif; ?>
      <?php if (get('error') === 'revoke'): ?><div><?= App::message('error', 'Nothing was changed because the old sessions could not be revoked. Please try again.') ?></div><?php endif; ?>
      <?php if (get('error') === 'audit'): ?><div><?= App::message('error', 'Nothing was changed because the audit entry could not be written. Please try again.') ?></div><?php endif; ?>
      <?php if (get('error') === 'save'): ?><div><?= App::message('error', 'The role could not be saved. Please try again.') ?></div><?php endif; ?>

      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Role</th>
              <th>Who it is for</th>
              <th>People</th>
              <th>Rights</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($roles as $role): ?>
              <?php $rights = admin_role_permissions($role); ?>
              <tr<?= $editing && (int) $editing['id'] === (int) $role['id'] ? ' style="background:#f8fafc;"' : '' ?>>
                <td>
                  <span class="role-name"><?= e($role['name']) ?></span><br>
                  <?php if ((int) $role['is_system'] === 1): ?>
                    <span class="role-badge role-badge-locked">Locked</span>
                  <?php else: ?>
                    <span class="role-badge role-badge-open">Editable</span>
                  <?php endif; ?>
                </td>
                <td class="role-desc"><?= e($role['description']) ?></td>
                <td>
                  <?php if ((int) $role['people'] > 0): ?>
                    <a href="adminlist.php?role=<?= e($role['slug']) ?>"><?= (int) $role['people'] ?></a>
                  <?php else: ?>
                    <span style="color:#98a2b3;">0</span>
                  <?php endif; ?>
                </td>
                <td><?= count($rights) ?></td>
                <td>
                  <div class="role-actions">
                    <a href="roles.php?id=<?= (int) $role['id'] ?>#role-editor" class="btn btn-xs btn-warning">
                      <i class="fa fa-eye"></i> <?= (int) $role['is_system'] === 1 ? 'View' : 'Edit' ?>
                    </a>
                    <?php if ((int) $role['is_system'] !== 1 && (int) $role['people'] === 0): ?>
                      <a href="confirm-delete-role.php?id=<?= (int) $role['id'] ?>" class="btn btn-xs btn-danger"
                         onclick="return confirm('Delete this role?')">
                        <i class="fa fa-eraser"></i> Delete
                      </a>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="as-card" id="role-editor">
    <div class="as-card-head">
      <h3><i class="lnr lnr-users"></i> <?= $editing ? 'Rights for ' . e($editing['name']) : 'Create a role' ?></h3>
      <?php if ($editing): ?><a href="roles.php" class="as-btn as-btn-light as-btn-sm">New role instead</a><?php endif; ?>
    </div>
    <div class="as-card-body">

      <?php if ($locked): ?>
        <p class="role-intro" style="margin-bottom:16px;">
          <strong><?= e($editing['name']) ?></strong> always holds every right. It is locked so nobody can remove the
          church's own way back in. Create a different role for day-to-day work.
        </p>
        <div class="as-grid as-grid-2">
          <?php foreach ($groups as $group => $rights): ?>
            <div class="rights-group">
              <h4><?= e($group) ?></h4>
              <?php foreach ($rights as $key => $label): ?>
                <div class="rights-row">
                  <label class="rights-locked" style="margin:0;"><?= e($label) ?></label>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <form method="post" action="save-role.php" id="role-form">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $editing ? (int) $editing['id'] : 0 ?>">

          <div class="as-grid as-grid-2" style="margin-bottom:18px;">
            <div>
              <label for="role-name">Role name</label>
              <input type="text" id="role-name" name="name" class="form-control" maxlength="80" required
                     placeholder="e.g. Children's Ministry Leader"
                     value="<?= $editing ? e($editing['name']) : '' ?>">
            </div>
            <div>
              <label for="role-desc">Who it is for</label>
              <input type="text" id="role-desc" name="description" class="form-control" maxlength="250"
                     placeholder="One line the next administrator will understand"
                     value="<?= $editing ? e($editing['description']) : '' ?>">
            </div>
          </div>

          <div class="role-impact" id="role-impact" aria-live="polite">
            <div class="role-impact-head">
              <div>
                <strong>Impact preview</strong>
                <span class="role-impact-people" id="impact-people">
                  <?= $people === 0 ? 'No people yet' : $people . ' ' . ($people === 1 ? 'person' : 'people') ?>
                </span>
              </div>
              <span class="role-impact-live">Updates as you tick</span>
            </div>
            <p class="role-impact-summary" id="impact-summary">
              <?php if ($people === 0): ?>
                No one holds this role yet. The first assignee will get exactly the rights selected here.
              <?php else: ?>
                A rights change affects <?= $people ?> <?= $people === 1 ? 'person' : 'people' ?> immediately and signs them out to confirm the new access.
              <?php endif; ?>
            </p>
            <div id="impact-diff"><span class="role-impact-quiet">No rights changed yet.</span></div>
            <div class="role-impact-warning" id="impact-critical" hidden></div>
          </div>

          <?php if (!$isSuper): ?>
            <p class="role-intro" style="margin-bottom:14px;">
              You can only tick rights you hold yourself. Rights you do not hold are greyed out.
            </p>
          <?php endif; ?>

          <div class="as-grid as-grid-2">
            <?php foreach ($groups as $group => $rights): ?>
              <div class="rights-group">
                <h4><?= e($group) ?></h4>
                <?php foreach ($rights as $key => $label): ?>
                  <?php $allowed = $isSuper || in_array($key, $mine, true); ?>
                  <div class="rights-row">
                    <input type="checkbox" id="perm-<?= e(str_replace('.', '-', $key)) ?>"
                           name="perm[]" value="<?= e($key) ?>"
                           <?= in_array($key, $selected, true) ? 'checked' : '' ?>
                           <?= $allowed ? '' : 'disabled' ?>>
                    <label for="perm-<?= e(str_replace('.', '-', $key)) ?>" <?= $allowed ? '' : 'style="opacity:.55;"' ?>>
                      <?= e($label) ?>
                      <small><?= e($key) ?><?= $allowed ? '' : ' — not yours to grant' ?></small>
                    </label>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endforeach; ?>
          </div>

          <div style="margin-top:6px;">
            <div style="max-width:380px;margin:0 0 14px;">
              <label for="current-password">Your current password</label>
              <input type="password" id="current-password" name="current_password" class="form-control"
                     autocomplete="current-password" required>
              <p class="help-block" style="font-size:12px;color:#667085;">
                Required for every role save, so an old session cannot change rights.
              </p>
              <label for="mfa-code" style="margin-top:14px;">Authenticator code</label>
              <input type="text" id="mfa-code" name="mfa_code" class="form-control" inputmode="numeric"
                     pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="000000" required>
              <p class="help-block" style="font-size:12px;color:#667085;">
                From your authenticator app. Set up two-step verification on your account first if needed.
              </p>
            </div>
            <button type="submit" class="btn btn-primary">
              <i class="fa fa-save"></i> <?= $editing ? 'Save rights' : 'Create role' ?>
            </button>
            <?php if ($editing): ?>
              <a href="roles.php" class="btn btn-default">Cancel</a>
            <?php endif; ?>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>

</div>
<script>
(function () {
  const form = document.getElementById('role-form');
  if (!form) return;

  const people = <?= (int) $people ?>;
  const initial = new Set(<?= json_encode(array_values($selected), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>);
  const critical = <?= json_encode($critical, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  const boxes = Array.from(form.querySelectorAll('input[name="perm[]"]'));
  const peopleEl = document.getElementById('impact-people');
  const summary = document.getElementById('impact-summary');
  const diff = document.getElementById('impact-diff');
  const warning = document.getElementById('impact-critical');

  const plural = (n, one, many) => n === 1 ? one : many;
  const currentRights = () => new Set(boxes.filter(box => box.checked).map(box => box.value));

  function chip(text, tone) {
    const span = document.createElement('span');
    span.className = 'role-impact-chip ' + tone;
    span.textContent = text;
    return span;
  }

  function render() {
    const current = currentRights();
    const added = [...current].filter(right => !initial.has(right));
    const removed = [...initial].filter(right => !current.has(right));
    const criticalRemoved = removed.filter(right => critical[right]);

    peopleEl.textContent = people === 0 ? 'No people yet' : people + ' ' + plural(people, 'person', 'people');
    summary.textContent = people === 0
      ? 'No one holds this role yet. The first assignee will get exactly the rights selected here.'
      : ((added.length || removed.length)
        ? 'Saving this rights change signs out ' + people + ' ' + plural(people, 'person', 'people') + ' so the new access is confirmed.'
        : 'Saving without a rights change leaves their sessions alone.');

    diff.replaceChildren();
    if (!added.length && !removed.length) {
      const quiet = document.createElement('span');
      quiet.className = 'role-impact-quiet';
      quiet.textContent = 'No rights changed yet.';
      diff.appendChild(quiet);
    } else {
      if (added.length) {
        const row = document.createElement('div');
        row.className = 'role-impact-row';
        row.appendChild(chip('Added', 'add'));
        added.forEach(right => row.appendChild(chip(right, 'right')));
        diff.appendChild(row);
      }
      if (removed.length) {
        const row = document.createElement('div');
        row.className = 'role-impact-row';
        row.appendChild(chip('Removed', 'remove'));
        removed.forEach(right => row.appendChild(chip(right, 'right')));
        diff.appendChild(row);
      }
    }

    warning.replaceChildren();
    warning.hidden = criticalRemoved.length === 0;
    if (criticalRemoved.length) {
      const heading = document.createElement('strong');
      heading.textContent = 'Critical access is being removed';
      warning.appendChild(heading);

      const lead = document.createElement('p');
      lead.textContent = people === 0
        ? 'No one holds this role today, but future assignees will lose:'
        : 'The ' + people + ' ' + plural(people, 'person', 'people') + ' in this role will lose:';
      warning.appendChild(lead);

      const list = document.createElement('ul');
      criticalRemoved.forEach(right => {
        const item = document.createElement('li');
        const code = document.createElement('code');
        code.textContent = right;
        item.appendChild(code);
        item.appendChild(document.createTextNode(' — ' + critical[right]));
        list.appendChild(item);
      });
      warning.appendChild(list);

      const foot = document.createElement('p');
      foot.className = 'role-impact-foot';
      foot.textContent = 'You will be asked to confirm before saving.';
      warning.appendChild(foot);
    }
  }

  boxes.forEach(box => box.addEventListener('change', render));
  form.addEventListener('submit', function (event) {
    const current = currentRights();
    const removed = [...initial].filter(right => !current.has(right));
    const criticalRemoved = removed.filter(right => critical[right]);
    if (!criticalRemoved.length) return;

    const names = criticalRemoved.map(right => right + ' (' + critical[right] + ')').join('\n• ');
    const holders = people === 0 ? 'this role (no current holders)' : people + ' ' + plural(people, 'person', 'people');
    if (!window.confirm('This removes critical access from ' + holders + ':\n\n• ' + names + '\n\nSave anyway?')) {
      event.preventDefault();
    }
  });

  render();
})();
</script>
<?php include "footer.php"; ?>
