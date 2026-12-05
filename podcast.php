<?php
/**
 * Podcast feed for the audio sermons.
 *
 * Apple Podcasts, Spotify and any other podcast app read this RSS feed: one
 * episode per published sermon that has audio a player can fetch. Uploaded
 * files in uploads/ and direct .mp3/.m4a/.wav links both count; a message
 * with only a YouTube video is skipped, because a podcast has to host its own
 * audio enclosure.
 *
 * Episode copy is the metadata the site already shows: title, series, speaker,
 * date, scripture and the message description.
 */
include __DIR__ . '/includes/connect.php';
include __DIR__ . '/includes/church-functions.php';

$settings = church_get_settings($db);
$siteName = trim((string) ($settings['site_name'] ?? '')) ?: 'Grace Fellowship Church';
$siteDesc = trim(strip_tags((string) ($settings['site_desc'] ?? '')));
$email    = trim((string) ($settings['email'] ?? ''));

$proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host  = $_SERVER['HTTP_HOST'] ?? '';
$dir   = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$base  = $host !== '' ? $proto . '://' . $host . $dir : '';

/** Absolute URL for a site-relative path. */
function podcast_abs($url, $base) {
    $url = trim((string) $url);
    if ($url === '') return '';
    if (preg_match('~^https?://~i', $url)) return $url;
    return $base . '/' . ltrim($url, '/');
}

/** XML-safe text for the feed. */
function podcast_xml($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

/** iTunes duration (HH:MM:SS) from the free-text "38 min" style site value. */
function podcast_duration($value) {
    $value = trim((string) $value);
    if ($value === '') return '';
    if (preg_match('/^\d+:\d{2}:\d{2}$/', $value)) return $value;
    if (preg_match('/^(\d+):(\d{2})$/', $value, $m)) return sprintf('00:%02d:%02d', (int) $m[1], (int) $m[2]);
    $minutes = 0;
    if (preg_match('/(\d+)\s*h/i', $value, $m)) $minutes += 60 * (int) $m[1];
    if (preg_match('/(\d+)\s*m/i', $value, $m)) $minutes += (int) $m[1];
    if ($minutes === 0 && preg_match('/^\d+$/', $value)) $minutes = (int) $value;
    if ($minutes <= 0) return '';
    return sprintf('%02d:%02d:00', intdiv($minutes, 60), $minutes % 60);
}

/**
 * Square 1400×1400 episode artwork from the sermon's own image.
 *
 * Podcast apps need square art at least 1400×1400. A smaller or non-square
 * source is skipped, so the item has no image and the app uses the channel
 * cover. The derivative is cached in uploads/podcast-art/ and rebuilt when the
 * source image changes.
 */
function podcast_artwork_url($row, $base) {
    $image = trim((string) ($row['image'] ?? ''));
    if ($image === '' || !function_exists('imagecreatetruecolor')) return '';

    $relative = ltrim(str_replace('\\', '/', $image), '/');
    if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $relative)) return '';
    $source = '';
    foreach ([$relative, 'uploads/' . basename($relative), 'images/' . basename($relative)] as $candidate) {
        $real = realpath(__DIR__ . '/' . $candidate);
        if ($real && strpos($real, __DIR__ . DIRECTORY_SEPARATOR) === 0 && is_file($real)) { $source = $real; break; }
    }
    if ($source === '') return '';

    $info = @getimagesize($source);
    if (!$info || $info[0] !== $info[1] || $info[0] < 1400) return '';

    $dir = __DIR__ . '/uploads/podcast-art';
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) return '';
    $id = (int) ($row['id'] ?? 0);
    $target = $dir . '/sermon-' . $id . '.jpg';
    $stamp = (int) @filemtime($source);

    if (!is_file($target) || (int) @filemtime($target) < $stamp) {
        switch ($info[2]) {
            case IMAGETYPE_JPEG: $src = @imagecreatefromjpeg($source); break;
            case IMAGETYPE_PNG:  $src = @imagecreatefrompng($source); break;
            case IMAGETYPE_GIF:  $src = @imagecreatefromgif($source); break;
            case IMAGETYPE_WEBP: $src = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($source) : false; break;
            default: $src = false;
        }
        if (!$src) return '';

        // The source is already square, so scale it to the size apps expect.
        $dst = imagecreatetruecolor(1400, 1400);
        if (!$dst) {
            imagedestroy($src);
            return '';
        }
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        if (!imagecopyresampled($dst, $src, 0, 0, 0, 0, 1400, 1400, $info[0], $info[1])) {
            imagedestroy($dst);
            imagedestroy($src);
            return '';
        }
        // Write beside the target first so a reader never gets a half-written file.
        $tmp = $target . '.' . getmypid() . '.tmp';
        $ok = @imagejpeg($dst, $tmp, 85);
        imagedestroy($dst);
        imagedestroy($src);
        if ($ok) {
            @chmod($tmp, 0644);
            if (!@rename($tmp, $target)) {
                @unlink($target);
                $ok = @rename($tmp, $target);
            }
        }
        if (!$ok) {
            @unlink($tmp);
            return '';
        }
    }

    return podcast_abs('uploads/podcast-art/sermon-' . $id . '.jpg?v=' . $stamp, $base);
}

$coverFile = trim((string) ($settings['podcast_cover'] ?? ''));
if ($coverFile !== '') {
    $cover = preg_match('~^https?://~i', $coverFile) ? $coverFile : podcast_abs(media_url($coverFile, ''), $base);
} else {
    $defaultCover = 'images/photos/podcast-cover.jpg';
    $cover = is_file(__DIR__ . '/' . $defaultCover) ? podcast_abs(asset_versioned($defaultCover), $base) : '';
}

$audioMime = ['mp3' => 'audio/mpeg', 'm4a' => 'audio/mp4', 'wav' => 'audio/wav', 'ogg' => 'audio/ogg', 'aac' => 'audio/aac'];

$episodes = [];
try {
    foreach ($db->query("SELECT * FROM sermons WHERE status='published' ORDER BY sermon_date DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $audioUrl = church_sermon_audio_src($row);
        if ($audioUrl === '') continue;
        $enclosure = podcast_abs($audioUrl, $base);
        if ($enclosure === '') continue;

        $uploaded = trim((string) ($row['audio_file'] ?? ''));
        $length = 0;
        if ($uploaded !== '') {
            $path = __DIR__ . '/uploads/' . basename($uploaded);
            if (is_file($path)) $length = (int) filesize($path);
        }
        $path = (string) parse_url($enclosure, PHP_URL_PATH);
        $ext = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));

        $episodes[] = [
            'id'          => (int) $row['id'],
            'title'       => (string) $row['title'],
            'series'      => (string) $row['series'],
            'speaker'     => (string) $row['speaker'],
            'date'        => (string) $row['sermon_date'],
            'scripture'   => (string) $row['scripture'],
            'description' => trim(strip_tags((string) $row['description'])),
            'duration'    => podcast_duration($row['duration'] ?? ''),
            'url'         => $enclosure,
            'mime'        => $audioMime[$ext] ?? 'audio/mpeg',
            'length'      => $length,
            'link'        => podcast_abs('sermon-detail.php?id=' . (int) $row['id'], $base),
            'image'       => podcast_artwork_url($row, $base),
        ];
    }
} catch (Exception $e) {
    $episodes = [];
}

$channelTitle = $siteName . ' — Sermons';
$channelDesc = $siteDesc !== '' ? $siteDesc : 'Weekly Bible teaching and sermons from ' . $siteName . '.';
$channelLink = podcast_abs('sermons.php', $base);
$selfLink = church_podcast_feed_url();
// The feed body is built in memory so it can be hashed for an ETag and sent
// only when the client does not already have this exact version.
$lastBuildTs = 0;
if (!empty($episodes[0]['date']) && ($episodeTs = strtotime($episodes[0]['date'] . ' 09:00:00'))) {
    $lastBuildTs = $episodeTs;
} else {
    // An empty feed still needs a stable timestamp, or lastBuildDate would
    // change on every poll and defeat caching.
    $stampFile = __DIR__ . '/images/photos/podcast-cover.jpg';
    if (is_file($stampFile)) $lastBuildTs = (int) filemtime($stampFile);
}
$lastBuild = $lastBuildTs ? date(DATE_RSS, $lastBuildTs) : '';

ob_start();
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<rss version="2.0" xmlns:itunes="http://www.itunes.com/dtds/podcast-1.0.dtd" xmlns:atom="http://www.w3.org/2005/Atom">
<channel>
  <title><?= podcast_xml($channelTitle) ?></title>
  <link><?= podcast_xml($channelLink) ?></link>
  <atom:link href="<?= podcast_xml($selfLink) ?>" rel="self" type="application/rss+xml"/>
  <description><?= podcast_xml($channelDesc) ?></description>
  <language>en-ke</language>
  <copyright>© <?= date('Y') ?> <?= podcast_xml($siteName) ?></copyright>
<?php if ($lastBuild !== ''): ?>
  <lastBuildDate><?= podcast_xml($lastBuild) ?></lastBuildDate>
<?php endif; ?>
  <itunes:author><?= podcast_xml($siteName) ?></itunes:author>
  <itunes:summary><?= podcast_xml($channelDesc) ?></itunes:summary>
  <itunes:type>episodic</itunes:type>
  <itunes:explicit>false</itunes:explicit>
  <itunes:category text="Religion &amp; Spirituality"><itunes:category text="Christianity"/></itunes:category>
<?php if ($cover !== ''): ?>
  <itunes:image href="<?= podcast_xml($cover) ?>"/>
  <image><url><?= podcast_xml($cover) ?></url><title><?= podcast_xml($channelTitle) ?></title><link><?= podcast_xml($channelLink) ?></link></image>
<?php endif; ?>
<?php if ($email !== ''): ?>
  <itunes:owner><itunes:name><?= podcast_xml($siteName) ?></itunes:name><itunes:email><?= podcast_xml($email) ?></itunes:email></itunes:owner>
<?php endif; ?>
<?php foreach ($episodes as $ep):
    $meta = [];
    if ($ep['series'] !== '') $meta[] = 'Series: ' . $ep['series'];
    if ($ep['speaker'] !== '') $meta[] = 'Speaker: ' . $ep['speaker'];
    if ($ep['date'] !== '') $meta[] = 'Date: ' . $ep['date'];
    if ($ep['scripture'] !== '') $meta[] = 'Scripture: ' . $ep['scripture'];
    $full = $ep['description'];
    if ($meta) $full .= ($full !== '' ? "\n\n" : '') . implode(' · ', $meta);
    $full .= ($full !== '' ? "\n\n" : '') . 'Listen on the website: ' . $ep['link'];
    $pub = strtotime($ep['date'] . ' 09:00:00') ?: time();
?>
  <item>
    <title><?= podcast_xml($ep['title']) ?></title>
    <link><?= podcast_xml($ep['link']) ?></link>
    <guid isPermaLink="false">gfc-sermon-<?= (int) $ep['id'] ?></guid>
    <pubDate><?= date(DATE_RSS, $pub) ?></pubDate>
    <description><?= podcast_xml($full) ?></description>
    <itunes:subtitle><?= podcast_xml($ep['series'] !== '' ? $ep['series'] : $ep['speaker']) ?></itunes:subtitle>
    <itunes:summary><?= podcast_xml($ep['description']) ?></itunes:summary>
<?php if ($ep['speaker'] !== ''): ?>
    <itunes:author><?= podcast_xml($ep['speaker']) ?></itunes:author>
<?php endif; ?>
    <itunes:explicit>false</itunes:explicit>
<?php if ($ep['duration'] !== ''): ?>
    <itunes:duration><?= $ep['duration'] ?></itunes:duration>
<?php endif; ?>
<?php if ($ep['image'] !== ''): ?>
    <itunes:image href="<?= podcast_xml($ep['image']) ?>"/>
<?php endif; ?>
    <enclosure url="<?= podcast_xml($ep['url']) ?>" length="<?= (int) $ep['length'] ?>" type="<?= podcast_xml($ep['mime']) ?>"/>
  </item>
<?php endforeach; ?>
</channel>
</rss>
<?php
$body = ob_get_clean();
$etag = '"' . md5($body) . '"';

// The shared include starts a session, whose cache limiter sends Expires and
// Pragma: no-cache; both would contradict the validators below.
header_remove('Expires');
header_remove('Pragma');
header('Content-Type: application/rss+xml; charset=utf-8');
header('ETag: ' . $etag);
if ($lastBuildTs) header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $lastBuildTs) . ' GMT');
header('Cache-Control: public, max-age=300');

$notModified = false;
$ifNoneMatch = trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
if ($ifNoneMatch !== '') {
    foreach (explode(',', $ifNoneMatch) as $tag) {
        $tag = trim($tag);
        if ($tag === '*' || $tag === $etag || preg_replace('~^W/~', '', $tag) === $etag) {
            $notModified = true;
            break;
        }
    }
} elseif (!empty($_SERVER['HTTP_IF_MODIFIED_SINCE']) && $lastBuildTs) {
    $since = strtotime((string) $_SERVER['HTTP_IF_MODIFIED_SINCE']);
    if ($since !== false && $lastBuildTs <= $since) $notModified = true;
}

if ($notModified) {
    http_response_code(304);
    exit;
}

echo $body;
