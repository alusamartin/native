<?php
/**
 * First-time authenticator enrollment during a super-admin sign-in.
 *
 * This page is only reachable with a pending password challenge. It does not
 * use the normal admin header because the session is not a full admin session
 * until the code below is confirmed.
 */
include '../includes/connect.php';

if (!empty($_SESSION['SESS_FIRST_NAME'])) {
    header('Location: security.php');
    exit;
}

$pending = admin_mfa_pending_admin($db);
if (!$pending) {
    $_SESSION['as_flash'] = [
        'type' => 'error',
        'message' => 'Your sign-in challenge expired. Please sign in again.',
    ];
    header('Location: sign-in.php');
    exit;
}

$row = $pending['row'];
$mode = (string) ($pending['pending']['mode'] ?? 'verify');
if ($mode !== 'setup') {
    header('Location: mfa-verify.php');
    exit;
}

if (empty($_SESSION['SESS_MFA_SETUP_SECRET'])) {
    $_SESSION['SESS_MFA_SETUP_SECRET'] = admin_mfa_generate_secret();
}
$secret = (string) $_SESSION['SESS_MFA_SETUP_SECRET'];
$error = '';
$backupCodes = [];
$wait = admin_mfa_throttle_wait($db, (int) $row['id']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Your session expired before the code was checked. Please try again.';
    } elseif ($wait > 0) {
        $minutes = max(1, (int) ceil($wait / 60));
        $error = 'Too many incorrect codes. Try again in ' . $minutes . ' minute' . ($minutes === 1 ? '' : 's') . '.';
    } else {
        $code = (string) ($_POST['code'] ?? '');
        if (!admin_mfa_verify_code($secret, $code, $step)) {
            admin_mfa_throttle_fail($db, (int) $row['id']);
            admin_mfa_audit_failure($db, $row, 'Wrong authenticator code during setup');
            $error = 'That code was not correct. Check the six digits in the app and try again.';
        } elseif (!admin_mfa_enable($db, $row, $secret, $step, [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'username' => (string) $row['username'],
        ], $backupCodes)) {
            $error = 'Two-step verification could not be saved. Ask an operator to check the audit settings.';
        } else {
            admin_mfa_throttle_clear($db, (int) $row['id']);
            admin_mfa_establish_session($db, $row);
            $_SESSION['SESS_MFA_BACKUP_CODES'] = $backupCodes;
            session_write_close();
            header('Location: security.php?enrolled=1&backup_codes=1');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Set up two-step verification | Church Admin</title>
<link href="css/bootstrap.min.css" rel="stylesheet" type="text/css">
<link href="css/style.css" rel="stylesheet" type="text/css">
<link href="css/admin-responsive.css?v=<?php echo (int) @filemtime(__DIR__ . '/css/admin-responsive.css'); ?>" rel="stylesheet" type="text/css">
<style>
  body { background: #f4f6f8; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; }
  .mfa-wrap { max-width: 560px; margin: 6vh auto; padding: 0 20px; }
  .mfa-card { background: #fff; border: 1px solid #e6e9ee; border-radius: 14px; padding: 28px; box-shadow: 0 10px 30px rgba(16,24,40,.06); }
  .mfa-kicker { color: #067647; font-size: 12px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; margin-bottom: 6px; }
  h1 { font-size: 21px; margin: 0 0 8px; color: #101828; }
  p { color: #475467; font-size: 14px; line-height: 1.65; margin: 0 0 14px; }
  .mfa-qr { width: 220px; height: 220px; margin: 18px auto 4px; padding: 10px; border: 1px solid #e4e7ec; border-radius: 12px; background: #fff; display: flex; align-items: center; justify-content: center; }
  .mfa-qr[hidden] { display: none; }
  .mfa-qr img, .mfa-qr canvas { display: block; max-width: 100%; height: auto; }
  .mfa-qr-help { text-align: center; font-size: 12.5px; color: #667085; margin: 0 0 10px; }
  .mfa-secret { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin: 14px 0; padding: 14px; border: 1px solid #e4e7ec; border-radius: 10px; background: #f9fafb; }
  .mfa-secret code { font-size: 18px; letter-spacing: .12em; color: #101828; word-break: break-all; background: transparent; padding: 0; }
  .mfa-uri { font-size: 12px; color: #667085; word-break: break-all; margin: 0 0 16px; }
  label { display: block; font-size: 13px; font-weight: 600; color: #344054; margin: 18px 0 6px; }
  input[type="text"] { width: 100%; padding: 12px 14px; border: 1px solid #d0d5dd; border-radius: 9px; font-size: 20px; letter-spacing: .28em; text-align: center; }
  input[type="text"]:focus { outline: 2px solid #0e7c7b; outline-offset: 1px; border-color: #0e7c7b; }
  .mfa-btn { width: 100%; margin-top: 16px; padding: 11px 16px; border: 0; border-radius: 9px; background: #0e7c7b; color: #fff; font-size: 14px; font-weight: 600; cursor: pointer; }
  .mfa-error { background: #fff4f4; border: 1px solid #f7c9c9; border-radius: 8px; padding: 11px 13px; margin: 0 0 16px; font-size: 13px; color: #912018; }
  .mfa-meta { color: #98a2b3; font-size: 12px; line-height: 1.6; margin-top: 18px; }
  .mfa-meta a { color: #0e7c7b; }
</style>
</head>
<body>
  <div class="mfa-wrap">
    <div class="mfa-card">
      <div class="mfa-kicker">Required for System Administrators</div>
      <h1>Set up two-step verification</h1>
      <p>
        <strong><?= e($row['name']) ?></strong>, add this account to an authenticator app
        (Google Authenticator, Microsoft Authenticator, 1Password, Authy, or similar).
        Scan the QR code if one is shown, enter the setup key manually, or open the setup link on the phone.
      </p>
      <div class="mfa-qr" id="mfa-qr" role="img"
           aria-label="QR code for setting up two-step verification for <?= e($row['name']) ?>"
           aria-describedby="mfa-qr-help" hidden></div>
      <p class="mfa-qr-help" id="mfa-qr-help">Scan the QR code with the authenticator app if one is shown.
        If scanning is unavailable, use the setup key below.</p>
      <div class="mfa-secret">
        <span style="font-size:12px;color:#667085;">Setup key</span>
        <code><?= e(admin_mfa_format_secret($secret)) ?></code>
      </div>
      <p class="mfa-uri">
        <a href="<?= e(admin_mfa_otpauth_uri((string) $row['username'], $secret)) ?>">Open in an authenticator app</a>
        &middot; manual entry: <?= e(admin_mfa_otpauth_uri((string) $row['username'], $secret)) ?>
      </p>
      <p>Then enter the six-digit code the app shows to finish signing in. The key is not shown again.</p>
      <?php if ($error !== ''): ?><div class="mfa-error" role="alert"><?= e($error) ?></div><?php endif; ?>
      <form method="post" action="mfa-setup.php">
        <?= csrf_field() ?>
        <label for="mfa-code">Authenticator code</label>
        <input type="text" id="mfa-code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
               autocomplete="one-time-code" placeholder="000000" required>
        <button type="submit" class="mfa-btn">Turn on and continue</button>
      </form>
      <p class="mfa-meta">
        If you lose the device, an operator can reset it on the server with
        <code>php database/reset-mfa.php <?= e($row['username']) ?></code>.
        <br><a href="sign-in.php?mfa_cancel=1">Use a different account</a>
      </p>
    </div>
  </div>
  <script src="js/qrcode.min.js"></script>
  <script>
    (function () {
      var target = document.getElementById('mfa-qr');
      if (!target || typeof QRCode === 'undefined') {
        return;
      }
      try {
        new QRCode(target, {
          text: <?= json_encode(admin_mfa_otpauth_uri((string) $row['username'], $secret), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
          width: 200,
          height: 200,
          correctLevel: QRCode.CorrectLevel.M
        });
        target.hidden = false;
      } catch (e) {
        target.hidden = true;
      }
    })();
  </script>
</body>
</html>
