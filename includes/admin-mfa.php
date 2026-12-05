<?php
/**
 * Two-step verification for the church admin.
 *
 * A six-digit TOTP code (RFC 6238, 30-second steps, SHA-1) from an
 * authenticator app. The secret is generated here; no external dependency or
 * SMS/email delivery is needed. A code is accepted once: the last used time
 * step is stored on the account, so replaying the same six digits fails.
 *
 * Super Administrators must complete a code at sign-in. Any account that has
 * enrolled also completes a code at sign-in. Sensitive role and admin-account
 * changes require a fresh password + code, which means an old session alone
 * is not enough.
 */

if (!function_exists('admin_mfa_base32_encode')) {
    /** Base32 without padding, the form authenticator apps expect. */
    function admin_mfa_base32_encode($data)
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        foreach (str_split((string) $data) as $char) {
            $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= $alphabet[bindec(str_pad($chunk, 5, '0', STR_PAD_RIGHT))];
        }
        return $out;
    }
}

if (!function_exists('admin_mfa_base32_decode')) {
    /** Decode a Base32 secret; invalid characters make the secret unusable. */
    function admin_mfa_base32_decode($secret)
    {
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/i', '', (string) $secret));
        if ($secret === '') {
            return '';
        }
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        foreach (str_split($secret) as $char) {
            $pos = strpos($alphabet, $char);
            if ($pos === false) {
                return '';
            }
            $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr(bindec($byte));
            }
        }
        return $out;
    }
}

if (!function_exists('admin_mfa_generate_secret')) {
    /** A fresh 160-bit secret, Base32-encoded. */
    function admin_mfa_generate_secret()
    {
        return admin_mfa_base32_encode(random_bytes(20));
    }
}

if (!function_exists('admin_mfa_backup_code_normalize')) {
    /** Strip spaces/hyphens so a printed backup code can be typed naturally. */
    function admin_mfa_backup_code_normalize($code)
    {
        $code = strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string) $code));
        return strlen($code) === 10 ? $code : '';
    }
}

if (!function_exists('admin_mfa_generate_backup_codes')) {
    /**
     * Replace an account's unused backup codes and return the plaintext once.
     *
     * Only password hashes are stored. The caller must show the returned codes
     * immediately; they cannot be recovered from the database later.
     *
     * @return string[] Formatted codes, or an empty array on failure.
     */
    function admin_mfa_generate_backup_codes(PDO $db, $adminId, $count = 10)
    {
        $adminId = (int) $adminId;
        $count = max(1, min(20, (int) $count));
        if ($adminId <= 0) {
            return [];
        }

        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ234567';
        $codes = [];
        $own = !$db->inTransaction();
        try {
            if ($own) {
                $db->beginTransaction();
            }
            $db->prepare("DELETE FROM admin_mfa_backup_codes WHERE admin_id = :id")
               ->execute([':id' => $adminId]);
            $insert = $db->prepare(
                "INSERT INTO admin_mfa_backup_codes (admin_id, code_hash, created_at)
                 VALUES (:admin_id, :code_hash, NOW())"
            );
            for ($i = 0; $i < $count; $i++) {
                $raw = '';
                for ($j = 0; $j < 10; $j++) {
                    $raw .= $alphabet[random_int(0, strlen($alphabet) - 1)];
                }
                $hash = password_hash($raw, PASSWORD_DEFAULT);
                if (!is_string($hash) || $hash === '') {
                    throw new RuntimeException('Could not hash a backup code.');
                }
                $insert->execute([':admin_id' => $adminId, ':code_hash' => $hash]);
                $codes[] = substr($raw, 0, 5) . '-' . substr($raw, 5);
            }
            if ($own) {
                $db->commit();
            }
            return $codes;
        } catch (Exception $e) {
            if ($own && $db->inTransaction()) {
                $db->rollBack();
            }
            return [];
        }
    }
}

if (!function_exists('admin_mfa_backup_codes_remaining')) {
    /** Count unused backup codes without exposing any hashes. */
    function admin_mfa_backup_codes_remaining(PDO $db, $adminId)
    {
        try {
            $stmt = $db->prepare(
                "SELECT COUNT(*) FROM admin_mfa_backup_codes
                 WHERE admin_id = :id AND used_at IS NULL"
            );
            $stmt->execute([':id' => (int) $adminId]);
            return (int) $stmt->fetchColumn();
        } catch (Exception $e) {
            return 0;
        }
    }
}

if (!function_exists('admin_mfa_verify_backup_code')) {
    /** Consume one matching backup code. Used codes are never accepted again. */
    function admin_mfa_verify_backup_code(PDO $db, $adminId, $code)
    {
        $normalized = admin_mfa_backup_code_normalize($code);
        if ($normalized === '' || (int) $adminId <= 0) {
            return false;
        }
        try {
            $stmt = $db->prepare(
                "SELECT id, code_hash FROM admin_mfa_backup_codes
                 WHERE admin_id = :id AND used_at IS NULL ORDER BY id"
            );
            $stmt->execute([':id' => (int) $adminId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $use = $db->prepare(
                "UPDATE admin_mfa_backup_codes SET used_at = NOW()
                 WHERE id = :id AND used_at IS NULL"
            );
            foreach ($rows as $row) {
                if (password_verify($normalized, (string) $row['code_hash'])) {
                    $use->execute([':id' => (int) $row['id']]);
                    if ($use->rowCount() === 1) {
                        return true;
                    }
                }
            }
        } catch (Exception $e) {
            error_log('[admin mfa] backup code check failed: ' . $e->getMessage());
        }
        return false;
    }
}

if (!function_exists('admin_mfa_format_secret')) {
    /** Group a secret in fours so it can be typed without mistakes. */
    function admin_mfa_format_secret($secret)
    {
        return trim(chunk_split(strtoupper((string) $secret), 4, ' '));
    }
}

if (!function_exists('admin_mfa_normalize_code')) {
    /** Keep only digits, so "123 456" and "123456" are the same code. */
    function admin_mfa_normalize_code($code)
    {
        return preg_replace('/\D/', '', (string) $code);
    }
}

if (!function_exists('admin_mfa_code')) {
    /** The six-digit code for one 30-second time slice. */
    function admin_mfa_code($secret, $timeSlice)
    {
        $key = admin_mfa_base32_decode($secret);
        if ($key === '') {
            return '';
        }
        $hash = hash_hmac('sha1', pack('N*', 0, (int) $timeSlice), $key, true);
        $offset = ord(substr($hash, -1)) & 0x0F;
        $value = (
            ((ord($hash[$offset]) & 0x7F) << 24) |
            ((ord($hash[$offset + 1]) & 0xFF) << 16) |
            ((ord($hash[$offset + 2]) & 0xFF) << 8) |
            (ord($hash[$offset + 3]) & 0xFF)
        );
        return str_pad((string) ($value % 1000000), 6, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('admin_mfa_verify_code')) {
    /**
     * Verify a code, allowing one step either side of the server clock.
     *
     * @param string $secret
     * @param string $code
     * @param int|null $step  Set to the matched time slice when valid.
     */
    function admin_mfa_verify_code($secret, $code, &$step = null)
    {
        $code = admin_mfa_normalize_code($code);
        if (strlen($code) !== 6 || admin_mfa_base32_decode($secret) === '') {
            return false;
        }
        $current = (int) floor(time() / 30);
        foreach ([-1, 0, 1] as $drift) {
            $candidateStep = $current + $drift;
            $candidate = admin_mfa_code($secret, $candidateStep);
            if ($candidate !== '' && hash_equals($candidate, $code)) {
                $step = $candidateStep;
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('admin_mfa_is_enrolled')) {
    function admin_mfa_is_enrolled(array $admin)
    {
        return (int) ($admin['mfa_enabled'] ?? 0) === 1
            && trim((string) ($admin['mfa_secret'] ?? '')) !== '';
    }
}

if (!function_exists('admin_mfa_required_for_sign_in')) {
    /** Super Administrators always use a second step; anyone enrolled uses it too. */
    function admin_mfa_required_for_sign_in(array $row)
    {
        return ($row['role_slug'] ?? '') === 'super_admin' || admin_mfa_is_enrolled($row);
    }
}

if (!function_exists('admin_mfa_issuer')) {
    function admin_mfa_issuer()
    {
        return 'Church Office';
    }
}

if (!function_exists('admin_mfa_otpauth_uri')) {
    /** The URI an authenticator app scans or accepts as a manual entry. */
    function admin_mfa_otpauth_uri($username, $secret)
    {
        $issuer = admin_mfa_issuer();
        $label = $issuer . ':' . trim((string) $username);
        return 'otpauth://totp/' . rawurlencode($label)
            . '?secret=' . rawurlencode(strtoupper((string) $secret))
            . '&issuer=' . rawurlencode($issuer)
            . '&algorithm=SHA1&digits=6&period=30';
    }
}

if (!function_exists('admin_mfa_pending_start')) {
    /**
     * Remember the password step until the code arrives.
     *
     * Only the account id/version and a mode live in the session; the password
     * is never stored. The pending record expires and is discarded after a
     * small number of wrong codes.
     */
    function admin_mfa_pending_start(array $row, $mode)
    {
        session_regenerate_id(true);
        $_SESSION = [];
        $_SESSION['SESS_MFA_PENDING'] = [
            'id' => (int) ($row['id'] ?? 0),
            'auth_version' => (int) ($row['session_version'] ?? 1),
            'mode' => $mode === 'setup' ? 'setup' : 'verify',
            'expires' => time() + 600,
            'attempts' => 0,
        ];
    }
}

if (!function_exists('admin_mfa_pending_get')) {
    function admin_mfa_pending_get()
    {
        $pending = $_SESSION['SESS_MFA_PENDING'] ?? null;
        if (!is_array($pending) || (int) ($pending['expires'] ?? 0) < time()) {
            unset($_SESSION['SESS_MFA_PENDING']);
            return null;
        }
        return $pending;
    }
}

if (!function_exists('admin_mfa_pending_clear')) {
    function admin_mfa_pending_clear()
    {
        unset($_SESSION['SESS_MFA_PENDING'], $_SESSION['SESS_MFA_SETUP_SECRET']);
    }
}

if (!function_exists('admin_mfa_pending_increment')) {
    /** Count a wrong code and return the new attempt count. */
    function admin_mfa_pending_increment()
    {
        $pending = admin_mfa_pending_get();
        if (!$pending) {
            return 0;
        }
        $pending['attempts'] = (int) ($pending['attempts'] ?? 0) + 1;
        $_SESSION['SESS_MFA_PENDING'] = $pending;
        return (int) $pending['attempts'];
    }
}

if (!function_exists('admin_mfa_pending_admin')) {
    /**
     * Reload the account behind a pending sign-in.
     *
     * A role/status/version change between the password step and the code step
     * invalidates the pending challenge, so a revoked account cannot finish it.
     *
     * @return array{row: array, pending: array}|null
     */
    function admin_mfa_pending_admin(PDO $db)
    {
        $pending = admin_mfa_pending_get();
        if (!$pending || (int) ($pending['id'] ?? 0) <= 0) {
            return null;
        }
        try {
            $stmt = $db->prepare(
                "SELECT a.*, r.slug AS role_slug, r.name AS role_name, r.permissions AS role_permissions
                 FROM table_admin a LEFT JOIN roles r ON r.id = a.role_id
                 WHERE a.id = :id LIMIT 1"
            );
            $stmt->execute([':id' => (int) $pending['id']]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $row = null;
        }
        if (!$row
            || (int) ($row['is_active'] ?? 1) !== 1
            || (int) ($row['session_version'] ?? 0) !== (int) ($pending['auth_version'] ?? 0)) {
            admin_mfa_pending_clear();
            return null;
        }
        return ['row' => $row, 'pending' => $pending];
    }
}

if (!function_exists('admin_mfa_establish_session')) {
    /**
     * Finish sign-in after the password (and, when required, the code) pass.
     * The same session fields and audit entry are used by both sign-in paths.
     */
    function admin_mfa_establish_session(PDO $db, array $row)
    {
        session_regenerate_id(true);
        $_SESSION['SESS_MEMBER_ID'] = (int) $row['id'];
        $_SESSION['SESS_FIRST_NAME'] = (string) $row['name'];
        $_SESSION['SESS_EMAIL'] = (string) $row['email'];
        $_SESSION['SESS_PRO_PIC'] = (string) $row['file'];
        $_SESSION['SESS_AUTH_VERSION'] = (int) ($row['session_version'] ?? 1);
        $_SESSION['SESS_ROLE_ID'] = isset($row['role_id']) && $row['role_id'] !== null ? (int) $row['role_id'] : null;
        $_SESSION['SESS_ROLE_NAME'] = (string) ($row['role_name'] ?? '');
        if (function_exists('admin_audit_log_sign_in')) {
            admin_audit_log_sign_in($db, $row);
        }
        admin_mfa_pending_clear();
        unset($_SESSION['as_flash'], $_SESSION['as_sign_in_username']);
    }
}

if (!function_exists('admin_mfa_verify_for_admin')) {
    /**
     * Verify one code for an account and consume its time step.
     *
     * @return array{ok: bool, reason: string, step: int|null}
     */
    function admin_mfa_verify_for_admin(PDO $db, array $admin, $code)
    {
        $secret = trim((string) ($admin['mfa_secret'] ?? ''));
        if (!admin_mfa_is_enrolled($admin) || $secret === '') {
            return ['ok' => false, 'reason' => 'setup', 'step' => null];
        }
        if (!admin_mfa_verify_code($secret, $code, $step)) {
            return ['ok' => false, 'reason' => 'invalid', 'step' => null];
        }
        $lastStep = (int) ($admin['mfa_last_step'] ?? 0);
        if ($step <= $lastStep) {
            return ['ok' => false, 'reason' => 'replay', 'step' => $step];
        }
        try {
            $stmt = $db->prepare(
                "UPDATE table_admin SET mfa_last_step = :step
                 WHERE id = :id AND (mfa_last_step IS NULL OR mfa_last_step < :step_compare)"
            );
            $stmt->execute([
                ':step' => (int) $step,
                ':id' => (int) $admin['id'],
                ':step_compare' => (int) $step,
            ]);
            if ($stmt->rowCount() < 1) {
                return ['ok' => false, 'reason' => 'replay', 'step' => $step];
            }
        } catch (Exception $e) {
            return ['ok' => false, 'reason' => 'error', 'step' => null];
        }
        return ['ok' => true, 'reason' => '', 'step' => (int) $step];
    }
}

if (!function_exists('admin_mfa_verify_second_factor')) {
    /** Try the authenticator code first, then a one-time backup code. */
    function admin_mfa_verify_second_factor(PDO $db, array $admin, $code, &$usedBackup = null)
    {
        $usedBackup = false;
        if (!admin_mfa_is_enrolled($admin)) {
            return ['ok' => false, 'reason' => 'setup', 'step' => null];
        }
        $result = admin_mfa_verify_for_admin($db, $admin, $code);
        if ($result['ok']) {
            return $result;
        }
        if (admin_mfa_verify_backup_code($db, (int) ($admin['id'] ?? 0), $code)) {
            $usedBackup = true;
            return ['ok' => true, 'reason' => 'backup', 'step' => null];
        }
        return $result;
    }
}

if (!function_exists('admin_mfa_enable')) {
    /**
     * Store a confirmed secret, record the enrolment and issue backup codes.
     *
     * The account update and its audit entry share one transaction, so a
     * security change cannot silently escape the trail.
     *
     * @param string[]|null &$backupCodes Receives the plaintext codes once.
     */
    function admin_mfa_enable(PDO $db, array $admin, $secret, $step, ?array $actor = null, &$backupCodes = null)
    {
        $backupCodes = [];
        $secret = strtoupper(trim((string) $secret));
        if ($secret === '' || (int) ($admin['id'] ?? 0) <= 0) {
            return false;
        }
        $actor = $actor ?: admin_audit_actor($db);
        $own = !$db->inTransaction();
        $fail = function () use ($db, $own) {
            if ($own && $db->inTransaction()) {
                $db->rollBack();
            }
            return false;
        };
        try {
            if ($own) {
                $db->beginTransaction();
            }
            $stmt = $db->prepare(
                "UPDATE table_admin
                 SET mfa_secret = :secret, mfa_enabled = 1,
                     mfa_enrolled_at = NOW(), mfa_last_step = :step
                 WHERE id = :id"
            );
            $stmt->execute([
                ':secret' => $secret,
                ':step' => (int) $step,
                ':id' => (int) $admin['id'],
            ]);
            if ($stmt->rowCount() < 1) {
                return $fail();
            }
            $codes = admin_mfa_generate_backup_codes($db, (int) $admin['id']);
            if (count($codes) !== 10) {
                return $fail();
            }
            if (!admin_audit_log($db, [
                'action' => 'auth.mfa_enrolled',
                'entity_id' => (int) $admin['id'],
                'entity_label' => (string) ($admin['name'] ?? ''),
                'summary' => 'Enabled two-step verification',
                'actor' => $actor,
            ])) {
                return $fail();
            }
            if (!admin_audit_log($db, [
                'action' => 'auth.mfa_backup_codes_generated',
                'entity_id' => (int) $admin['id'],
                'entity_label' => (string) ($admin['name'] ?? ''),
                'summary' => 'Generated 10 one-time backup codes',
                'after' => ['count' => count($codes)],
                'actor' => $actor,
            ])) {
                return $fail();
            }
            if ($own) {
                $db->commit();
            }
            $backupCodes = $codes;
            return true;
        } catch (Exception $e) {
            return $fail();
        }
    }
}

if (!function_exists('admin_mfa_step_up_error')) {
    /**
     * Which sensitive-action check failed: '', 'setup', 'reauth', 'mfa', 'auth'.
     *
     * Every role/account-changing handler calls this with the submitted current
     * password and authenticator or backup code. A missing enrolment fails closed
     * rather than falling back to a password-only confirmation.
     */
    function admin_mfa_step_up_error(PDO $db, $password, $code)
    {
        $admin = admin_current($db);
        if (!$admin) {
            return 'auth';
        }
        if (!admin_mfa_is_enrolled($admin)) {
            return 'setup';
        }
        if (!admin_reauth_check($db, $password)) {
            return 'reauth';
        }
        if (admin_mfa_throttle_wait($db, (int) $admin['id']) > 0) {
            return 'mfa';
        }
        $usedBackup = false;
        $result = admin_mfa_verify_second_factor($db, $admin, $code, $usedBackup);
        if (!$result['ok']) {
            admin_mfa_throttle_fail($db, (int) $admin['id']);
            admin_mfa_audit_failure($db, $admin, 'Wrong authenticator code for a sensitive action');
            return 'mfa';
        }
        if ($usedBackup) {
            admin_mfa_audit_backup_used($db, $admin, 'backup code for a sensitive action');
        }
        admin_mfa_throttle_clear($db, (int) $admin['id']);
        return '';
    }
}

if (!function_exists('admin_mfa_throttle_key')) {
    function admin_mfa_throttle_key($adminId)
    {
        return 'mfa:' . sha1((string) (int) $adminId);
    }
}

if (!function_exists('admin_mfa_throttle_wait')) {
    /** Seconds until the account may try another authenticator code. */
    function admin_mfa_throttle_wait(PDO $db, $adminId)
    {
        try {
            $stmt = $db->prepare("SELECT locked_until FROM login_attempts WHERE identifier = :id");
            $stmt->execute([':id' => admin_mfa_throttle_key($adminId)]);
            $lockedUntil = (int) $stmt->fetchColumn();
            if ($lockedUntil > time()) {
                return $lockedUntil - time();
            }
            if ($lockedUntil > 0) {
                $db->prepare("DELETE FROM login_attempts WHERE identifier = :id")
                   ->execute([':id' => admin_mfa_throttle_key($adminId)]);
            }
        } catch (Exception $e) {
            error_log('[admin mfa] throttle read failed: ' . $e->getMessage());
        }
        return 0;
    }
}

if (!function_exists('admin_mfa_throttle_fail')) {
    /** Count one rejected code; five within 15 minutes locks the account. */
    function admin_mfa_throttle_fail(PDO $db, $adminId)
    {
        try {
            $now = time();
            $window = 15 * 60;
            $lock = 15 * 60;
            $upsert = $db->prepare(
                "INSERT INTO login_attempts (identifier, attempts, window_started, locked_until)
                 VALUES (?, 1, ?, 0)
                 ON DUPLICATE KEY UPDATE
                   locked_until   = IF(IF(? - window_started >= ?, 1, attempts + 1) >= ?, ? + ?, 0),
                   attempts       = IF(? - window_started >= ?, 1, attempts + 1),
                   window_started = IF(? - window_started >= ?, ?, window_started)"
            );
            $upsert->execute([
                admin_mfa_throttle_key($adminId), $now,
                $now, $window, 5, $now, $lock,
                $now, $window,
                $now, $window, $now,
            ]);
        } catch (Exception $e) {
            error_log('[admin mfa] throttle write failed: ' . $e->getMessage());
        }
    }
}

if (!function_exists('admin_mfa_throttle_clear')) {
    function admin_mfa_throttle_clear(PDO $db, $adminId)
    {
        try {
            $db->prepare("DELETE FROM login_attempts WHERE identifier = :id")
               ->execute([':id' => admin_mfa_throttle_key($adminId)]);
        } catch (Exception $e) {
            error_log('[admin mfa] throttle clear failed: ' . $e->getMessage());
        }
    }
}

if (!function_exists('admin_mfa_audit_failure')) {
    /** Record a wrong code without letting an audit failure break the page. */
    function admin_mfa_audit_failure(PDO $db, array $row, $summary)
    {
        if (!function_exists('admin_audit_log')) {
            return;
        }
        admin_audit_log($db, [
            'action' => 'auth.mfa_failed',
            'entity_id' => (int) ($row['id'] ?? 0),
            'entity_label' => (string) ($row['name'] ?? ''),
            'summary' => substr((string) $summary, 0, 255),
            'actor' => [
                'id' => (int) ($row['id'] ?? 0),
                'name' => (string) ($row['name'] ?? 'Unknown'),
                'username' => (string) ($row['username'] ?? ''),
            ],
        ]);
    }
}

if (!function_exists('admin_mfa_audit_backup_used')) {
    /** Record a successful one-time code use; this is a security event. */
    function admin_mfa_audit_backup_used(PDO $db, array $row, $context = 'sign-in')
    {
        if (!function_exists('admin_audit_log')) {
            return;
        }
        admin_audit_log($db, [
            'action' => 'auth.mfa_backup_code_used',
            'entity_id' => (int) ($row['id'] ?? 0),
            'entity_label' => (string) ($row['name'] ?? ''),
            'summary' => 'Used a one-time backup code for ' . substr((string) $context, 0, 120),
            'actor' => [
                'id' => (int) ($row['id'] ?? 0),
                'name' => (string) ($row['name'] ?? 'Unknown'),
                'username' => (string) ($row['username'] ?? ''),
            ],
        ]);
    }
}
