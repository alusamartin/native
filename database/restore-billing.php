<?php
/**
 * Restore client billing from a retirement backup.
 *
 * Dry run (default; no database changes):
 *   php database/restore-billing.php --backup=billing-retire-YYYYmmdd-HHMMSS-xxxxxx.json
 *
 * Execute:
 *   php database/restore-billing.php --backup=billing-retire-YYYYmmdd-HHMMSS-xxxxxx.json \
 *       --confirm=RESTORE-BILLING
 *
 * If billing document rows already exist, the command refuses unless the
 * replacement is explicit:
 *   php database/restore-billing.php --backup=... --overwrite --confirm=RESTORE-BILLING
 *
 * A pre-restore snapshot of the current rows is written before an overwrite.
 * The restore only touches billing documents/items/emails, the billing rights
 * on existing roles, and the module_enabled flag. Other settings and role
 * fields are left alone.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This restore command runs from the command line only.\n");
}

define('DB_RUNTIME_SCHEMA', false);
require_once __DIR__ . '/../includes/db-runtime.php';
require_once __DIR__ . '/../includes/admin-audit.php';
require_once __DIR__ . '/../includes/billing-state.php';

const BILLING_RESTORE_TOKEN = 'RESTORE-BILLING';

function billing_restore_usage()
{
    fwrite(STDOUT, "Usage:\n");
    fwrite(STDOUT, "  php database/restore-billing.php --backup=<file> [--dry-run]\n");
    fwrite(STDOUT, "  php database/restore-billing.php --backup=<file> --confirm=" . BILLING_RESTORE_TOKEN . " [--overwrite]\n");
    fwrite(STDOUT, "\n<file> is a billing-retire-*.json file in database/backups/.\n");
    fwrite(STDOUT, "--overwrite is required when billing document rows already exist.\n");
}

function billing_restore_resolve_backup($argument)
{
    $directory = realpath(__DIR__ . '/backups');
    if ($directory === false || !is_dir($directory)) {
        throw new RuntimeException('No database/backups directory exists.');
    }

    $candidates = [$argument];
    if (strpbrk($argument, "/\\") === false) {
        $candidates[] = $directory . DIRECTORY_SEPARATOR . $argument;
    }

    foreach ($candidates as $candidate) {
        $real = realpath($candidate);
        if ($real === false || !is_file($real)) {
            continue;
        }
        $prefix = $directory . DIRECTORY_SEPARATOR;
        if (strncasecmp($real, $prefix, strlen($prefix)) !== 0) {
            throw new RuntimeException('The backup must be inside database/backups.');
        }
        return $real;
    }

    throw new RuntimeException('Backup not found in database/backups: ' . $argument);
}

function billing_restore_columns(PDO $db, $table)
{
    $table = (string) $table;
    if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) {
        throw new RuntimeException('Unsafe table name.');
    }
    $rows = $db->query("SHOW COLUMNS FROM `" . $table . "`")->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) {
        throw new RuntimeException('Table is missing: ' . $table);
    }
    return array_column($rows, 'Field');
}

/**
 * Validate one backup table and return the column order to insert.
 *
 * Every row must be an array with the same keys as the first row, and every
 * key must exist in the live table. The id column is required so document
 * relationships survive the restore.
 *
 * @return string[]
 */
function billing_restore_validate_rows($label, $rows, array $tableColumns)
{
    if (!is_array($rows)) {
        throw new RuntimeException($label . ' must be a JSON array.');
    }
    if (!$rows) {
        return [];
    }

    $first = null;
    $seenIds = [];
    foreach ($rows as $index => $row) {
        if (!is_array($row)) {
            throw new RuntimeException($label . ' row ' . ($index + 1) . ' is not an object.');
        }
        $keys = array_keys($row);
        if ($first === null) {
            $first = $keys;
            if (!in_array('id', $keys, true)) {
                throw new RuntimeException($label . ' rows need an id column.');
            }
        } else {
            $missing = array_diff($first, $keys);
            $extra = array_diff($keys, $first);
            if ($missing || $extra) {
                throw new RuntimeException($label . ' row ' . ($index + 1) . ' has inconsistent columns.');
            }
        }
        foreach ($keys as $key) {
            if (!in_array($key, $tableColumns, true)) {
                throw new RuntimeException($label . ' uses an unknown column: ' . $key);
            }
        }
        $id = (int) ($row['id'] ?? 0);
        if ($id <= 0 || isset($seenIds[$id])) {
            throw new RuntimeException($label . ' has a missing or duplicate id: ' . $id);
        }
        $seenIds[$id] = true;
    }

    return $first;
}

function billing_restore_insert_rows(PDO $db, $table, array $rows, array $columns)
{
    if (!$rows) {
        return 0;
    }
    if (!preg_match('/^[A-Za-z0-9_]+$/', (string) $table) || !$columns) {
        throw new RuntimeException('Unsafe restore target.');
    }
    $sql = "INSERT INTO `" . $table . "` (`" . implode('`, `', $columns) . "`)
            VALUES (" . implode(', ', array_fill(0, count($columns), '?')) . ")";
    $stmt = $db->prepare($sql);
    foreach ($rows as $row) {
        $values = [];
        foreach ($columns as $column) {
            $values[] = $row[$column];
        }
        $stmt->execute($values);
    }
    return count($rows);
}

function billing_restore_write_backup(array $payload, $prefix)
{
    $directory = __DIR__ . '/backups';
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Could not create database/backups.');
    }
    $name = $prefix . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.json';
    $path = $directory . '/' . $name;
    $encoded = json_encode(
        $payload,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    if ($encoded === false || file_put_contents($path, $encoded, LOCK_EX) === false) {
        throw new RuntimeException('Could not write the pre-restore backup. Nothing was changed.');
    }
    @chmod($path, 0600);
    return $path;
}

$backupArgument = '';
$confirm = '';
$overwrite = false;
$forceDryRun = false;
foreach (array_slice($argv, 1) as $argument) {
    if ($argument === '--help' || $argument === '-h') {
        billing_restore_usage();
        exit(0);
    }
    if ($argument === '--dry-run') {
        $forceDryRun = true;
        continue;
    }
    if ($argument === '--overwrite') {
        $overwrite = true;
        continue;
    }
    if (strpos($argument, '--backup=') === 0) {
        $backupArgument = trim(substr($argument, strlen('--backup=')));
        continue;
    }
    if ($argument === '--backup') {
        fwrite(STDERR, "Use --backup=<file> so the backup is explicit.\n");
        exit(1);
    }
    if (strpos($argument, '--confirm=') === 0) {
        $confirm = substr($argument, strlen('--confirm='));
        continue;
    }
    if ($argument === '--confirm') {
        fwrite(STDERR, "Use --confirm=" . BILLING_RESTORE_TOKEN . " so the confirmation is explicit.\n");
        exit(1);
    }
    fwrite(STDERR, "Unknown argument: " . $argument . "\n\n");
    billing_restore_usage();
    exit(1);
}

if ($backupArgument === '') {
    fwrite(STDERR, "A retirement backup is required.\n\n");
    billing_restore_usage();
    exit(1);
}
if ($confirm !== '' && $confirm !== BILLING_RESTORE_TOKEN) {
    fwrite(STDERR, "The confirmation token was not correct.\n\n");
    billing_restore_usage();
    exit(1);
}
$execute = $confirm === BILLING_RESTORE_TOKEN && !$forceDryRun;

try {
    $backupPath = billing_restore_resolve_backup($backupArgument);
    $raw = file_get_contents($backupPath);
    if ($raw === false) {
        throw new RuntimeException('Could not read the backup file.');
    }
    $payload = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($payload) || ($payload['format'] ?? '') !== 'hillsoft-billing-retirement-v1') {
        throw new RuntimeException('That is not a supported billing retirement backup.');
    }
    foreach (['settings', 'roles', 'documents', 'document_items', 'document_emails'] as $section) {
        if (!isset($payload[$section]) || !is_array($payload[$section])) {
            throw new RuntimeException('Backup is missing the ' . $section . ' section.');
        }
    }

    $backupRoleRights = [];
    foreach ($payload['roles'] as $role) {
        if (!is_array($role) || !isset($role['slug'], $role['permissions'])) {
            throw new RuntimeException('Backup contains an invalid role row.');
        }
        $slug = trim((string) $role['slug']);
        $permissions = json_decode((string) $role['permissions'], true);
        if ($slug === '' || !is_array($permissions)) {
            throw new RuntimeException('Backup contains invalid permissions for a role.');
        }
        if (isset($backupRoleRights[$slug])) {
            throw new RuntimeException('Backup contains duplicate role: ' . $slug);
        }
        $rights = [];
        foreach (billing_module_rights() as $right) {
            if (in_array($right, $permissions, true)) {
                $rights[] = $right;
            }
        }
        if ($rights) {
            $backupRoleRights[$slug] = $rights;
        }
    }
} catch (Exception $e) {
    fwrite(STDERR, "Restore cannot start: " . $e->getMessage() . "\n");
    exit(1);
}

$config = require __DIR__ . '/../includes/db-config.php';
$host = getenv('DB_HOST') ?: (string) ($config['host'] ?? '127.0.0.1');
$database = getenv('DB_NAME') ?: (string) ($config['database'] ?? 'hillsoft_real');
$user = getenv('DB_USER') ?: (string) ($config['user'] ?? '');
$password = getenv('DB_PASSWORD');
if ($password === false) {
    $password = (string) ($config['password'] ?? '');
}

try {
    $db = new PDO(
        'mysql:host=' . $host . ';dbname=' . $database . ';charset=utf8mb4',
        $user,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    $db->exec("SET time_zone = '+03:00'");
} catch (Exception $e) {
    fwrite(STDERR, "Could not connect to the database: " . $e->getMessage() . "\n");
    exit(1);
}

try {
    $db->beginTransaction();

    $settings = $db->query("SELECT * FROM billing_settings WHERE id = 1 FOR UPDATE")->fetch();
    if (!$settings) {
        throw new RuntimeException('The billing settings row is missing. Run the billing schema first.');
    }
    if (!array_key_exists('module_enabled', $settings)) {
        throw new RuntimeException('The billing retirement columns are missing. Run the billing schema first.');
    }

    $documentColumns = billing_restore_columns($db, 'billing_documents');
    $itemColumns = billing_restore_columns($db, 'billing_document_items');
    $emailColumns = billing_restore_columns($db, 'billing_document_emails');
    $documentInsertColumns = billing_restore_validate_rows('documents', $payload['documents'], $documentColumns);
    $itemInsertColumns = billing_restore_validate_rows('document_items', $payload['document_items'], $itemColumns);
    $emailInsertColumns = billing_restore_validate_rows('document_emails', $payload['document_emails'], $emailColumns);

    $currentDocuments = $db->query("SELECT * FROM billing_documents ORDER BY id FOR UPDATE")->fetchAll();
    $currentItems = $db->query("SELECT * FROM billing_document_items ORDER BY id FOR UPDATE")->fetchAll();
    $currentEmails = $db->query("SELECT * FROM billing_document_emails ORDER BY id FOR UPDATE")->fetchAll();
    $currentRoles = $db->query("SELECT id, slug, name, permissions FROM roles ORDER BY id FOR UPDATE")->fetchAll();

    $currentCounts = [
        'documents' => count($currentDocuments),
        'document_items' => count($currentItems),
        'document_emails' => count($currentEmails),
    ];
    $backupCounts = [
        'documents' => count($payload['documents']),
        'document_items' => count($payload['document_items']),
        'document_emails' => count($payload['document_emails']),
    ];
    $hasExisting = array_sum($currentCounts) > 0;

    $rolesBySlug = [];
    foreach ($currentRoles as $role) {
        $rolesBySlug[(string) $role['slug']] = $role;
    }

    $rolePlans = [];
    foreach ($backupRoleRights as $slug => $rights) {
        if (!isset($rolesBySlug[$slug])) {
            throw new RuntimeException('Role no longer exists: ' . $slug . '. Restore cannot add its billing rights.');
        }
        $role = $rolesBySlug[$slug];
        $currentPermissions = json_decode((string) $role['permissions'], true);
        if (!is_array($currentPermissions)) {
            throw new RuntimeException('Role permissions are not valid JSON: ' . $slug);
        }
        $added = [];
        foreach ($rights as $right) {
            if (!in_array($right, $currentPermissions, true)) {
                $added[] = $right;
            }
        }
        if ($added) {
            $rolePlans[] = [
                'id' => (int) $role['id'],
                'slug' => $slug,
                'before' => $currentPermissions,
                'after' => array_values(array_merge($currentPermissions, $added)),
                'added' => $added,
            ];
        }
    }

    echo "Client billing restore\n";
    echo "Mode: " . ($execute ? "EXECUTE" : "dry run; no changes") . "\n";
    echo "Backup: " . $backupPath . "\n";
    echo "Backup contains: {$backupCounts['documents']} documents, "
        . "{$backupCounts['document_items']} lines, {$backupCounts['document_emails']} email records\n";
    echo "Current data: {$currentCounts['documents']} documents, "
        . "{$currentCounts['document_items']} lines, {$currentCounts['document_emails']} email records\n";
    echo "Roles to add billing rights: " . count($rolePlans) . "\n";
    if ($hasExisting) {
        echo "Existing billing data will "
            . ($overwrite ? "be replaced (--overwrite supplied).\n" : "block the restore without --overwrite.\n");
    }
    echo "\n";

    if ($hasExisting && !$overwrite) {
        echo "BLOCKED: existing billing document data was found.\n";
        echo "The command will not delete it without --overwrite.\n";
        echo "No changes made.\n";
        $db->rollBack();
        exit($execute ? 1 : 0);
    }

    if (!$execute) {
        echo "No changes made. To execute, run:\n";
        echo "  php database/restore-billing.php --backup=\"" . $backupPath . "\" --confirm=" . BILLING_RESTORE_TOKEN . "\n";
        if ($hasExisting) {
            echo "  (add --overwrite to replace the existing rows)\n";
        }
        $db->rollBack();
        exit(0);
    }

    $preRestorePath = '';
    if ($hasExisting) {
        $preRestorePayload = [
            'format' => 'hillsoft-billing-retirement-v1',
            'created_at' => date('c'),
            'actor' => ['name' => 'System', 'username' => 'cli'],
            'pre_restore' => true,
            'settings' => $settings,
            'roles' => $currentRoles,
            'documents' => $currentDocuments,
            'document_items' => $currentItems,
            'document_emails' => $currentEmails,
            'counts' => $currentCounts,
        ];
        $preRestorePath = billing_restore_write_backup($preRestorePayload, 'billing-pre-restore-');
        echo "Pre-restore backup: " . $preRestorePath . "\n";
    }

    if ($hasExisting) {
        $db->exec("DELETE FROM billing_document_emails");
        $db->exec("DELETE FROM billing_document_items");
        $db->exec("DELETE FROM billing_documents");
    }

    $restoredDocuments = billing_restore_insert_rows($db, 'billing_documents', $payload['documents'], $documentInsertColumns);
    $restoredItems = billing_restore_insert_rows($db, 'billing_document_items', $payload['document_items'], $itemInsertColumns);
    $restoredEmails = billing_restore_insert_rows($db, 'billing_document_emails', $payload['document_emails'], $emailInsertColumns);

    if ($restoredDocuments !== $backupCounts['documents']
        || $restoredItems !== $backupCounts['document_items']
        || $restoredEmails !== $backupCounts['document_emails']) {
        throw new RuntimeException('The restored row counts do not match the backup.');
    }

    $db->prepare(
        "UPDATE billing_settings
         SET module_enabled = 1, retired_at = NULL, retired_by = '', retirement_reason = ''
         WHERE id = 1"
    )->execute();

    $updateRole = $db->prepare("UPDATE roles SET permissions = :permissions WHERE id = :id");
    foreach ($rolePlans as $plan) {
        $encodedPermissions = json_encode($plan['after'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encodedPermissions === false) {
            throw new RuntimeException('Could not encode role permissions for ' . $plan['slug']);
        }
        $updateRole->execute([
            ':permissions' => $encodedPermissions,
            ':id' => (int) $plan['id'],
        ]);
    }

    $summary = 'Restored client billing from ' . basename($backupPath) . ': '
        . $restoredDocuments . ' documents, ' . $restoredItems . ' lines, '
        . $restoredEmails . ' email records; module enabled; '
        . count($rolePlans) . ' role(s) updated.';
    if (!admin_audit_log($db, [
        'action' => 'billing.restored',
        'entity_id' => null,
        'entity_label' => 'Client billing',
        'route' => 'cli:restore-billing',
        'summary' => $summary,
        'before' => [
            'counts' => $currentCounts,
            'module_enabled' => (int) $settings['module_enabled'],
            'overwrite' => $hasExisting && $overwrite,
        ],
        'after' => [
            'counts' => $backupCounts,
            'module_enabled' => 1,
            'pre_restore_backup' => $preRestorePath !== '' ? basename($preRestorePath) : '',
            'roles_updated' => array_map(function ($plan) {
                return $plan['slug'];
            }, $rolePlans),
        ],
        'actor' => ['id' => null, 'name' => 'System', 'username' => 'cli'],
    ])) {
        throw new RuntimeException('The restore audit entry could not be written.');
    }

    $db->commit();
} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, "Restore failed; no database changes were committed: " . $e->getMessage() . "\n");
    exit(1);
}

echo "Client billing restored and enabled.\n";
echo "Restored: {$restoredDocuments} documents, {$restoredItems} lines, {$restoredEmails} email records.\n";
if ($preRestorePath !== '') {
    echo "Current data was snapshotted first at: " . $preRestorePath . "\n";
}
echo "Backup retained: " . $backupPath . "\n";
