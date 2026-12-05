<?php
/**
 * Who changed a role or an admin account, and what it looked like before.
 *
 * This is deliberately separate from the giving audit: a giving line has money
 * and a ledger row, while this trail covers access itself. Every entry stores
 * the actor, the moment, the target and a before/after snapshot. Role snapshots
 * include the full rights list, so a later reader can see exactly what a person
 * could do before and after a change.
 *
 * Nothing here updates or deletes an entry. The only write is an INSERT.
 */

require_once __DIR__ . '/db-runtime.php';

/**
 * Create the accountability table and its append-only triggers.
 *
 * Runtime requests never execute this DDL: the application account has
 * SELECT/INSERT only on admin_audit. database/migrate.php sets
 * DB_RUNTIME_SCHEMA to true and runs it as the privileged migration account.
 */
function admin_audit_install_schema(PDO $db)
{
    if (!db_runtime_schema_allowed()) {
        return admin_audit_guards_status($db);
    }

    $db->exec("CREATE TABLE IF NOT EXISTS `admin_audit` (
        `id`             bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        `actor_id`       int(11)      DEFAULT NULL,
        `actor_name`     varchar(100) NOT NULL DEFAULT '',
        `actor_username` varchar(45)  NOT NULL DEFAULT '',
        `action`         varchar(50)  NOT NULL,
        `entity_type`    varchar(20)  NOT NULL,
        `entity_id`      int(11)      DEFAULT NULL,
        `entity_label`   varchar(190) NOT NULL DEFAULT '',
        `route`          varchar(190) NOT NULL DEFAULT '',
        `required_permission` varchar(80) NOT NULL DEFAULT '',
        `summary`        varchar(255) NOT NULL DEFAULT '',
        `before_json`    text         NULL,
        `after_json`     text         NULL,
        `ip`             varchar(45)  NOT NULL DEFAULT '',
        `created_at`     datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `created_at` (`created_at`),
        KEY `actor_id` (`actor_id`),
        KEY `entity` (`entity_type`, `entity_id`),
        KEY `action` (`action`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Existing installs predate the access columns; add them without losing rows.
    foreach (['route' => 190, 'required_permission' => 80] as $column => $length) {
        try {
            $exists = $db->query(
                "SHOW COLUMNS FROM `admin_audit` LIKE " . $db->quote($column)
            )->fetch();
            if (!$exists) {
                $db->exec(
                    "ALTER TABLE `admin_audit` ADD COLUMN `$column` varchar($length) NOT NULL DEFAULT '' AFTER `entity_label`"
                );
            }
        } catch (Exception $e) {
            // Another request may have added it first; leave the table usable.
        }
    }

    // Append-only is enforced by the database, not just by this application.
    // These guards also apply to a direct SQL client or another program.
    foreach ([
        'admin_audit_no_update' => 'UPDATE',
        'admin_audit_no_delete' => 'DELETE',
    ] as $trigger => $event) {
        try {
            $exists = $db->prepare(
                "SELECT 1 FROM information_schema.TRIGGERS
                 WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME = :name LIMIT 1"
            );
            $exists->execute([':name' => $trigger]);
            if ($exists->fetchColumn()) {
                continue;
            }
            $db->exec(
                "CREATE TRIGGER `$trigger` BEFORE $event ON `admin_audit`
                 FOR EACH ROW SIGNAL SQLSTATE '45000'
                 SET MESSAGE_TEXT = 'admin_audit is append-only'"
            );
        } catch (Exception $e) {
            throw new RuntimeException(
                'Could not install the append-only guard ' . $trigger . ': ' . $e->getMessage(),
                0,
                $e
            );
        }
    }

    // The runtime account has SELECT/INSERT on admin_audit but no TRIGGER or
    // metadata rights, so it cannot see information_schema.TRIGGERS directly.
    // This definer-rights function lets it confirm both guards without giving
    // the application any DDL rights on the audit table.
    try {
        $db->exec('DROP FUNCTION IF EXISTS `admin_audit_guard_mask`');
        $db->exec("CREATE DEFINER = CURRENT_USER FUNCTION `admin_audit_guard_mask`()
            RETURNS tinyint(1)
            READS SQL DATA
            SQL SECURITY DEFINER
            RETURN (
                SELECT COALESCE(SUM(CASE
                    WHEN TRIGGER_NAME = 'admin_audit_no_update' AND EVENT_MANIPULATION = 'UPDATE' THEN 1
                    WHEN TRIGGER_NAME = 'admin_audit_no_delete' AND EVENT_MANIPULATION = 'DELETE' THEN 2
                    ELSE 0 END), 0)
                FROM information_schema.TRIGGERS
                WHERE TRIGGER_SCHEMA = DATABASE()
                  AND EVENT_OBJECT_TABLE = 'admin_audit'
            )");
    } catch (Exception $e) {
        throw new RuntimeException(
            'Could not install the append-only guard check: ' . $e->getMessage(),
            0,
            $e
        );
    }

    $status = admin_audit_guard_check_direct($db);
    if (!$status['ok']) {
        throw new RuntimeException(
            'Append-only guard(s) missing after install: ' . implode(', ', $status['missing'])
        );
    }
}

/** The database triggers that make admin_audit append-only. */
function admin_audit_guard_definitions()
{
    return [
        'admin_audit_no_update' => 'UPDATE',
        'admin_audit_no_delete' => 'DELETE',
    ];
}

/**
 * Read trigger presence from information_schema.
 *
 * This is reliable only for a privileged connection. The runtime account calls
 * admin_audit_guards_status(), which uses the definer-rights guard function.
 */
function admin_audit_guard_check_direct(PDO $db)
{
    $missing = [];
    $error = null;
    try {
        $rows = $db->query(
            "SELECT TRIGGER_NAME, EVENT_MANIPULATION
             FROM information_schema.TRIGGERS
             WHERE TRIGGER_SCHEMA = DATABASE()
               AND EVENT_OBJECT_TABLE = 'admin_audit'"
        )->fetchAll(PDO::FETCH_ASSOC);
        $found = [];
        foreach ($rows as $row) {
            $found[(string) $row['TRIGGER_NAME']] = strtoupper((string) $row['EVENT_MANIPULATION']);
        }
        foreach (admin_audit_guard_definitions() as $trigger => $event) {
            if (($found[$trigger] ?? '') !== $event) {
                $missing[] = $trigger;
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
        $missing = array_keys(admin_audit_guard_definitions());
    }

    return ['ok' => !$missing, 'missing' => $missing, 'error' => $error];
}

/**
 * Confirm both append-only guards through the definer-rights function.
 *
 * A missing function, a denied EXECUTE or a missing trigger all produce
 * ok=false. Callers that change roles or administrator accounts must treat that
 * as a hard failure rather than writing an unprotected audit row.
 *
 * @return array{ok:bool, missing:string[], error:?string, mask:?int}
 */
function admin_audit_guards_status(PDO $db)
{
    try {
        $mask = (int) $db->query('SELECT admin_audit_guard_mask()')->fetchColumn();
        $missing = [];
        if (($mask & 1) !== 1) {
            $missing[] = 'admin_audit_no_update';
        }
        if (($mask & 2) !== 2) {
            $missing[] = 'admin_audit_no_delete';
        }
        return ['ok' => !$missing, 'missing' => $missing, 'error' => null, 'mask' => $mask];
    } catch (Exception $e) {
        // Do not treat an unavailable check as success. The direct fallback
        // works for migrations and CLI tooling; runtime callers will normally
        // see no triggers there and remain fail-closed.
        $direct = admin_audit_guard_check_direct($db);
        return [
            'ok' => $direct['ok'],
            'missing' => $direct['missing'],
            'error' => $direct['error'] ?: $e->getMessage(),
            'mask' => null,
        ];
    }
}

function admin_audit_ready($db)
{
    try {
        $db->query("SELECT 1 FROM admin_audit LIMIT 1");
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/** Actions the panel is allowed to write, with their target type. */
function admin_audit_actions()
{
    return [
        'role.created'              => ['label' => 'Role created', 'entity' => 'role'],
        'role.updated'              => ['label' => 'Role changed', 'entity' => 'role'],
        'role.deleted'              => ['label' => 'Role deleted', 'entity' => 'role'],
        'role.permissions_migrated' => ['label' => 'Default rights added', 'entity' => 'role'],
        'admin.created'             => ['label' => 'Admin account created', 'entity' => 'admin'],
        'admin.updated'             => ['label' => 'Admin account changed', 'entity' => 'admin'],
        'admin.deleted'             => ['label' => 'Admin account deleted', 'entity' => 'admin'],
        'auth.sign_in'              => ['label' => 'Signed in', 'entity' => 'admin', 'access' => true],
        'auth.mfa_enrolled'         => ['label' => 'Two-step verification enabled', 'entity' => 'admin', 'access' => true],
        'auth.mfa_failed'           => ['label' => 'Two-step verification failed', 'entity' => 'admin', 'access' => true],
        'auth.mfa_reset'            => ['label' => 'Two-step verification reset', 'entity' => 'admin', 'access' => true],
        'auth.mfa_backup_codes_generated' => ['label' => 'MFA backup codes generated', 'entity' => 'admin', 'access' => true],
        'auth.mfa_backup_code_used' => ['label' => 'MFA backup code used', 'entity' => 'admin', 'access' => true],
        'access.denied'             => ['label' => 'Access denied', 'entity' => 'route', 'access' => true],
        'audit.exported'            => ['label' => 'Audit log exported', 'entity' => 'audit', 'access' => true],
        'billing.quote_created'     => ['label' => 'Quotation created', 'entity' => 'quote'],
        'billing.quote_updated'     => ['label' => 'Quotation changed', 'entity' => 'quote'],
        'billing.quote_sent'        => ['label' => 'Quotation sent', 'entity' => 'quote'],
        'billing.quote_accepted'    => ['label' => 'Quotation accepted', 'entity' => 'quote'],
        'billing.quote_declined'    => ['label' => 'Quotation declined', 'entity' => 'quote'],
        'billing.invoiced'          => ['label' => 'Invoice raised', 'entity' => 'quote'],
        'billing.receipt_issued'    => ['label' => 'Receipt issued', 'entity' => 'quote'],
        'billing.document_voided'   => ['label' => 'Document voided', 'entity' => 'quote'],
        'billing.credit_note_issued' => ['label' => 'Credit note issued', 'entity' => 'quote'],
        'billing.document_emailed'  => ['label' => 'Document emailed', 'entity' => 'quote'],
        'billing.pricing_updated'   => ['label' => 'Price list changed', 'entity' => 'quote'],
        'billing.retired'           => ['label' => 'Client billing retired', 'entity' => 'quote'],
        'billing.restored'          => ['label' => 'Client billing restored', 'entity' => 'quote'],
    ];
}

/** The target-type choices shown in the audit filters. */
function admin_audit_entities()
{
    return [
        'role'  => 'Roles',
        'admin' => 'Admin accounts',
        'route' => 'Admin page access',
        'audit' => 'Audit exports',
        'quote' => 'Quotes & invoices',
    ];
}

/** Text columns included in the audit search box. */
function admin_audit_search_columns()
{
    return ['actor_name', 'actor_username', 'entity_label', 'summary', 'route', 'required_permission'];
}

/**
 * Normalize the audit filters and build the shared WHERE clause.
 *
 * Both the viewer and the CSV export accept the same action/entity/q filters.
 * Keeping the parsing in one place means an invalid action cannot become a
 * different query in one of the two endpoints.
 *
 * @param array $input Usually $_GET.
 * @return array{action:string,entity:string,search:string,where:string,params:array,summary:string[]}
 */
function admin_audit_filter_state($input)
{
    $input = is_array($input) ? $input : [];
    $value = function ($key) use ($input) {
        return isset($input[$key]) && is_scalar($input[$key])
            ? trim((string) $input[$key])
            : '';
    };

    $actions = admin_audit_actions();
    $action = $value('action');
    if (!isset($actions[$action])) {
        $action = '';
    }

    $entity = $value('entity');
    if (!array_key_exists($entity, admin_audit_entities())) {
        $entity = '';
    }

    $search = $value('q');
    $where = [];
    $params = [];
    $summary = [];

    if ($action !== '') {
        $where[] = 'action = :action';
        $params[':action'] = $action;
        $summary[] = 'action=' . $action;
    }
    if ($entity !== '') {
        $where[] = 'entity_type = :entity';
        $params[':entity'] = $entity;
        $summary[] = 'entity=' . $entity;
    }
    if ($search !== '') {
        $clauses = [];
        foreach (admin_audit_search_columns() as $index => $column) {
            $placeholder = ':q' . ($index + 1);
            $clauses[] = $column . ' LIKE ' . $placeholder;
            $params[$placeholder] = '%' . $search . '%';
        }
        $where[] = '(' . implode(' OR ', $clauses) . ')';
        $summary[] = 'search=' . $search;
    }

    return [
        'action' => $action,
        'entity' => $entity,
        'search' => $search,
        'where' => $where ? implode(' AND ', $where) : '1=1',
        'params' => $params,
        'summary' => $summary,
    ];
}

/**
 * Build the audit CSV and record the export before returning it.
 *
 * The optional recorder is the test seam for the fail-closed rule: when it
 * returns false, no CSV string is returned. The HTTP endpoint uses the default
 * recorder, which writes the real audit.exported entry.
 *
 * @param array $filters Output of admin_audit_filter_state().
 * @param callable|null $record function (PDO $db, string $summary): bool
 * @return array{ok:bool,stream:?resource,rows:int,message:string}
 */
function admin_audit_build_export(PDO $db, array $filters, ?callable $record = null)
{
    if (!admin_audit_ready($db)) {
        return [
            'ok' => false,
            'stream' => null,
            'rows' => 0,
            'message' => 'The audit export is not available because the audit table is not installed.',
        ];
    }

    $out = null;
    try {
        $stmt = $db->prepare(
            "SELECT id, created_at, actor_id, actor_name, actor_username, action,
                    entity_type, entity_id, entity_label, route, required_permission,
                    summary, ip, before_json, after_json
             FROM admin_audit
             WHERE " . $filters['where'] . "
             ORDER BY created_at ASC, id ASC"
        );
        $stmt->execute($filters['params']);

        $out = fopen('php://temp', 'w+');
        if ($out === false) {
            throw new RuntimeException('Could not open the export buffer.');
        }
        if (fwrite($out, "\xEF\xBB\xBF") === false) { // Excel opens UTF-8 correctly with this
            throw new RuntimeException('Could not write the export buffer.');
        }
        if (fputcsv($out, [
            'id', 'created_at', 'actor_id', 'actor_name', 'actor_username', 'action',
            'entity_type', 'entity_id', 'entity_label', 'route', 'required_permission',
            'summary', 'ip', 'before_json', 'after_json',
        ]) === false) {
            throw new RuntimeException('Could not write the export header.');
        }

        $rowCount = 0;
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if (fputcsv($out, [
                $row['id'],
                $row['created_at'],
                $row['actor_id'],
                $row['actor_name'],
                $row['actor_username'],
                $row['action'],
                $row['entity_type'],
                $row['entity_id'],
                $row['entity_label'],
                $row['route'],
                $row['required_permission'],
                $row['summary'],
                $row['ip'],
                $row['before_json'],
                $row['after_json'],
            ]) === false) {
                throw new RuntimeException('Could not write an export row.');
            }
            $rowCount++;
        }

        if (!rewind($out)) {
            throw new RuntimeException('Could not rewind the export buffer.');
        }
        $summary = 'Exported ' . $rowCount . ' audit row' . ($rowCount === 1 ? '' : 's');
        if (!empty($filters['summary'])) {
            $summary .= '; ' . implode('; ', $filters['summary']);
        }

        if ($record === null) {
            $record = function (PDO $db, $summary) {
                return admin_audit_log($db, [
                    'action' => 'audit.exported',
                    'entity_id' => null,
                    'entity_label' => 'Audit log',
                    'route' => admin_audit_request_route(),
                    'required_permission' => 'audit.export',
                    'summary' => substr($summary, 0, 255),
                ]);
            };
        }
        if (!$record($db, $summary)) {
            return [
                'ok' => false,
                'stream' => null,
                'rows' => $rowCount,
                'message' => 'The audit export was not created because it could not be recorded.',
            ];
        }

        return ['ok' => true, 'stream' => $out, 'rows' => $rowCount, 'message' => ''];
    } catch (Throwable $e) {
        if (is_resource($out)) {
            fclose($out);
        }
        return [
            'ok' => false,
            'stream' => null,
            'rows' => 0,
            'message' => 'The audit export could not be completed.',
        ];
    }
}

/** Keep trail data out of browser and proxy caches. */
function admin_audit_no_cache_headers()
{
    header('Cache-Control: private, no-store, no-cache, max-age=0, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
}

function admin_audit_action_label($action)
{
    $actions = admin_audit_actions();
    return $actions[$action]['label'] ?? (string) $action;
}

/**
 * The signed-in actor, or System for a migration or CLI task.
 *
 * The username is read directly rather than through admin_current(), because
 * this helper can run during schema bootstrap before the request guard has
 * finished loading the signed-in admin.
 */
function admin_audit_actor($db = null)
{
    $id = (int) ($_SESSION['SESS_MEMBER_ID'] ?? 0);
    $name = trim((string) ($_SESSION['SESS_FIRST_NAME'] ?? ''));
    $username = '';

    if ($id > 0 && $db instanceof PDO) {
        try {
            $stmt = $db->prepare("SELECT username FROM table_admin WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $id]);
            $username = (string) ($stmt->fetchColumn() ?: '');
        } catch (Exception $e) {
            $username = '';
        }
    }

    if ($name === '') {
        $name = 'System';
    }

    return [
        'id' => $id > 0 ? $id : null,
        'name' => substr($name, 0, 100),
        'username' => substr($username, 0, 45),
    ];
}

/** The rights inside a before/after snapshot. */
function admin_audit_snapshot_rights($snapshot)
{
    if (!is_array($snapshot) || !is_array($snapshot['permissions'] ?? null)) {
        return [];
    }
    return array_values(array_filter(array_map('strval', $snapshot['permissions'])));
}

/** A stable snapshot of one role, including its full rights list. */
function admin_audit_role_snapshot(array $role)
{
    return [
        'slug' => (string) ($role['slug'] ?? ''),
        'name' => (string) ($role['name'] ?? ''),
        'description' => (string) ($role['description'] ?? ''),
        'permissions' => admin_role_permissions($role),
        'is_system' => (int) ($role['is_system'] ?? 0),
    ];
}

/** A stable snapshot of one admin account. Password hashes are never included. */
function admin_audit_admin_snapshot(array $admin, $passwordChanged = null)
{
    $snapshot = [
        'name' => (string) ($admin['name'] ?? ''),
        'email' => (string) ($admin['email'] ?? ''),
        'username' => (string) ($admin['username'] ?? ''),
        'role_id' => isset($admin['role_id']) && $admin['role_id'] !== null ? (int) $admin['role_id'] : null,
        'role_slug' => (string) ($admin['role_slug'] ?? ''),
        'role_name' => (string) ($admin['role_name'] ?? ''),
        'is_active' => (int) ($admin['is_active'] ?? 1),
        'mfa_enabled' => (int) ($admin['mfa_enabled'] ?? 0),
        'has_photo' => trim((string) ($admin['file'] ?? '')) !== '',
        'permissions' => admin_role_permissions($admin),
    ];
    if ($passwordChanged !== null) {
        $snapshot['password_changed'] = (bool) $passwordChanged;
    }
    return $snapshot;
}

/**
 * Write one accountability entry.
 *
 * @param array $entry action, entity_id, entity_label, summary, before, after,
 *                     and optionally actor
 * @return bool true when the entry was stored
 */
function admin_audit_log(PDO $db, array $entry)
{
    $actions = admin_audit_actions();
    $action = (string) ($entry['action'] ?? '');
    if (!isset($actions[$action])) {
        return false;
    }

    $guards = admin_audit_guards_status($db);
    if (!$guards['ok']) {
        error_log(
            '[admin audit] refusing audit write; append-only guard(s) missing: '
            . implode(', ', $guards['missing'])
            . ($guards['error'] ? ' (' . $guards['error'] . ')' : '')
        );
        return false;
    }

    $entityType = $actions[$action]['entity'];

    $actor = $entry['actor'] ?? admin_audit_actor($db);
    if (!is_array($actor)) {
        $actor = [];
    }
    $actorId = isset($actor['id']) && (int) $actor['id'] > 0 ? (int) $actor['id'] : null;
    $actorName = trim((string) ($actor['name'] ?? 'System'));
    $actorUsername = trim((string) ($actor['username'] ?? ''));

    $snapshots = ['before' => null, 'after' => null];
    foreach (['before', 'after'] as $key) {
        $value = $entry[$key] ?? null;
        if ($value !== null) {
            $encoded = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if ($encoded === false) {
                return false;
            }
            $snapshots[$key] = $encoded;
        }
    }

    $entityId = $entry['entity_id'] ?? null;
    $entityId = $entityId === null ? null : (int) $entityId;
    $summary = trim((string) ($entry['summary'] ?? ''));
    if ($summary === '') {
        $summary = $actions[$action]['label'];
    }
    $route = substr(trim((string) ($entry['route'] ?? '')), 0, 190);
    $requiredPermission = substr(trim((string) ($entry['required_permission'] ?? '')), 0, 80);

    $insert = function () use ($db, $actorId, $actorName, $actorUsername, $action,
        $entityType, $entityId, $entry, $summary, $route, $requiredPermission,
        $snapshots) {
        $stmt = $db->prepare(
            "INSERT INTO admin_audit
                (actor_id, actor_name, actor_username, action, entity_type, entity_id,
                 entity_label, route, required_permission, summary, before_json, after_json, ip)
             VALUES
                (:actor_id, :actor_name, :actor_username, :action, :entity_type, :entity_id,
                 :entity_label, :route, :required_permission, :summary, :before_json, :after_json, :ip)"
        );
        $stmt->execute([
            ':actor_id' => $actorId,
            ':actor_name' => substr($actorName !== '' ? $actorName : 'System', 0, 100),
            ':actor_username' => substr($actorUsername, 0, 45),
            ':action' => $action,
            ':entity_type' => $entityType,
            ':entity_id' => $entityId,
            ':entity_label' => substr(trim((string) ($entry['entity_label'] ?? '')), 0, 190),
            ':route' => $route,
            ':required_permission' => $requiredPermission,
            ':summary' => substr($summary, 0, 255),
            ':before_json' => $snapshots['before'],
            ':after_json' => $snapshots['after'],
            ':ip' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
        ]);
    };

    try {
        $insert();
        return true;
    } catch (Exception $e) {
        // Inside a changed-record transaction, DDL would implicitly commit the
        // caller's change. Report failure so the caller can roll back instead.
        if ($db->inTransaction()) {
            return false;
        }
        // A first deployment may reach a handler before the schema bootstrap.
        try {
            admin_audit_install_schema($db);
            $insert();
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}

/**
 * Stop a failed role or account mutation.
 *
 * Roll back first, then remove any staged file, then redirect. Cleanup after
 * rollback is deliberate: a file referenced only by the abandoned row is safe
 * to delete, while a file referenced by the committed row is not.
 */
function admin_audit_abort(PDO $db, $location, $cleanup = null)
{
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    if (is_callable($cleanup)) {
        $cleanup();
    }
    header('Location: ' . $location);
    exit;
}

/** The admin route being served, without a query string. */
function admin_audit_request_route()
{
    $route = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $route = preg_replace('/[?#].*$/', '', $route);
    return substr($route, 0, 190);
}

/** Record a successful admin sign-in after the session has been established. */
function admin_audit_log_sign_in(PDO $db, array $admin)
{
    $label = trim((string) ($admin['name'] ?? ''));
    if ($label === '') {
        $label = (string) ($admin['username'] ?? '');
    }
    return admin_audit_log($db, [
        'action' => 'auth.sign_in',
        'entity_id' => isset($admin['id']) ? (int) $admin['id'] : null,
        'entity_label' => $label,
        'summary' => 'Successful sign-in',
        'route' => admin_audit_request_route(),
        'required_permission' => '',
    ]);
}

/** Record a 403 or an anonymous attempt to open a guarded admin page. */
function admin_audit_log_denied_access(PDO $db, $permission = null, $message = '', $actor = null)
{
    $route = admin_audit_request_route();
    $permission = trim((string) $permission);
    $summary = $permission !== ''
        ? 'Denied ' . $permission . ' on ' . $route
        : 'Denied access to ' . ($route !== '' ? $route : 'an admin page');
    if ($permission === '' && trim((string) $message) !== '') {
        $summary .= ': ' . trim((string) $message);
    }
    $entry = [
        'action' => 'access.denied',
        'entity_id' => null,
        'entity_label' => $route !== '' ? $route : 'Admin page',
        'summary' => $summary,
        'route' => $route,
        'required_permission' => $permission,
    ];
    if (is_array($actor)) {
        $entry['actor'] = $actor;
    }
    return admin_audit_log($db, $entry);
}

/** Rights added and removed between two snapshots. */
function admin_audit_rights_change($before, $after)
{
    $beforeRights = admin_audit_snapshot_rights($before);
    $afterRights = admin_audit_snapshot_rights($after);
    return [
        'added' => array_values(array_diff($afterRights, $beforeRights)),
        'removed' => array_values(array_diff($beforeRights, $afterRights)),
    ];
}
