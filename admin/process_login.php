<?php
/**
 * Admin Login Handler
 *
 * Verifies credentials with bcrypt and reports failures back to the sign-in
 * form using post/redirect/get, so the browser keeps the username and the
 * message survives a reload.
 *
 * The throttle counts two things: the username being tried (tight) and the
 * client address (loose). Locking an address down hard would let any visitor
 * lock the whole church office out of the panel, so the address limit only
 * exists to slow down a script spraying many usernames.
 */
include '../includes/connect.php';

/* -------------------------------------------------------------------------
 * Login throttle
 * Five failed attempts on one username within 15 minutes locks that username
 * for 10 minutes. Twenty-five failures from one address locks that address.
 * Counters live in `login_attempts` so they survive session resets and fresh
 * browsers.
 * ---------------------------------------------------------------------- */
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_IP_MAX_ATTEMPTS', 25);
define('LOGIN_WINDOW_SECONDS', 15 * 60);
define('LOGIN_LOCK_SECONDS', 10 * 60);

/**
 * Make sure the counter table exists (created once, then reused).
 */
function login_throttle_table(PDO $db)
{
    static $ready = false;
    if ($ready) {
        return;
    }
    if (!db_runtime_schema_allowed()) {
        // The runtime account has no CREATE privilege; the migration command
        // creates this table. The table is expected to already exist.
        $ready = true;
        return;
    }
    $db->exec("CREATE TABLE IF NOT EXISTS login_attempts (
        identifier VARCHAR(80) NOT NULL,
        attempts INT NOT NULL DEFAULT 0,
        window_started INT NOT NULL DEFAULT 0,
        locked_until INT NOT NULL DEFAULT 0,
        PRIMARY KEY (identifier)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // Housekeeping: drop counters that have been idle for a day.
    $db->prepare("DELETE FROM login_attempts WHERE window_started < :cutoff")
       ->execute([':cutoff' => time() - 86400]);
    $ready = true;
}

/**
 * One key per username and one per address, each carrying its own limit.
 *
 * @return array<int, array{key: string, max: int}>
 */
function login_throttle_keys($username)
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    return [
        ['key' => 'user:' . sha1(strtolower(trim((string) $username))), 'max' => LOGIN_MAX_ATTEMPTS],
        ['key' => 'ip:' . sha1($ip), 'max' => LOGIN_IP_MAX_ATTEMPTS],
    ];
}

/**
 * Seconds left on an active lock, or 0 when the visitor may try again.
 *
 * @param array<int, array{key: string, max: int}> $keys
 */
function login_throttle_wait(PDO $db, array $keys)
{
    try {
        login_throttle_table($db);
        $now = time();
        $wait = 0;
        $find = $db->prepare("SELECT locked_until FROM login_attempts WHERE identifier = :id");
        $drop = $db->prepare("DELETE FROM login_attempts WHERE identifier = :id");

        foreach ($keys as $entry) {
            $find->execute([':id' => $entry['key']]);
            $lockedUntil = (int) $find->fetchColumn();
            if ($lockedUntil > $now) {
                $wait = max($wait, $lockedUntil - $now);
            } elseif ($lockedUntil > 0) {
                // The lock has expired: start the visitor with a clean slate.
                $drop->execute([':id' => $entry['key']]);
            }
        }
        return $wait;
    } catch (Exception $e) {
        // Losing the throttle must not turn a sign-in attempt into a stack
        // trace. Log it so the degraded protection does not go unnoticed.
        error_log('[admin login] throttle read failed: ' . $e->getMessage());
        return 0;
    }
}

/**
 * Record one failed attempt against every key and lock the ones at their limit.
 *
 * The counter is advanced inside a single upsert rather than read-then-write:
 * parallel attempts would otherwise all read the same old count and slip past
 * the limit together. None of the three assignments reads a column another one
 * rewrites, so the statement does not depend on evaluation order.
 *
 * @param array<int, array{key: string, max: int}> $keys
 */
function login_throttle_fail(PDO $db, array $keys)
{
    try {
        login_throttle_table($db);
        $now = time();
        $upsert = $db->prepare(
            "INSERT INTO login_attempts (identifier, attempts, window_started, locked_until)
             VALUES (?, 1, ?, 0)
             ON DUPLICATE KEY UPDATE
               locked_until   = IF(IF(? - window_started >= ?, 1, attempts + 1) >= ?, ? + ?, 0),
               attempts       = IF(? - window_started >= ?, 1, attempts + 1),
               window_started = IF(? - window_started >= ?, ?, window_started)"
        );

        foreach ($keys as $entry) {
            $upsert->execute([
                $entry['key'],
                $now,
                $now, LOGIN_WINDOW_SECONDS,
                $entry['max'],
                $now, LOGIN_LOCK_SECONDS,
                $now, LOGIN_WINDOW_SECONDS,
                $now, LOGIN_WINDOW_SECONDS, $now,
            ]);
        }
    } catch (Exception $e) {
        // As above: log rather than break, but do not fail silently.
        error_log('[admin login] throttle write failed: ' . $e->getMessage());
    }
}

/**
 * Forget the counters after a successful sign-in.
 *
 * @param array<int, array{key: string, max: int}> $keys
 */
function login_throttle_clear(PDO $db, array $keys)
{
    try {
        login_throttle_table($db);
        $drop = $db->prepare("DELETE FROM login_attempts WHERE identifier = :id");
        foreach ($keys as $entry) {
            $drop->execute([':id' => $entry['key']]);
        }
    } catch (Exception $e) {
        error_log('[admin login] throttle clear failed: ' . $e->getMessage());
    }
}

/**
 * A hash to burn the same time on as a real comparison, so a username that
 * does not exist cannot be told apart from a wrong password by the clock.
 */
function login_decoy_hash()
{
    static $hash = null;
    if ($hash === null) {
        $hash = password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT);
    }
    return $hash;
}

/**
 * Send the visitor back to the form with a message to show.
 */
function login_reject($message, $username = '')
{
    $_SESSION['as_flash'] = ['type' => 'error', 'message' => (string) $message];
    $_SESSION['as_sign_in_username'] = (string) $username;
    header('Location: sign-in.php');
    exit;
}

if (!empty($_SESSION['SESS_FIRST_NAME'])) {
    header('Location: index.php');
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: sign-in.php');
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    login_reject('Your session expired before you signed in. Please try again.');
}

$login = trim((string) ($_POST['username'] ?? ''));
// Never trim the password: it may legitimately begin or end with a space, and
// trimming here would silently make it impossible to sign in with.
$password = (string) ($_POST['password'] ?? '');

if ($login === '' || $password === '') {
    login_reject('Please enter both your username and password.', $login);
}

// Refuse the attempt while this username or address is locked out.
$throttleKeys = login_throttle_keys($login);
$wait = login_throttle_wait($db, $throttleKeys);
if ($wait > 0) {
    $minutes = max(1, (int) ceil($wait / 60));
    login_reject(
        'Too many failed sign-in attempts. Please try again in '
        . $minutes . ' minute' . ($minutes === 1 ? '' : 's') . '.',
        $login
    );
}

try {
    $qry = $db->prepare(
        "SELECT a.*, r.slug AS role_slug, r.name AS role_name
         FROM table_admin a LEFT JOIN roles r ON r.id = a.role_id
         WHERE a.username = :username LIMIT 1"
    );
    $qry->execute([':username' => $login]);
    $result = $qry->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log('[admin login] credential lookup failed: ' . $e->getMessage());
    login_reject('We could not reach the office system just now. Please try again in a moment.', $login);
}

$stored = $result ? (string) $result['password'] : '';
if ($result && $stored !== '') {
    $ok = verify_password($password, $stored);
} else {
    // Unknown username, or an account with no password set: spend the same
    // time here so the answer is identical either way.
    verify_password($password, login_decoy_hash());
    $ok = false;
}

if ($ok) {
    // Same message for a deactivated account as for a wrong password, so a
    // correct password never confirms that an account exists but is off.
    $active = !array_key_exists('is_active', $result) || (int) $result['is_active'] === 1;
    if (!$active) {
        error_log('[admin login] rejected deactivated account id=' . (int) $result['id']);
        login_throttle_fail($db, $throttleKeys);
        login_reject('Invalid username or password. Please try again.', $login);
    }

    login_throttle_clear($db, $throttleKeys);

    // Bring the stored hash up to date when the cost has changed since it
    // was written, so old accounts are not left on a weaker setting.
    if (password_needs_rehash($stored, PASSWORD_DEFAULT)) {
        try {
            $db->prepare("UPDATE table_admin SET password = :password WHERE id = :id")
               ->execute([':password' => hash_password($password), ':id' => (int) $result['id']]);
        } catch (Exception $e) {
            error_log('[admin login] rehash failed: ' . $e->getMessage());
        }
    }

    /* A super admin always needs the authenticator step. Anyone who has
     * enrolled uses it too, even after being moved to another role. A super
     * who has not enrolled yet finishes setup before the session exists. */
    if (admin_mfa_required_for_sign_in($result)) {
        $mode = admin_mfa_is_enrolled($result) ? 'verify' : 'setup';
        admin_mfa_pending_start($result, $mode);
        session_write_close();
        header('location: ' . ($mode === 'setup' ? 'mfa-setup.php' : 'mfa-verify.php'));
        exit;
    }

    admin_mfa_establish_session($db, $result);
    session_write_close();
    header("location: index.php");
    exit;
}

login_throttle_fail($db, $throttleKeys);
login_reject('Invalid username or password. Please try again.', $login);
