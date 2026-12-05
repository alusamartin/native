<?php
/**
 * Admin Save Settings Handler
 * CSRF-protected, uses PDO exclusively.
 */
include '../includes/connect.php';
session_start();
if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: sign-in.php");
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location:settings.php?failed=csrf");
    exit;
}

$site_name        = trim($_POST['site_name'] ?? '');
$site_title       = trim($_POST['site_title'] ?? '');
$site_url         = trim($_POST['site_url'] ?? '');
$smtp_host        = trim($_POST['smtp_host'] ?? '');
$smtp_port        = (int) ($_POST['smtp_port'] ?? 587);
$smtp_username    = trim($_POST['smtp_username'] ?? '');
$smtp_password    = (string) ($_POST['smtp_password'] ?? '');
$smtp_password_clear = !empty($_POST['smtp_password_clear']);
$smtp_secure      = strtolower(trim($_POST['smtp_secure'] ?? 'tls'));
if ($smtp_port < 1 || $smtp_port > 65535) {
    $smtp_port = 587;
}
if (!in_array($smtp_secure, ['tls', 'ssl', ''], true)) {
    $smtp_secure = 'tls';
}
$email            = trim($_POST['email'] ?? '');
$site_desc        = trim($_POST['site_desc'] ?? '');
$site_keyword     = trim($_POST['site_keyword'] ?? '');
$google_code      = trim($_POST['google_code'] ?? '');
$street           = trim($_POST['street'] ?? '');
$city             = trim($_POST['city'] ?? '');
$country          = trim($_POST['country'] ?? '');
$phone            = trim($_POST['phone'] ?? '');
$till_number      = trim($_POST['till_number'] ?? '');
$paybill          = trim($_POST['paybill'] ?? '');
$paybill_account  = trim($_POST['paybill_account'] ?? '');
$target_amount    = trim($_POST['target_amount'] ?? '');
$collected_amount = trim($_POST['collected_amount'] ?? '');
$target_date      = trim($_POST['target_date'] ?? '');
$theme            = trim($_POST['theme'] ?? 'classic');
$youtube_channel  = trim($_POST['youtube_channel'] ?? '');
$livestream_url   = trim($_POST['livestream_url'] ?? '');
$livestream_embed = trim($_POST['livestream_embed'] ?? '');
$livestream_active = !empty($_POST['livestream_active']) ? '1' : '0';
$podcast_cover = trim($_POST['podcast_cover'] ?? '');
$allowedThemes = ['classic', 'modern', 'elegant', 'vibrant', 'minimal'];
if (!in_array($theme, $allowedThemes)) {
    $theme = 'classic';
}

// Ensure optional columns exist (theme + livestream/media)
try {
    $cols = [];
    foreach ($db->query("SHOW COLUMNS FROM settings")->fetchAll(PDO::FETCH_ASSOC) as $c) { $cols[] = $c['Field']; }
    $need = [
        'theme' => "VARCHAR(50) NOT NULL DEFAULT 'classic'",
        'youtube_channel' => "VARCHAR(200) NOT NULL DEFAULT ''",
        'livestream_url' => "VARCHAR(500) NOT NULL DEFAULT ''",
        'livestream_embed' => "TEXT NOT NULL",
        'livestream_active' => "TINYINT(1) NOT NULL DEFAULT 0",
        'podcast_cover' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'service_times_text' => "VARCHAR(500) NOT NULL DEFAULT ''",
        'site_url' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'smtp_host' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'smtp_port' => "SMALLINT UNSIGNED NOT NULL DEFAULT 587",
        'smtp_username' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'smtp_password' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'smtp_secure' => "VARCHAR(10) NOT NULL DEFAULT 'tls'",
    ];
    foreach ($need as $col => $def) {
        if (!in_array($col, $cols)) { try { $db->exec("ALTER TABLE settings ADD COLUMN $col $def"); } catch (Exception $e2) {} }
    }
} catch (Exception $e) {
    // Column may already exist or no permission - continue
    $theme = null;
}

// A blank password field keeps the saved secret: the settings page never
// prints it back, so an unchanged form must not erase it. The explicit
// Remove the saved password box is the only way to clear it, for a server
// that needs no login. A newly typed password wins over that box.
if ($smtp_password === '' && !$smtp_password_clear) {
    try {
        $currentPassword = $db->query("SELECT smtp_password FROM settings WHERE id=1")->fetchColumn();
        if (is_string($currentPassword)) {
            $smtp_password = $currentPassword;
        }
    } catch (Exception $e) {}
}

$updateFields = [
    'site_name'=>$site_name, 'site_title'=>$site_title, 'email'=>$email,
    'site_desc'=>$site_desc, 'site_keyword'=>$site_keyword, 'google_code'=>$google_code,
    'street'=>$street, 'city'=>$city, 'country'=>$country, 'phone'=>$phone,
    'till_number'=>$till_number, 'paybill'=>$paybill,
    'paybill_account'=>$paybill_account, 'target_amount'=>$target_amount,
    'collected_amount'=>$collected_amount, 'target_date'=>$target_date,
    'site_url'=>$site_url,
    'smtp_host'=>$smtp_host, 'smtp_port'=>$smtp_port,
    'smtp_username'=>$smtp_username, 'smtp_password'=>$smtp_password,
    'smtp_secure'=>$smtp_secure,
];

if ($theme !== null) {
    $updateFields['theme'] = $theme;
}
foreach (['youtube_channel' => $youtube_channel, 'livestream_url' => $livestream_url, 'livestream_embed' => $livestream_embed, 'livestream_active' => $livestream_active, 'podcast_cover' => $podcast_cover] as $k => $v) {
    $updateFields[$k] = $v;
}

// Only update columns that actually exist (fresh installs may lack new cols)
try {
    $existing = [];
    foreach ($db->query("SHOW COLUMNS FROM settings")->fetchAll(PDO::FETCH_ASSOC) as $c) { $existing[] = $c['Field']; }
    $updateFields = array_filter($updateFields, function ($k) use ($existing) { return in_array($k, $existing); }, ARRAY_FILTER_USE_KEY);
} catch (Exception $e) {}

$setParts = [];
$params = [];
foreach ($updateFields as $field => $value) {
    $setParts[] = "$field = :$field";
    $params[":$field"] = $value;
}

$q = $db->prepare("UPDATE settings SET " . implode(', ', $setParts) . " WHERE id=1");
$q->execute($params);

header("location:settings.php?success=true");
exit;
