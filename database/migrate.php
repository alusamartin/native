<?php
/**
 * Apply schema and audit-trigger changes with the privileged migration account.
 *
 * The web runtime uses the DML-only application account in includes/db-config.php
 * and is not allowed to create or alter tables. Run this command as an operator:
 *
 *   DB_MIGRATOR_USER=hillsoft_migrator \
 *   DB_MIGRATOR_PASSWORD='...' \
 *   php database/migrate.php
 *
 * Credentials are read from the environment (or DB_MIGRATOR_PASSWORD_FILE) and
 * are never written to the web root by this script.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This migration runs from the command line only.\n");
}

define('DB_RUNTIME_SCHEMA', true);

require_once __DIR__ . '/../includes/admin-auth.php';
require_once __DIR__ . '/../includes/church-functions.php';

$host = getenv('DB_HOST') ?: '127.0.0.1';
$database = getenv('DB_NAME') ?: 'hillsoft_real';
$user = getenv('DB_MIGRATOR_USER') ?: '';
$password = getenv('DB_MIGRATOR_PASSWORD');
$passwordFile = getenv('DB_MIGRATOR_PASSWORD_FILE') ?: '';
if (($password === false || $password === '') && $passwordFile !== '') {
    $password = trim((string) @file_get_contents($passwordFile));
}
$localConfig = __DIR__ . '/migrator.local.php';
if (($user === '' || $password === false || $password === '') && is_file($localConfig)) {
    $local = require $localConfig;
    if (is_array($local)) {
        $user = (string) ($local['user'] ?? $user);
        $password = (string) ($local['password'] ?? '');
    }
}
if ($user === '' || $password === false || $password === '') {
    fwrite(STDERR, "Set DB_MIGRATOR_USER and DB_MIGRATOR_PASSWORD (or DB_MIGRATOR_PASSWORD_FILE).\n");
    exit(1);
}

try {
    $db = new PDO(
        "mysql:host=$host;dbname=$database;charset=utf8mb4",
        $user,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    $db->exec("SET time_zone = '+03:00'");

    // Admin roles, table_admin repair, permission migrations, admin_audit and
    // its append-only triggers.
    admin_install_schema($db);
    admin_roles_seed($db);

    // Public church modules (sermons, newsletters, messaging, etc.).
    church_ensure_schema($db);

    // Runtime throttle tables are normally created lazily. They must exist
    // before the DML-only runtime account handles a request.
    $db->exec("CREATE TABLE IF NOT EXISTS login_attempts (
        identifier VARCHAR(80) NOT NULL,
        attempts INT NOT NULL DEFAULT 0,
        window_started INT NOT NULL DEFAULT 0,
        locked_until INT NOT NULL DEFAULT 0,
        PRIMARY KEY (identifier)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS lookup_attempts (
        identifier VARCHAR(80) NOT NULL,
        attempts INT NOT NULL DEFAULT 0,
        window_started INT NOT NULL DEFAULT 0,
        locked_until INT NOT NULL DEFAULT 0,
        PRIMARY KEY (identifier)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
    $db->exec("CREATE TABLE IF NOT EXISTS site_content (
        content_key VARCHAR(120) NOT NULL PRIMARY KEY,
        content_value MEDIUMTEXT NOT NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Keep the runtime account in step with tables added by this migration.
    $appUser = getenv('DB_APP_USER') ?: 'hillsoft_app';
    $appHost = getenv('DB_APP_HOST') ?: '127.0.0.1';
    $appAccount = $db->quote($appUser) . '@' . $db->quote($appHost);
    try {
        $tables = $db->query(
            "SELECT table_name FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'"
        )->fetchAll(PDO::FETCH_COLUMN);
        foreach ($tables as $table) {
            $quoted = '`' . str_replace('`', '``', $table) . '`';
            $rights = $table === 'admin_audit' ? 'SELECT, INSERT' : 'SELECT, INSERT, UPDATE, DELETE';
            $db->exec("GRANT $rights ON `$database`.$quoted TO $appAccount");
        }
        // EXECUTE on this one definer-rights function lets the runtime read
        // the guard status; it grants no DDL on admin_audit and no access to
        // any other stored routine.
        $db->exec("GRANT EXECUTE ON FUNCTION `$database`.`admin_audit_guard_mask` TO $appAccount");
    } catch (Exception $e) {
        // Schema changes still succeeded. Account provisioning remains a
        // separate administrator task when the migration account cannot grant.
        fwrite(STDERR, "Warning: runtime table grants were not refreshed: " . $e->getMessage() . "\n");
    }

    echo "Schema migration complete.\n";
} catch (Exception $e) {
    fwrite(STDERR, "Migration failed: " . $e->getMessage() . "\n");
    exit(1);
}
