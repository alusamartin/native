<?php
/**
 * Regression: restore-billing.php is dry-run by default, never writes during
 * a dry run, and refuses to replace existing document data without --overwrite.
 *
 * The full retirement/recovery cycle is also exercised against a temporary
 * database clone by the operator test; this file deliberately runs against the
 * live database read-only and restores only a throwaway backup fixture.
 *
 *   php tests/regression/billing-restore.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This regression test runs from the command line only.\n");
}

require_once __DIR__ . '/../../includes/db-runtime.php';
require_once __DIR__ . '/../../includes/admin-auth.php';
require_once __DIR__ . '/../../includes/billing-state.php';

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

$command = __DIR__ . '/../../database/restore-billing.php';
$check(is_file($command), 'restore-billing.php exists');
$source = file_get_contents($command);
$check(strpos($source, '--dry-run') !== false, 'the command documents its dry-run');
$check(strpos($source, '--overwrite') !== false, 'the command documents the overwrite guard');
$check(strpos($source, 'RESTORE-BILLING') !== false, 'the command requires an explicit restore token');
$check(strpos($source, 'billing.restored') !== false, 'the command writes a restore audit entry');

$settings = $db->query("SELECT * FROM billing_settings WHERE id = 1")->fetch();
$documents = $db->query("SELECT * FROM billing_documents ORDER BY id")->fetchAll();
$items = $db->query("SELECT * FROM billing_document_items ORDER BY id")->fetchAll();
$emails = $db->query("SELECT * FROM billing_document_emails ORDER BY id")->fetchAll();
$roles = $db->query("SELECT id, slug, name, description, permissions FROM roles ORDER BY id")->fetchAll();
$check($settings !== false, 'billing settings exist');
$check(is_array($documents) && is_array($items) && is_array($emails), 'billing tables are readable');
$check(is_array($roles), 'roles are readable');

$directory = realpath(__DIR__ . '/../../database/backups');
if ($directory === false) {
    $directory = __DIR__ . '/../../database/backups';
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Could not create database/backups.');
    }
}
$fixture = $directory . '/test-restore-' . bin2hex(random_bytes(4)) . '.json';
$payload = [
    'format' => 'hillsoft-billing-retirement-v1',
    'created_at' => date('c'),
    'actor' => ['name' => 'System', 'username' => 'test'],
    'settings' => $settings,
    'roles' => $roles,
    'documents' => $documents,
    'document_items' => $items,
    'document_emails' => $emails,
    'counts' => [
        'documents' => count($documents),
        'document_items' => count($items),
        'document_emails' => count($emails),
    ],
];
$encoded = json_encode(
    $payload,
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
);
if ($encoded === false || file_put_contents($fixture, $encoded, LOCK_EX) === false) {
    throw new RuntimeException('Could not write the test backup fixture.');
}
@chmod($fixture, 0600);

$snapshot = [
    'settings' => $db->query("SELECT * FROM billing_settings WHERE id = 1")->fetch(),
    'documents' => $db->query("SELECT COUNT(*) FROM billing_documents")->fetchColumn(),
    'items' => $db->query("SELECT COUNT(*) FROM billing_document_items")->fetchColumn(),
    'emails' => $db->query("SELECT COUNT(*) FROM billing_document_emails")->fetchColumn(),
    'roles' => $db->query("SELECT id, permissions FROM roles ORDER BY id")->fetchAll(),
];

/**
 * Run the command and return [exit code, output lines].
 */
$runRestore = function (array $arguments) use ($command) {
    $commandLine = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($command);
    foreach ($arguments as $argument) {
        $commandLine .= ' ' . escapeshellarg($argument);
    }
    $lines = [];
    $status = 0;
    exec($commandLine . ' 2>&1', $lines, $status);
    return [$status, implode("\n", $lines)];
};

try {
    [$status, $output] = $runRestore(['--backup=' . $fixture, '--dry-run']);
    $check($status === 0, 'a dry run exits successfully');
    $check(strpos($output, 'dry run; no changes') !== false, 'the default run reports a dry run');
    $check(strpos($output, 'No changes made') !== false, 'a dry run explicitly says it made no changes');

    [$status, $output] = $runRestore(['--backup=' . $fixture, '--dry-run', '--overwrite']);
    $check($status === 0, 'an overwrite dry run exits successfully');
    $check(strpos($output, 'Existing billing data will be replaced') !== false, 'the overwrite plan is visible');
    $check(strpos($output, 'No changes made') !== false, 'an overwrite dry run makes no changes');

    if ((int) $snapshot['documents'] > 0) {
        [$status, $output] = $runRestore(['--backup=' . $fixture, '--confirm=RESTORE-BILLING']);
        $check($status === 1, 'a confirmed restore refuses existing data without --overwrite');
        $check(strpos($output, 'BLOCKED: existing billing document data was found.') !== false, 'the refusal explains the overwrite guard');
        $check(strpos($output, 'No changes made.') !== false, 'the refused restore made no changes');
    }

    $after = [
        'settings' => $db->query("SELECT * FROM billing_settings WHERE id = 1")->fetch(),
        'documents' => $db->query("SELECT COUNT(*) FROM billing_documents")->fetchColumn(),
        'items' => $db->query("SELECT COUNT(*) FROM billing_document_items")->fetchColumn(),
        'emails' => $db->query("SELECT COUNT(*) FROM billing_document_emails")->fetchColumn(),
        'roles' => $db->query("SELECT id, permissions FROM roles ORDER BY id")->fetchAll(),
    ];
    $check($after === $snapshot, 'the dry-run and refused restore left the live database unchanged');
} finally {
    @unlink($fixture);
}

echo "OK: {$assertions} assertions; restore dry-run, overwrite guard and no-write behavior verified.\n";
