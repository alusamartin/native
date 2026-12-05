<?php
/**
 * Newsletter campaigns — compose once, deliver one message per subscriber.
 *
 * Every message carries the recipient's own unsubscribe link, built from the
 * private token on their row, so forwarding an email cannot unsubscribe
 * anyone else. Delivery always goes through the SMTP settings: @mail() is no
 * longer used, so a missing server, a rejected login or a refused recipient
 * becomes a per-recipient error instead of a silent boolean. The
 * $GLOBALS['newsletter_mailer'] callable still replaces the transport in tests.
 */

require_once __DIR__ . '/site-url.php';

if (!function_exists('newsletter_settings')) {
    /**
     * Site settings for newsletter links and wording.
     *
     * The admin send handler never renders a page header, so $siteSettings may
     * not be set there; fall back to the settings row once per request.
     */
    function newsletter_settings() {
        static $loaded = false;
        static $settings = [];
        if ($loaded) return $settings;
        $loaded = true;
        $candidate = $GLOBALS['siteSettings'] ?? null;
        if (is_array($candidate) && $candidate !== []) {
            return $settings = $candidate;
        }
        $db = $GLOBALS['db'] ?? null;
        if ($db instanceof PDO) {
            try {
                $row = $db->query("SELECT * FROM settings LIMIT 1")->fetch(PDO::FETCH_ASSOC);
                if ($row) $settings = $row;
            } catch (Exception $e) {}
        }
        return $settings;
    }
}

if (!function_exists('newsletter_from_address')) {
    /**
     * The From address a one-off send uses: the site's own when it is a real
     * address, otherwise a local no-reply fallback so SMTP still has an envelope.
     */
    function newsletter_from_address(array $settings) {
        $from = trim(strip_tags((string) ($settings['email'] ?? '')));
        if ($from !== '' && filter_var($from, FILTER_VALIDATE_EMAIL)) {
            return $from;
        }
        $host = preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? ''));
        if ($host === '') {
            $host = 'localhost';
        }
        return 'no-reply@' . $host;
    }
}

if (!function_exists('newsletter_church_name')) {
    /** The church name used in newsletter wording, with a safe fallback. */
    function newsletter_church_name() {
        static $name = null;
        if ($name === null) {
            $name = trim(strip_tags((string) (newsletter_settings()['site_name'] ?? '')));
            if ($name === '') {
                $name = 'Grace Fellowship Church Kenya';
            }
        }
        return $name;
    }
}

if (!function_exists('newsletter_unsubscribe_url')) {
    /**
     * The unsubscribe page for one subscriber token.
     *
     * Mailboxes also POST here with List-Unsubscribe=One-Click, because the
     * same token URL is advertised in the List-Unsubscribe header.
     */
    function newsletter_unsubscribe_url($token) {
        $url = 'unsubscribe.php?t=' . rawurlencode(trim((string) $token));
        $base = site_base_url();
        return $base !== '' ? $base . '/' . $url : $url;
    }
}

if (!function_exists('newsletter_test_token')) {
    /**
     * A real unsubscribe token for the test copy, kept outside the list.
     *
     * One row per office address, replaced on each test copy, so an older
     * test link stops working and the list never sees that address.
     */
    function newsletter_test_token($db, $email) {
        $email = trim((string) $email);
        if (!($db instanceof PDO) || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return '';
        }
        $token = bin2hex(random_bytes(32));
        try {
            $db->prepare("REPLACE INTO newsletter_test_tokens (token, email) VALUES (:t, :e)")
                ->execute([':t' => $token, ':e' => $email]);
        } catch (Exception $e) {
            return '';
        }
        return $token;
    }
}

if (!function_exists('newsletter_confirm_url')) {
    /** The address that confirms one pending signup. */
    function newsletter_confirm_url($token) {
        $url = 'newsletter-confirm.php?t=' . rawurlencode(trim((string) $token));
        $base = site_base_url();
        return $base !== '' ? $base . '/' . $url : $url;
    }
}

if (!function_exists('newsletter_send_confirmation')) {
    /**
     * Ask a new address to confirm before it is ever mailed a newsletter.
     *
     * The message carries no unsubscribe header: nothing has been subscribed
     * yet, so the only action is the confirmation link. It goes through the
     * same transport as campaigns, so the SMTP settings apply here too.
     */
    function newsletter_send_confirmation($email, $name, $token) {
        $email = trim((string) $email);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || trim((string) $token) === '') {
            return false;
        }
        $church = newsletter_church_name();
        $url = newsletter_confirm_url($token);
        $greeting = trim((string) $name) !== '' ? 'Dear ' . trim((string) $name) . ',' : 'Hello,';
        $text = $greeting . "\n\n"
            . 'Please confirm that you want to receive the ' . $church . ' newsletter at this address.' . "\n\n"
            . 'Open this link and press Confirm:' . "\n" . $url . "\n\n"
            . 'If you did not ask for this, ignore this email and nothing changes.' . "\n"
            . 'You will not receive the newsletter until you confirm.' . "\n\n"
            . '— ' . $church . "\n";
        return newsletter_deliver($email, 'Confirm your subscription to the ' . $church . ' newsletter', $text, '');
    }
}

if (!function_exists('newsletter_send_pending_confirmation')) {
    /**
     * Send (or resend) the confirmation link for one pending signup.
     *
     * The row is stamped only after the transport accepts the message, so a
     * failed send can be tried again immediately instead of looking like it
     * was sent 15 minutes ago. A missing token is minted and saved first;
     * when it cannot be stored there is no useful link to send.
     */
    function newsletter_send_pending_confirmation($db, array $row) {
        $email = trim((string) ($row['email'] ?? ''));
        $id = (int) ($row['id'] ?? 0);
        if (!($db instanceof PDO) || $id < 1 || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $token = trim((string) ($row['confirm_token'] ?? ''));
        if ($token === '') {
            $token = bin2hex(random_bytes(32));
            try {
                $db->prepare("UPDATE newsletter_subscribers SET confirm_token=:t WHERE id=:id")
                    ->execute([':t' => $token, ':id' => $id]);
            } catch (Exception $e) {
                return false;
            }
        }
        $name = trim((string) ($row['name'] ?? ''));
        if (!newsletter_send_confirmation($email, $name, $token)) {
            return false;
        }
        try {
            $db->prepare("UPDATE newsletter_subscribers SET confirm_sent_at=:t WHERE id=:id")
                ->execute([':t' => date('Y-m-d H:i:s'), ':id' => $id]);
        } catch (Exception $e) {
            // The message is already accepted; a missing timestamp only
            // affects the cooldown, not the reader's link.
        }
        return true;
    }
}

if (!function_exists('newsletter_find_subscriber')) {
    /**
     * The row for one unsubscribe token, or null.
     *
     * Subscriber tokens are looked up first. A token that is not on the list
     * may belong to a test copy; that row reports id 0 so confirming removes
     * only the test token, never a subscriber.
     */
    function newsletter_find_subscriber($db, $token) {
        $token = trim((string) $token);
        if ($token === '' || !($db instanceof PDO)) {
            return null;
        }
        try {
            $stmt = $db->prepare("SELECT id, email, name FROM newsletter_subscribers WHERE token=:t LIMIT 1");
            $stmt->execute([':t' => $token]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return $row;
            }
            $stmt = $db->prepare("SELECT email FROM newsletter_test_tokens WHERE token=:t LIMIT 1");
            $stmt->execute([':t' => $token]);
            $testEmail = $stmt->fetchColumn();
            if ($testEmail !== false && $testEmail !== '') {
                return ['id' => 0, 'email' => (string) $testEmail, 'name' => ''];
            }
            return null;
        } catch (Exception $e) {
            return null;
        }
    }
}

if (!function_exists('newsletter_ensure_token')) {
    /**
     * The row's private token, minted and saved first for rows that predate
     * tokens. Returns '' when it cannot be stored — and then there is no link
     * worth sending, because the reader could never use it.
     */
    function newsletter_ensure_token($db, array $row) {
        $token = trim((string) ($row['token'] ?? ''));
        if ($token !== '') {
            return $token;
        }
        $token = bin2hex(random_bytes(16));
        try {
            $db->prepare("UPDATE newsletter_subscribers SET token=:t WHERE id=:id")
                ->execute([':t' => $token, ':id' => (int) ($row['id'] ?? 0)]);
        } catch (Exception $e) {
            return '';
        }
        return $token;
    }
}

if (!function_exists('newsletter_request_unsubscribe_link')) {
    /**
     * Email a fresh unsubscribe link to the address on file, if it is on the
     * list and was not sent one in the last 15 minutes.
     *
     * Returns nothing on purpose: the caller answers the same way whether the
     * address exists, was just sent a link, or is not subscribed at all, so
     * the form never reveals who is on the list.
     */
    function newsletter_request_unsubscribe_link($db, $email) {
        $email = trim((string) $email);
        if ($email === '' || !($db instanceof PDO) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }
        try {
            $stmt = $db->prepare("SELECT id, email, name, token, unsub_link_sent_at FROM newsletter_subscribers
                WHERE email=:e AND status='active' LIMIT 1");
            $stmt->execute([':e' => $email]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return;
        }
        if (!$row) {
            return;
        }
        // One link per address every 15 minutes, so this form cannot flood an
        // inbox. The stamp lives on the row, so clearing cookies does not reset
        // it — unlike a session counter.
        $lastSent = strtotime((string) ($row['unsub_link_sent_at'] ?? ''));
        if ($lastSent !== false && $lastSent > time() - 900) {
            return;
        }
        $token = newsletter_ensure_token($db, $row);
        if ($token === '') {
            return;
        }
        $url = newsletter_unsubscribe_url($token);
        $church = newsletter_church_name();
        $name = trim((string) $row['name']);
        $greeting = $name !== '' ? 'Dear ' . $name . ',' : 'Hello,';
        $text = $greeting . "\n\n"
            . 'Someone asked to stop the newsletter for ' . $row['email'] . '.'
            . "\n\nOpen this link to unsubscribe:\n" . $url . "\n\n"
            . "If this was not you, ignore this email and nothing changes.\n\n"
            . '— ' . $church . "\n";
        $sent = newsletter_deliver($row['email'], 'Unsubscribe from the ' . $church . ' newsletter', $text, $url);
        if ($sent) {
            // Written from PHP, not SQL NOW(), so the cooldown compares like
            // with like even when PHP and MySQL use different timezones.
            try {
                $db->prepare("UPDATE newsletter_subscribers SET unsub_link_sent_at=:t WHERE id=:id")
                    ->execute([':t' => date('Y-m-d H:i:s'), ':id' => (int) $row['id']]);
            } catch (Exception $e) {}
        }
    }
}

if (!function_exists('newsletter_send_test')) {
    /**
     * Mail one test copy to an address the office controls.
     *
     * The footer link is a genuine token, but it lives outside the subscriber
     * list: it opens the normal unsubscribe confirmation and, if pressed,
     * removes only that test token. No subscriber row is added and nobody
     * else is mailed.
     */
    function newsletter_send_test($subject, $body, $email, $name = '', $db = null) {
        $email = trim((string) $email);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        if (!($db instanceof PDO)) {
            return false;
        }
        $token = newsletter_test_token($db, $email);
        if ($token === '') {
            return false;
        }
        $url = newsletter_unsubscribe_url($token);
        return newsletter_deliver($email, $subject, newsletter_message($body, $name, $url), $url);
    }
}

if (!function_exists('newsletter_message')) {
    /** Plain-text body of one newsletter, ending with that reader's own link. */
    function newsletter_message($body, $name, $unsubscribeUrl) {
        $church = newsletter_church_name();
        $name = trim((string) $name);
        $greeting = $name !== '' ? 'Dear ' . $name . ',' : 'Hello,';
        return $greeting . "\n\n"
            . rtrim((string) $body) . "\n\n"
            . '— ' . $church . "\n\n"
            . "You are receiving this because you subscribed to the newsletter.\n"
            . 'Unsubscribe: ' . $unsubscribeUrl . "\n";
    }
}

if (!function_exists('newsletter_deliver')) {
    /**
     * Send one message. Returns true when the transport accepted it.
     * $GLOBALS['newsletter_mailer'] (callable) replaces the transport in
     * tests; $GLOBALS['newsletter_smtp_error'] explains a rejection.
     */
    function newsletter_deliver($to, $subject, $text, $unsubscribeUrl = '') {
        $to = trim((string) $to);
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        if (isset($GLOBALS['newsletter_mailer']) && is_callable($GLOBALS['newsletter_mailer'])) {
            return (bool) call_user_func($GLOBALS['newsletter_mailer'], $to, $subject, $text, $unsubscribeUrl);
        }
        $settings = newsletter_settings();
        $from = newsletter_from_address($settings);
        $subject = trim(preg_replace('/[\r\n]+/', ' ', (string) $subject));
        return newsletter_smtp_send($from, $to, $subject, $text, $unsubscribeUrl, $settings);
    }
}

if (!function_exists('newsletter_smtp_reply')) {
    /** Read one complete SMTP reply (single or multi-line); 0 when incomplete. */
    function newsletter_smtp_reply($fp) {
        $code = 0;
        $text = '';
        $done = false;
        while (($line = fgets($fp, 1024)) !== false) {
            $line = rtrim($line, "\r\n");
            // A reply ends on a space (250 OK) or on the bare code (250). A
            // dash continues it; accepting one without its final line would
            // let a cut-off server reply through as success.
            if (preg_match('/^(\d{3})([ -])(.*)$/', $line, $m)
                || preg_match('/^(\d{3})$/', $line, $m)) {
                $code = (int) $m[1];
                // Keep the server's own words for the error message: a 550
                // says which address bounced and why, and that is what the
                // office needs to read later.
                $text = trim($text . ' ' . $line);
                if (!isset($m[2]) || $m[2] === ' ') {
                    $done = true;
                    break;
                }
            }
        }
        if (!$done) {
            $meta = stream_get_meta_data($fp);
            if (!empty($meta['timed_out'])) {
                $text = trim($text . ' Timed out waiting for the server.');
            } elseif ($text === '') {
                $text = 'The server closed the connection without an SMTP reply.';
            } else {
                $text = trim($text . ' The connection closed before the final reply.');
            }
            $code = 0;
        }
        $GLOBALS['newsletter_smtp_last_reply'] = $text;
        return $code;
    }
}

if (!function_exists('newsletter_smtp_command')) {
    /** Send one command line and accept one of the expected reply codes. */
    function newsletter_smtp_command($fp, $command, $expect) {
        // Do not let a write failure inherit the previous step's reply as its
        // explanation.
        $GLOBALS['newsletter_smtp_last_reply'] = '';
        if (@fwrite($fp, $command . "\r\n") === false) {
            return false;
        }
        return in_array(newsletter_smtp_reply($fp), (array) $expect, true);
    }
}

if (!function_exists('newsletter_smtp_connect')) {
    /**
     * Open and authenticate one SMTP connection.
     *
     * Uses PHP's own sockets, so there is no new dependency. Encryption:
     * 'tls' upgrades a port-587 style connection with STARTTLS, 'ssl' opens a
     * TLS socket directly (port 465 style), and blank sends plain SMTP.
     * Authentication is skipped when no username is saved. A rejection is
     * recorded in $GLOBALS['newsletter_smtp_error']; null means no usable
     * connection, so callers can report the reason and retry later.
     *
     * @return array{fp:resource,host:string,port:int}|null
     */
    function newsletter_smtp_connect(array $smtp) {
        $GLOBALS['newsletter_smtp_error'] = '';
        $GLOBALS['newsletter_smtp_last_reply'] = '';
        $host = trim((string) ($smtp['smtp_host'] ?? ''));
        $port = (int) ($smtp['smtp_port'] ?? 0);
        if ($port < 1 || $port > 65535) {
            $port = 587;
        }
        $secure = strtolower(trim((string) ($smtp['smtp_secure'] ?? '')));
        if (!in_array($secure, ['tls', 'ssl', ''], true)) {
            $secure = 'tls';
        }
        $username = trim((string) ($smtp['smtp_username'] ?? ''));
        $password = (string) ($smtp['smtp_password'] ?? '');
        if ($host === '') {
            $GLOBALS['newsletter_smtp_error'] = 'No SMTP host is saved.';
            return null;
        }

        $errno = 0;
        $errstr = '';
        $fp = @stream_socket_client(
            ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port,
            $errno,
            $errstr,
            15
        );
        if (!$fp) {
            // A blank $errstr is a timeout or a non-SMTP service on the port:
            // say so, because "Could not connect — " alone diagnoses nothing.
            if ($errstr === '') {
                $errstr = 'no reply from the server (wrong port, TLS mismatch or timeout)';
            }
            $GLOBALS['newsletter_smtp_error'] = 'Could not connect to ' . $host . ':' . $port . ' — ' . $errstr;
            return null;
        }
        stream_set_timeout($fp, 15);
        $fail = function ($why) use ($fp) {
            // The server's reply is the useful half (550 … no such user); the
            // step name is only context for it.
            $reply = trim((string) ($GLOBALS['newsletter_smtp_last_reply'] ?? ''));
            $GLOBALS['newsletter_smtp_error'] = $reply !== '' ? $reply . ' [' . $why . ']' : $why;
            @fclose($fp);
            return null;
        };

        if (newsletter_smtp_reply($fp) !== 220) {
            return $fail('The server did not greet with 220.');
        }
        $ehlo = 'EHLO ' . (preg_replace('/[^A-Za-z0-9.\-]/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')) ?: 'localhost');
        if (!newsletter_smtp_command($fp, $ehlo, [250])) {
            return $fail('EHLO was rejected.');
        }
        if ($secure === 'tls') {
            if (!newsletter_smtp_command($fp, 'STARTTLS', [220])) {
                return $fail('STARTTLS was rejected.');
            }
            // The 220 above is a successful protocol step, not a server
            // rejection; do not let it masquerade as the handshake error.
            $GLOBALS['newsletter_smtp_last_reply'] = '';
            if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                return $fail('The TLS handshake failed.');
            }
            if (!newsletter_smtp_command($fp, $ehlo, [250])) {
                return $fail('EHLO after STARTTLS was rejected.');
            }
        }
        if ($username !== '') {
            if (!newsletter_smtp_command($fp, 'AUTH LOGIN', [334])) {
                return $fail('AUTH LOGIN was rejected.');
            }
            if (!newsletter_smtp_command($fp, base64_encode($username), [334])) {
                return $fail('The SMTP username was rejected.');
            }
            if (!newsletter_smtp_command($fp, base64_encode($password), [235])) {
                return $fail('The SMTP password was rejected for ' . $username . '.');
            }
        }
        return ['fp' => $fp, 'host' => $host, 'port' => $port];
    }
}

if (!function_exists('newsletter_smtp_send_on')) {
    /**
     * Send one plain-text message on an already authenticated SMTP connection.
     *
     * The connection stays open so a campaign can reuse its authentication.
     * A rejected recipient gets an RSET so the next envelope can start from a
     * clean transaction; callers may still close and reconnect after a false
     * result if the server is not trustworthy.
     */
    function newsletter_smtp_send_on($connection, $from, $to, $subject, $text, $unsubscribeUrl) {
        $domain = preg_replace('/^.*@/', '', $from);
        $headers = [
            'From: ' . $from,
            'To: ' . $to,
            'Subject: ' . $subject,
            'Date: ' . date('r'),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . ($domain !== '' ? $domain : 'localhost') . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ];
        if ($unsubscribeUrl !== '') {
            $headers[] = 'List-Unsubscribe: <' . $unsubscribeUrl . '>';
            // RFC 8058: the mailbox provider may POST to the same URL with
            // List-Unsubscribe=One-Click instead of opening the page.
            $headers[] = 'List-Unsubscribe-Post: List-Unsubscribe=One-Click';
        }
        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", (string) $text));
        // Dot-stuffing happens in newsletter_smtp_send_message_on(), once, so
        // a body line starting with a dot is not doubled twice.
        return newsletter_smtp_send_message_on(
            $connection,
            $from,
            $to,
            implode("\r\n", $headers) . "\r\n\r\n" . implode("\r\n", $lines)
        );
    }
}

if (!function_exists('newsletter_smtp_send_message_on')) {
    /**
     * Hand one already-composed MIME message to an authenticated session.
     *
     * Separated from newsletter_smtp_send_on so a message with an attachment
     * uses the same envelope, dot-stuffing and error reporting as a plain one.
     */
    function newsletter_smtp_send_message_on($connection, $from, $to, $message) {
        $fp = is_array($connection) ? ($connection['fp'] ?? null) : null;
        if (!is_resource($fp)) {
            $GLOBALS['newsletter_smtp_error'] = 'No open SMTP connection.';
            return false;
        }
        $GLOBALS['newsletter_smtp_error'] = '';
        $GLOBALS['newsletter_smtp_last_reply'] = '';
        $fail = function ($why) {
            $reply = trim((string) ($GLOBALS['newsletter_smtp_last_reply'] ?? ''));
            $GLOBALS['newsletter_smtp_error'] = $reply !== '' ? $reply . ' [' . $why . ']' : $why;
            return false;
        };

        if (!newsletter_smtp_command($fp, 'MAIL FROM:<' . $from . '>', [250])) {
            return $fail('MAIL FROM was rejected for ' . $from . '.');
        }
        if (!newsletter_smtp_command($fp, 'RCPT TO:<' . $to . '>', [250, 251])) {
            // Keep the command's own reply for the office; RSET would replace
            // it with its own 250 and hide why the recipient was rejected.
            $reply = trim((string) ($GLOBALS['newsletter_smtp_last_reply'] ?? ''));
            $why = 'RCPT TO was rejected for ' . $to . '.';
            $GLOBALS['newsletter_smtp_error'] = $reply !== '' ? $reply . ' [' . $why . ']' : $why;
            newsletter_smtp_command($fp, 'RSET', [250]);
            return false;
        }
        if (!newsletter_smtp_command($fp, 'DATA', [354])) {
            return $fail('DATA was rejected.');
        }

        $lines = explode("\r\n", (string) $message);
        foreach ($lines as $i => $line) {
            // SMTP ends the message with a lone dot, so a body line that
            // begins with one is doubled to keep it as text.
            if (strpos($line, '.') === 0) {
                $lines[$i] = '.' . $line;
            }
        }
        $data = implode("\r\n", $lines) . "\r\n.\r\n";
        // 354 only allowed the body; it is not the reason a write fails.
        $GLOBALS['newsletter_smtp_last_reply'] = '';
        if (@fwrite($fp, $data) !== strlen($data)) {
            return $fail('The message body could not be written completely.');
        }
        $code = newsletter_smtp_reply($fp);
        if ($code !== 250) {
            return $fail('The server rejected the message with code ' . $code . '.');
        }
        return true;
    }
}

if (!function_exists('newsletter_smtp_close')) {
    /**
     * Politely close a reusable SMTP connection.
     *
     * QUIT is courtesy: the last message is already accepted. Its reply is
     * not awaited, or a silent server would hold a finished send for 15s.
     */
    function newsletter_smtp_close($connection) {
        $fp = is_array($connection) ? ($connection['fp'] ?? null) : null;
        if (is_resource($fp)) {
            @fwrite($fp, "QUIT\r\n");
            @fclose($fp);
        }
    }
}

if (!function_exists('newsletter_mime_with_attachment')) {
    /**
     * A plain-text message with one file attached, as a complete MIME string.
     *
     * Builds the headers and body but sends nothing, so the shape can be
     * checked without a mail server. The filename is reduced to a safe name:
     * it comes from a document reference, never from the browser.
     */
    function newsletter_mime_with_attachment($from, $to, $subject, $text, $filename, $bytes, $boundary = null) {
        $boundary = $boundary !== null ? (string) $boundary : '=_billing_' . bin2hex(random_bytes(12));
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '-', (string) $filename);
        if ($filename === '' || $filename === '-') {
            $filename = 'document.pdf';
        }
        $from = trim(preg_replace('/[\r\n]+/', ' ', (string) $from));
        $to = trim(preg_replace('/[\r\n]+/', ' ', (string) $to));
        $subject = trim(preg_replace('/[\r\n]+/', ' ', (string) $subject));
        $domain = preg_replace('/^.*@/', '', $from);

        $headers = [
            'From: ' . $from,
            'To: ' . $to,
            'Subject: ' . $subject,
            'Date: ' . date('r'),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . ($domain !== '' ? $domain : 'localhost') . '>',
            'MIME-Version: 1.0',
            'Content-Type: multipart/mixed; boundary="' . $boundary . '"',
        ];

        $body = "--" . $boundary . "\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: 8bit\r\n\r\n"
            . str_replace(["\r\n", "\r"], "\n", (string) $text) . "\r\n"
            . "--" . $boundary . "\r\n"
            . 'Content-Type: application/pdf; name="' . $filename . '"' . "\r\n"
            . "Content-Transfer-Encoding: base64\r\n"
            . 'Content-Disposition: attachment; filename="' . $filename . '"' . "\r\n\r\n"
            . chunk_split(base64_encode((string) $bytes), 76, "\r\n")
            . "--" . $boundary . "--";

        return implode("\r\n", $headers) . "\r\n\r\n" . $body;
    }
}

if (!function_exists('newsletter_smtp_send_file')) {
    /**
     * Send one message with a single attachment through the SMTP settings.
     *
     * The one-off counterpart to a campaign: open, authenticate, send, close.
     * $GLOBALS['newsletter_smtp_error'] carries the server's reason on failure.
     */
    function newsletter_smtp_send_file($from, $to, $subject, $text, $filename, $bytes, array $smtp) {
        $connection = newsletter_smtp_connect($smtp);
        if ($connection === null) {
            return false;
        }
        $message = newsletter_mime_with_attachment($from, $to, $subject, $text, $filename, $bytes);
        $sent = newsletter_smtp_send_message_on($connection, $from, $to, $message);
        newsletter_smtp_close($connection);
        return $sent;
    }
}

if (!function_exists('newsletter_smtp_send')) {
    /**
     * Hand one message to the configured SMTP server.
     *
     * One-off sends (confirmations, unsubscribe links and test copies) open
     * and close their own connection. Campaigns reuse one authenticated
     * connection instead; see newsletter_send_campaign().
     */
    function newsletter_smtp_send($from, $to, $subject, $text, $unsubscribeUrl, array $smtp) {
        $connection = newsletter_smtp_connect($smtp);
        if ($connection === null) {
            return false;
        }
        $sent = newsletter_smtp_send_on($connection, $from, $to, $subject, $text, $unsubscribeUrl);
        newsletter_smtp_close($connection);
        return $sent;
    }
}

if (!function_exists('newsletter_send_campaign')) {
    /**
     * Deliver one message to every active subscriber.
     *
     * The campaign opens and authenticates one SMTP connection, then sends
     * every recipient over it. A failed message closes that connection and
     * the next recipient reconnects; a successful run authenticates once.
     *
     * @return array{sent:int,failed:int,errors:array<string,string>}
     */
    function newsletter_send_campaign($db, $subject, $body) {
        $result = ['sent' => 0, 'failed' => 0, 'errors' => []];
        if (!($db instanceof PDO)) {
            return $result;
        }
        try {
            $rows = $db->query(
                "SELECT id, email, name, token FROM newsletter_subscribers
                 WHERE status='active' ORDER BY id"
            )->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return $result;
        }
        $testTransport = isset($GLOBALS['newsletter_mailer']) && is_callable($GLOBALS['newsletter_mailer']);
        $settings = [];
        $from = '';
        if (!$testTransport) {
            $settings = newsletter_settings();
            $from = trim(strip_tags((string) ($settings['email'] ?? '')));
            if ($from === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
                $host = preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? ''));
                if ($host === '') {
                    $host = 'localhost';
                }
                $from = 'no-reply@' . $host;
            }
            $subject = trim(preg_replace('/[\r\n]+/', ' ', (string) $subject));
        }
        $connection = null;
        foreach ($rows as $row) {
            $email = trim((string) ($row['email'] ?? ''));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $result['failed']++;
                $result['errors'][$email] = 'The subscriber address is not valid.';
                continue;
            }
            $token = newsletter_ensure_token($db, $row);
            if ($token === '') {
                // No durable token means no link the reader could use.
                $result['failed']++;
                continue;
            }
            $unsubscribeUrl = newsletter_unsubscribe_url($token);
            $text = newsletter_message($body, $row['name'], $unsubscribeUrl);
            if ($testTransport) {
                // The test callable replaces the whole transport; no SMTP
                // connection is opened even if the saved host is filled in.
                $sent = newsletter_deliver($email, $subject, $text, $unsubscribeUrl);
            } else {
                if ($connection === null) {
                    $connection = newsletter_smtp_connect($settings);
                }
                if ($connection === null) {
                    $sent = false;
                } else {
                    $sent = newsletter_smtp_send_on($connection, $from, $email, $subject, $text, $unsubscribeUrl);
                    if (!$sent) {
                        // A rejected recipient or a broken body leaves the
                        // session in an unknown state, so reconnect for the
                        // next one instead of assuming it is still usable.
                        newsletter_smtp_close($connection);
                        $connection = null;
                    }
                }
            }
            if ($sent) {
                $result['sent']++;
            } else {
                $result['failed']++;
                $why = trim((string) ($GLOBALS['newsletter_smtp_error'] ?? ''));
                $result['errors'][$email] = $why !== '' ? $why : 'The mail transport rejected the message.';
            }
        }
        if ($connection !== null) {
            newsletter_smtp_close($connection);
        }
        return $result;
    }
}
