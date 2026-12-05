<?php
/**
 * Church Management System - Database Connection
 * PDO-based with security helpers
 */
// 127.0.0.1 skips the IPv6/name-resolution fallback: "localhost" costs
// roughly two seconds per new connection on this host, 127.0.0.1 takes ms.
// The runtime account is deliberately not root and has no schema DDL rights.
$db_config = require __DIR__ . '/db-config.php';
require_once __DIR__ . '/db-runtime.php';
$db_host = (string) ($db_config['host'] ?? '127.0.0.1');
$db_user = (string) ($db_config['user'] ?? 'hillsoft_app');
$db_pass = (string) ($db_config['password'] ?? '');
$db_database = (string) ($db_config['database'] ?? 'hillsoft_real');

// The church is in Kenya; keep PHP and MySQL agreed on "today".
date_default_timezone_set('Africa/Nairobi');

require_once __DIR__ . '/site-url.php';

// PDO Connection (single source of truth)
// Start session early before any output, with a hardened cookie.
if (session_status() === PHP_SESSION_NONE) {
    $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Query timing for the three newsletter admin pages.
 *
 * The admin access check and the schema repair run before the page itself,
 * so timing starts at the PDO connection rather than in the page body. A
 * prepared statement is timed when it executes; PDO::query() is timed as a
 * whole, with the statement's own execute skipped so one call counts once.
 */
class AdminQueryProfile
{
    public static $enabled = false;
    public static $suppress = false;
    public static $count = 0;
    public static $seconds = 0.0;
    public static $slowestSql = '';
    public static $slowestSeconds = 0.0;

    public static function record($sql, $seconds)
    {
        $sql = trim((string) $sql);
        if ($sql === '') {
            return;
        }
        self::$count++;
        self::$seconds += max(0.0, (float) $seconds);
        if ((float) $seconds > self::$slowestSeconds) {
            self::$slowestSeconds = (float) $seconds;
            self::$slowestSql = preg_replace('/\s+/', ' ', $sql);
        }
    }
}

class AdminQueryProfileStatement extends PDOStatement
{
    public function execute($params = null)
    {
        if (!AdminQueryProfile::$enabled || AdminQueryProfile::$suppress) {
            return parent::execute($params);
        }
        $start = microtime(true);
        try {
            return parent::execute($params);
        } finally {
            AdminQueryProfile::record($this->queryString, microtime(true) - $start);
        }
    }
}

class AdminQueryProfilePDO extends PDO
{
    public function __construct($dsn, $username = null, $password = null, $options = null)
    {
        parent::__construct($dsn, $username, $password, $options);
        $this->setAttribute(PDO::ATTR_STATEMENT_CLASS, ['AdminQueryProfileStatement']);
    }

    public function query($statement, $mode = null, ...$args)
    {
        if (!AdminQueryProfile::$enabled) {
            return func_num_args() > 1
                ? parent::query($statement, $mode, ...$args)
                : parent::query($statement);
        }
        $start = microtime(true);
        AdminQueryProfile::$suppress = true;
        try {
            return func_num_args() > 1
                ? parent::query($statement, $mode, ...$args)
                : parent::query($statement);
        } finally {
            AdminQueryProfile::$suppress = false;
            AdminQueryProfile::record($statement, microtime(true) - $start);
        }
    }

    public function exec($statement)
    {
        if (!AdminQueryProfile::$enabled) {
            return parent::exec($statement);
        }
        $start = microtime(true);
        try {
            return parent::exec($statement);
        } finally {
            AdminQueryProfile::record($statement, microtime(true) - $start);
        }
    }
}

/**
 * A short, quiet report of the database work behind one admin page.
 * Includes the access check, schema repair and the page's own queries.
 */
function admin_query_profile_report()
{
    if (!AdminQueryProfile::$enabled) {
        return '';
    }
    $count = (int) AdminQueryProfile::$count;
    $totalMs = (float) AdminQueryProfile::$seconds * 1000;
    $slowMs = (float) AdminQueryProfile::$slowestSeconds * 1000;
    $slowSql = trim((string) AdminQueryProfile::$slowestSql);
    if (strlen($slowSql) > 600) {
        $slowSql = substr($slowSql, 0, 597) . '...';
    }
    $slowHtml = htmlspecialchars($slowSql, ENT_QUOTES, 'UTF-8');
    return '<details class="as-card" style="margin-top:18px;">'
        . '<summary style="cursor:pointer;padding:14px 18px;font-weight:600;color:#344054;">'
        . 'Database work — ' . $count . ' ' . ($count === 1 ? 'query' : 'queries')
        . ', ' . number_format($totalMs, 1) . ' ms'
        . '</summary>'
        . '<div class="as-card-body" style="padding-top:0;">'
        . '<p class="as-hint" style="margin:0 0 10px;">'
        . 'Slowest query: ' . number_format($slowMs, 1) . ' ms'
        . ' · includes the admin access check and schema repair.'
        . '</p>'
        . ($slowSql !== '' ? '<pre style="white-space:pre-wrap;word-break:break-word;margin:0;border:1px solid #e3e6ef;border-radius:10px;padding:12px;background:#fafbff;color:#344054;font-size:12px;line-height:1.5;">' . $slowHtml . '</pre>' : '')
        . '</div></details>';
}

$requestScript = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$profileAdminPages = strpos($requestScript, '/admin/') !== false
    && in_array(basename($requestScript), ['manage-subscribers.php', 'newsletter.php', 'newsletter-history.php'], true);

if ($profileAdminPages) {
    AdminQueryProfile::$enabled = true;
    $db = new AdminQueryProfilePDO("mysql:host=$db_host;dbname=$db_database;charset=utf8mb4", $db_user, $db_pass);
} else {
    $db = new PDO("mysql:host=$db_host;dbname=$db_database;charset=utf8mb4", $db_user, $db_pass);
}
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$db->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
try {
    $db->exec("SET time_zone = '+03:00'");
} catch (Exception $e) {
    // Shared hosts occasionally restrict this; PHP's timezone still applies.
}

/**
 * Sensible security headers for both the public site and the admin panel.
 * The CSP is skipped in /admin/ because CKEditor and the legacy admin UI
 * load assets from several third-party hosts.
 */
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    if (strpos($scriptName, '/admin/') === false) {
        header("Content-Security-Policy: default-src 'self'; base-uri 'self'; object-src 'none'; form-action 'self'; frame-ancestors 'self'; img-src 'self' data: https:; media-src 'self' https:; frame-src 'self' https:; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net; font-src 'self' data: https://fonts.gstatic.com; connect-src 'self'");
    }

    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

/**
 * Generate a CSRF token and store it in the session.
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify a CSRF token from a form. Returns true if valid, false otherwise.
 */
function verify_csrf_token($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Output a hidden CSRF token field for forms.
 */
function csrf_field() {
    $token = generate_csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Escape output for HTML context.
 */
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Resolve a stored image filename to a URL that actually exists.
 *
 * Rows hold a bare filename. New uploads land in uploads/ with an efac_ name,
 * while the demo rows shipped with the site still reference files that live in
 * images/. Trying both means those rows keep their real picture instead of
 * requesting a 404, and $fallback covers anything that is genuinely gone.
 */
function asset_versioned($url) {
    $url = trim((string) $url);
    if ($url === '' || strpos($url, 'data:') === 0 || preg_match('#^(https?:)?//#i', $url)) {
        return $url;
    }
    $clean = strtok($url, '?');
    $relative = ltrim(str_replace('\\', '/', $clean), '/');
    if ($relative === '' || strpos($relative, '..') !== false) {
        return $url;
    }
    $path = dirname(__DIR__) . '/' . $relative;
    if (!is_file($path)) {
        return $url;
    }
    return $clean . '?v=' . filemtime($path);
}

function media_url($file, $fallback = 'images/photos/blog-fallback.jpg') {
    $file = trim((string) $file);
    if ($file !== '') {
        $relative = str_replace('\\', '/', ltrim($file, '/'));
        if (strpos($relative, '/') !== false && is_file(dirname(__DIR__) . '/' . $relative)) {
            return asset_versioned($relative);
        }
        $name = basename($relative);
        foreach (['uploads/', 'images/'] as $dir) {
            if (is_file(dirname(__DIR__) . '/' . $dir . $name)) {
                return asset_versioned($dir . $name);
            }
        }
    }
    return asset_versioned($fallback);
}

/**
 * media_url() for pages served from /admin/.
 *
 * media_url() answers with a site-root-relative path (images/..., uploads/...),
 * which is correct for a page at the site root but wrong one folder down in
 * /admin/ — there the browser resolves it against /admin/ and asks for
 * /admin/images/..., i.e. a 404. Relative results therefore get the "../"
 * prefix back; absolute and data: URIs are already portable and pass through.
 */
function admin_media_url($file, $fallback = 'images/photos/blog-fallback.jpg')
{
    $url = media_url($file, $fallback);
    if ($url === '' || preg_match('#^(https?:)?//|^data:#i', $url)) {
        return $url;
    }
    return '../' . ltrim($url, '/');
}

/**
 * Application Helper Class
 */
class App
{
    public static function message($type, $message, $code = '')
    {
        $escapedMessage = e($message);
        $escapedCode = e($code);
        if ($type == 'error') {
            return '<div class="alert alert-danger alert-dismissable" role="alert" aria-live="assertive" aria-atomic="true">
                <button aria-label="Dismiss message" data-dismiss="alert" class="close" type="button">&times;</button>
                ' . $escapedMessage . ' <a class="alert-link" href="#">' . $escapedCode . '</a>.
            </div>';
        } else {
            return '<div class="alert alert-success alert-dismissable" role="status" aria-live="polite" aria-atomic="true">
                <button aria-label="Dismiss message" data-dismiss="alert" class="close" type="button">&times;</button>
                ' . $escapedMessage . ' <a class="alert-link" href="#">' . $escapedCode . '</a>.
            </div>';
        }
    }
}

/**
 * Get a value from $_GET safely.
 */
function get($val)
{
    return isset($_GET[$val]) ? $_GET[$val] : '';
}

/**
 * Get a value from $_POST safely.
 */
function post($val)
{
    return isset($_POST[$val]) ? $_POST[$val] : '';
}

/**
 * Hash a password using bcrypt.
 */
function hash_password($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Verify a password against a hash.
 */
function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Roles and rights.
 *
 * Any request whose script sits directly in /admin/ passes through one gate,
 * so pages and handlers added later are private by default. Public admin
 * scripts (sign in, log out) are exempted inside admin_guard_request().
 */
require_once __DIR__ . '/billing-state.php';
require_once __DIR__ . '/admin-auth.php';
if (PHP_SAPI !== 'cli' && isset($db) && $db instanceof PDO) {
    admin_guard_request($db);
}
