<?php
include '../includes/connect.php';

$admin = admin_current($db);
$enrolled = admin_mfa_is_enrolled($admin);
$error = '';
$backupCodes = is_array($_SESSION['SESS_MFA_BACKUP_CODES'] ?? null)
    ? $_SESSION['SESS_MFA_BACKUP_CODES']
    : [];
unset($_SESSION['SESS_MFA_BACKUP_CODES']);
$backupRemaining = admin_mfa_backup_codes_remaining($db, (int) ($admin['id'] ?? 0));
$newCodes = [];

/* Generating a new set replaces every old one; the codes are shown once. */
if ($enrolled && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['do'] ?? '') === 'backup_codes') {
    $password = (string) ($_POST['current_password'] ?? '');
    $code = (string) ($_POST['code'] ?? '');
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Your session expired before the check. Please try again.';
    } else {
        $stepError = admin_mfa_step_up_error($db, $password, $code);
        if ($stepError !== '') {
            $error = $stepError === 'reauth'
                ? 'Your current password was not correct.'
                : ($stepError === 'mfa'
                    ? 'That authenticator or backup code was not correct.'
                    : 'Two-step verification is not ready for this account. Please sign in again.');
        } else {
            $newCodes = admin_mfa_generate_backup_codes($db, (int) $admin['id']);
            if (!$newCodes) {
                $error = 'New backup codes could not be created. Please try again.';
            } else {
                if (function_exists('admin_audit_log')) {
                    admin_audit_log($db, [
                        'action' => 'auth.mfa_backup_codes_generated',
                        'entity_id' => (int) $admin['id'],
                        'entity_label' => (string) ($admin['name'] ?? ''),
                        'summary' => 'Generated new one-time MFA backup codes',
                        'after' => ['count' => count($newCodes)],
                        'actor' => admin_audit_actor($db),
                    ]);
                }
                $_SESSION['SESS_MFA_BACKUP_CODES'] = $newCodes;
                header('Location: security.php?backup_codes=1');
                exit;
            }
        }
    }
}

if (!$enrolled) {
    if (empty($_SESSION['SESS_MFA_SETUP_SECRET'])) {
        $_SESSION['SESS_MFA_SETUP_SECRET'] = admin_mfa_generate_secret();
    }
    $secret = (string) $_SESSION['SESS_MFA_SETUP_SECRET'];
    $wait = admin_mfa_throttle_wait($db, (int) $admin['id']);

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $password = (string) ($_POST['current_password'] ?? '');
        $code = (string) ($_POST['code'] ?? '');
        if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
            $error = 'Your session expired before the check. Please try again.';
        } elseif ($wait > 0) {
            $minutes = max(1, (int) ceil($wait / 60));
            $error = 'Too many incorrect codes. Try again in ' . $minutes . ' minute' . ($minutes === 1 ? '' : 's') . '.';
        } elseif (!admin_reauth_check($db, $password)) {
            $error = 'Your current password was not correct.';
        } elseif (!admin_mfa_verify_code($secret, $code, $step)) {
            admin_mfa_throttle_fail($db, (int) $admin['id']);
            admin_mfa_audit_failure($db, $admin, 'Wrong authenticator code during setup');
            $error = 'That authenticator code was not correct.';
        } elseif (!admin_mfa_enable($db, $admin, $secret, $step, null, $newCodes)) {
            $error = 'Two-step verification could not be saved. Ask an operator to check the audit settings.';
        } else {
            admin_mfa_throttle_clear($db, (int) $admin['id']);
            unset($_SESSION['SESS_MFA_SETUP_SECRET']);
            $_SESSION['as_flash'] = ['type' => 'success', 'message' => 'Two-step verification is now on for this account.'];
            $_SESSION['SESS_MFA_BACKUP_CODES'] = $newCodes;
            header('Location: security.php?enrolled=1&backup_codes=1');
            exit;
        }
    }
}

$asPageTitle = 'Two-step verification';
$asPageIntro = 'Protect this account with an authenticator app, so a password or an open session is not enough on its own.';
include 'header.php';
?>
<div class="graphs">
  <?php if ($backupCodes): ?>
    <div class="as-card" style="max-width:720px;margin-bottom:18px;border-color:#abefc6;">
      <div class="as-card-head">
        <h3><i class="lnr lnr-key"></i> Save your backup codes</h3>
        <span style="color:#067647;font-size:12.5px;">Shown once</span>
      </div>
      <div class="as-card-body">
        <p style="color:#475467;font-size:14px;line-height:1.7;margin:0 0 12px;">
          Store these somewhere safe and offline. Each code can be used <strong>once</strong> at sign-in
          if the authenticator phone is unavailable. They cannot be shown again.
        </p>
        <ul style="list-style:none;margin:0;padding:0;display:grid;grid-template-columns:1fr 1fr;gap:8px 22px;">
          <?php foreach ($backupCodes as $code): ?>
            <li><code style="font-size:15px;letter-spacing:.08em;"><?= e($code) ?></code></li>
          <?php endforeach; ?>
        </ul>
        <p style="color:#912018;font-size:12.5px;line-height:1.6;margin:14px 0 0;">
          Treat these like passwords. If you lose them, generate a new set from this page.
        </p>
        <a href="security.php" class="btn btn-primary" style="margin-top:14px;">I have saved the codes</a>
      </div>
    </div>
  <?php endif; ?>
  <div class="as-card" style="max-width:720px;">
    <div class="as-card-head">
      <h3><i class="lnr lnr-lock"></i> Two-step verification</h3>
      <span style="color:#667085;font-size:12.5px;"><?= $enrolled ? 'On' : 'Not set up' ?></span>
    </div>
    <div class="as-card-body">
      <?php if (get('enrolled')): ?>
        <div><?= App::message('success', 'Two-step verification is on. The next sign-in will ask for a code.') ?></div>
      <?php endif; ?>
      <?php if ($error !== ''): ?>
        <div><?= App::message('error', $error) ?></div>
      <?php endif; ?>

      <?php if ($enrolled): ?>
        <p style="color:#475467;font-size:14px;line-height:1.7;margin:0 0 14px;">
          This account asks for a six-digit authenticator code after the password.
          A one-time backup code works if the phone is unavailable, and either code
          can confirm sensitive role and administrator-account changes, so an old
          browser session cannot make them alone.
        </p>
        <div style="background:#ecfdf3;border:1px solid #abefc6;border-radius:10px;padding:14px 16px;color:#067647;font-size:13.5px;line-height:1.6;">
          <strong>On since <?= e((string) ($admin['mfa_enrolled_at'] ?? 'recently')) ?>.</strong>
          Keep the authenticator app on a device you control.
        </div>
        <div style="margin-top:18px;padding-top:16px;border-top:1px solid #eaecf0;">
          <p style="color:#475467;font-size:14px;line-height:1.7;margin:0 0 12px;">
            <strong>Backup codes remaining: <?= (int) $backupRemaining ?></strong>.
            Use one at the sign-in verification screen if the authenticator phone is unavailable.
            Each code works once.
          </p>
          <form method="post" action="security.php" style="max-width:420px;">
            <?= csrf_field() ?>
            <input type="hidden" name="do" value="backup_codes">
            <label for="backup-password">Current password</label>
            <input type="password" id="backup-password" name="current_password" class="form-control"
                   autocomplete="current-password" maxlength="255" required>
            <label for="backup-code" style="margin-top:12px;">Authenticator or backup code</label>
            <input type="text" id="backup-code" name="code" class="form-control"
                   inputmode="text" maxlength="20" autocomplete="one-time-code"
                   placeholder="000000 or ABCDE-FGHIJ" required>
            <p class="help-block" style="font-size:12px;color:#667085;">
              Confirm with your password and a current authenticator code (or one unused backup code).
              Generating a new set replaces every unused code, and the new codes are shown once.
            </p>
            <button type="submit" class="btn btn-default">
              <i class="lnr lnr-key"></i> Generate new backup codes
            </button>
          </form>
          <p style="color:#667085;font-size:12.5px;line-height:1.7;margin:16px 0 0;">
            If you have no backup codes left and no authenticator, an operator can still reset MFA with
            <code>php database/reset-mfa.php <?= e((string) ($admin['username'] ?? '')) ?></code>.
          </p>
        </div>
      <?php else: ?>
        <p style="color:#475467;font-size:14px;line-height:1.7;margin:0 0 14px;">
          Add this account to an authenticator app (Google Authenticator, Microsoft Authenticator,
          1Password, Authy, or similar). Enter the setup key manually, or open the setup link on the phone.
        </p>
        <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:14px 0;padding:14px;border:1px solid #e4e7ec;border-radius:10px;background:#f9fafb;">
          <span style="font-size:12px;color:#667085;">Setup key</span>
          <code style="font-size:18px;letter-spacing:.12em;color:#101828;word-break:break-all;"><?= e(admin_mfa_format_secret($secret)) ?></code>
        </div>
        <p style="font-size:12px;color:#667085;word-break:break-all;margin:0 0 16px;">
          <a href="<?= e(admin_mfa_otpauth_uri((string) ($admin['username'] ?? ''), $secret)) ?>">Open in an authenticator app</a>
          &middot; manual entry: <?= e(admin_mfa_otpauth_uri((string) ($admin['username'] ?? ''), $secret)) ?>
        </p>
        <form method="post" action="security.php">
          <?= csrf_field() ?>
          <div style="max-width:420px;">
            <label for="current-password">Your current password</label>
            <input type="password" id="current-password" name="current_password" class="form-control"
                   autocomplete="current-password" maxlength="255" required>
            <label for="mfa-code" style="margin-top:14px;">Authenticator code</label>
            <input type="text" id="mfa-code" name="code" class="form-control" inputmode="numeric"
                   pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="000000" required>
            <p class="help-block" style="font-size:12px;color:#667085;">
              This confirms the new device before it becomes a required sign-in step.
            </p>
          </div>
          <button type="submit" class="btn btn-primary"><i class="fa fa-shield"></i> Turn on two-step verification</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php include 'footer.php'; ?>
