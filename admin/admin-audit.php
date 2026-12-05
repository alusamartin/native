<?php
/**
 * Accountability log for roles and admin accounts.
 *
 * Read-only on purpose: the table is append-only and this page offers no edit
 * or delete action. Every row keeps the actor, time and before/after snapshots.
 */
include '../includes/connect.php';

admin_audit_no_cache_headers();

$asPageTitle = 'Audit log';
$asPageIntro = 'Who signed in, who was denied an admin page, what changed in roles or accounts, and who exported the trail.';
include "header.php";

$ready = admin_audit_ready($db);
$actions = admin_audit_actions();
$filters = admin_audit_filter_state($_GET);
$action = $filters['action'];
$entity = $filters['entity'];
$search = $filters['search'];

$rows = [];
if ($ready) {
    $stmt = $db->prepare(
        "SELECT * FROM admin_audit
         WHERE " . $filters['where'] . "
         ORDER BY created_at DESC, id DESC
         LIMIT 250"
    );
    $stmt->execute($filters['params']);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$snapshot = function ($json) {
    if ($json === null || trim((string) $json) === '') {
        return null;
    }
    $decoded = json_decode((string) $json, true);
    return is_array($decoded) ? $decoded : null;
};
$snapshotText = function ($json) use ($snapshot) {
    $decoded = $snapshot($json);
    if ($decoded === null) {
        return $json === null || trim((string) $json) === '' ? '—' : (string) $json;
    }
    return (string) json_encode(
        $decoded,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    );
};
?>

<style>
  .audit-intro { color: #667085; font-size: 13px; line-height: 1.7; margin: 0; }
  .audit-chip { display: inline-block; padding: 2px 7px; border-radius: 999px; font-size: 10.5px; font-weight: 600; }
  .audit-chip.add { background: #ecfdf3; color: #067647; }
  .audit-chip.remove { background: #fef3f2; color: #b42318; }
  .audit-chip.role { background: #eef2ff; color: #3730a3; }
  .audit-chip.status { background: #fffaeb; color: #b54708; }
  .audit-right { display: inline-block; margin: 2px 4px 2px 0; padding: 2px 6px; border-radius: 5px; background: #f2f4f7; color: #344054; font-size: 10.5px; font-family: ui-monospace, SFMono-Regular, Consolas, monospace; }
  .audit-note { color: #667085; font-size: 12px; }
  .audit-details summary { cursor: pointer; color: #344054; font-size: 11.5px; }
  .audit-snapshots { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 8px; }
  .audit-snapshots pre { max-height: 280px; overflow: auto; margin: 4px 0 0; padding: 10px; border: 1px solid #e3e6ef; border-radius: 8px; background: #fafbff; color: #344054; font-size: 11px; line-height: 1.5; white-space: pre-wrap; word-break: break-word; }
  @media (max-width: 800px) { .audit-snapshots { grid-template-columns: 1fr; } }
</style>

<div class="graphs">
  <div class="as-card">
    <div class="as-card-head">
      <h3><i class="lnr lnr-list"></i> Accountability log</h3>
      <span style="color:#667085;font-size:12.5px;">Append-only · latest 250</span>
    </div>
    <div class="as-card-body">
      <p class="audit-intro" style="margin-bottom:16px;">
        Sign-ins, denied page access, role or admin-account changes and audit exports are recorded here with the person,
        route, required right, address and time. There is no edit or delete action on this page.
      </p>

      <?php if (!$ready): ?>
        <div class="alert alert-danger">
          The audit table is not installed yet. Run <code>database/roles-schema.sql</code> against the database, then reload this page.
        </div>
      <?php else: ?>

        <form method="get" class="form-inline" style="margin-bottom:16px; display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
          <select name="action" class="form-control input-sm">
            <option value="">All events</option>
            <?php foreach ($actions as $key => $meta): ?>
              <option value="<?= e($key) ?>"<?= $action === $key ? ' selected' : '' ?>><?= e($meta['label']) ?></option>
            <?php endforeach; ?>
          </select>

          <select name="entity" class="form-control input-sm">
            <option value="">Roles, accounts, access &amp; exports</option>
            <?php foreach (admin_audit_entities() as $key => $label): ?>
              <option value="<?= e($key) ?>"<?= $entity === $key ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>

          <input type="text" name="q" class="form-control input-sm" placeholder="Actor, target, route or summary…" value="<?= e($search) ?>">
          <button type="submit" class="btn btn-sm btn-black"><i class="fa fa-filter"></i> Filter</button>
          <?php if ($action !== '' || $entity !== '' || $search !== ''): ?>
            <a href="admin-audit.php" class="btn btn-sm btn-default">Clear</a>
          <?php endif; ?>
          <?php if ($ready && admin_can('audit.export')): ?>
            <?php
              $exportQuery = http_build_query(array_filter([
                  'action' => $filters['action'],
                  'entity' => $filters['entity'],
                  'q' => $filters['search'],
              ], function ($value) { return $value !== ''; }));
            ?>
            <a href="export-audit.php<?= $exportQuery !== '' ? '?' . e($exportQuery) : '' ?>" class="btn btn-sm btn-default"><i class="fa fa-download"></i> Export CSV</a>
          <?php endif; ?>
          <span class="text-muted" style="margin-left:auto;"><?= count($rows) ?> shown</span>
        </form>

        <div style="overflow-x:auto;">
          <table class="table table-bordered table-hover" style="font-size:13px;">
            <thead>
              <tr>
                <th style="min-width:135px;">When</th>
                <th style="min-width:130px;">Actor</th>
                <th style="min-width:145px;">Change</th>
                <th style="min-width:170px;">Target</th>
                <th style="min-width:210px;">Route / permission</th>
                <th style="min-width:260px;">Rights / role</th>
                <th style="min-width:90px;">Snapshots</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$rows): ?>
                <tr>
                  <td colspan="7" class="text-center text-muted" style="padding:26px;">No entries match this filter.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($rows as $row): ?>
                  <?php
                    $before = $snapshot($row['before_json']);
                    $after = $snapshot($row['after_json']);
                    $rights = admin_audit_rights_change($before, $after);
                    $roleBefore = (string) ($before['role_name'] ?? '');
                    $roleAfter = (string) ($after['role_name'] ?? '');
                    $activeBefore = is_array($before) && array_key_exists('is_active', $before) ? (int) $before['is_active'] : null;
                    $activeAfter = is_array($after) && array_key_exists('is_active', $after) ? (int) $after['is_active'] : null;
                    $initialRights = $before === null && is_array($after) ? count(admin_audit_snapshot_rights($after)) : 0;
                    $finalRights = $after === null && is_array($before) ? count(admin_audit_snapshot_rights($before)) : 0;
                    $isAccess = !empty($actions[$row['action']]['access']);
                  ?>
                  <tr>
                    <td style="white-space:nowrap;">
                      <?= e(date('j M Y', strtotime($row['created_at']))) ?><br>
                      <small class="text-muted"><?= e(date('H:i:s', strtotime($row['created_at']))) ?></small>
                    </td>
                    <td>
                      <strong><?= e($row['actor_name'] !== '' ? $row['actor_name'] : 'System') ?></strong>
                      <?php if ($row['actor_username'] !== ''): ?>
                        <br><small class="text-muted">@<?= e($row['actor_username']) ?></small>
                      <?php endif; ?>
                      <?php if ($row['ip'] !== ''): ?>
                        <br><small class="text-muted"><?= e($row['ip']) ?></small>
                      <?php endif; ?>
                    </td>
                    <td>
                      <span class="audit-chip role"><?= e(admin_audit_action_label($row['action'])) ?></span>
                      <?php if ($row['summary'] !== ''): ?>
                        <br><small class="text-muted"><?= e($row['summary']) ?></small>
                      <?php endif; ?>
                    </td>
                    <td>
                      <strong><?= e($row['entity_label'] !== '' ? $row['entity_label'] : '—') ?></strong><br>
                      <small class="text-muted"><?= e(ucfirst((string) $row['entity_type'])) ?><?= $row['entity_id'] !== null ? ' #' . (int) $row['entity_id'] : '' ?></small>
                    </td>
                    <td>
                      <?php if ($isAccess): ?>
                        <span class="audit-note">Access event</span>
                      <?php elseif ($before === null): ?>
                        <span class="audit-note">Initial rights: <?= $initialRights ?></span>
                      <?php elseif ($after === null): ?>
                        <span class="audit-note">Final rights: <?= $finalRights ?></span>
                      <?php else: ?>
                        <?php if ($roleBefore !== '' && $roleAfter !== '' && $roleBefore !== $roleAfter): ?>
                          <div style="margin-bottom:5px;">
                            <span class="audit-chip role">Role</span>
                            <?= e($roleBefore) ?> &rarr; <strong><?= e($roleAfter) ?></strong>
                          </div>
                        <?php endif; ?>
                        <?php if ($activeBefore !== null && $activeAfter !== null && $activeBefore !== $activeAfter): ?>
                          <div style="margin-bottom:5px;">
                            <span class="audit-chip status">Status</span>
                            <?= $activeBefore === 1 ? 'Active' : 'Disabled' ?> &rarr;
                            <strong><?= $activeAfter === 1 ? 'Active' : 'Disabled' ?></strong>
                          </div>
                        <?php endif; ?>
                        <?php if (!empty($after['password_changed'])): ?>
                          <div style="margin-bottom:5px;"><span class="audit-chip status">Password</span> Set or reset</div>
                        <?php endif; ?>
                        <?php if ($rights['added']): ?>
                          <div style="margin-bottom:5px;">
                            <span class="audit-chip add">Added</span>
                            <?php foreach ($rights['added'] as $right): ?>
                              <span class="audit-right" title="<?= e(admin_permission_label($right)) ?>"><?= e($right) ?></span>
                            <?php endforeach; ?>
                          </div>
                        <?php endif; ?>
                        <?php if ($rights['removed']): ?>
                          <div style="margin-bottom:5px;">
                            <span class="audit-chip remove">Removed</span>
                            <?php foreach ($rights['removed'] as $right): ?>
                              <span class="audit-right" title="<?= e(admin_permission_label($right)) ?>"><?= e($right) ?></span>
                            <?php endforeach; ?>
                          </div>
                        <?php endif; ?>
                        <?php if (!$rights['added'] && !$rights['removed'] && $roleBefore === $roleAfter && $activeBefore === $activeAfter && empty($after['password_changed'])): ?>
                          <span class="audit-note">Details changed; rights unchanged</span>
                        <?php endif; ?>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if ($row['route'] !== ''): ?>
                        <span class="audit-right"><?= e($row['route']) ?></span>
                      <?php endif; ?>
                      <?php if ($row['required_permission'] !== ''): ?>
                        <div style="margin-top:5px;">
                          <span class="audit-chip remove">Needs <?= e($row['required_permission']) ?></span>
                        </div>
                      <?php endif; ?>
                      <?php if ($row['route'] === '' && $row['required_permission'] === ''): ?>—<?php endif; ?>
                    </td>
                    <td>
                      <?php if ($isAccess): ?>—<?php else: ?><details class="audit-details">
                        <summary>Before / after</summary>
                        <div class="audit-snapshots">
                          <div>
                            <strong style="font-size:11.5px;color:#475467;">Before</strong>
                            <pre><?= e($snapshotText($row['before_json'])) ?></pre>
                          </div>
                          <div>
                            <strong style="font-size:11.5px;color:#475467;">After</strong>
                            <pre><?= e($snapshotText($row['after_json'])) ?></pre>
                          </div>
                        </div>
                      </details><?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <?php if (count($rows) === 250): ?>
          <p class="text-muted" style="margin-top:10px;"><small>Showing the latest 250 entries. Narrow the filter to see older changes.</small></p>
        <?php endif; ?>

      <?php endif; ?>
    </div>
  </div>
</div>
<?php include "footer.php"; ?>
