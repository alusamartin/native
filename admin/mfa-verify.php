<?php
/**
 * Second step of an admin sign-in: the authenticator code or a backup code.
 *
 * The password step only leaves a short-lived pending challenge in the
 * session. No SESS_FIRST_NAME is set until this step passes, so an interrupted
 * sign-in holds none of the panel's rights.
 */
include '../includes/connect.php';

if (!empty($_SESSION['SESS_FIRST_NAME'])) {
    header('Location: index.php');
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
if ($mode === 'setup') {
    header('Location: mfa-setup.php');
    exit;
}

$error = '';
$wait = admin_mfa_throttle_wait($db, (int) $row['id']);
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Your session expired before the code was checked. Please try again.';
    } elseif ($wait > 0) {
        $minutes = max(1, (int) ceil($wait / 60));
        $error = 'Too many incorrect codes. Try again in ' . $minutes . ' minute' . ($minutes === 1 ? '' : 's') . '.';
    } else {
        $code = (string) ($_POST['code'] ?? '');
        $usedBackup = false;
        $result = admin_mfa_verify_second_factor($db, $row, $code, $usedBackup);
        if ($result['ok']) {
            if ($usedBackup) {
                admin_mfa_audit_backup_used($db, $row, 'sign-in');
            }
            admin_mfa_throttle_clear($db, (int) $row['id']);
            admin_mfa_establish_session($db, $row);
            session_write_close();
            header('Location: index.php');
            exit;
        }

        admin_mfa_throttle_fail($db, (int) $row['id']);
        admin_mfa_audit_failure(
            $db,
            $row,
            $result['reason'] === 'replay' ? 'Reused an authenticator code' : 'Wrong authenticator or backup code'
        );
        $attempts = admin_mfa_pending_increment();
        if ($attempts >= 5) {
            admin_mfa_pending_clear();
            $_SESSION['as_flash'] = [
                'type' => 'error',
                'message' => 'Too many incorrect verification codes. Please sign in again.',
            ];
            header('Location: sign-in.php');
            exit;
        }
        $error = $result['reason'] === 'replay'
            ? 'That code was already used. Wait for the next code in your authenticator app.'
            : 'That code was not correct. Enter the six-digit authenticator code or one of your backup codes.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Two-step verification | Church Admin</title>
<link href="css/bootstrap.min.css" rel="stylesheet" type="text/css">
<link href="css/style.css" rel="stylesheet" type="text/css">
<link href="css/admin-responsive.css?v=<?php echo (int) @filemtime(__DIR__ . '/css/admin-responsive.css'); ?>" rel="stylesheet" type="text/css">
<style>
  body { background: #f4f6f8; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; }
  .mfa-wrap { max-width: 460px; margin: 9vh auto; padding: 0 20px; }
  .mfa-card { background: #fff; border: 1px solid #e6e9ee; border-radius: 14px; padding: 28px; box-shadow: 0 10px 30px rgba(16,24,40,.06); }
  .mfa-icon { width: 46px; height: 46px; border-radius: 12px; background: #ecfdf5; color: #067647; display: flex; align-items: center; justify-content: center; font-size: 22px; margin-bottom: 16px; }
  h1 { font-size: 21px; margin: 0 0 8px; color: #101828; }
  p { color: #475467; font-size: 14px; line-height: 1.65; margin: 0 0 14px; }
  label { display: block; font-size: 13px; font-weight: 600; color: #344054; margin: 18px 0 6px; }
  input[type="text"] { width: 100%; padding: 12px 14px; border: 1px solid #d0d5dd; border-radius: 9px; font-size: 20px; letter-spacing: .28em; text-align: center; }
  input[type="text"]:focus { outline: 2px solid #0e7c7b; outline-offset: 1px; border-color: #0e7c7b; }
  .mfa-btn { width: 100%; margin-top: 16px; padding: 11px 16px; border: 0; border-radius: 9px; background: #0e7c7b; color: #fff; font-size: 14px; font-weight: 600; cursor: pointer; }
  .mfa-error { background: #fff4f4; border: 1px solid #f7c9c9; border-radius: 8px; padding: 11px 13px; margin: 0 0 16px; font-size: 13px; color: #912018; }
  .mfa-meta { color: #98a2b3; font-size: 12px; line-height: 1.6; margin-top: 18px; text-align: center; }
  .mfa-meta a { color: #0e7c7b; }
</style>
</head>
<body>
  <div class="mfa-wrap">
    <div class="mfa-card">
      <div class="mfa-icon">&#128274;</div>
      <h1>Two-step verification</h1>
      <p>Enter the six-digit code from the authenticator app for <strong><?= e($row['name']) ?></strong>, or use one of your one-time backup codes.</p>
      <?php if ($error !== ''): ?><div class="mfa-error" role="alert"><?= e($error) ?></div><?php endif; ?>
      <form method="post" action="mfa-verify.php">
        <?= csrf_field() ?>
        <label for="mfa-code">Authenticator or backup code</label>
        <input type="text" id="mfa-code" name="code" inputmode="text" maxlength="20"
               autocomplete="one-time-code" placeholder="000000 or ABCDE-FGHIJ" required autofocus>
        <button type="submit" class="mfa-btn">Verify and continue</button>
      </form>
      <p class="mfa-meta">
        Lost the device? Use a backup code above. If you have none left, an operator can run
        <code>php database/reset-mfa.php <?= e($row['username']) ?></code> on the server.
        <br><a href="sign-in.php?mfa_cancel=1">Use a different account</a>
      </p>
    </div>
  </div>
</body>
</html>
