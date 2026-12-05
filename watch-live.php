<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/church-functions.php'; ?>

<?php
$pageTitle = "Watch Live";
$pageEyebrow = "Join us online";
$pageBg = "images/photos/banner-default.jpg";
$pageBannerKey = 'watch_live';
include __DIR__ . '/includes/page-banner.php';

$st = church_get_settings($db);
$embed = trim($st['livestream_embed'] ?? '');
$url = trim($st['livestream_url'] ?? '');
$ytId = church_youtube_id($url);
$channel = trim($st['youtube_channel'] ?? '');
// A channel can only be linked: its live embed is dead, so never frame it.
$channelLive = church_youtube_channel_url($channel, true);
$channelLink = church_youtube_channel_url($channel);
$live = church_is_live($st);
try {
  $up = $db->query("SELECT * FROM sermons WHERE status='published' ORDER BY sermon_date DESC, id DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $up = []; }
?>

<main id="main-content">
  <div class="container">
    <!-- Live Stream Player -->
    <section class="mb-8 animate-fade-in-up" aria-labelledby="live-stream-title">
      <article class="card card-elevated overflow-hidden">
        <div class="watch-live-hero text-center">
          <?php if ($live): ?>
          <span class="live-badge"><i class="fa fa-circle"></i> LIVE NOW</span>
          <?php else: ?>
          <span class="badge badge-accent mb-4"><i class="fa fa-calendar"></i> <?php echo e(content('page.watch_live.badge')); ?></span>
          <?php endif; ?>
          <h2 id="live-stream-title" class="watch-live-title"><?php echo e(content('page.watch_live.hero_title')); ?></h2>
          <p class="watch-live-subtitle"><?php echo e(content('page.watch_live.hero_text')); ?></p>
        </div>

        <div class="video-player">
          <?php if ($embed): ?>
            <?= $embed ?>
          <?php elseif ($ytId): ?>
            <iframe src="https://www.youtube.com/embed/<?= e($ytId) ?>?autoplay=<?= $live ? 1 : 0 ?>" title="Live stream" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
          <?php elseif ($url): ?>
            <div class="video-placeholder">
              <i class="fa fa-video"></i>
              <p class="video-placeholder-text">Live stream available via external link</p>
              <a href="<?= e($url) ?>" target="_blank" rel="noopener" class="btn btn-accent"><i class="fa fa-external-link-alt"></i> Open Live Stream</a>
            </div>
          <?php else: ?>
            <?php // A channel is only ever linked: the button says where it goes. ?>
            <div class="video-placeholder">
              <i class="fa fa-<?= $channelLive !== '' ? 'video' : 'video-slash' ?>"></i>
              <p class="video-placeholder-text"><?= $channelLive !== '' ? 'Watch the live stream on YouTube' : 'Live stream link is being set up' ?></p>
              <?php if ($channelLive !== ''): ?>
              <a href="<?= e($channelLive) ?>" target="_blank" rel="noopener" class="btn btn-accent"><i class="fa-brands fa-youtube"></i> Open the Live Stream</a>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>

        <div class="intl-btn-row text-center p-5 border-top">
          <?php if ($channelLink !== ''): ?>
          <a href="<?= e($channelLink) ?>" target="_blank" rel="noopener" class="btn btn-outline-primary"><i class="fa-brands fa-youtube"></i> YouTube Channel</a>
          <?php endif; ?>
          <a href="plan-your-visit.php" class="btn btn-primary"><i class="fa fa-map-marker-alt"></i> Plan an In-Person Visit</a>
          <a href="donate.php" class="btn btn-accent"><i class="fa fa-heart"></i> Give Online</a>
        </div>
      </article>
    </section>

    <!-- Recent Messages -->
    <section class="animate-fade-in-up" aria-labelledby="recent-messages-title">
      <div class="card card-flat">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-6 flex-wrap gap-3">
            <h3 id="recent-messages-title" class="mb-0">Catch Up: Recent Messages</h3>
            <a href="sermons.php" class="btn btn-outline-primary">View All Messages</a>
          </div>
          <div class="sermons-grid">
            <?php foreach ($up as $s): ?>
            <article class="sermon-card">
              <?php if (!empty($s['youtube_id'])): ?>
              <a class="sermon-thumb" href="sermon-detail.php?id=<?= (int)$s['id'] ?>">
                <img src="https://i.ytimg.com/vi/<?= e($s['youtube_id']) ?>/hqdefault.jpg" alt="" loading="lazy">
                <div class="sermon-play-btn"><i class="fa fa-play"></i></div>
              </a>
              <?php else: ?>
              <a class="sermon-thumb" href="sermon-detail.php?id=<?= (int)$s['id'] ?>">
                <div class="intl-sermon-thumb-fallback" style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;"><i class="fa fa-microphone"></i></div>
              </a>
              <?php endif; ?>
              <div class="sermon-body">
                <?php if ($s['series']): ?><span class="badge badge-accent"><?= e($s['series']) ?></span><?php endif; ?>
                <h3 class="card-title"><a href="sermon-detail.php?id=<?= (int)$s['id'] ?>"><?= e($s['title']) ?></a></h3>
                <p class="text-muted mb-2"><?= e($s['speaker']) ?> &middot; <?= e($s['sermon_date']) ?></p>
                <?php if ($s['scripture']): ?>
                <p class="intl-scripture"><i class="fa fa-book"></i> <?= e($s['scripture']) ?></p>
                <?php endif; ?>
                <a href="sermon-detail.php?id=<?= (int)$s['id'] ?>" class="btn btn-outline-primary btn-sm">Watch <i class="fa fa-arrow-right"></i></a>
              </div>
            </article>
            <?php endforeach; ?>
            <?php if (!$up): ?>
            <div class="col-12 text-center py-8">
              <i class="fa fa-play-circle" style="font-size:3rem; color:var(--gfc-300);"></i>
              <h3 class="mt-3">No Recent Messages</h3>
              <p class="text-muted">Messages will appear here once published.</p>
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </section>
  </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>