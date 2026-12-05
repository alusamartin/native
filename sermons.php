<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/church-functions.php'; ?>

<?php
$search = trim((string) get('q'));
$seriesFilter = trim((string) get('series'));

// A series view names that series rather than the generic "Sermons", but the
// banner background still comes from Settings, so the church's own photo is
// kept. Only the wording stays dynamic, because the title is the series name.
$pageTitle = $seriesFilter !== '' ? $seriesFilter : "Sermons";
$pageEyebrow = $seriesFilter !== '' ? 'Sermon series' : 'Grow in the Word';
$pageBg = "images/photos/banner-default.jpg";
$pageBannerKey = 'sermons';
$pageKeepDynamicTitle = $seriesFilter !== '';
$pageKeepDynamicEyebrow = $seriesFilter !== '';
include __DIR__ . '/includes/page-banner.php';

$page = max(1, (int) get('page'));
$perPage = 9;

// Series archive: every published series with its own count, newest first.
$seriesList = church_series_list($db);
$allPublished = 0;
try {
  $allPublished = (int) $db->query("SELECT COUNT(*) FROM sermons WHERE status='published'")->fetchColumn();
} catch (Exception $e) { $allPublished = 0; }

// A series link is typed by hand or shared, so match the stored spelling and
// print that name from here on.
$activeSeries = church_series_find($seriesList, $seriesFilter);
if ($activeSeries !== null) {
  $seriesFilter = $activeSeries['name'];
}
// Cover image and short description, for the chips and the series intro.
$seriesDetails = church_series_details_map($db, array_column($seriesList, 'name'));
$activeDetails = $activeSeries !== null
  ? ($seriesDetails[$activeSeries['name']] ?? ['description' => '', 'image' => ''])
  : ['description' => '', 'image' => ''];
$activeCover = $activeDetails['image'];
$activeDescription = $activeDetails['description'];
// A link to a renamed series should still land somewhere useful.
$seriesSuggestions = [];
if ($seriesFilter !== '' && $activeSeries === null) {
  foreach ($seriesList as $seriesRow) {
    if (stripos($seriesRow['name'], $seriesFilter) !== false || stripos($seriesFilter, $seriesRow['name']) !== false) {
      $seriesSuggestions[] = $seriesRow['name'];
    }
  }
}

// One WHERE for both the count and the page, so the pager always agrees with
// the grid. Placeholders are distinct because MySQL does not reuse named
// parameters inside one statement.
$where = ["status='published'"];
$params = [];
if ($seriesFilter !== '') {
  $where[] = 'series = :series';
  $params[':series'] = $seriesFilter;
}
if ($search !== '') {
  $like = '%' . addcslashes($search, '\\%_') . '%';
  $where[] = '(title LIKE :q1 OR speaker LIKE :q2 OR scripture LIKE :q3)';
  $params[':q1'] = $like;
  $params[':q2'] = $like;
  $params[':q3'] = $like;
}
$whereSql = implode(' AND ', $where);

$total = 0;
try {
  $countStmt = $db->prepare("SELECT COUNT(*) FROM sermons WHERE $whereSql");
  $countStmt->execute($params);
  $total = (int) $countStmt->fetchColumn();
} catch (Exception $e) { $total = 0; }
$pageCount = max(1, (int) ceil($total / $perPage));
$page = min($page, $pageCount);
$offset = ($page - 1) * $perPage;

$sermons = [];
try {
  $listStmt = $db->prepare("SELECT * FROM sermons WHERE $whereSql ORDER BY sermon_date DESC, id DESC LIMIT :lim OFFSET :off");
  foreach ($params as $key => $value) { $listStmt->bindValue($key, $value); }
  $listStmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
  $listStmt->bindValue(':off', $offset, PDO::PARAM_INT);
  $listStmt->execute();
  $sermons = $listStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $sermons = []; }

$isFiltered = $search !== '' || $seriesFilter !== '';
$latest = ($page === 1 && !$isFiltered) ? ($sermons[0] ?? null) : null;
$latestVideo = $latest ? church_sermon_video_src($latest) : '';
$latestAudio = $latest ? church_sermon_audio_src($latest) : '';
$latestPoster = $latest ? church_sermon_poster_src($latest) : '';
$firstShown = $total ? $offset + 1 : 0;
$lastShown = $offset + count($sermons);
$pageUrl = function ($n) use ($search, $seriesFilter) {
  $args = ['page' => $n];
  if ($search !== '') $args['q'] = $search;
  if ($seriesFilter !== '') $args['series'] = $seriesFilter;
  return 'sermons.php?' . http_build_query($args);
};
$pageNumbers = [];
if ($pageCount <= 7) {
  $pageNumbers = range(1, $pageCount);
} else {
  $pageNumbers[] = 1;
  $start = max(2, $page - 1);
  $end = min($pageCount - 1, $page + 1);
  if ($start > 2) $pageNumbers[] = '…';
  for ($i = $start; $i <= $end; $i++) $pageNumbers[] = $i;
  if ($end < $pageCount - 1) $pageNumbers[] = '…';
  $pageNumbers[] = $pageCount;
}
$podcastFeed = church_podcast_feed_url();
?>

<main id="main-content">
  <div class="container">
    <!-- Featured Latest Sermon -->
    <?php if ($latest && ($latestVideo !== '' || $latestAudio !== '' || !empty($latest['youtube_id']))): ?>
    <section class="mb-10 animate-fade-in-up" aria-labelledby="latest-sermon-title">
      <article class="sermon-card sermon-card-featured">
        <div class="row g-0">
          <div class="col-lg-7">
            <div class="sermon-hero-video">
              <?php if ($latestVideo !== ''): ?>
              <video class="sermon-video-player" controls playsinline preload="metadata"<?= $latestPoster !== '' ? ' poster="' . e($latestPoster) . '"' : '' ?>>
                <source src="<?= e($latestVideo) ?>">
                Your browser cannot play this video. <a href="<?= e($latestVideo) ?>">Download it instead</a>.
              </video>
              <?php elseif (!empty($latest['youtube_id'])): ?>
              <iframe src="https://www.youtube.com/embed/<?= e($latest['youtube_id']) ?>" title="Latest sermon: <?= e($latest['title']) ?>" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy"></iframe>
              <?php else: ?>
              <div class="sermon-hero-audio">
                <i class="fa fa-headphones"></i>
                <p class="video-placeholder-text" style="margin:0;">Audio message — press play to listen</p>
                <audio controls preload="metadata" class="audio-player" src="<?= e($latestAudio) ?>"></audio>
              </div>
              <?php endif; ?>
            </div>
          </div>
          <div class="col-lg-5 d-flex flex-column justify-content-center p-5 p-lg-6">
            <span class="section-eyebrow" style="color:var(--gfc-accent);">Latest message</span>
            <h2 id="latest-sermon-title" class="section-title"><?= e($latest['title']) ?></h2>
            <p class="text-muted"><?= e($latest['speaker']) ?> &middot; <?= e($latest['sermon_date']) ?><?= $latest['scripture'] ? ' &middot; ' . e($latest['scripture']) : '' ?></p>
            <p class="mt-3"><?= e(mb_substr(strip_tags($latest['description']), 0, 220)) ?>...</p>
            <div class="d-flex flex-wrap gap-3 mt-4">
              <a href="sermon-detail.php?id=<?= (int)$latest['id'] ?>" class="btn btn-accent"><i class="fa fa-play"></i> Watch / Listen</a>
              <a href="watch-live.php" class="btn btn-outline-primary">Watch Live</a>
            </div>
          </div>
        </div>
      </article>
    </section>
    <?php endif; ?>

    <!-- Sermons List with Filter -->
    <section class="animate-fade-in-up" aria-labelledby="sermons-list-title">
      <div class="card card-flat">
        <div class="card-body">
          <?php if ($seriesList): ?>
          <nav class="series-chips" aria-label="Browse sermons by series">
            <a class="series-chip<?= $seriesFilter === '' ? ' is-active' : '' ?>" href="sermons.php"<?= $seriesFilter === '' ? ' aria-current="page"' : '' ?>>All messages <span class="series-chip-count"><?= (int) $allPublished ?></span></a>
            <?php foreach ($seriesList as $seriesRow): $chipActive = $activeSeries && $seriesRow['name'] === $activeSeries['name']; $chipCover = $seriesDetails[$seriesRow['name']]['image'] ?? ''; ?>
            <a class="series-chip<?= $chipActive ? ' is-active' : '' ?>" href="<?= e(church_series_url($seriesRow['name'])) ?>"<?= $chipActive ? ' aria-current="page"' : '' ?>><?php if ($chipCover !== ''): ?><img class="series-chip-thumb" src="<?= e(media_url($chipCover)) ?>" alt="" loading="lazy"><?php endif; ?><?= e($seriesRow['name']) ?> <span class="series-chip-count"><?= (int) $seriesRow['count'] ?></span></a>
            <?php endforeach; ?>
          </nav>
          <?php endif; ?>
          <?php if ($activeSeries && ($activeCover !== '' || $activeDescription !== '')): ?>
          <section class="series-intro" aria-label="About this series">
            <?php if ($activeCover !== ''): ?>
            <img class="series-cover" src="<?= e(media_url($activeCover)) ?>" alt="<?= e($activeSeries['name']) ?>" loading="lazy">
            <?php endif; ?>
            <div class="series-intro-copy">
              <span class="section-eyebrow">Sermon series</span>
              <h2 class="series-intro-title"><?= e($activeSeries['name']) ?></h2>
              <?php if ($activeDescription !== ''): ?><p class="series-intro-text"><?= e($activeDescription) ?></p><?php endif; ?>
            </div>
          </section>
          <?php endif; ?>
          <div class="sermons-filter">
            <h3 id="sermons-list-title" style="margin:0;">
              <?php if ($isFiltered): ?>
                <?= (int) $total ?> message<?= $total === 1 ? '' : 's' ?><?= $search !== '' ? ' matching “' . e($search) . '”' : '' ?><?= $seriesFilter !== '' ? ' in ' . e($seriesFilter) : '' ?>
              <?php else: ?>
                All Messages (<?= (int) $total ?>)
              <?php endif; ?>
            </h3>
            <?php if ($activeSeries): ?>
            <p class="series-summary">
              <?php if ($activeSeries['first'] !== ''): ?><i class="fa fa-calendar"></i> <?= e($activeSeries['first']) ?><?= $activeSeries['last'] !== $activeSeries['first'] ? ' – ' . e($activeSeries['last']) : '' ?><?php endif; ?>
              <?php if ($activeSeries['speakers'] !== ''): ?> &middot; <i class="fa fa-user"></i> <?= e($activeSeries['speakers']) ?><?php endif; ?>
              &middot; <a href="sermons.php">all series</a>
            </p>
            <?php endif; ?>
            <form method="get" class="sermons-filter-group" role="search">
              <input type="search" name="q" value="<?= e($search) ?>" class="form-control sermons-filter-search" placeholder="Search title, speaker or scripture" aria-label="Search messages by title, speaker or scripture">
              <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-search"></i> Search</button>
              <?php if ($isFiltered): ?>
              <a href="sermons.php" class="btn btn-ghost btn-sm">Clear</a>
              <?php endif; ?>
            </form>
          </div>

          <?php if (!$sermons): ?>
          <div class="text-center py-12">
            <i class="fa fa-<?= $isFiltered ? 'search' : 'microphone-slash' ?>" style="font-size:3rem; color:var(--gfc-300);"></i>
            <?php if ($isFiltered): ?>
            <h3 class="mt-3">No messages found</h3>
            <p class="text-muted"><?= $search !== '' ? 'Nothing matches that search.' : 'Nothing is published under that filter yet.' ?> Try a shorter word, a different series, or clear the filter.</p>
            <?php if ($seriesSuggestions): ?>
            <p class="text-muted">Did you mean <?php $suggestionLinks = []; foreach ($seriesSuggestions as $suggestion) { $suggestionLinks[] = '<a href="' . e(church_series_url($suggestion)) . '">' . e($suggestion) . '</a>'; } echo implode(' or ', $suggestionLinks); ?>?</p>
            <?php endif; ?>
            <a href="sermons.php" class="btn btn-primary mt-3"><i class="fa fa-times"></i> Clear filters</a>
            <?php else: ?>
            <h3 class="mt-3">Messages Coming Soon</h3>
            <p class="text-muted">Messages are being prepared. Please check back soon — or join us live on Sundays.</p>
            <a href="watch-live.php" class="btn btn-primary mt-3"><i class="fa fa-video"></i> Watch Live</a>
            <?php endif; ?>
          </div>
          <?php else: ?>
          <div class="sermons-grid mt-6">
            <?php foreach ($sermons as $s): $cardPoster = church_sermon_poster_src($s); ?>
            <article class="sermon-card animate-fade-in-up">
              <?php if (!empty($s['youtube_id'])): ?>
              <a class="sermon-thumb" href="sermon-detail.php?id=<?= (int)$s['id'] ?>">
                <img src="https://i.ytimg.com/vi/<?= e($s['youtube_id']) ?>/hqdefault.jpg" alt="" loading="lazy">
                <div class="sermon-play-btn"><i class="fa fa-play"></i></div>
              </a>
              <?php elseif ($cardPoster !== ''): ?>
              <a class="sermon-thumb" href="sermon-detail.php?id=<?= (int)$s['id'] ?>">
                <img src="<?= e($cardPoster) ?>" alt="" loading="lazy">
                <div class="sermon-play-btn"><i class="fa <?= church_sermon_has_video($s) ? 'fa-play' : (church_sermon_has_audio($s) ? 'fa-headphones' : 'fa-microphone') ?>"></i></div>
              </a>
              <?php else: ?>
              <a class="sermon-thumb" href="sermon-detail.php?id=<?= (int)$s['id'] ?>">
                <div class="intl-sermon-thumb-fallback" style="width:100%;height:100%;"><i class="fa <?= church_sermon_has_video($s) ? 'fa-play' : (church_sermon_has_audio($s) ? 'fa-headphones' : 'fa-microphone') ?>"></i></div>
              </a>
              <?php endif; ?>
              <div class="sermon-body">
                <?php if ($s['series']): ?><span class="badge badge-accent"><?= e($s['series']) ?></span><?php endif; ?>
                <h3 class="card-title"><a href="sermon-detail.php?id=<?= (int)$s['id'] ?>"><?= e($s['title']) ?></a></h3>
                <p class="text-muted mb-2"><?= e($s['speaker']) ?> &middot; <?= e($s['sermon_date']) ?></p>
                <?php if ($s['scripture']): ?>
                <p class="intl-scripture"><i class="fa fa-book"></i> <?= e($s['scripture']) ?></p>
                <?php endif; ?>
                <?php $cardVideo = church_sermon_video_src($s); $cardAudio = church_sermon_audio_src($s); ?>
                <?php if ($cardVideo !== ''): ?>
                <video class="sermon-card-player" controls preload="none" playsinline<?= $cardPoster !== '' ? ' poster="' . e($cardPoster) . '"' : '' ?>>
                  <source src="<?= e($cardVideo) ?>">
                </video>
                <?php endif; ?>
                <?php if ($cardAudio !== ''): ?>
                <audio class="sermon-card-audio" controls preload="none" src="<?= e($cardAudio) ?>"></audio>
                <?php endif; ?>
                <a href="sermon-detail.php?id=<?= (int)$s['id'] ?>" class="btn btn-outline-primary btn-sm mt-2">Open Message <i class="fa fa-arrow-right"></i></a>
              </div>
            </article>
            <?php endforeach; ?>
          </div>
          <?php if ($pageCount > 1): ?>
          <nav class="pagination-modern sermons-pagination" aria-label="Sermon pages">
            <span class="page-info">Showing <?= (int) $firstShown ?>–<?= (int) $lastShown ?> of <?= (int) $total ?> messages</span>
            <div class="page-actions">
              <?php if ($page > 1): ?>
              <a class="btn btn-outline-primary btn-sm" href="<?= e($pageUrl($page - 1)) ?>" rel="prev">Previous</a>
              <?php else: ?>
              <span class="btn btn-outline-primary btn-sm disabled" aria-disabled="true">Previous</span>
              <?php endif; ?>
              <?php foreach ($pageNumbers as $n): ?>
                <?php if ($n === '…'): ?>
                <span class="page-gap" aria-hidden="true">…</span>
                <?php elseif ($n === $page): ?>
                <span class="btn btn-primary btn-sm" aria-current="page"><?= (int) $n ?></span>
                <?php else: ?>
                <a class="btn btn-outline-primary btn-sm" href="<?= e($pageUrl($n)) ?>" aria-label="Page <?= (int) $n ?>"><?= (int) $n ?></a>
                <?php endif; ?>
              <?php endforeach; ?>
              <?php if ($page < $pageCount): ?>
              <a class="btn btn-outline-primary btn-sm" href="<?= e($pageUrl($page + 1)) ?>" rel="next">Next</a>
              <?php else: ?>
              <span class="btn btn-outline-primary btn-sm disabled" aria-disabled="true">Next</span>
              <?php endif; ?>
            </div>
          </nav>
          <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <!-- Podcast Subscribe -->
    <?php if ($podcastFeed !== ''): ?>
    <section class="mt-10 animate-fade-in-up" aria-labelledby="podcast-subscribe-title">
      <div class="card card-flat">
        <div class="card-body podcast-subscribe">
          <div class="podcast-subscribe-text">
            <span class="section-eyebrow" style="color:var(--gfc-accent);">Listen on the go</span>
            <h2 id="podcast-subscribe-title" class="section-title">Subscribe to the podcast</h2>
            <p class="text-muted">Every message with audio is published to this feed. Paste the address into Apple Podcasts or submit it with Spotify for Podcasters, and new sermons arrive in the app automatically.</p>
          </div>
          <div class="podcast-feed-actions">
            <a class="podcast-feed-url" id="podcastFeedUrl" href="<?= e($podcastFeed) ?>" target="_blank" rel="noopener"><?= e($podcastFeed) ?></a>
            <button type="button" class="btn btn-outline-primary btn-sm" data-copy-feed="#podcastFeedUrl"><i class="fa fa-copy"></i> Copy feed address</button>
          </div>
        </div>
      </div>
    </section>
    <?php endif; ?>
  </div>
</main>

<script src="js/podcast-feed.js"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>