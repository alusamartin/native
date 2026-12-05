<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/church-functions.php'; ?>

<?php
$id = (int)($_GET['id'] ?? 0);
try {
  $q = $db->prepare("SELECT * FROM sermons WHERE id=:id AND status='published' LIMIT 1");
  $q->execute([':id' => $id]);
  $s = $q->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) { $s = false; }
if (!$s) {
  $pageTitle = "Message not found";
  $pageEyebrow = "Sermons";
  $pageBg = "images/photos/banner-default.jpg";
  include __DIR__ . '/includes/page-banner.php';
  echo '<main id="main-content"><div class="container"><div class="card card-elevated text-center py-12"><p>This message is unavailable. <a href="sermons.php" class="btn btn-primary mt-3"><i class="fa fa-arrow-left"></i> Back to All Sermons</a></p></div></div></main>';
  include __DIR__ . '/includes/footer.php'; exit;
}
$videoSrc = church_sermon_video_src($s);
$audioSrc = church_sermon_audio_src($s);
$mediaPoster = church_sermon_poster_src($s);
$podcastFeed = church_podcast_feed_url();

// Structured data: a PodcastEpisode when the message has audio, else an Article.
$isoDuration = '';
if (preg_match('/^(\d{1,2}):(\d{2}):(\d{2})$/', trim((string) $s['duration']), $dm)) {
  $isoDuration = 'PT' . (int) $dm[1] . 'H' . (int) $dm[2] . 'M' . (int) $dm[3] . 'S';
} elseif (preg_match('/^(\d+):(\d{2})$/', trim((string) $s['duration']), $dm)) {
  $isoDuration = 'PT' . (int) $dm[1] . 'M' . (int) $dm[2] . 'S';
}
$sermonUrl = $pageMeta['url'];
$sermonImage = church_absolute_url($mediaPoster !== '' ? $mediaPoster : (string) ($s['image'] ?? ''));
$seriesUrl = !empty($s['series']) ? church_absolute_url(church_series_url($s['series'])) : '';
$sermonLd = [
  '@context' => 'https://schema.org',
  'datePublished' => (string) $s['sermon_date'],
  'url' => $sermonUrl,
  'description' => mb_substr(trim(strip_tags(html_entity_decode((string) ($s['description'] ?? ''), ENT_QUOTES, 'UTF-8'))), 0, 300),
  'image' => $sermonImage,
  'publisher' => [
    '@type' => 'Organization',
    'name' => (string) ($siteSettings['site_name'] ?? ''),
    'url' => $seoBase,
  ],
];
if (trim((string) ($s['speaker'] ?? '')) !== '') {
  $sermonLd['author'] = ['@type' => 'Person', 'name' => (string) $s['speaker']];
}
if ($audioSrc !== '') {
  $sermonLd['@type'] = 'PodcastEpisode';
  $sermonLd['name'] = (string) $s['title'];
  $sermonLd['associatedMedia'] = ['@type' => 'AudioObject', 'contentUrl' => church_absolute_url($audioSrc)];
  if ($isoDuration !== '') {
    $sermonLd['duration'] = $isoDuration;
    $sermonLd['associatedMedia']['duration'] = $isoDuration;
  }
  if (!empty($s['series'])) {
    $sermonLd['partOfSeries'] = ['@type' => 'PodcastSeries', 'name' => (string) $s['series']];
    if ($seriesUrl !== '') $sermonLd['partOfSeries']['url'] = $seriesUrl;
  }
} else {
  $sermonLd['@type'] = 'Article';
  $sermonLd['headline'] = (string) $s['title'];
  if (!empty($s['series'])) {
    $sermonLd['isPartOf'] = ['@type' => 'CreativeWorkSeries', 'name' => (string) $s['series']];
    if ($seriesUrl !== '') $sermonLd['isPartOf']['url'] = $seriesUrl;
  }
}
$sermonLd = array_filter($sermonLd, static fn ($v) => $v !== null && $v !== '');

// The whole series belongs on the page, not just the five shown below.
$seriesTotal = 0;
if (!empty($s['series'])) {
  try {
    $seriesCount = $db->prepare("SELECT COUNT(*) FROM sermons WHERE status='published' AND series=:s");
    $seriesCount->execute([':s' => $s['series']]);
    $seriesTotal = (int) $seriesCount->fetchColumn();
  } catch (Exception $e) { $seriesTotal = 0; }
}

$pageTitle = $s['title'];
$pageEyebrow = $s['series'] ?: 'Sermon';
$pageBg = "images/photos/banner-default.jpg";
$breadcrumbItems = [['label' => 'Sermons', 'url' => 'sermons.php']];
if (!empty($s['series'])) {
  $breadcrumbItems[] = ['label' => $s['series'], 'url' => church_series_url($s['series'])];
}
$breadcrumbItems[] = ['label' => $s['title']];
include __DIR__ . '/includes/page-banner.php';
?>

<script type="application/ld+json"><?= json_encode($sermonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

<main id="main-content">
  <div class="container">
    <!-- Sermon Hero with Video -->
    <section class="sermon-hero mb-10 animate-fade-in-up" aria-labelledby="sermon-title">
      <div class="sermon-hero-video">
        <?php if ($videoSrc !== ''): ?>
        <video class="sermon-video-player" controls playsinline preload="metadata"<?= $mediaPoster !== '' ? ' poster="' . e($mediaPoster) . '"' : '' ?>>
          <source src="<?= e($videoSrc) ?>">
          Your browser cannot play this video. <a href="<?= e($videoSrc) ?>">Download it instead</a>.
        </video>
        <?php elseif (!empty($s['youtube_id'])): ?>
        <iframe src="https://www.youtube.com/embed/<?= e($s['youtube_id']) ?>" title="<?= e($s['title']) ?>" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy"></iframe>
        <?php elseif ($audioSrc !== ''): ?>
        <div class="sermon-hero-audio">
          <i class="fa fa-headphones"></i>
          <p class="video-placeholder-text" style="margin:0;">Audio message — press play to listen</p>
          <audio controls preload="metadata" class="audio-player" src="<?= e($audioSrc) ?>"></audio>
        </div>
        <?php elseif ($mediaPoster !== ''): ?>
        <img src="<?= e($mediaPoster) ?>" alt="<?= e($s['title']) ?>" style="width:100%;height:100%;object-fit:cover;">
        <?php else: ?>
        <div class="video-placeholder"><i class="fa fa-microphone"></i></div>
        <?php endif; ?>
      </div>
      <div class="sermon-hero-overlay">
        <div class="container">
          <div class="sermon-hero-meta">
            <?php if ($s['series']): ?><a class="sermon-series" href="<?= e(church_series_url($s['series'])) ?>" title="All messages in <?= e($s['series']) ?>"><?= e($s['series']) ?></a><?php endif; ?>
            <span class="sermon-date"><i class="fa fa-calendar"></i> <?= e($s['sermon_date']) ?></span>
            <span class="sermon-speaker"><i class="fa fa-user"></i> <?= e($s['speaker']) ?></span>
            <?php if ($s['scripture']): ?><span class="sermon-scripture"><i class="fa fa-book"></i> <?= e($s['scripture']) ?></span><?php endif; ?>
          </div>
          <h1 id="sermon-title" class="sermon-hero-title"><?= e($s['title']) ?></h1>
        </div>
      </div>
    </section>

    <div class="sermon-detail-content">
      <!-- Main Content -->
      <div class="sermon-main">
        <?php if ($s['scripture']): ?>
        <section class="sermon-scripture mb-8" aria-labelledby="scripture-title">
          <div class="sermon-scripture-label">Key Scripture</div>
          <blockquote class="sermon-scripture-text"><?= e($s['scripture']) ?></blockquote>
        </section>
        <?php endif; ?>

        <article class="sermon-description">
          <?= nl2br(e($s['description'])) ?>
        </article>

        <?php if (!empty($s['description']) && strlen(strip_tags($s['description'])) > 500): ?>
        <section class="sermon-full-content" aria-labelledby="full-message-title">
          <h3 id="full-message-title" class="section-title">Full Message Notes</h3>
          <div class="intl-body-text"><?= nl2br(e($s['description'])) ?></div>
        </section>
        <?php endif; ?>
      </div>

      <!-- Sidebar -->
      <aside class="sermon-sidebar" aria-label="Sermon actions">
        <div class="sermon-sidebar-card">
          <h4 class="sermon-sidebar-title">Share This Message</h4>
          <div class="sermon-share">
            <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode((isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>" target="_blank" rel="noopener" class="sermon-share-btn"><i class="fa-brands fa-facebook-f"></i> Facebook</a>
            <a href="https://twitter.com/intent/tweet?text=<?= urlencode($s['title']) ?>" target="_blank" rel="noopener" class="sermon-share-btn"><i class="fa-brands fa-twitter"></i> Twitter</a>
            <a href="https://wa.me/?text=<?= urlencode($s['title'] . ' - ' . (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>" target="_blank" rel="noopener" class="sermon-share-btn"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a>
            <a href="mailto:?subject=<?= urlencode($s['title']) ?>&body=<?= urlencode((isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>" class="sermon-share-btn"><i class="fa fa-envelope"></i> Email</a>
            <a href="sermons.php" class="sermon-share-btn btn btn-outline-primary"><i class="fa fa-arrow-left"></i> All Sermons</a>
          </div>
        </div>

        <?php if ($audioSrc !== '' || $videoSrc !== '' || !empty($s['audio_url']) || !empty($s['video_url']) || !empty($s['youtube_id'])): ?>
        <div class="sermon-sidebar-card">
          <h4 class="sermon-sidebar-title">Listen &amp; Watch</h4>
          <?php if ($audioSrc !== ''): ?>
          <div class="sermon-audio">
            <audio controls class="audio-player" src="<?= e($audioSrc) ?>" preload="metadata"></audio>
          </div>
          <?php endif; ?>
          <?php if (church_sermon_audio_file($s) !== ''): ?>
          <a href="<?= e(church_sermon_audio_file($s)) ?>" download class="btn btn-outline-primary btn-block mt-3"><i class="fa fa-download"></i> Download Audio</a>
          <?php elseif (!empty($s['audio_url']) && $audioSrc === ''): ?>
          <a href="<?= e($s['audio_url']) ?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-block mt-3"><i class="fa fa-headphones"></i> Listen Elsewhere</a>
          <?php endif; ?>
          <?php if (church_sermon_video_file($s) !== ''): ?>
          <a href="<?= e(church_sermon_video_file($s)) ?>" download class="btn btn-outline-primary btn-block mt-3"><i class="fa fa-download"></i> Download Video</a>
          <?php endif; ?>
          <?php if (!empty($s['video_url']) && church_playable_src($s['video_url'], 'video') === ''): ?>
          <a href="<?= e($s['video_url']) ?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-block mt-3"><i class="fa fa-external-link-alt"></i> Open Video Source</a>
          <?php endif; ?>
          <?php if (!empty($s['youtube_id'])): ?>
          <a href="https://youtu.be/<?= e($s['youtube_id']) ?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-block mt-3"><i class="fa-brands fa-youtube"></i> Open on YouTube</a>
          <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if ($audioSrc !== '' && $podcastFeed !== ''): ?>
        <div class="sermon-sidebar-card sermon-podcast-card">
          <h4 class="sermon-sidebar-title"><i class="fa fa-podcast"></i> Subscribe to the Podcast</h4>
          <p class="sermon-podcast-text">New audio messages arrive automatically in Apple Podcasts, Spotify or any podcast app.</p>
          <a class="podcast-feed-url" id="podcastFeedUrl" href="<?= e($podcastFeed) ?>" target="_blank" rel="noopener"><?= e($podcastFeed) ?></a>
          <button type="button" class="btn btn-outline-primary btn-block mt-3" data-copy-feed="#podcastFeedUrl"><i class="fa fa-copy"></i> Copy feed address</button>
        </div>
        <?php endif; ?>

        <div class="sermon-sidebar-card">
          <h4 class="sermon-sidebar-title">More in <?= e($s['series'] ?: 'This Series') ?></h4>
          <?php if (!empty($s['series']) && $seriesTotal > 0): ?>
          <p class="series-summary"><?= (int) $seriesTotal ?> message<?= $seriesTotal === 1 ? '' : 's' ?> in this series &middot; <a href="<?= e(church_series_url($s['series'])) ?>">see all</a></p>
          <?php endif; ?>
          <?php
          try {
            if (!empty($s['series'])) {
              $m = $db->prepare("SELECT id,title,sermon_date FROM sermons WHERE status='published' AND series=:s AND id<>:id ORDER BY sermon_date DESC LIMIT 5");
              $m->execute([':s' => $s['series'], ':id' => $s['id']]);
            } else {
              $m = $db->prepare("SELECT id,title,sermon_date FROM sermons WHERE status='published' AND id<>:id ORDER BY id DESC LIMIT 5");
              $m->execute([':id' => $s['id']]);
            }
            $more = $m->fetchAll(PDO::FETCH_ASSOC);
          } catch (Exception $e) { $more = []; }
          ?>
          <?php if (!$more): ?>
          <p class="text-muted small">No other messages in this series yet.</p>
          <?php else: ?>
          <ul class="upcoming-sermons">
            <?php foreach ($more as $r): ?>
            <li class="upcoming-sermon">
              <a href="sermon-detail.php?id=<?= (int)$r['id'] ?>" class="upcoming-sermon-thumb" style="background:var(--gfc-100);">
                <i class="fa fa-microphone" style="color:var(--gfc-400);"></i>
              </a>
              <div class="upcoming-sermon-info">
                <h5 class="upcoming-sermon-title"><a href="sermon-detail.php?id=<?= (int)$r['id'] ?>"><?= e($r['title']) ?></a></h5>
                <p class="upcoming-sermon-date"><i class="fa fa-calendar"></i> <?= e($r['sermon_date']) ?></p>
              </div>
            </li>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>
        </div>

        <div class="sermon-sidebar-card">
          <a href="watch-live.php" class="btn btn-primary btn-block"><i class="fa fa-video"></i> Watch Live</a>
          <a href="prayer.php" class="btn btn-accent btn-block mt-3"><i class="fa fa-heart"></i> Request Prayer</a>
        </div>
      </aside>
    </div>
  </div>
</main>

<?php if ($audioSrc !== '' && $podcastFeed !== ''): ?>
<script src="js/podcast-feed.js"></script>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>