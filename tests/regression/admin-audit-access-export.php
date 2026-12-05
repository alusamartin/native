<?php
/**
 * Regression: audit viewing and exporting stay separate, and an export is only
 * returned after its audit.exported entry is recorded.
 *
 * Run from the project root:
 *   php tests/regression/admin-audit-access-export.php
 *
 * The test runs inside one transaction and rolls back its audit entry. It uses
 * the runtime account, so it also proves the export works without schema DDL.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This regression test runs from the command line only.\n");
}

require_once __DIR__ . '/../../includes/db-runtime.php';
require_once __DIR__ . '/../../includes/admin-auth.php';

$config = require __DIR__ . '/../../includes/db-config.php';
$db = new PDO(
    'mysql:host=' . $config['host'] . ';dbname=' . $config['database'] . ';charset=utf8mb4',
    $config['user'],
    $config['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$assertions = 0;
$check = function ($condition, $message) use (&$assertions) {
    $assertions++;
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }
};

try {
    $db->beginTransaction();

    // The viewer and the download have independent rights. A role holding only
    // one of them must not silently gain the other.
    $check(
        admin_permission_for('admin-audit.php') === 'audit.view',
        'the audit viewer must require audit.view'
    );
    $check(
        admin_permission_for('export-audit.php') === 'audit.export',
        'the audit export must require audit.export'
    );

    $viewOnly = ['role_permissions' => json_encode(['audit.view'])];
    $exportOnly = ['role_permissions' => json_encode(['audit.export'])];
    $viewRights = admin_role_permissions($viewOnly);
    $exportRights = admin_role_permissions($exportOnly);

    $check(
        in_array('audit.view', $viewRights, true) && !in_array('audit.export', $viewRights, true),
        'an audit.view-only role must not hold audit.export'
    );
    $check(
        in_array('audit.export', $exportRights, true) && !in_array('audit.view', $exportRights, true),
        'an audit.export-only role must not hold audit.view'
    );

    $filters = admin_audit_filter_state(['action' => 'audit.exported']);
    $check($filters['action'] === 'audit.exported', 'the export must honour the action filter');
    $check($filters['where'] === 'action = :action', 'the action filter must bind one parameter');

    $before = (int) $db->query(
        "SELECT COUNT(*) FROM admin_audit WHERE action = 'audit.exported'"
    )->fetchColumn();

    $success = admin_audit_build_export($db, $filters);
    $check($success['ok'] === true, 'a recorded export must succeed');
    $check(is_resource($success['stream']), 'a recorded export must return a CSV stream');
    $csv = stream_get_contents($success['stream']);
    fclose($success['stream']);
    $check(is_string($csv) && $csv !== '', 'a recorded export must return CSV bytes');
    $check(
        strpos($csv, 'id,created_at,actor_id') !== false,
        'the exported CSV must keep its documented header'
    );

    $after = (int) $db->query(
        "SELECT COUNT(*) FROM admin_audit WHERE action = 'audit.exported'"
    )->fetchColumn();
    $check($after === $before + 1, 'a successful export must append exactly one audit.exported entry');

    $beforeFailure = $after;
    $failed = admin_audit_build_export($db, $filters, function () {
        return false;
    });
    $check($failed['ok'] === false, 'an unrecorded export must fail');
    $check($failed['stream'] === null, 'an unrecorded export must not produce CSV bytes');

    $afterFailure = (int) $db->query(
        "SELECT COUNT(*) FROM admin_audit WHERE action = 'audit.exported'"
    )->fetchColumn();
    $check(
        $afterFailure === $beforeFailure,
        'an unrecorded export must not append an audit.exported entry'
    );

    $db->rollBack();
    echo 'OK: ' . $assertions . " assertions; audit entry rolled back.\n";
} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
