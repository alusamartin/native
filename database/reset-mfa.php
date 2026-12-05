<?php
/**
 * Clear an account's authenticator enrolment.
 *
 * This is the recovery path for a lost phone. It must be run by an operator on
 * the server, not through the web panel:
 *
 *   php database/reset-mfa.php <username>
 *
 * The reset signs that account out everywhere and writes an audit entry. The
 * next sign-in will ask the account to enrol again.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This recovery command runs from the command line only.\n");
}

$username = trim((string) ($argv[1] ?? ''));
if ($username === '') {
    fwrite(STDERR, "Usage: php database/reset-mfa.php <username>\n");
    exit(1);
}

require_once __DIR__ . '/../includes/db-runtime.php';
define('DB_RUNTIME_SCHEMA', false);
require_once __DIR__ . '/../includes/admin-auth.php';

$config = require __DIR__ . '/../includes/db-config.php';
try {
    $db = new PDO(
        'mysql:host=' . $config['host'] . ';dbname=' . $config['database'] . ';charset=utf8mb4',
        $config['user'],
        $config['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    $db->exec("SET time_zone = '+03:00'");

    $find = $db->prepare(
        "SELECT a.*, r.slug AS role_slug, r.name AS role_name
         FROM table_admin a LEFT JOIN roles r ON r.id = a.role_id
         WHERE a.username = :username LIMIT 1"
    );
    $find->execute([':username' => $username]);
    $admin = $find->fetch(PDO::FETCH_ASSOC);
    if (!$admin) {
        fwrite(STDERR, "No admin account has the username '" . $username . "'.\n");
        exit(1);
    }
    $mfaThrottleKey = 'mfa:' . sha1((string) (int) $admin['id']);
    if ((int) ($admin['mfa_enabled'] ?? 0) !== 1 && trim((string) ($admin['mfa_secret'] ?? '')) === '') {
        $db->prepare("DELETE FROM login_attempts WHERE identifier = :id")
           ->execute([':id' => $mfaThrottleKey]);
        $db->prepare("DELETE FROM admin_mfa_backup_codes WHERE admin_id = :id")
           ->execute([':id' => (int) $admin['id']]);
        echo "Two-step verification is not enabled for " . $username . ".\n";
        exit(0);
    }

    $db->beginTransaction();
    $update = $db->prepare(
        "UPDATE table_admin
         SET mfa_secret = NULL, mfa_enabled = 0, mfa_enrolled_at = NULL,
             mfa_last_step = NULL, session_version = session_version + 1
         WHERE id = :id"
    );
    $update->execute([':id' => (int) $admin['id']]);
    $db->prepare("DELETE FROM admin_mfa_backup_codes WHERE admin_id = :id")
       ->execute([':id' => (int) $admin['id']]);
    $db->prepare("DELETE FROM login_attempts WHERE identifier = :id")
       ->execute([':id' => $mfaThrottleKey]);

    if (!admin_audit_log($db, [
        'action' => 'auth.mfa_reset',
        'entity_id' => (int) $admin['id'],
        'entity_label' => (string) $admin['name'],
        'summary' => 'Two-step verification reset from the command line; sessions revoked',
        'actor' => ['id' => null, 'name' => 'System', 'username' => 'cli'],
    ])) {
        $db->rollBack();
        fwrite(STDERR, "The reset was not saved because its audit entry could not be written.\n");
        exit(1);
    }
    $db->commit();

    echo "Two-step verification reset for " . $username . ". Existing sessions were signed out.\n";
} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, "Reset failed: " . $e->getMessage() . "\n");
    exit(1);
}
