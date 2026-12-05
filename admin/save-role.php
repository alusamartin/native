<?php
/**
 * Create or update a role.
 *
 * CSRF-protected, POST only. Refuses to touch the locked System Administrator
 * role, and refuses to grant any right the signed-in person does not hold, so
 * rights can never be escalated through this screen.
 *
 * The role write and its audit entry share one transaction. If the entry
 * cannot be written, the role change is rolled back rather than escaping the
 * accountability trail.
 */
include '../includes/connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: roles.php');
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header('Location: roles.php?error=csrf');
    exit;
}

$id          = (int) ($_POST['id'] ?? 0);
$name        = trim((string) ($_POST['name'] ?? ''));
$description = trim((string) ($_POST['description'] ?? ''));
$submitted   = is_array($_POST['perm'] ?? null) ? $_POST['perm'] : [];
$rights      = admin_valid_permissions($submitted);
$currentPassword = (string) ($_POST['current_password'] ?? '');
$mfaCode     = (string) ($_POST['mfa_code'] ?? '');

if ($name === '') {
    header('Location: roles.php' . ($id > 0 ? '?id=' . $id . '&' : '?') . 'error=name');
    exit;
}

/* A role change needs a fresh password and authenticator code, so neither a
 * found session nor a password alone can change rights. */
$stepUpError = admin_mfa_step_up_error($db, $currentPassword, $mfaCode);
if ($stepUpError !== '') {
    header('Location: roles.php' . ($id > 0 ? '?id=' . $id . '&' : '?') . 'error=' . $stepUpError);
    exit;
}

/* Nobody can hand out a right they do not hold themselves. */
if (!admin_is_super($db)) {
    $mine = admin_role_permissions(admin_current($db) ?: []);
    if (array_diff($rights, $mine)) {
        header('Location: roles.php' . ($id > 0 ? '?id=' . $id . '&' : '?') . 'error=rights');
        exit;
    }
}

if ($id > 0) {
    $find = $db->prepare("SELECT * FROM roles WHERE id = :id");
    $find->execute([':id' => $id]);
    $role = $find->fetch(PDO::FETCH_ASSOC);

    if (!$role) {
        header('Location: roles.php?error=notfound');
        exit;
    }
    if ((int) $role['is_system'] === 1) {
        header('Location: roles.php?id=' . $id . '&error=locked');
        exit;
    }

    $before = admin_audit_role_snapshot($role);
    $removedRights = array_values(array_diff($before['permissions'], array_values($rights)));
    $addedRights = array_values(array_diff(array_values($rights), $before['permissions']));
    $removedCritical = array_values(array_intersect(array_keys(admin_critical_permissions()), $removedRights));

    try {
        $db->beginTransaction();

        /* Revoke old sessions before the new rights are written. The bump is
         * inside the transaction so an audit failure also undoes it. */
        $revoked = 0;
        if ($addedRights || $removedRights) {
            $revoked = admin_session_version_bump_role($db, $id);
            if ($revoked === false) {
                admin_audit_abort($db, 'roles.php?id=' . $id . '&error=revoke');
            }
        }

        $update = $db->prepare(
            "UPDATE roles SET name = :name, description = :description, permissions = :permissions
             WHERE id = :id AND is_system = 0"
        );
        $update->execute([
            ':name' => $name,
            ':description' => $description,
            ':permissions' => json_encode(array_values($rights)),
            ':id' => $id,
        ]);

        $afterRole = $role;
        $afterRole['name'] = $name;
        $afterRole['description'] = $description;
        $afterRole['permissions'] = json_encode(array_values($rights));
        $auditSummary = 'Role details or rights saved';
        if ($removedCritical) {
            $auditSummary .= '; critical access removed: ' . implode(', ', $removedCritical);
        }
        if ($revoked > 0) {
            $auditSummary .= '; sessions revoked: ' . $revoked;
        }
        if (!admin_audit_log($db, [
            'action' => 'role.updated',
            'entity_id' => $id,
            'entity_label' => $name,
            'summary' => $auditSummary,
            'before' => $before,
            'after' => admin_audit_role_snapshot($afterRole),
        ])) {
            admin_audit_abort($db, 'roles.php?id=' . $id . '&error=audit');
        }

        $db->commit();
    } catch (Exception $e) {
        admin_audit_abort($db, 'roles.php?id=' . $id . '&error=save');
    }

    $_SESSION['as_flash'] = ['type' => 'success', 'message' => 'Rights saved for ' . $name . '.'];
    header('Location: roles.php?id=' . $id . '&saved=1');
    exit;
}

/* A new role: build a slug that stays stable even if the name is edited. */
$base = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '_', $name), '_'));
$base = $base !== '' ? substr($base, 0, 40) : 'role';

try {
    $db->beginTransaction();

    $slug = $base;
    $suffix = 2;
    while (true) {
        $check = $db->prepare("SELECT COUNT(*) FROM roles WHERE slug = :slug");
        $check->execute([':slug' => $slug]);
        if ((int) $check->fetchColumn() === 0) {
            break;
        }
        $slug = $base . '_' . $suffix++;
    }

    $insert = $db->prepare(
        "INSERT INTO roles (slug, name, description, permissions, is_system)
         VALUES (:slug, :name, :description, :permissions, 0)"
    );
    $insert->execute([
        ':slug' => $slug,
        ':name' => $name,
        ':description' => $description,
        ':permissions' => json_encode(array_values($rights)),
    ]);

    $newId = (int) $db->lastInsertId();
    if (!admin_audit_log($db, [
        'action' => 'role.created',
        'entity_id' => $newId,
        'entity_label' => $name,
        'summary' => 'Created role',
        'before' => null,
        'after' => admin_audit_role_snapshot([
            'slug' => $slug,
            'name' => $name,
            'description' => $description,
            'permissions' => json_encode(array_values($rights)),
            'is_system' => 0,
        ]),
    ])) {
        admin_audit_abort($db, 'roles.php?error=audit');
    }

    $db->commit();
} catch (Exception $e) {
    admin_audit_abort($db, 'roles.php?error=save');
}

$_SESSION['as_flash'] = ['type' => 'success', 'message' => 'Role created: ' . $name . '.'];
header('Location: roles.php?id=' . $newId . '&created=1');
exit;
