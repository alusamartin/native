<?php
/**
 * Admin Sign-In Page
 *
 * Failures come back here by post/redirect/get: the message is in the session
 * flash and the username is put back in the field, so a wrong password never
 * means retyping both. The token in the form is the session's CSRF token.
 */
include '../includes/connect.php';
if (isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: index.php");
    exit;
}

if (isset($_GET['mfa_cancel'])) {
    admin_mfa_pending_clear();
    $_SESSION['as_flash'] = [
        'type' => 'error',
        'message' => 'Two-step verification was cancelled. Sign in again when you are ready.',
    ];
}

$flash = $_SESSION['as_flash'] ?? null;
unset($_SESSION['as_flash']);

$prefill = (string) ($_SESSION['as_sign_in_username'] ?? '');
unset($_SESSION['as_sign_in_username']);

// The guard sends people here when their account was removed while their
// session was still open. Say so, rather than showing a silent empty form.
if (isset($_GET['removed'])) {
    $flash = [
        'type' => 'error',
        'message' => 'That account is no longer on the panel. Ask a System Administrator to give you a new one.',
    ];
}

if (isset($_GET['disabled'])) {
    $flash = [
        'type' => 'error',
        'message' => 'This account has been switched off. Ask a System Administrator to turn it back on.',
    ];
}

if (isset($_GET['revoked'])) {
    $flash = [
        'type' => 'error',
        'message' => 'Your role or account changed, so this session was signed out. Sign in again to continue.',
    ];
}

// csrf_field() below generates the token if the session does not have one yet.
?>
<!DOCTYPE HTML>
<html lang="en">
<head>
<title>Church Admin | Sign In</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<script type="application/x-javascript"> addEventListener("load", function() { setTimeout(hideURLbar, 0); }, false); function hideURLbar(){ window.scrollTo(0,1); } </script>
<link href="css/bootstrap.min.css" rel='stylesheet' type='text/css' />
<link href="css/style.css" rel='stylesheet' type='text/css' />
<link href="css/admin-responsive.css?v=<?php echo (int) @filemtime(__DIR__ . '/css/admin-responsive.css'); ?>" rel='stylesheet' type='text/css' />
<link href="css/font-awesome.css" rel="stylesheet">
<link rel="stylesheet" href="css/icon-font.min.css" type='text/css' />
<script src="js/Chart.js"></script>
<link href="css/animate.css" rel="stylesheet" type="text/css" media="all">
<script src="js/wow.min.js"></script>
<script> new WOW().init(); </script>
<link href='//fonts.googleapis.com/css?family=Cabin:400,400italic,500,500italic,600,600italic,700,700italic' rel='stylesheet' type='text/css'>
<script src="js/jquery-1.10.2.min.js"></script>
<style>
  .sign-in-alert {
    display: flex; gap: 8px; align-items: flex-start;
    background: #fff4f4; border: 1px solid #f7c9c9; border-radius: 8px;
    padding: 11px 13px; margin: 0 0 16px; font-size: 13px; line-height: 1.55; color: #912018;
  }
  .sign-in-alert i { margin-top: 2px; }
  .sign-in-hint { margin: 14px 0 0; font-size: 12px; color: #98a2b3; text-align: center; line-height: 1.6; }
</style>
</head>
<body class="sign-in-up">
  <section>
    <div id="page-wrapper" class="sign-in-wrapper">
      <div class="graphs">
        <div class="sign-in-form">
          <div class="sign-in-form-top">
            <p><span>Sign In to</span> <a href="index.php">Admin</a></p>
          </div>
          <div class="signin">
            <form action="process_login.php" method="post" autocomplete="on">
              <?php echo csrf_field(); ?>

              <?php if (!empty($flash)): ?>
                <div class="sign-in-alert" role="alert">
                  <i class="fa fa-exclamation-circle" aria-hidden="true"></i>
                  <span><?= e($flash['message']) ?></span>
                </div>
              <?php endif; ?>

              <div class="log-input">
                <div class="log-input-left">
                  <input type="text" class="user" name="username" placeholder="Username"
                         value="<?= e($prefill) ?>" maxlength="45"
                         autocomplete="username" autocapitalize="off" autocorrect="off"
                         spellcheck="false" required autofocus>
                </div>
                <div class="clearfix"></div>
              </div>
              <div class="log-input">
                <div class="log-input-left">
                  <input type="password" class="lock" name="password" placeholder="Password"
                         maxlength="255" autocomplete="current-password" required>
                </div>
                <div class="clearfix"></div>
              </div>
              <input type="submit" value="Login to Admin Area">
            </form>
            <p class="sign-in-hint">Locked out after too many tries? Wait ten minutes, or ask a System Administrator to reset your password.</p>
          </div>
        </div>
      </div>
    </div>
    <?php include "footer.php"; ?>
  </section>
</body>
</html>
