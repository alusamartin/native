<?php
/**
 * Regression: MFA backup codes are generated as hashes, work once, can be
 * regenerated, and are accepted after the authenticator step.
 *
 * Run from the project root:
 *   php tests/regression/admin-mfa-backup.php
 *
 * Everything runs inside one transaction and is rolled back.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This regression test runs from the command line only.\n");
}

require_once __DIR__ . '/../../includes/db-runtime.php';
require_once __DIR__ . '/../../includes/admin-auth.php';
require_once __DIR__ . '/../../includes/admin-mfa.php';
require_once __DIR__ . '/../../includes/admin-audit.php';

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

echo "Admin MFA backup codes\n";

/* Formatting accepts what a person actually types. */
$check(admin_mfa_backup_code_normalize('abcde-fghij') === 'ABCDEFGHIJ', 'hyphen and case are normalized');
$check(admin_mfa_backup_code_normalize('abcde fghij') === 'ABCDEFGHIJ', 'spaces are normalized');
$check(admin_mfa_backup_code_normalize('abc') === '', 'short values are rejected');
$check(admin_mfa_backup_code_normalize('abcde-fghijk') === '', 'overlong values are rejected');

$actions = admin_audit_actions();
$check(isset($actions['auth.mfa_backup_codes_generated']), 'code generation must be auditable');
$check(isset($actions['auth.mfa_backup_code_used']), 'code use must be auditable');

try {
    $db->beginTransaction();
    $suffix = strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
    $db->prepare(
        "INSERT INTO table_admin (name, email, username, password, role_id, is_active, file)
         VALUES (:name, :email, :username, :password, 26, 1, '')"
    )->execute([
        ':name' => 'Backup Code Regression',
        ':email' => 'backup-' . strtolower($suffix) . '@example.test',
        ':username' => 'backup-' . strtolower($suffix),
        ':password' => password_hash('irrelevant-test-password', PASSWORD_DEFAULT),
    ]);
    $adminId = (int) $db->lastInsertId();
    $row = $db->query("SELECT * FROM table_admin WHERE id = " . $adminId)->fetch();
    $check($row !== false, 'the test administrator must exist');

    $secret = admin_mfa_generate_secret();
    $codes = [];
    $enabled = admin_mfa_enable(
        $db,
        $row,
        $secret,
        0,
        ['id' => $adminId, 'name' => $row['name'], 'username' => $row['username']],
        $codes
    );
    $check($enabled === true, 'enrolment must succeed');
    $check(count($codes) === 10, 'enrolment must return ten codes');
    $check(admin_mfa_backup_codes_remaining($db, $adminId) === 10, 'all ten codes must be stored');

    foreach ($codes as $code) {
        $check((bool) preg_match('/^[A-HJ-NP-Z2-9]{5}-[A-HJ-NP-Z2-9]{5}$/', $code), 'code format: ' . $code);
    }

    /* The database must hold hashes, not printable codes. */
    $stored = $db->query("SELECT code_hash FROM admin_mfa_backup_codes WHERE admin_id = " . $adminId)->fetchAll();
    $check(count($stored) === 10, 'ten hashes must be stored');
    foreach ($stored as $codeRow) {
        $hash = (string) $codeRow['code_hash'];
        $check(strlen($hash) >= 50, 'a code must be stored as a password hash');
        $check(in_array($hash, $codes, true) === false, 'a stored value must never be the plaintext code');
    }

    $first = $codes[0];
    $check(admin_mfa_verify_backup_code($db, $adminId, strtolower($first)) === true, 'a lowercase code must work');
    $check(admin_mfa_backup_codes_remaining($db, $adminId) === 9, 'using a code must consume it');
    $check(admin_mfa_verify_backup_code($db, $adminId, $first) === false, 'a used code must not work twice');
    $check(admin_mfa_backup_codes_remaining($db, $adminId) === 9, 'a rejected reuse must not consume another code');

    $row = $db->query("SELECT * FROM table_admin WHERE id = " . $adminId)->fetch();
    $usedBackup = null;
    $secondFactor = admin_mfa_verify_second_factor($db, $row, $codes[1], $usedBackup);
    $check($secondFactor['ok'] === true, 'a backup code must pass the MFA second factor');
    $check($usedBackup === true, 'the second factor must report that a backup code was used');
    if ($usedBackup) {
        admin_mfa_audit_backup_used($db, $row, 'sign-in');
    }
    $check(admin_mfa_backup_codes_remaining($db, $adminId) === 8, 'the second-factor code must be consumed');

    $afterStep = $db->query("SELECT mfa_last_step FROM table_admin WHERE id = " . $adminId)->fetchColumn();
    $check((int) $afterStep === 0, 'a backup code must not consume a TOTP time step');

    $audit = $db->prepare(
        "SELECT COUNT(*) FROM admin_audit WHERE action = 'auth.mfa_backup_code_used' AND entity_id = :id"
    );
    $audit->execute([':id' => $adminId]);
    $check((int) $audit->fetchColumn() === 1, 'using a backup code must be audited');

    $generated = $db->prepare(
        "SELECT COUNT(*) FROM admin_audit WHERE action = 'auth.mfa_backup_codes_generated' AND entity_id = :id"
    );
    $generated->execute([':id' => $adminId]);
    $check((int) $generated->fetchColumn() === 1, 'generating codes during enrolment must be audited');

    $old = $codes[2];
    $replacement = admin_mfa_generate_backup_codes($db, $adminId);
    $check(count($replacement) === 10, 'regeneration must produce ten codes');
    $check(admin_mfa_backup_codes_remaining($db, $adminId) === 10, 'regeneration must replace the old set');
    $check(admin_mfa_verify_backup_code($db, $adminId, $old) === false, 'an old code must stop working after regeneration');
    $check(admin_mfa_verify_backup_code($db, $adminId, $replacement[0]) === true, 'a replacement code must work');

    $db->rollBack();
} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    throw $e;
}

echo "OK: {$assertions} assertions; generation, hashing, one-time use and regeneration verified.\n";
