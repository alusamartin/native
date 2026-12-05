<?php
/**
 * Church Functions v2 — shared helpers + self-healing schema
 * International-standard modules: Sermons, Ministries/Small Groups,
 * Prayer Requests, Testimonies, Live Stream, Connect (membership,
 * volunteering, baptism, counselling), Event RSVP + calendar links,
 * Giving receipt refs + recurring flags, Newsletter subscribers.
 *
 * Usage: include once AFTER connect.php on the pages and handlers that need
 * these helpers or the self-healing schema. The per-page SEO block deliberately
 * does not load this file: it needs only the series helpers, which live in
 * series-functions.php (required below) and carry no schema checks.
 * Tables are created with CREATE TABLE IF NOT EXISTS so XAMPP/cPanel
 * works without a manual import. The .sql twin lives in
 * database/migrate-v2-church-functions.sql for Laravel/WordPress import.
 */

require_once __DIR__ . '/db-runtime.php';

if (!function_exists('church_ensure_schema')) {
    function church_ensure_schema($db) {
        static $done = false;
        if ($done) return;
        $done = true;
        // Runtime requests may not create or alter tables. The privileged
        // migration command owns this schema in production.
        if (!db_runtime_schema_allowed()) return;
        try {
            // --- Sermons ---
            $db->exec("CREATE TABLE IF NOT EXISTS sermons (
                id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(200) NOT NULL,
                series VARCHAR(150) NOT NULL DEFAULT '',
                speaker VARCHAR(120) NOT NULL DEFAULT '',
                sermon_date DATE NULL,
                scripture VARCHAR(150) NOT NULL DEFAULT '',
                description TEXT NOT NULL,
                audio_url VARCHAR(500) NOT NULL DEFAULT '',
                video_url VARCHAR(500) NOT NULL DEFAULT '',
                youtube_id VARCHAR(50) NOT NULL DEFAULT '',
                video_file VARCHAR(255) NOT NULL DEFAULT '',
                audio_file VARCHAR(255) NOT NULL DEFAULT '',
                video_poster VARCHAR(255) NOT NULL DEFAULT '',
                image VARCHAR(255) NOT NULL DEFAULT '',
                duration VARCHAR(20) NOT NULL DEFAULT '',
                status VARCHAR(20) NOT NULL DEFAULT 'published',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            // --- Ministries / Small Groups ---
            $db->exec("CREATE TABLE IF NOT EXISTS ministries (
                id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(150) NOT NULL,
                slug VARCHAR(150) NOT NULL DEFAULT '',
                category VARCHAR(60) NOT NULL DEFAULT 'ministry',
                description TEXT NOT NULL,
                leader VARCHAR(120) NOT NULL DEFAULT '',
                meeting_day VARCHAR(60) NOT NULL DEFAULT '',
                meeting_time VARCHAR(60) NOT NULL DEFAULT '',
                venue VARCHAR(150) NOT NULL DEFAULT '',
                image VARCHAR(255) NOT NULL DEFAULT '',
                whatsapp VARCHAR(60) NOT NULL DEFAULT '',
                status VARCHAR(20) NOT NULL DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $db->exec("CREATE TABLE IF NOT EXISTS ministry_joins (
                id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                ministry_id INT(11) NOT NULL,
                name VARCHAR(120) NOT NULL,
                email VARCHAR(120) NOT NULL DEFAULT '',
                phone VARCHAR(40) NOT NULL DEFAULT '',
                message TEXT NOT NULL,
                join_date DATE NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            // --- Prayer requests ---
            $db->exec("CREATE TABLE IF NOT EXISTS prayer_requests (
                id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(120) NOT NULL,
                email VARCHAR(120) NOT NULL DEFAULT '',
                phone VARCHAR(40) NOT NULL DEFAULT '',
                category VARCHAR(60) NOT NULL DEFAULT 'general',
                request_text TEXT NOT NULL,
                is_private TINYINT(1) NOT NULL DEFAULT 1,
                allow_share TINYINT(1) NOT NULL DEFAULT 0,
                status VARCHAR(20) NOT NULL DEFAULT 'new',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            // --- Testimonies ---
            $db->exec("CREATE TABLE IF NOT EXISTS testimonies (
                id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(120) NOT NULL,
                title VARCHAR(200) NOT NULL DEFAULT '',
                body TEXT NOT NULL,
                image VARCHAR(255) NOT NULL DEFAULT '',
                status VARCHAR(20) NOT NULL DEFAULT 'pending',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            // --- Connect / Next Steps (membership, volunteer, baptism, counselling) ---
            $db->exec("CREATE TABLE IF NOT EXISTS connect_requests (
                id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                type VARCHAR(30) NOT NULL DEFAULT 'membership',
                name VARCHAR(120) NOT NULL,
                email VARCHAR(120) NOT NULL DEFAULT '',
                phone VARCHAR(40) NOT NULL DEFAULT '',
                details TEXT NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'new',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            // --- Contact & visit messages (kept even if mail delivery fails) ---
            $db->exec("CREATE TABLE IF NOT EXISTS contact_messages (
                id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                form_type VARCHAR(20) NOT NULL DEFAULT 'contact',
                name VARCHAR(120) NOT NULL,
                email VARCHAR(150) NOT NULL DEFAULT '',
                phone VARCHAR(40) NOT NULL DEFAULT '',
                subject VARCHAR(80) NOT NULL DEFAULT '',
                service VARCHAR(100) NOT NULL DEFAULT '',
                visit_date VARCHAR(20) NOT NULL DEFAULT '',
                guests VARCHAR(20) NOT NULL DEFAULT '',
                message TEXT NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'new',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            // --- Sermon series: a cover image and a short description per name ---
            $db->exec("CREATE TABLE IF NOT EXISTS sermon_series (
                name VARCHAR(150) NOT NULL PRIMARY KEY,
                description VARCHAR(300) NOT NULL DEFAULT '',
                image VARCHAR(255) NOT NULL DEFAULT '',
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            // --- Newsletter subscribers ---
            $db->exec("CREATE TABLE IF NOT EXISTS newsletter_subscribers (
                id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(150) NOT NULL,
                name VARCHAR(120) NOT NULL DEFAULT '',
                status VARCHAR(20) NOT NULL DEFAULT 'pending',
                token CHAR(32) NULL DEFAULT NULL,
                unsub_link_sent_at DATETIME NULL DEFAULT NULL,
                confirm_token CHAR(64) NULL DEFAULT NULL,
                confirm_sent_at DATETIME NULL DEFAULT NULL,
                confirmed_at DATETIME NULL DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY (email),
                UNIQUE KEY (token)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            // Every subscriber gets a private token, so each newsletter can
            // carry an unsubscribe link that works for that reader only. Older
            // copies get the column, one token per row, and the index.
            $ncols = [];
            try {
                foreach ($db->query("SHOW COLUMNS FROM newsletter_subscribers")->fetchAll(PDO::FETCH_ASSOC) as $c) { $ncols[] = $c['Field']; }
            } catch (Exception $e) { $ncols = []; }
            if (!in_array('token', $ncols, true)) {
                try {
                    $db->exec("ALTER TABLE newsletter_subscribers ADD COLUMN token CHAR(32) NULL DEFAULT NULL");
                    $fill = $db->query("SELECT id FROM newsletter_subscribers WHERE token IS NULL OR token=''")->fetchAll(PDO::FETCH_COLUMN);
                    $fillToken = $db->prepare("UPDATE newsletter_subscribers SET token=:t WHERE id=:id");
                    foreach ($fill as $sid) {
                        $fillToken->execute([':t' => bin2hex(random_bytes(16)), ':id' => (int) $sid]);
                    }
                    $db->exec("ALTER TABLE newsletter_subscribers ADD UNIQUE KEY uniq_newsletter_token (token)");
                } catch (Exception $e) {}
            }

            // Every confirmed send, so the office can see what went out, how
            // many addresses it reached and who pressed send.
            $db->exec("CREATE TABLE IF NOT EXISTS newsletter_sends (
                id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                subject VARCHAR(200) NOT NULL,
                body TEXT NULL DEFAULT NULL,
                error TEXT NULL DEFAULT NULL,
                recipients INT(11) NOT NULL DEFAULT 0,
                sent_count INT(11) NOT NULL DEFAULT 0,
                failed_count INT(11) NOT NULL DEFAULT 0,
                sent_by VARCHAR(120) NOT NULL DEFAULT '',
                sent_by_email VARCHAR(150) NOT NULL DEFAULT '',
                sent_at DATETIME NULL DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            // Test copies carry a real unsubscribe token, but its own row so
            // the admin's address is never added to the subscriber list.
            $db->exec("CREATE TABLE IF NOT EXISTS newsletter_test_tokens (
                token CHAR(64) NOT NULL,
                email VARCHAR(150) NOT NULL,
                PRIMARY KEY (token),
                UNIQUE KEY (email)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            // One row per SMS or email broadcast, so the office can see what
            // went out, who sent it and why anything failed.
            $db->exec("CREATE TABLE IF NOT EXISTS messaging_campaigns (
                id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                channel VARCHAR(10) NOT NULL DEFAULT 'sms',
                audience VARCHAR(40) NOT NULL DEFAULT '',
                subject VARCHAR(200) NOT NULL DEFAULT '',
                message TEXT NULL DEFAULT NULL,
                recipients INT(11) NOT NULL DEFAULT 0,
                sent_count INT(11) NOT NULL DEFAULT 0,
                failed_count INT(11) NOT NULL DEFAULT 0,
                error TEXT NULL DEFAULT NULL,
                sent_by VARCHAR(120) NOT NULL DEFAULT '',
                sent_by_email VARCHAR(150) NOT NULL DEFAULT '',
                sent_at DATETIME NULL DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY channel_sent (channel, sent_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            // Numbers that asked the church to stop sending SMS broadcasts.
            // The send path checks this list again immediately before delivery.
            $db->exec("CREATE TABLE IF NOT EXISTS sms_optouts (
                id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                phone VARCHAR(20) NOT NULL,
                source VARCHAR(40) NOT NULL DEFAULT 'website',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY phone (phone)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            // The message body is kept with each send so the office can read
            // exactly what was mailed later. Older rows have no body.
            try {
                $sendBody = $db->query("SHOW COLUMNS FROM newsletter_sends LIKE 'body'");
                if (!$sendBody->fetch()) {
                    $db->exec("ALTER TABLE newsletter_sends ADD COLUMN body TEXT NULL DEFAULT NULL AFTER subject");
                }
                $sendError = $db->query("SHOW COLUMNS FROM newsletter_sends LIKE 'error'");
                if (!$sendError->fetch()) {
                    $db->exec("ALTER TABLE newsletter_sends ADD COLUMN error TEXT NULL DEFAULT NULL AFTER body");
                }
            } catch (Exception $e) {}

            // When the fallback unsubscribe form last emailed this address its
            // link, so one visitor cannot flood an inbox by resubmitting.
            if (!in_array('unsub_link_sent_at', $ncols, true)) {
                try {
                    $db->exec("ALTER TABLE newsletter_subscribers ADD COLUMN unsub_link_sent_at DATETIME NULL DEFAULT NULL");
                } catch (Exception $e) {}
            }

            // Double opt-in: a signup stays pending and gets no campaign
            // until its confirmation link is pressed.
            foreach ([
                'confirm_token' => "CHAR(64) NULL DEFAULT NULL",
                'confirm_sent_at' => "DATETIME NULL DEFAULT NULL",
                'confirmed_at' => "DATETIME NULL DEFAULT NULL",
            ] as $confirmCol => $confirmDef) {
                if (!in_array($confirmCol, $ncols, true)) {
                    try {
                        $db->exec("ALTER TABLE newsletter_subscribers ADD COLUMN $confirmCol $confirmDef");
                    } catch (Exception $e) {}
                }
            }

            // --- Event RSVPs ---
            $db->exec("CREATE TABLE IF NOT EXISTS event_registrations (
                id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                event_id INT(11) NOT NULL,
                name VARCHAR(120) NOT NULL,
                email VARCHAR(120) NOT NULL DEFAULT '',
                phone VARCHAR(40) NOT NULL DEFAULT '',
                guests INT(11) NOT NULL DEFAULT 1,
                notes TEXT NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'registered',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX (event_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            // --- Events: machine-readable datetimes for calendar links ---
            $ecols = [];
            try {
                foreach ($db->query("SHOW COLUMNS FROM events")->fetchAll(PDO::FETCH_ASSOC) as $c) { $ecols[] = $c['Field']; }
            } catch (Exception $e) { $ecols = []; }
            $eadd = function ($name, $def) use ($db, $ecols) {
                if (!in_array($name, $ecols)) {
                    try { $db->exec("ALTER TABLE events ADD COLUMN $name $def"); } catch (Exception $e2) {}
                }
            };
            $eadd('start_datetime', "DATETIME NULL");
            $eadd('end_datetime', "DATETIME NULL");
            $eadd('image', "VARCHAR(255) NOT NULL DEFAULT ''");

            // --- Giving: receipt refs + recurring flags ---
            $pcols = [];
            try {
                foreach ($db->query("SHOW COLUMNS FROM pledges")->fetchAll(PDO::FETCH_ASSOC) as $c) { $pcols[] = $c['Field']; }
            } catch (Exception $e) { $pcols = []; }
            $padd = function ($name, $def) use ($db, $pcols) {
                if (!in_array($name, $pcols)) {
                    try { $db->exec("ALTER TABLE pledges ADD COLUMN $name $def"); } catch (Exception $e2) {}
                }
            };
            $padd('receipt_ref', "VARCHAR(30) NOT NULL DEFAULT ''");
            $padd('is_recurring', "TINYINT(1) NOT NULL DEFAULT 0");
            $padd('recurrence', "VARCHAR(20) NOT NULL DEFAULT ''");
            // One-time backfill: deterministic refs for rows created before this feature.
            try {
                $db->exec("UPDATE pledges SET receipt_ref = CONCAT('GFC-', DATE_FORMAT(COALESCE(date, CURDATE()), '%Y%m'), '-', UPPER(SUBSTRING(MD5(CONCAT(id, name, phone)), 1, 6))) WHERE receipt_ref IS NULL OR receipt_ref = ''");
            } catch (Exception $e2) {}
            // --- Livestream / media settings on settings table ---
            $cols = [];
            try {
                $st = $db->query("SHOW COLUMNS FROM settings");
                foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $c) { $cols[] = $c['Field']; }
            } catch (Exception $e) { $cols = []; }
            $add = function ($name, $def) use ($db, $cols) {
                if (!in_array($name, $cols)) {
                    try { $db->exec("ALTER TABLE settings ADD COLUMN $name $def"); } catch (Exception $e) {}
                }
            };
            $add('youtube_channel', "VARCHAR(200) NOT NULL DEFAULT ''");
            $add('livestream_url', "VARCHAR(500) NOT NULL DEFAULT ''");
            $add('livestream_embed', "TEXT NOT NULL");
            $add('service_times_text', "VARCHAR(500) NOT NULL DEFAULT ''");
            $add('livestream_active', "TINYINT(1) NOT NULL DEFAULT 0");
            $add('podcast_cover', "VARCHAR(255) NOT NULL DEFAULT ''");
            $add('site_url', "VARCHAR(255) NOT NULL DEFAULT ''");
            // Newsletter delivery: SMTP only; blank host fails with an error.
            $add('smtp_host', "VARCHAR(255) NOT NULL DEFAULT ''");
            $add('smtp_port', "SMALLINT UNSIGNED NOT NULL DEFAULT 587");
            $add('smtp_username', "VARCHAR(255) NOT NULL DEFAULT ''");
            $add('smtp_password', "VARCHAR(255) NOT NULL DEFAULT ''");
            $add('smtp_secure', "VARCHAR(10) NOT NULL DEFAULT 'tls'");
            // Outreach module: bulk SMS gateway and the church's WhatsApp line.
            $add('sms_api_key', "VARCHAR(255) NOT NULL DEFAULT ''");
            $add('sms_username', "VARCHAR(100) NOT NULL DEFAULT ''");
            $add('sms_sender_id', "VARCHAR(50) NOT NULL DEFAULT ''");
            $add('whatsapp_number', "VARCHAR(50) NOT NULL DEFAULT ''");

            // --- Sermons: uploaded video / audio files (upgrades existing installs) ---
            $scols = [];
            try {
                foreach ($db->query("SHOW COLUMNS FROM sermons")->fetchAll(PDO::FETCH_ASSOC) as $c) { $scols[] = $c['Field']; }
            } catch (Exception $e) { $scols = []; }
            $sadd = function ($name, $def) use ($db, $scols) {
                if (!in_array($name, $scols)) {
                    try { $db->exec("ALTER TABLE sermons ADD COLUMN $name $def"); } catch (Exception $e2) {}
                }
            };
            $sadd('video_file', "VARCHAR(255) NOT NULL DEFAULT ''");
            $sadd('audio_file', "VARCHAR(255) NOT NULL DEFAULT ''");
            $sadd('video_poster', "VARCHAR(255) NOT NULL DEFAULT ''");
        } catch (Exception $e) {
            // Schema ensure must never break the public site.
        }
    }
}

if (!function_exists('church_youtube_id')) {
    function church_youtube_id($url) {
        $url = trim((string)$url);
        if ($url === '') return '';
        if (preg_match('/^[A-Za-z0-9_-]{6,20}$/', $url)) return $url; // raw id
        if (preg_match('/(?:youtube\.com\/(?:watch\?.*v=|embed\/|live\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{6,20})/', $url, $m)) {
            return $m[1];
        }
        return '';
    }
}

// The sermon series helpers live in their own file, because the per-page SEO
// block loads them from <head> and cannot afford this file's schema bootstrap.
require_once __DIR__ . '/series-functions.php';

if (!function_exists('church_receipt_ref')) {
    /** Generate a human-friendly giving receipt reference, e.g. GFC-202609-A1B2C3 */
    function church_receipt_ref() {
        return 'GFC-' . date('Ym') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }
}

if (!function_exists('church_absolute_url')) {
    /** Absolute URL for a site-relative media path (structured data needs one). */
    function church_absolute_url($url) {
        $url = trim((string) $url);
        if ($url === '' || preg_match('#^(https?:)?//#i', $url) || strpos($url, 'data:') === 0) {
            return $url;
        }
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if ($host === '') return $url;
        $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
        return $proto . '://' . $host . $dir . '/' . ltrim($url, '/');
    }
}

if (!function_exists('church_event_start')) {
    /** Machine-readable start/end DateTimes for an event row (null when unset). */
    function church_event_start($row) {
        if (!empty($row['start_datetime']) && $row['start_datetime'] !== '0000-00-00 00:00:00') {
            try { return new DateTime($row['start_datetime']); } catch (Exception $e) {}
        }
        return null;
    }
}

if (!function_exists('church_event_end')) {
    function church_event_end($row, $start = null) {
        if (!empty($row['end_datetime']) && $row['end_datetime'] !== '0000-00-00 00:00:00') {
            try { return new DateTime($row['end_datetime']); } catch (Exception $e) {}
        }
        if ($start instanceof DateTime) { $e = clone $start; $e->modify('+2 hours'); return $e; }
        return null;
    }
}

if (!function_exists('event_date_long')) {
    /**
     * "Friday, 27 November 2026" for a stored event date. Falls back to the raw
     * value when it is not a parseable date, so nothing renders blank.
     */
    function event_date_long($date)
    {
        $ts = strtotime((string) $date);
        if ($ts === false) {
            return (string) $date;
        }
        return date('l, j F Y', $ts);
    }
}

if (!function_exists('church_event_photo')) {
    /**
     * Shared editorial photo for an event that has no image of its own.
     * Every event maps to a different file, so neighbouring cards never repeat
     * the same picture (the old theme rotated just three banner backgrounds).
     */
    function church_event_photo($id) {
        $pool = [
            'images/photos/event-worship.jpg',
            'images/photos/event-prayer.jpg',
            'images/photos/event-youth.jpg',
            'images/photos/event-fellowship.jpg',
            'images/photos/event-outreach.jpg',
            'images/photos/event-community.jpg',
        ];
        $id = (int) $id;
        $count = count($pool);
        $start = ($id > 0 ? $id - 1 : 0) % $count;
        // Skip slots whose photo has not been added yet, so a missing file can
        // never leave a broken image on the page.
        for ($i = 0; $i < $count; $i++) {
            $candidate = $pool[($start + $i) % $count];
            if (is_file(dirname(__DIR__) . '/' . $candidate)) {
                return asset_versioned($candidate);
            }
        }
        // No editorial photos installed yet: fall back to the shared gallery
        // photo, which always exists, rather than an empty <img>.
        return asset_versioned('images/photos/gallery-fallback.jpg');
    }
}

if (!function_exists('church_event_image')) {
    /** Photo for an event card/page: its own upload when set, else its pool photo. */
    function church_event_image($row) {
        $file = trim((string) ($row['image'] ?? ''));
        if ($file !== '') {
            $resolved = media_url($file, '');
            if ($resolved !== '') {
                return $resolved;
            }
        }
        return church_event_photo($row['id'] ?? 0);
    }
}

if (!function_exists('church_gcal_link')) {
    /** Google Calendar "add event" link (floating local time). */
    function church_gcal_link($title, DateTime $start, DateTime $end, $venue = '', $desc = '') {
        $params = [
            'action' => 'TEMPLATE',
            'text' => $title,
            'dates' => $start->format('Ymd\THis') . '/' . $end->format('Ymd\THis'),
        ];
        if ($venue !== '') $params['location'] = $venue;
        if ($desc !== '') $params['details'] = $desc;
        return 'https://calendar.google.com/calendar/render?' . http_build_query($params);
    }
}

if (!function_exists('church_livestream_alias')) {
    // placeholder to keep naming consistent (no-op)
    function church_livestream_alias() { return true; }
}

if (!function_exists('church_get_settings')) {
    function church_get_settings($db) {
        try {
            $s = $db->query("SELECT * FROM settings LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            return $s ?: [];
        } catch (Exception $e) { return []; }
    }
}

if (!function_exists('church_is_live')) {
    /**
     * True while the church is streaming.
     *
     * The "Live Now" switch on the settings page is the real signal — a stream
     * link stays saved between services, so a URL alone must not light the badge.
     * Rows created before that column existed fall back to the link heuristic.
     */
    function church_is_live($settings) {
        if (array_key_exists('livestream_active', $settings) && $settings['livestream_active'] !== null && $settings['livestream_active'] !== '') {
            return (int) $settings['livestream_active'] === 1;
        }
        $url = trim($settings['livestream_url'] ?? '');
        if ($url === '') return false;
        return (stripos($url, 'live') !== false || !empty($settings['livestream_embed']));
    }
}

if (!function_exists('church_youtube_channel_url')) {
    /**
     * A channel's YouTube page, or its /live page, from a UC… id, @handle,
     * username or channel URL. '' when the value is not a channel.
     *
     * A channel is only ever linked: YouTube's undocumented channel live
     * embed (embed/live_stream?channel=…) answers "This video is unavailable"
     * for most channels — checked on 3 December 2026 with two channels
     * streaming around the clock — so this site embeds a broadcast video id
     * only. Keep the watch page's player driven by that id, not by a channel.
     */
    function church_youtube_channel_url($value, $live = false) {
        $value = trim((string) $value);
        if ($value === '') return '';
        if (preg_match('~^UC[A-Za-z0-9_-]{20,}$~', $value)) {
            $path = 'channel/' . $value;
        } elseif (preg_match('~youtube\.com/(channel/UC[A-Za-z0-9_-]{20,}|@[A-Za-z0-9_.-]+)~i', $value, $m)) {
            $path = $m[1];
        } elseif (preg_match('~^@[A-Za-z0-9_.-]+$~', $value)) {
            $path = $value;
        } elseif (preg_match('~^[A-Za-z0-9_.-]{3,40}$~', $value)) {
            $path = '@' . $value; // a bare legacy username
        } else {
            return '';
        }
        return 'https://www.youtube.com/' . $path . ($live ? '/live' : '');
    }
}

if (!function_exists('church_podcast_feed_url')) {
    /** Absolute URL of the sermon podcast feed; '' when there is no request host (CLI). */
    function church_podcast_feed_url() {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if ($host === '') return '';
        $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
        return $proto . '://' . $host . $dir . '/podcast.php';
    }
}

if (!function_exists('church_upload_limits_text')) {
    /** "2M per file (8M per form)" — shown as help text on the upload forms. */
    function church_upload_limits_text() {
        return (ini_get('upload_max_filesize') ?: '2M') . ' per file (' . (ini_get('post_max_size') ?: '8M') . ' per form)';
    }
}

if (!function_exists('church_upload_error_text')) {
    /** Friendly sentence for a ?failed= code from a sermon upload form. */
    function church_upload_error_text($code) {
        $map = [
            'csrf'   => 'Your session expired before the form was sent. Please try again.',
            'size'   => 'That file is larger than this server accepts. Upload large recordings to YouTube and paste the link instead.',
            'type'   => 'Unsupported file type. Video: mp4 or webm. Audio: mp3, m4a or wav.',
            'mime'   => 'The file contents did not match its extension, so it was rejected. Please choose the real video or audio file.',
            'upload' => 'The upload could not be saved. Please check that the uploads folder is writable and try again.',
        ];
        return $map[$code] ?? '';
    }
}

if (!function_exists('church_media_upload')) {
    /**
     * Validate and store an uploaded sermon video or audio file.
     *
     * Returns ['file' => 'sermon_…mp4', 'error' => ''] on success, an empty
     * 'file' with '' when no file was chosen, and an error code otherwise:
     * 'size' | 'type' | 'mime' | 'upload'. Every name is generated here from
     * random bytes, so a client-supplied filename can never reach the disk.
     */
    function church_media_upload($field, $kind = 'video') {
        $out = ['file' => '', 'error' => ''];
        if (empty($_FILES[$field]) || !is_array($_FILES[$field])) return $out;
        $f = $_FILES[$field];
        if (!isset($f['error']) || is_array($f['error'])) return $out;
        $err = (int) $f['error'];
        if ($err === UPLOAD_ERR_NO_FILE) return $out;
        if ($err !== UPLOAD_ERR_OK) {
            $out['error'] = ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) ? 'size' : 'upload';
            return $out;
        }

        // Only formats a browser can play back are accepted; anything else
        // belongs on YouTube, linked instead of uploaded.
        $rules = $kind === 'audio'
            ? [
                'ext'  => ['mp3', 'm4a', 'wav', 'ogg', 'aac'],
                'mime' => ['audio/mpeg', 'audio/mp4', 'audio/x-m4a', 'audio/wav', 'audio/x-wav', 'audio/wave', 'audio/ogg', 'audio/aac', 'audio/aacp', 'audio/x-hx-aac-adts'],
                'max'  => 64 * 1024 * 1024,
            ]
            : [
                'ext'  => ['mp4', 'm4v', 'webm', 'ogv'],
                'mime' => ['video/mp4', 'video/x-m4v', 'video/webm', 'video/ogg'],
                'max'  => 512 * 1024 * 1024,
            ];
        $ext = strtolower((string) pathinfo((string) ($f['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, $rules['ext'], true)) { $out['error'] = 'type'; return $out; }
        if ((int) ($f['size'] ?? 0) > $rules['max']) { $out['error'] = 'size'; return $out; }

        $tmp = (string) ($f['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) { $out['error'] = 'upload'; return $out; }

        if (function_exists('finfo_open')) {
            $fi = finfo_open(FILEINFO_MIME_TYPE);
            if ($fi) {
                $mime = (string) finfo_file($fi, $tmp);
                finfo_close($fi);
                if ($mime !== '' && !in_array($mime, $rules['mime'], true)) { $out['error'] = 'mime'; return $out; }
            }
        }

        $stored = 'sermon_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $dir = dirname(__DIR__) . '/uploads/';
        if (!is_dir($dir) || !move_uploaded_file($tmp, $dir . $stored)) { $out['error'] = 'upload'; return $out; }
        $out['file'] = $stored;
        return $out;
    }
}

if (!function_exists('church_media_delete')) {
    /** Remove a sermon upload (refuses anything outside uploads/sermon_*). */
    function church_media_delete($file) {
        $file = basename(trim((string) $file));
        if ($file === '' || strpos($file, 'sermon_') !== 0) return false;
        $path = dirname(__DIR__) . '/uploads/' . $file;
        if (!is_file($path)) return false;
        return @unlink($path);
    }
}

if (!function_exists('church_poster_upload')) {
    /** The optional video poster: an auto-captured frame or an image chosen by the admin. */
    function church_poster_upload($field) {
        $out = ['file' => '', 'error' => ''];
        if (empty($_FILES[$field]) || !is_array($_FILES[$field])) return $out;
        $f = $_FILES[$field];
        if (!isset($f['error']) || is_array($f['error'])) return $out;
        $err = (int) $f['error'];
        if ($err === UPLOAD_ERR_NO_FILE) return $out;
        if ($err !== UPLOAD_ERR_OK) { $out['error'] = 'upload'; return $out; }

        $ext = strtolower((string) pathinfo((string) ($f['name'] ?? ''), PATHINFO_EXTENSION));
        $ext = $ext === 'jpeg' ? 'jpg' : $ext;
        if (!in_array($ext, ['jpg', 'png', 'webp'], true)) { $out['error'] = 'type'; return $out; }
        if ((int) ($f['size'] ?? 0) > 5 * 1024 * 1024) { $out['error'] = 'size'; return $out; }

        $tmp = (string) ($f['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) { $out['error'] = 'upload'; return $out; }
        if (function_exists('finfo_open')) {
            $fi = finfo_open(FILEINFO_MIME_TYPE);
            if ($fi) {
                $mime = (string) finfo_file($fi, $tmp);
                finfo_close($fi);
                if ($mime !== '' && !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) { $out['error'] = 'mime'; return $out; }
            }
        }

        $stored = 'sermon_poster_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $dir = dirname(__DIR__) . '/uploads/';
        if (!is_dir($dir) || !move_uploaded_file($tmp, $dir . $stored)) { $out['error'] = 'upload'; return $out; }
        $out['file'] = $stored;
        return $out;
    }
}

if (!function_exists('church_playable_src')) {
    /**
     * A URL a browser can play inline for the given kind, or ''.
     *
     * Direct media files (mp4/webm, mp3/m4a) are played in the page. Page
     * links (YouTube, SoundCloud, Dropbox viewers) are not playable, so the
     * templates fall back to an open/download link instead of a broken player.
     */
    function church_playable_src($url, $kind = 'video') {
        $url = trim((string) $url);
        if ($url === '') return '';
        $exts = $kind === 'audio' ? 'mp3|m4a|wav|ogg|aac' : 'mp4|m4v|webm|ogv';
        // A different delimiter per pattern: '#' is also an extension terminator.
        if (preg_match('~^https?://~i', $url)) {
            return preg_match('~\.(' . $exts . ')(\?|#|$)~i', $url) ? $url : '';
        }
        $resolved = media_url($url, '');
        if ($resolved !== '' && preg_match('~\.(' . $exts . ')(\?|$)~i', $resolved)) return $resolved;
        return '';
    }
}

if (!function_exists('church_sermon_video_file')) {
    /** Public URL of the uploaded video ('' when unset or missing). */
    function church_sermon_video_file($row) {
        $file = trim((string) ($row['video_file'] ?? ''));
        return $file === '' ? '' : media_url($file, '');
    }
}

if (!function_exists('church_sermon_audio_file')) {
    /** Public URL of the uploaded audio ('' when unset or missing). */
    function church_sermon_audio_file($row) {
        $file = trim((string) ($row['audio_file'] ?? ''));
        return $file === '' ? '' : media_url($file, '');
    }
}

if (!function_exists('church_sermon_poster_src')) {
    /** Poster for the video player and listing thumbnails: captured frame, else the message image. */
    function church_sermon_poster_src($row) {
        $poster = trim((string) ($row['video_poster'] ?? ''));
        if ($poster !== '') {
            $url = media_url($poster, '');
            if ($url !== '') return $url;
        }
        $image = trim((string) ($row['image'] ?? ''));
        return $image === '' ? '' : media_url($image, '');
    }
}

if (!function_exists('church_sermon_video_src')) {
    /** Uploaded video first, then a direct external video file ('' if none). */
    function church_sermon_video_src($row) {
        $file = church_sermon_video_file($row);
        if ($file !== '') return $file;
        return church_playable_src($row['video_url'] ?? '', 'video');
    }
}

if (!function_exists('church_sermon_audio_src')) {
    /** Uploaded audio first, then a direct external audio file ('' if none). */
    function church_sermon_audio_src($row) {
        $file = church_sermon_audio_file($row);
        if ($file !== '') return $file;
        return church_playable_src($row['audio_url'] ?? '', 'audio');
    }
}

if (!function_exists('church_sermon_has_video')) {
    function church_sermon_has_video($row) {
        return church_sermon_video_src($row) !== '' || church_youtube_id($row['youtube_id'] ?? '') !== '';
    }
}

if (!function_exists('church_sermon_has_audio')) {
    function church_sermon_has_audio($row) {
        return church_sermon_audio_src($row) !== '' || trim((string) ($row['audio_url'] ?? '')) !== '';
    }
}

/**
 * One-time tokens for broadcast send forms.
 *
 * CSRF tokens stay valid for the whole session, so a double-click or a
 * resubmitted POST can pass that check twice. These tokens are scoped to one
 * send form and are consumed only after a send actually succeeds. A failed
 * send leaves the token untouched, so the user can retry immediately.
 */
if (!function_exists('send_once_token')) {
    function send_once_token($scope)
    {
        $scope = preg_replace('/[^a-z0-9_.:-]/i', '', (string) $scope);
        if ($scope === '') {
            return '';
        }
        if (!isset($_SESSION['send_once_tokens']) || !is_array($_SESSION['send_once_tokens'])) {
            $_SESSION['send_once_tokens'] = [];
        }
        $tokens = isset($_SESSION['send_once_tokens'][$scope]) && is_array($_SESSION['send_once_tokens'][$scope])
            ? $_SESSION['send_once_tokens'][$scope]
            : [];
        $cutoff = time() - 1800;
        foreach ($tokens as $oldToken => $created) {
            if ((int) $created < $cutoff) {
                unset($tokens[$oldToken]);
            }
        }
        // Keep more than one live form (for example two tabs) without letting
        // the session grow without limit.
        while (count($tokens) >= 10) {
            array_shift($tokens);
        }
        $token = bin2hex(random_bytes(32));
        $tokens[$token] = time();
        $_SESSION['send_once_tokens'][$scope] = $tokens;
        return $token;
    }
}

if (!function_exists('send_once_field')) {
    function send_once_field($scope)
    {
        $token = send_once_token($scope);
        if ($token === '') {
            return '';
        }
        return '<input type="hidden" name="send_token" value="' . e($token) . '">';
    }
}

if (!function_exists('send_once_valid')) {
    function send_once_valid($scope, $token, $ttl = 1800)
    {
        $scope = preg_replace('/[^a-z0-9_.:-]/i', '', (string) $scope);
        if (!is_string($token) || $token === '') {
            return false;
        }
        $tokens = $_SESSION['send_once_tokens'][$scope] ?? [];
        if (!is_array($tokens) || !array_key_exists($token, $tokens)) {
            return false;
        }
        if (time() - (int) $tokens[$token] > (int) $ttl) {
            unset($_SESSION['send_once_tokens'][$scope][$token]);
            return false;
        }
        return true;
    }
}

if (!function_exists('send_once_consume')) {
    function send_once_consume($scope, $token, $ttl = 1800)
    {
        if (!send_once_valid($scope, $token, $ttl)) {
            return false;
        }
        unset($_SESSION['send_once_tokens'][$scope][$token]);
        return true;
    }
}

// Run automatically when included (after $db exists).
if (isset($db) && $db instanceof PDO) {
    church_ensure_schema($db);
}
