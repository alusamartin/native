<?php
/** Auto-generated XML sitemap: static pages, news, events, sermons, sermon series and ministries. */
include __DIR__ . '/includes/connect.php';
include_once __DIR__ . '/includes/series-functions.php';
// Same base as robots.txt: the configured site URL, else the request host, so
// a sitemap generated from localhost still lists the public domain.
$base = site_base_url();
$urls = [];
$static = ['index.php','about.php','sermons.php','watch-live.php','ministries.php','get-connected.php','prayer.php','programmes.php','events.php','news-updates.php','gallery.php','plan-your-visit.php','contact.php','donate.php','my-giving.php'];
foreach ($static as $p) { $urls[] = ['loc' => $p, 'mod' => date('Y-m-d')]; }
try {
  foreach ($db->query("SELECT id FROM news ORDER BY id DESC LIMIT 200")->fetchAll(PDO::FETCH_COLUMN) as $id) {
    $urls[] = ['loc' => 'news_post.php?id=' . (int)$id];
  }
} catch (Exception $e) {}
try {
  foreach ($db->query("SELECT id FROM events ORDER BY id DESC LIMIT 200")->fetchAll(PDO::FETCH_COLUMN) as $id) {
    $urls[] = ['loc' => 'event-detail.php?id=' . (int)$id];
  }
} catch (Exception $e) {}
try {
  foreach ($db->query("SELECT id FROM sermons WHERE status='published' ORDER BY id DESC LIMIT 200")->fetchAll(PDO::FETCH_COLUMN) as $id) {
    $urls[] = ['loc' => 'sermon-detail.php?id=' . (int)$id];
  }
} catch (Exception $e) {}
// Each series is a page of its own on the sermons list. The chips and the
// per-series SEO block read the same helper, so the three cannot drift.
foreach (church_series_list($db) as $seriesRow) {
  $urls[] = [
    'loc' => church_series_url($seriesRow['name']),
    'mod' => $seriesRow['last'],
  ];
}
try {
  foreach ($db->query("SELECT id FROM ministries WHERE status='active' ORDER BY id DESC LIMIT 200")->fetchAll(PDO::FETCH_COLUMN) as $id) {
    $urls[] = ['loc' => 'ministry-detail.php?id=' . (int)$id];
  }
} catch (Exception $e) {}
header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) {
  echo '  <url><loc>' . htmlspecialchars($base . '/' . $u['loc'], ENT_QUOTES | ENT_XML1, 'UTF-8') . '</loc>';
  if (!empty($u['mod'])) echo '<lastmod>' . $u['mod'] . '</lastmod>';
  echo '</url>' . "\n";
}
echo '</urlset>';
exit;
