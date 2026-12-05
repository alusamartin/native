<?php
/**
 * Outreach & messaging helpers.
 *
 * One place for the people the church may contact over SMS, the Africa's Talking
 * gateway, the send history and the SMS stop list. Email campaigns stay in the
 * separate newsletter composer.
 */

require_once __DIR__ . '/db-runtime.php';

if (!function_exists('messaging_settings')) {
    /** The current settings row, cached once per request. */
    function messaging_settings()
    {
        static $loaded = false;
        static $settings = [];
        if ($loaded) {
            return $settings;
        }
        $loaded = true;
        $candidate = $GLOBALS['siteSettings'] ?? null;
        if (is_array($candidate) && $candidate !== []) {
            return $settings = $candidate;
        }
        $db = $GLOBALS['db'] ?? null;
        if ($db instanceof PDO) {
            try {
                $row = $db->query("SELECT * FROM settings LIMIT 1")->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $settings = $row;
                }
            } catch (Exception $e) {
            }
        }
        return $settings;
    }
}

if (!function_exists('messaging_sms_settings')) {
    /** Saved SMS gateway details. */
    function messaging_sms_settings()
    {
        $settings = messaging_settings();
        return [
            'key'      => trim((string) ($settings['sms_api_key'] ?? '')),
            'username' => trim((string) ($settings['sms_username'] ?? '')),
            'sender'   => trim((string) ($settings['sms_sender_id'] ?? '')),
            'endpoint' => (string) ($GLOBALS['messaging_sms_endpoint'] ?? 'https://api.africastalking.com/version1/messaging'),
        ];
    }
}

if (!function_exists('messaging_sms_configured')) {
    /** True when the gateway has everything needed to attempt a send. */
    function messaging_sms_configured()
    {
        $sms = messaging_sms_settings();
        return $sms['key'] !== '' && $sms['username'] !== '' && $sms['sender'] !== '';
    }
}

if (!function_exists('messaging_social_links')) {
    /** Church social links from settings. */
    function messaging_social_links()
    {
        $settings = messaging_settings();
        $whatsapp = messaging_normalize_phone($settings['whatsapp_number'] ?? '');
        $facebook = trim((string) ($settings['facebook'] ?? ''));
        if ($facebook !== '' && !preg_match('#^https?://#i', $facebook)) {
            // Settings stores either a page handle or a full address. A bare
            // handle follows the same convention as the public footer.
            $facebook = (strpos($facebook, '.') !== false || strpos($facebook, '/') !== false)
                ? 'https://' . ltrim($facebook, '/')
                : 'https://www.facebook.com/' . ltrim($facebook, '/');
        }
        return [
            'whatsapp' => $whatsapp !== '' ? 'https://wa.me/' . ltrim($whatsapp, '+') : '',
            'facebook' => $facebook,
        ];
    }
}

if (!function_exists('messaging_normalize_phone')) {
    /**
     * A phone number that can be dialled by the SMS gateway, or ''.
     *
     * Kenyan numbers are written 07xx…, 01xx…, 2547xx… or +2547xx…. They all
     * become +2547xx…; anything else with a plausible length is kept in
     * international form so a visiting number still works.
     */
    function messaging_normalize_phone($phone)
    {
        $phone = trim((string) $phone);
        if ($phone === '') {
            return '';
        }
        $digits = preg_replace('/\D+/', '', $phone);
        if ($digits === '' || $digits === null) {
            return '';
        }
        if (strlen($digits) === 10 && $digits[0] === '0') {
            $digits = '254' . substr($digits, 1);
        } elseif (strlen($digits) === 9 && ($digits[0] === '7' || $digits[0] === '1')) {
            $digits = '254' . $digits;
        }
        if (strlen($digits) < 9 || strlen($digits) > 15) {
            return '';
        }
        return '+' . $digits;
    }
}

if (!function_exists('messaging_audiences')) {
    /**
     * The people groups the office already has, keyed by a short slug.
     *
     * These are not a separate members table: every group is read from the
     * record the person already submitted, so nobody has to be entered twice.
     */
    function messaging_audiences()
    {
        return [
            'rsvps' => [
                'label' => 'Event RSVPs',
                'hint'  => 'People who registered for an event.',
            ],
            'connect' => [
                'label' => 'Next-step requests',
                'hint'  => 'Membership, baptism, counselling and similar requests.',
            ],
            'ministries' => [
                'label' => 'Ministry join requests',
                'hint'  => 'People who asked to serve in a ministry.',
            ],
            'prayer' => [
                'label' => 'Prayer requests (shared)',
                'hint'  => 'Requests marked private are left out.',
            ],
            'contact' => [
                'label' => 'Contact & visit messages',
                'hint'  => 'People who wrote through the website.',
            ],
            'leadership' => [
                'label' => 'Leadership team',
                'hint'  => 'The current exco and office bearers.',
            ],
            'giving' => [
                'label' => 'Givers & pledges',
                'hint'  => 'People who gave a phone number with a pledge.',
            ],
            'all' => [
                'label' => 'Everyone with a contact',
                'hint'  => 'Every group above, with duplicates removed.',
            ],
        ];
    }
}

if (!function_exists('messaging_audience_sources')) {
    /** Fixed table, condition and label behind each SMS audience. */
    function messaging_audience_sources($audience)
    {
        $sources = [
            'rsvps'      => [['event_registrations', '1=1', 'Event RSVP']],
            'connect'    => [['connect_requests', '1=1', 'Next-step request']],
            'ministries' => [['ministry_joins', '1=1', 'Ministry request']],
            'prayer'     => [['prayer_requests', 'is_private=0', 'Prayer request']],
            'contact'    => [['contact_messages', '1=1', 'Contact message']],
            'leadership' => [['excos', '1=1', 'Leadership']],
            'giving'     => [['pledges', "phone <> ''", 'Giver']],
        ];
        if ($audience === 'all') {
            $all = [];
            foreach ($sources as $rows) {
                foreach ($rows as $row) {
                    $all[] = $row;
                }
            }
            return $all;
        }
        return $sources[$audience] ?? [];
    }
}

if (!function_exists('messaging_contacts')) {
    /**
     * Every SMS-capable contact in one audience, de-duplicated by phone.
     *
     * @return array<int,array{name:string,phone:string,source:string}>
     */
    function messaging_contacts($db, $audience = 'all')
    {
        if (!($db instanceof PDO)) {
            return [];
        }
        $sources = messaging_audience_sources((string) $audience);
        if (!$sources) {
            return [];
        }
        $parts = [];
        foreach ($sources as $source) {
            list($table, $where, $label) = $source;
            $parts[] = "SELECT `name`, `phone`, " . $db->quote($label) . " AS `source`"
                . " FROM `$table` WHERE $where";
        }
        $sql = implode(' UNION ALL ', $parts) . ' LIMIT 5000';
        try {
            $rows = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }

        $contacts = [];
        $seen = [];
        foreach ($rows as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $phone = messaging_normalize_phone($row['phone'] ?? '');
            if ($phone === '' || isset($seen[$phone])) {
                continue;
            }
            $seen[$phone] = true;
            $contacts[] = [
                'name'   => $name !== '' ? $name : 'Member',
                'phone'  => $phone,
                'source' => (string) ($row['source'] ?? ''),
            ];
        }
        return $contacts;
    }
}

if (!function_exists('messaging_sms_optout_install')) {
    /** Create the stop list once per request; false means it is unsafe to send. */
    function messaging_sms_optout_install($db)
    {
        static $done = false;
        if ($done) {
            return true;
        }
        if (!($db instanceof PDO)) {
            return false;
        }
        if (!db_runtime_schema_allowed()) {
            try {
                $db->query('SELECT 1 FROM sms_optouts LIMIT 1');
                $done = true;
                return true;
            } catch (Exception $e) {
                return false;
            }
        }
        try {
            $db->exec("CREATE TABLE IF NOT EXISTS sms_optouts (
                id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                phone VARCHAR(20) NOT NULL,
                source VARCHAR(40) NOT NULL DEFAULT 'website',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY phone (phone)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $done = true;
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}

if (!function_exists('messaging_sms_optout_numbers')) {
    /**
     * Normalized numbers that asked for no SMS broadcasts.
     *
     * Null means the stop list could not be read. Callers must fail closed:
     * a broadcast is better postponed than sent to someone who opted out.
     *
     * @return array<string,bool>|null
     */
    function messaging_sms_optout_numbers($db)
    {
        if (!messaging_sms_optout_install($db)) {
            return null;
        }
        try {
            $rows = $db->query("SELECT phone FROM sms_optouts")->fetchAll(PDO::FETCH_COLUMN);
        } catch (Exception $e) {
            return null;
        }
        $numbers = [];
        foreach ($rows as $phone) {
            $phone = messaging_normalize_phone($phone);
            if ($phone !== '') {
                $numbers[$phone] = true;
            }
        }
        return $numbers;
    }
}

if (!function_exists('messaging_sms_optout_add')) {
    /** Stop SMS broadcasts to one number. Repeated requests keep the first date. */
    function messaging_sms_optout_add($db, $phone, $source = 'website')
    {
        $phone = messaging_normalize_phone($phone);
        if ($phone === '' || !messaging_sms_optout_install($db)) {
            return false;
        }
        try {
            $stmt = $db->prepare("INSERT IGNORE INTO sms_optouts (phone, source) VALUES (:phone, :source)");
            $stmt->execute([
                ':phone'  => $phone,
                ':source' => mb_substr(trim((string) $source), 0, 40),
            ]);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}

if (!function_exists('messaging_sms_optout_rows')) {
    /** @return array<int,array{id:int,phone:string,source:string,created_at:string}> */
    function messaging_sms_optout_rows($db, $limit = 1000)
    {
        if (!messaging_sms_optout_install($db)) {
            return [];
        }
        $limit = max(1, min(1000, (int) $limit));
        try {
            return $db->query(
                "SELECT id, phone, source, created_at FROM sms_optouts ORDER BY created_at DESC, id DESC LIMIT $limit"
            )->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }
}

if (!function_exists('messaging_sms_optout_remove')) {
    /** Remove one stop-list row so the office can undo a mistaken request. */
    function messaging_sms_optout_remove($db, $id)
    {
        $id = (int) $id;
        if ($id <= 0 || !messaging_sms_optout_install($db)) {
            return false;
        }
        try {
            $stmt = $db->prepare("DELETE FROM sms_optouts WHERE id = :id");
            $stmt->execute([':id' => $id]);
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            return false;
        }
    }
}

if (!function_exists('messaging_phone_recipients')) {
    /** Unique dialable numbers from a contact list, minus SMS opt-outs. */
    function messaging_phone_recipients(array $contacts, $db = null)
    {
        $db = $db instanceof PDO ? $db : ($GLOBALS['db'] ?? null);
        $optouts = $db instanceof PDO ? messaging_sms_optout_numbers($db) : [];
        if ($optouts === null) {
            // The stop list cannot be trusted right now, so send nothing.
            return [];
        }

        $numbers = [];
        foreach ($contacts as $contact) {
            $phone = messaging_normalize_phone($contact['phone'] ?? '');
            if ($phone !== '' && !isset($optouts[$phone]) && !isset($numbers[$phone])) {
                $numbers[$phone] = [
                    'name'  => (string) ($contact['name'] ?? ''),
                    'phone' => $phone,
                ];
            }
        }
        return array_values($numbers);
    }
}

if (!function_exists('messaging_http_post_form')) {
    /**
     * POST a form and return the HTTP status and response body.
     *
     * Uses cURL when PHP has it and falls back to a stream context otherwise,
     * so the module behaves the same on XAMPP and on a shared host.
     */
    function messaging_http_post_form($url, array $headers, array $fields, &$status, &$body)
    {
        $status = 0;
        $body = '';
        $encoded = http_build_query($fields);
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $encoded,
                CURLOPT_HTTPHEADER     => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT        => 30,
            ]);
            $response = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = (string) curl_error($ch);
            curl_close($ch);
            $body = $response === false ? $error : (string) $response;
            return;
        }

        $context = stream_context_create([
            'http' => [
                'method'        => 'POST',
                'header'        => implode("\r\n", $headers),
                'content'       => $encoded,
                'timeout'       => 30,
                'ignore_errors' => true,
            ],
        ]);
        $response = @file_get_contents($url, false, $context);
        $body = $response === false ? '' : (string) $response;
        if (isset($http_response_header[0])
            && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $status = (int) $m[1];
        }
    }
}

if (!function_exists('messaging_sms_error')) {
    /** Read the gateway's own reason from an error response. */
    function messaging_sms_error($body)
    {
        $body = trim((string) $body);
        if ($body === '') {
            return 'The SMS gateway did not answer.';
        }
        $decoded = json_decode($body, true);
        if (is_array($decoded)) {
            $nested = $decoded['SMSMessageData']['Message'] ?? '';
            if (is_string($nested) && trim($nested) !== '') {
                return mb_substr(trim($nested), 0, 300);
            }
            foreach (['message', 'error', 'detail', 'errors'] as $key) {
                if (!isset($decoded[$key])) {
                    continue;
                }
                $value = $decoded[$key];
                if (is_array($value)) {
                    $value = json_encode($value, JSON_UNESCAPED_SLASHES);
                }
                $value = trim(strip_tags((string) $value));
                if ($value !== '') {
                    return mb_substr($value, 0, 300);
                }
            }
        }
        return mb_substr(strip_tags($body), 0, 300);
    }
}

if (!function_exists('messaging_sms_send_bulk')) {
    /**
     * Deliver one message to every number through Africa's Talking.
     *
     * The provider accepts a comma-separated list of recipients in one form
     * request. Batches keep a large audience from producing an oversized
     * request, and each recipient's own status is read from the response.
     * $GLOBALS['messaging_sms_sender'] (callable) replaces the transport in
     * tests; it receives one dialable number and the message.
     *
     * @return array{sent:int,failed:int,errors:array<string,string>}
     */
    function messaging_sms_send_bulk(array $recipients, $message)
    {
        $result = ['sent' => 0, 'failed' => 0, 'errors' => []];
        $message = trim(str_replace(["\r\n", "\r"], "\n", (string) $message));
        if ($message === '' || mb_strlen($message) > 480) {
            return $result;
        }

        $numbers = [];
        foreach ($recipients as $recipient) {
            $phone = is_array($recipient) ? ($recipient['phone'] ?? '') : $recipient;
            $phone = messaging_normalize_phone($phone);
            if ($phone !== '') {
                $numbers[$phone] = true;
            }
        }
        $numbers = array_keys($numbers);
        if (!$numbers) {
            return $result;
        }

        if (isset($GLOBALS['messaging_sms_sender']) && is_callable($GLOBALS['messaging_sms_sender'])) {
            foreach ($numbers as $phone) {
                $GLOBALS['messaging_sms_error'] = '';
                $ok = (bool) call_user_func($GLOBALS['messaging_sms_sender'], $phone, $message, messaging_sms_settings());
                if ($ok) {
                    $result['sent']++;
                } else {
                    $result['failed']++;
                    $why = trim((string) ($GLOBALS['messaging_sms_error'] ?? ''));
                    $result['errors'][$phone] = $why !== '' ? $why : 'The test transport refused the message.';
                }
            }
            return $result;
        }

        $sms = messaging_sms_settings();
        if ($sms['key'] === '' || $sms['username'] === '' || $sms['sender'] === '') {
            foreach ($numbers as $phone) {
                $result['failed']++;
                $result['errors'][$phone] = 'The SMS gateway is not configured yet.';
            }
            return $result;
        }

        foreach (array_chunk($numbers, 100) as $batch) {
            $status = 0;
            $body = '';
            messaging_http_post_form(
                $sms['endpoint'],
                [
                    'apiKey: ' . $sms['key'],
                    'Accept: application/json',
                ],
                [
                    'username' => $sms['username'],
                    'to'       => implode(',', $batch),
                    'message'  => $message,
                    'from'     => $sms['sender'],
                ],
                $status,
                $body
            );

            $decoded = json_decode($body, true);
            $data = is_array($decoded) && isset($decoded['SMSMessageData']) && is_array($decoded['SMSMessageData'])
                ? $decoded['SMSMessageData']
                : null;
            $summary = is_array($data) ? trim((string) ($data['Message'] ?? '')) : '';

            if ($status < 200 || $status >= 300) {
                $reason = messaging_sms_error($body);
                foreach ($batch as $phone) {
                    $result['failed']++;
                    $result['errors'][$phone] = $reason;
                }
                continue;
            }

            $rows = is_array($data) && isset($data['Recipients']) && is_array($data['Recipients'])
                ? $data['Recipients']
                : [];
            $seen = [];
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $phone = messaging_normalize_phone($row['number'] ?? '');
                if ($phone === '' || !in_array($phone, $batch, true)) {
                    continue;
                }
                $seen[$phone] = true;
                $statusText = strtolower(trim((string) ($row['status'] ?? '')));
                $statusCode = (int) ($row['statusCode'] ?? 0);
                if ($statusText === 'success' || $statusCode === 101) {
                    $result['sent']++;
                } else {
                    $result['failed']++;
                    $why = trim((string) ($row['status'] ?? ''));
                    $result['errors'][$phone] = $why !== '' ? $why : 'The gateway rejected this number.';
                }
            }
            foreach ($batch as $phone) {
                if (isset($seen[$phone])) {
                    continue;
                }
                $result['failed']++;
                $result['errors'][$phone] = $summary !== ''
                    ? $summary
                    : 'The gateway did not return a result for this number.';
            }
        }

        return $result;
    }
}

if (!function_exists('messaging_log_campaign')) {
    /**
     * Keep one row per SMS send attempt, partial or not.
     *
     * Failing to log must never hide the send result, so the insert is quiet.
     */
    function messaging_log_campaign($db, $audience, $message, $recipients, array $result, $error = '')
    {
        if (!($db instanceof PDO)) {
            return;
        }
        $sender = function_exists('admin_current') ? admin_current($db) : null;
        $senderName = trim((string) ($sender['name'] ?? ($_SESSION['SESS_FIRST_NAME'] ?? '')));
        $senderEmail = trim((string) ($sender['email'] ?? ($_SESSION['SESS_EMAIL'] ?? '')));
        try {
            $db->prepare("INSERT INTO messaging_campaigns
                (channel, audience, subject, message, recipients, sent_count, failed_count, error,
                 sent_by, sent_by_email, sent_at)
                VALUES (:channel, :audience, :subject, :message, :recipients, :sent, :failed, :error,
                 :by, :by_email, :at)")
                ->execute([
                    ':channel'    => 'sms',
                    ':audience'   => (string) $audience,
                    ':subject'    => '',
                    ':message'    => (string) $message,
                    ':recipients' => (int) $recipients,
                    ':sent'       => (int) ($result['sent'] ?? 0),
                    ':failed'     => (int) ($result['failed'] ?? 0),
                    ':error'      => (string) $error,
                    ':by'         => $senderName !== '' ? $senderName : 'Admin',
                    ':by_email'   => $senderEmail,
                    ':at'         => date('Y-m-d H:i:s'),
                ]);
        } catch (Exception $e) {
        }
    }
}

if (!function_exists('messaging_recent_campaigns')) {
    /** The latest SMS send attempts. */
    function messaging_recent_campaigns($db, $limit = 12)
    {
        if (!($db instanceof PDO)) {
            return [];
        }
        $limit = max(1, min(50, (int) $limit));
        try {
            return $db->query(
                "SELECT * FROM messaging_campaigns WHERE channel='sms' ORDER BY id DESC LIMIT $limit"
            )->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }
}

if (!function_exists('messaging_campaign_totals')) {
    /** Sent/failed/campaign counts for SMS in the last $days days. */
    function messaging_campaign_totals($db, $days = 30)
    {
        $totals = ['campaigns' => 0, 'sent' => 0, 'failed' => 0];
        if (!($db instanceof PDO)) {
            return $totals;
        }
        $since = date('Y-m-d H:i:s', time() - (max(1, (int) $days) * 86400));
        try {
            $stmt = $db->prepare(
                "SELECT COUNT(*) AS campaigns,
                        COALESCE(SUM(sent_count), 0) AS sent,
                        COALESCE(SUM(failed_count), 0) AS failed
                 FROM messaging_campaigns
                 WHERE channel='sms' AND sent_at >= :since"
            );
            $stmt->execute([':since' => $since]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $totals = [
                'campaigns' => (int) ($row['campaigns'] ?? 0),
                'sent'      => (int) ($row['sent'] ?? 0),
                'failed'    => (int) ($row['failed'] ?? 0),
            ];
        } catch (Exception $e) {
        }
        return $totals;
    }
}
