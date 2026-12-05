<?php
/**
 * Simple per-IP throttle for public lookups (e.g. giving records).
 *
 * Mirrors the admin login throttle: repeated lookups from one IP address are
 * counted in `lookup_attempts`; once the limit is reached the IP is refused
 * for a cooling-off period. Counters survive session resets.
 */
require_once __DIR__ . '/db-runtime.php';

if (!defined('LOOKUP_MAX_ATTEMPTS')) {
    define('LOOKUP_MAX_ATTEMPTS', 10);
    define('LOOKUP_WINDOW_SECONDS', 10 * 60);
    define('LOOKUP_LOCK_SECONDS', 10 * 60);
}

/** Create the counter table once per request, then reuse it. */
function lookup_throttle_table(PDO $db)
{
    static $ready = false;
    if ($ready) {
        return;
    }
    if (!db_runtime_schema_allowed()) {
        // The runtime account has no CREATE privilege; migration owns this.
        $ready = true;
        return;
    }
    $db->exec("CREATE TABLE IF NOT EXISTS lookup_attempts (
        identifier VARCHAR(80) NOT NULL,
        attempts INT NOT NULL DEFAULT 0,
        window_started INT NOT NULL DEFAULT 0,
        locked_until INT NOT NULL DEFAULT 0,
        PRIMARY KEY (identifier)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
    $db->prepare("DELETE FROM lookup_attempts WHERE window_started < :cutoff")
       ->execute([':cutoff' => time() - 86400]);
    $ready = true;
}

/** Counter key for this visitor and this feature. */
function lookup_throttle_key($scope = 'giving')
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    return $scope . ':' . sha1($ip);
}

/** Seconds left on an active lock, or 0 when the visitor may look up again. */
function lookup_throttle_wait(PDO $db, $key)
{
    lookup_throttle_table($db);
    $now = time();
    $find = $db->prepare("SELECT locked_until FROM lookup_attempts WHERE identifier = :id");
    $find->execute([':id' => $key]);
    $lockedUntil = (int) $find->fetchColumn();

    if ($lockedUntil > $now) {
        return $lockedUntil - $now;
    }
    if ($lockedUntil > 0) {
        // The lock has expired: start with a clean slate.
        $db->prepare("DELETE FROM lookup_attempts WHERE identifier = :id")->execute([':id' => $key]);
    }
    return 0;
}

/** Count one lookup and lock the visitor out when the limit is reached. */
function lookup_throttle_hit(PDO $db, $key)
{
    lookup_throttle_table($db);
    $now = time();
    $find = $db->prepare("SELECT attempts, window_started FROM lookup_attempts WHERE identifier = :id");
    $find->execute([':id' => $key]);
    $row = $find->fetch(PDO::FETCH_ASSOC);

    if (!$row || ($now - (int) $row['window_started']) > LOOKUP_WINDOW_SECONDS) {
        $attempts = 1;
        $started = $now;
    } else {
        $attempts = (int) $row['attempts'] + 1;
        $started = (int) $row['window_started'];
    }

    $locked = $attempts >= LOOKUP_MAX_ATTEMPTS ? $now + LOOKUP_LOCK_SECONDS : 0;
    $db->prepare("REPLACE INTO lookup_attempts (identifier, attempts, window_started, locked_until)
                  VALUES (:id, :attempts, :started, :locked)")
       ->execute([
           ':id' => $key,
           ':attempts' => $attempts,
           ':started' => $started,
           ':locked' => $locked,
       ]);
}
