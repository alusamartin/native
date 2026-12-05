<?php
/**
 * Retire the client-billing module after the church has paid.
 *
 * Dry run (default; no database changes):
 *   php database/retire-billing.php
 *
 * Execute (backup first, then hide the module and purge document data):
 *   php database/retire-billing.php --confirm=RETIRE-BILLING
 *
 * Proceed despite an outstanding invoice, open quote, accepted quote or quote
 * without a live invoice:
 *   php database/retire-billing.php --confirm=RETIRE-BILLING --override="Paid offline, receipt filed"
 *
 * The PHP files and billing tables are deliberately kept. The command writes a
 * JSON backup under database/backups/ before deleting any document rows.
 *
 * The settings row is locked for the whole operation. That serialises two
 * retirement runs, and the document rows are locked before balances and open
 * quotes are checked. A payment that is already in flight therefore commits
 * before this command reads the rows, so the backup and the checks see the
 * payment rather than a stale balance.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This retirement command runs from the command line only.\n");
}

define('DB_RUNTIME_SCHEMA', false);
require_once __DIR__ . '/../includes/db-runtime.php';
require_once __DIR__ . '/../includes/admin-audit.php';
require_once __DIR__ . '/../includes/billing-state.php';

const BILLING_RETIRE_TOKEN = 'RETIRE-BILLING';

function billing_retire_usage()
{
    fwrite(STDOUT, "Usage:\n");
    fwrite(STDOUT, "  php database/retire-billing.php [--dry-run]\n");
    fwrite(STDOUT, "  php database/retire-billing.php --confirm=" . BILLING_RETIRE_TOKEN . " [--override=\"reason\"]\n");
    fwrite(STDOUT, "\n--dry-run is the default. Nothing is deleted without the confirm token.\n");
}

$confirm = '';
$forceDryRun = false;
$override = '';
foreach (array_slice($argv, 1) as $argument) {
    if ($argument === '--help' || $argument === '-h') {
        billing_retire_usage();
        exit(0);
    }
    if ($argument === '--dry-run') {
        $forceDryRun = true;
        continue;
    }
    if (strpos($argument, '--confirm=') === 0) {
        $confirm = substr($argument, strlen('--confirm='));
        continue;
    }
    if ($argument === '--confirm') {
        fwrite(STDERR, "Use --confirm=" . BILLING_RETIRE_TOKEN . " so the confirmation is explicit.\n");
        exit(1);
    }
    if (strpos($argument, '--override=') === 0) {
        $override = trim(substr($argument, strlen('--override=')));
        continue;
    }
    fwrite(STDERR, "Unknown argument: " . $argument . "\n\n");
    billing_retire_usage();
    exit(1);
}

if ($confirm !== '' && $confirm !== BILLING_RETIRE_TOKEN) {
    fwrite(STDERR, "The confirmation token was not correct.\n\n");
    billing_retire_usage();
    exit(1);
}
if ($override !== '' && strlen($override) > 255) {
    fwrite(STDERR, "Keep the override reason to 255 characters or fewer.\n");
    exit(1);
}

$execute = $confirm === BILLING_RETIRE_TOKEN && !$forceDryRun;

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

$backupPath = '';
$backupWritten = false;

try {
    $db->beginTransaction();

    /* This is the serialisation point. A second retirement waits here and,
       after the first commits, sees module_enabled = 0 and stops. Keeping the
       lock for the backup, balance checks and purge is what prevents a
       concurrent run from retiring a module that is already gone. */
    try {
        $settings = $db->query(
            "SELECT * FROM billing_settings WHERE id = 1 LIMIT 1 FOR UPDATE"
        )->fetch();
    } catch (Exception $e) {
        $db->rollBack();
        fwrite(STDERR, "The billing tables are not installed, so there is nothing to retire.\n");
        exit(0);
    }
    if (!$settings) {
        $db->rollBack();
        fwrite(STDERR, "The billing settings row is missing, so there is nothing to retire.\n");
        exit(0);
    }
    if (!array_key_exists('module_enabled', $settings)) {
        $db->rollBack();
        fwrite(STDERR, "The billing retirement columns are missing. Run database/billing-schema.sql first.\n");
        exit(1);
    }
    if ((int) $settings['module_enabled'] === 0) {
        $db->rollBack();
        echo "Client billing is already retired. The files and tables are still in place.\n";
        exit(0);
    }

    /* Lock every row this operation is about to read, back up or delete. A
       payment locks its document before changing amount_paid and inserting a
       receipt, so waiting here guarantees the checks below use the payment's
       committed values. Credit notes, items and email records are read under
       the same document lock for a coherent backup. */
    try {
        $documents = $db->query(
            "SELECT * FROM billing_documents ORDER BY id FOR UPDATE"
        )->fetchAll();
        $items = $db->query(
            "SELECT * FROM billing_document_items ORDER BY id FOR UPDATE"
        )->fetchAll();
        $emails = $db->query(
            "SELECT * FROM billing_document_emails ORDER BY id FOR UPDATE"
        )->fetchAll();
        $roles = $db->query(
            "SELECT id, slug, name, description, permissions FROM roles ORDER BY id FOR UPDATE"
        )->fetchAll();
    } catch (Exception $e) {
        $db->rollBack();
        fwrite(STDERR, "Could not read the billing tables: " . $e->getMessage() . "\n");
        exit(1);
    }

    $counts = ['quote' => 0, 'invoice' => 0, 'receipt' => 0, 'credit_note' => 0, 'other' => 0];
    $outstanding = [];
    $openQuotes = [];
    $reviewQuotes = [];
    $liveInvoiceParents = [];
    foreach ($documents as $document) {
        if ($document['doc_type'] === 'invoice'
            && $document['status'] !== 'void'
            && (int) $document['parent_id'] > 0) {
            $liveInvoiceParents[(int) $document['parent_id']] = true;
        }
    }
    $creditStmt = $db->prepare(
        "SELECT COALESCE(SUM(total), 0) FROM billing_documents
         WHERE doc_type = 'credit_note' AND parent_id = :id AND status <> 'void'"
    );

    foreach ($documents as $document) {
        $type = (string) $document['doc_type'];
        $counts[isset($counts[$type]) ? $type : 'other']++;

        $status = (string) $document['status'];
        if ($type === 'invoice' && $status !== 'void') {
            $creditStmt->execute([':id' => (int) $document['id']]);
            $credits = (float) $creditStmt->fetchColumn();
            $balance = round((float) $document['total'] - (float) $document['amount_paid'] - $credits, 2);
            if ($balance > 0.005) {
                $outstanding[] = [
                    'id' => (int) $document['id'],
                    'reference' => (string) $document['reference'],
                    'church' => (string) $document['church_name'],
                    'balance' => $balance,
                ];
            }
        }
        if ($type === 'quote' && in_array($status, ['draft', 'sent'], true)) {
            $openQuotes[] = [
                'id' => (int) $document['id'],
                'reference' => (string) $document['reference'],
                'church' => (string) $document['church_name'],
                'status' => $status,
            ];
        }
        if ($type === 'quote') {
            $hasLiveInvoice = isset($liveInvoiceParents[(int) $document['id']]);
            $reviewReason = '';
            if ($status === 'accepted') {
                $reviewReason = 'accepted quote';
            } elseif (in_array($status, ['paid', 'invoiced'], true) && !$hasLiveInvoice) {
                $reviewReason = $status . ' quote without a live invoice';
            }
            if ($reviewReason !== '') {
                $reviewQuotes[] = [
                    'id' => (int) $document['id'],
                    'reference' => (string) $document['reference'],
                    'church' => (string) $document['church_name'],
                    'status' => $status,
                    'has_live_invoice' => $hasLiveInvoice,
                    'reason' => $reviewReason,
                ];
            }
        }
    }

    $roleChanges = [];
    $roleErrors = [];
    foreach ($roles as $role) {
        $raw = (string) ($role['permissions'] ?? '');
        $permissions = json_decode($raw, true);
        if (!is_array($permissions)) {
            $roleErrors[] = (string) $role['name'];
            continue;
        }
        $kept = [];
        foreach ($permissions as $permission) {
            if (!in_array($permission, billing_module_rights(), true)) {
                $kept[] = $permission;
            }
        }
        if (count($kept) !== count($permissions)) {
            $roleChanges[] = [
                'id' => (int) $role['id'],
                'slug' => (string) $role['slug'],
                'name' => (string) $role['name'],
                'before' => $permissions,
                'after' => array_values($kept),
            ];
        }
    }

    /* A role whose permission JSON cannot be read is a fatal data-integrity
       problem, not an overrideable warning: retiring would either leave a
       billing right behind or rewrite the role from incomplete data. Stop
       before the backup or any update, even when --override was supplied. */
    if ($roleErrors) {
        $db->rollBack();
        fwrite(STDERR, "Client billing retirement stopped: role permission JSON could not be read for: "
            . implode(', ', $roleErrors) . "\n");
        fwrite(STDERR, "No changes made. Fix those role records before retiring.\n");
        exit(1);
    }

    $currency = (string) ($settings['currency'] ?? 'KES');
    $moneyBlockers = [];
    if ($outstanding) {
        $moneyBlockers[] = count($outstanding) . ' live invoice(s) still have a balance';
    }
    if ($openQuotes) {
        $moneyBlockers[] = count($openQuotes) . ' draft or sent quote(s) are still open';
    }
    if ($reviewQuotes) {
        $moneyBlockers[] = count($reviewQuotes) . ' accepted or unbacked quote(s) need an explicit retirement decision';
    }

    /* --override is the documented way to retire after money was settled
       outside the system. It covers unpaid invoices/open quotes only; broken
       role permission JSON has already stopped above. */
    $blockers = $override === '' ? $moneyBlockers : [];
    if ($override === '' && $moneyBlockers) {
        $blockers[] = 'Re-run with --override="reason" only after the money and quotes have been reviewed outside the system.';
    }

    echo "Client billing retirement\n";
    echo "Mode: " . ($execute ? "EXECUTE (backup first)" : "dry run; no changes") . "\n";
    echo "Documents: {$counts['quote']} quotes, {$counts['invoice']} invoices, "
        . "{$counts['receipt']} receipts, {$counts['credit_note']} credit notes\n";
    echo "Rows to purge: " . count($documents) . " documents, " . count($items) . " lines, "
        . count($emails) . " email records\n";
    echo "Roles holding billing rights: " . count($roleChanges) . "\n\n";

    if ($outstanding) {
        echo "Outstanding invoices:\n";
        foreach ($outstanding as $row) {
            echo "  " . $row['reference'] . "  " . $row['church'] . "  "
                . $currency . " " . number_format($row['balance'], 2) . "\n";
        }
        echo "\n";
    }
    if ($openQuotes) {
        echo "Open quotes (draft or sent):\n";
        foreach ($openQuotes as $row) {
            echo "  " . $row['reference'] . "  " . $row['church'] . "  " . $row['status'] . "\n";
        }
        echo "\n";
    }
    if ($reviewQuotes) {
        echo "Quotes that need an explicit retirement decision:\n";
        foreach ($reviewQuotes as $row) {
            echo "  " . $row['reference'] . "  " . $row['church'] . "  "
                . $row['status'] . "  (" . $row['reason'] . ")\n";
        }
        echo "  These quotes will be purged only with --override.\n\n";
    }
    if ($override !== '') {
        echo "Override reason: " . $override . "\n\n";
    }
    if ($blockers) {
        echo "BLOCKED:\n";
        foreach ($blockers as $blocker) {
            echo "  - " . $blocker . "\n";
        }
        echo "\nNo changes made.\n";
        $db->rollBack();
        exit($execute ? 1 : 0);
    }

    if (!$execute) {
        echo "No changes made. To execute, run:\n";
        echo "  php database/retire-billing.php --confirm=" . BILLING_RETIRE_TOKEN . "\n";
        if ($override !== '') {
            echo "  (with --override=\"" . $override . "\")\n";
        }
        $db->rollBack();
        exit(0);
    }

    /* The backup is written while the settings and document locks are held.
       It therefore describes exactly the rows that are about to be purged,
       including any payment that committed while this run waited for its lock. */
    $backupDir = __DIR__ . '/backups';
    if (!is_dir($backupDir) && !mkdir($backupDir, 0700, true) && !is_dir($backupDir)) {
        throw new RuntimeException('Could not create the backup directory: ' . $backupDir);
    }
    $backupName = 'billing-retire-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.json';
    $backupPath = $backupDir . '/' . $backupName;
    $payload = [
        'format' => 'hillsoft-billing-retirement-v1',
        'created_at' => date('c'),
        'actor' => ['name' => 'System', 'username' => 'cli'],
        'override_reason' => $override,
        'settings' => $settings,
        'roles' => $roles,
        'documents' => $documents,
        'document_items' => $items,
        'document_emails' => $emails,
        'counts' => $counts,
        'outstanding_invoices' => $outstanding,
        'open_quotes' => $openQuotes,
        'quotes_needing_review' => $reviewQuotes,
    ];
    $encoded = json_encode(
        $payload,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    if ($encoded === false || file_put_contents($backupPath, $encoded, LOCK_EX) === false) {
        throw new RuntimeException('Could not write the backup. Nothing was deleted.');
    }
    @chmod($backupPath, 0600);
    $backupWritten = true;
    echo "Backup: " . $backupPath . "\n";

    $deletedEmails = $db->exec("DELETE FROM billing_document_emails");
    $deletedItems = $db->exec("DELETE FROM billing_document_items");
    $deletedDocuments = $db->exec("DELETE FROM billing_documents");

    $updateSettings = $db->prepare(
        "UPDATE billing_settings
         SET module_enabled = 0, retired_at = NOW(), retired_by = :by, retirement_reason = :reason
         WHERE id = 1"
    );
    $updateSettings->execute([
        ':by' => 'System (cli)',
        ':reason' => $override !== '' ? $override : '',
    ]);

    $updateRole = $db->prepare("UPDATE roles SET permissions = :permissions WHERE id = :id");
    foreach ($roleChanges as $change) {
        $updateRole->execute([
            ':permissions' => json_encode($change['after'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            ':id' => (int) $change['id'],
        ]);
    }

    $summary = 'Retired client billing: purged ' . (int) $deletedDocuments . ' documents, '
        . (int) $deletedItems . ' lines and ' . (int) $deletedEmails . ' email records; '
        . count($roleChanges) . ' role(s) updated.';
    if (!admin_audit_log($db, [
        'action' => 'billing.retired',
        'entity_id' => null,
        'entity_label' => 'Client billing',
        'route' => 'cli:retire-billing',
        'summary' => $summary,
        'before' => [
            'counts' => $counts,
            'quotes_needing_review' => $reviewQuotes,
            'roles_changed' => array_map(function ($change) {
                return $change['slug'];
            }, $roleChanges),
            'override_reason' => $override,
        ],
        'after' => [
            'module_enabled' => 0,
            'backup' => $backupName,
        ],
        'actor' => ['id' => null, 'name' => 'System', 'username' => 'cli'],
    ])) {
        throw new RuntimeException('The retirement audit entry could not be written.');
    }

    $db->commit();
} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, "Retirement failed; no database changes were committed: " . $e->getMessage() . "\n");
    if ($backupWritten) {
        fwrite(STDERR, "The backup is still available at: " . $backupPath . "\n");
    }
    exit(1);
}

echo "Client billing retired. The menu and routes are closed and document data is purged.\n";
echo billing_module_restore_note($backupPath) . "\n";
