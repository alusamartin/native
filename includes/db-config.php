<?php
/**
 * Runtime database account.
 *
 * This account has DML rights on the application tables and SELECT/INSERT on
 * admin_audit only. Schema changes, trigger creation and account provisioning
 * run through database/migrate.php with DB_MIGRATOR_USER/DB_MIGRATOR_PASSWORD.
 */
if (!defined('DB_RUNTIME_SCHEMA')) {
    define('DB_RUNTIME_SCHEMA', false);
}

return [
    'host' => getenv('DB_HOST') ?: '127.0.0.1',
    'database' => getenv('DB_NAME') ?: 'hillsoft_real',
    'user' => getenv('DB_USER') ?: 'hillsoft_app',
    'password' => getenv('DB_PASS') ?: '0b1007ded8e2b4c438f7242cfba597b2edfe46c865285c5c',
];
