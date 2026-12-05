<?php
/**
 * Regression: the final active System Administrator cannot be removed.
 *
 * Run from the project root:
 *   php tests/regression/admin-last-active-super.php
 *
 * The test runs inside one transaction and rolls every fixture back. It uses
 * the runtime account, so it also proves the guard works without schema DDL.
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
    $superRole = $db->query("SELECT id FROM roles WHERE slug = 'super_admin' LIMIT 1")->fetchColumn();
    $otherRole = $db->query("SELECT id FROM roles WHERE slug = 'church_administrator' LIMIT 1")->fetchColumn();
    if (!$superRole || !$otherRole) {
        throw new RuntimeException('FAIL: the super_admin and church_administrator roles must exist.');
    }

    $db->beginTransaction();

    // Build a clean active-super population inside the transaction. Any
    // existing super accounts become inactive fixtures, so the only active
    // super is the one this test inserts.
    $db->prepare("UPDATE table_admin SET is_active = 0 WHERE role_id = :role")
       ->execute([':role' => (int) $superRole]);

    $suffix = bin2hex(random_bytes(4));
    $insert = $db->prepare(
        "INSERT INTO table_admin (name, email, username, password, file, role_id, is_active)
         VALUES (:name, :email, :username, :password, '', :role, :active)"
    );
    $password = password_hash('test-only-password', PASSWORD_DEFAULT);

    $insert->execute([
        ':name' => 'Regression active super',
        ':email' => 'active-super-' . $suffix . '@example.test',
        ':username' => 'zz_active_super_' . $suffix,
        ':password' => $password,
        ':role' => (int) $superRole,
        ':active' => 1,
    ]);
    $activeId = (int) $db->lastInsertId();
    $active = [
        'id' => $activeId,
        'name' => 'Regression active super',
        'role_slug' => 'super_admin',
        'is_active' => 1,
    ];

    $insert->execute([
        ':name' => 'Regression inactive super',
        ':email' => 'inactive-super-' . $suffix . '@example.test',
        ':username' => 'zz_inactive_super_' . $suffix,
        ':password' => $password,
        ':role' => (int) $superRole,
        ':active' => 0,
    ]);
    $inactiveId = (int) $db->lastInsertId();
    $inactive = [
        'id' => $inactiveId,
        'name' => 'Regression inactive super',
        'role_slug' => 'super_admin',
        'is_active' => 0,
    ];

    $check(admin_super_count($db) === 1, 'an inactive super must not count toward the active-super total');
    $check(count(admin_lock_active_supers($db)) === 1, 'the guard lock must see only the active super');
    $check(
        admin_removes_last_active_super($active, 'church_administrator', 1, $db),
        'the final active super must not be able to change its own role away from super_admin'
    );
    $check(
        admin_removes_last_active_super($active, 'super_admin', 0, $db),
        'the final active super must not be deactivated'
    );
    $check(
        admin_removes_last_active_super($active, null, 0, $db),
        'the final active super must not be deleted'
    );
    $check(
        !admin_removes_last_active_super($inactive, 'church_administrator', 1, $db),
        'an inactive super must not be treated as the last active super'
    );
    $check(
        !admin_removes_last_active_super($inactive, null, 0, $db),
        'deleting an inactive super must remain possible'
    );

    // A second active super makes a demotion or deactivation safe.
    $insert->execute([
        ':name' => 'Regression second active super',
        ':email' => 'second-super-' . $suffix . '@example.test',
        ':username' => 'zz_second_super_' . $suffix,
        ':password' => $password,
        ':role' => (int) $superRole,
        ':active' => 1,
    ]);
    $secondId = (int) $db->lastInsertId();
    $check(admin_super_count($db) === 2, 'both active supers must count');
    $check(
        !admin_removes_last_active_super($active, 'church_administrator', 1, $db),
        'demoting one of two active supers is allowed'
    );
    $check(
        !admin_removes_last_active_super($active, 'super_admin', 0, $db),
        'deactivating one of two active supers is allowed'
    );

    $db->rollBack();
    echo 'OK: ' . $assertions . " assertions; fixtures rolled back.\n";
} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
