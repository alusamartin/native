<?php
/**
 * The site's absolute root, for URLs that leave the server.
 *
 * Settings → Website address wins, so a sitemap line or an unsubscribe link is
 * correct even when the page was generated from localhost or behind a proxy.
 * Only when that setting is blank does it use the request, preferring the
 * proxy's forwarded scheme and host.
 *
 * Kept in its own file so both connect.php and newsletter.php can load it
 * without pulling in the rest of either.
 */

if (!function_exists('site_base_url')) {
    function site_base_url() {
        static $base = null;
        if ($base !== null) {
            return $base;
        }

        $configured = '';
        $db = $GLOBALS['db'] ?? null;
        if ($db instanceof PDO) {
            try {
                $configured = trim((string) $db->query("SELECT site_url FROM settings LIMIT 1")->fetchColumn());
            } catch (Exception $e) {
                // Settings table or column not there yet; use the request.
            }
        }
        if ($configured !== '') {
            if (!preg_match('#^https?://#i', $configured)) {
                $configured = 'https://' . ltrim($configured, '/');
            }
            $parts = parse_url($configured);
            if ($parts && !empty($parts['host']) && in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
                $base = strtolower($parts['scheme']) . '://' . $parts['host'];
                if (!empty($parts['port'])) {
                    $base .= ':' . (int) $parts['port'];
                }
                return $base .= rtrim((string) ($parts['path'] ?? ''), '/');
            }
        }

        $host = trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? ''))[0]);
        if ($host === '') {
            return $base = '';
        }
        $proto = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
        if ($proto !== 'http' && $proto !== 'https') {
            $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        }
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
        // Links are also built inside /admin/ and /handlers/ (newsletter sends,
        // signup confirmations), so the base never includes those folders.
        $dir = rtrim(preg_replace('#/(?:admin|handlers)$#', '', $dir), '/');
        return $base = $proto . '://' . $host . $dir;
    }
}
