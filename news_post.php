<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/church-functions.php'; ?>

<?php
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
  $pageTitle = "News";
  $pageEyebrow = "News & updates";
  include __DIR__ . '/includes/page-banner.php';
  echo '<main id="main-content"><div class="container"><div class="card card-elevated text-center py-12"><h2>News Article Not Found</h2><p>The article you are looking for does not exist.</p><a href="news-updates.php" class="btn btn-primary mt-3"><i class="fa fa-arrow-left"></i> View All News</a></div></div></main>';
  include __DIR__ . '/includes/footer.php'; exit;
}

try {
  $result = $db->prepare("SELECT * FROM news WHERE id = :post_id LIMIT 1");
  $result->bindParam(':post_id', $id, PDO::PARAM_INT);
  $result->execute();
  $row = $result->fetch(PDO::FETCH_ASSOC);
  if (!$row) {
    $pageTitle = "News";
    $pageEyebrow = "News & updates";
    include __DIR__ . '/includes/page-banner.php';
    echo '<main id="main-content"><div class="container"><div class="card card-elevated text-center py-12"><h2>News Article Not Found</h2><p>The article you are looking for does not exist.</p><a href="news-updates.php" class="btn btn-primary mt-3"><i class="fa fa-arrow-left"></i> View All News</a></div></div></main>';
    include __DIR__ . '/includes/footer.php'; exit;
  }
} catch (Exception $e) {
  $pageTitle = "News";
  $pageEyebrow = "News & updates";
  include __DIR__ . '/includes/page-banner.php';
  echo '<main id="main-content"><div class="container"><div class="card card-elevated text-center py-12"><h2>Error</h2><p>Unable to load article.</p><a href="news-updates.php" class="btn btn-primary mt-3"><i class="fa fa-arrow-left"></i> View All News</a></div></div></main>';
  include __DIR__ . '/includes/footer.php'; exit;
}

$pageTitle = $row['news_title'];
$pageEyebrow = "News & updates";
$breadcrumbItems = [['label' => 'News', 'url' => 'news-updates.php'], ['label' => $row['news_title']]];
include __DIR__ . '/includes/page-banner.php';
?>

<main id="main-content">
  <div class="container">
    <!-- News Hero -->
    <section class="news-hero mb-10 animate-fade-in-up" aria-labelledby="news-title">
      <?php $heroImg = media_url($row['file'] ?? '', ''); ?>
      <?php if ($heroImg !== ''): ?>
      <img src="<?= e($heroImg) ?>" alt="<?= htmlspecialchars($row['news_title']) ?>" class="news-hero-img" loading="lazy">
      <?php else: ?>
      <div class="news-hero-img" style="background:var(--gfc-primary); display:flex; align-items:center; justify-content:center; color:rgba(255,255,255,0.3);">
        <i class="fa fa-newspaper" style="font-size:4rem;"></i>
      </div>
      <?php endif; ?>
      <div class="news-hero-content">
        <div class="container">
          <div class="news-hero-meta">
            <span class="badge badge-accent"><i class="fa fa-calendar"></i> <?= htmlspecialchars($row['date']) ?></span>
          </div>
          <h1 id="news-title" class="news-hero-title"><?= htmlspecialchars($row['news_title']) ?></h1>
        </div>
      </div>
    </section>

    <div class="news-detail-content">
      <!-- Main Article -->
      <article class="news-article animate-fade-in-up">
        <div class="intl-body-text"><?= $row['news_detail'] ?></div>
      </article>

      <!-- Share -->
      <section class="mt-8 pt-8 border-top animate-fade-in-up delay-1" aria-labelledby="news-share-title">
        <h3 id="news-share-title" class="section-title mb-4">Share This Article</h3>
        <div class="intl-share-row flex-wrap">
          <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode((isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm"><i class="fa-brands fa-facebook-f"></i> Facebook</a>
          <a href="https://twitter.com/intent/tweet?text=<?= urlencode($row['news_title']) ?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm"><i class="fa-brands fa-twitter"></i> Twitter</a>
          <a href="https://wa.me/?text=<?= urlencode($row['news_title'] . ' - ' . (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a>
          <a href="mailto:?subject=<?= urlencode($row['news_title']) ?>&body=<?= urlencode((isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>" class="btn btn-outline-primary btn-sm"><i class="fa fa-envelope"></i> Email</a>
          <a href="news-updates.php" class="btn btn-primary btn-sm"><i class="fa fa-arrow-left"></i> All News</a>
        </div>
      </section>

      <!-- Comments placeholder (Facebook comments if configured) -->
      <div class="mt-10 pt-8 border-top animate-fade-in-up delay-2">
        <div class="fb-comments" data-href="news_post.php?id=<?= $row['id'] ?>" data-width="100%" data-numposts="5"></div>
      </div>
    </div>

    <!-- Sidebar -->
    <aside class="news-sidebar animate-fade-in-up" aria-label="News actions">
      <div class="news-share-card">
        <h4 class="news-share-title">Share This Article</h4>
        <div class="news-share-links">
          <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode((isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>" target="_blank" rel="noopener" class="news-share-btn"><i class="fa-brands fa-facebook-f"></i> Facebook</a>
          <a href="https://twitter.com/intent/tweet?text=<?= urlencode($row['news_title']) ?>" target="_blank" rel="noopener" class="news-share-btn"><i class="fa-brands fa-twitter"></i> Twitter</a>
          <a href="https://wa.me/?text=<?= urlencode($row['news_title'] . ' - ' . (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>" target="_blank" rel="noopener" class="news-share-btn"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a>
          <a href="mailto:?subject=<?= urlencode($row['news_title']) ?>&body=<?= urlencode((isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>" class="news-share-btn"><i class="fa fa-envelope"></i> Email</a>
        </div>
      </div>

      <!-- Latest News -->
      <div class="latest-news-card">
        <h4 class="latest-news-title">Latest News</h4>
        <ul class="latest-news-list">
          <?php
          try {
            $latestNews = $db->query("SELECT * FROM news WHERE id != $id ORDER BY id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
          } catch (Exception $e) { $latestNews = []; }
          if ($latestNews): foreach ($latestNews as $n):
            $thumb = media_url($n['file'] ?? '', 'images/photos/blog-fallback.jpg');
          ?>
          <li class="latest-news-item">
            <a href="news_post.php?id=<?= $n['id'] ?>" class="latest-news-thumb">
              <img src="<?= $thumb ?>" alt="<?= htmlspecialchars($n['news_title']) ?>" loading="lazy">
            </a>
            <div class="latest-news-info">
              <h5 class="latest-news-item-title"><a href="news_post.php?id=<?= $n['id'] ?>"><?= htmlspecialchars($n['news_title']) ?></a></h5>
              <p class="latest-news-item-date"><i class="fa fa-calendar"></i> <?= htmlspecialchars($n['date']) ?></p>
            </div>
          </li>
          <?php endforeach; else: ?>
          <li class="latest-news-item" style="padding:var(--gfc-space-5); text-align:center; color:var(--gfc-500);">
            No other articles yet.
          </li>
          <?php endif; ?>
        </ul>
      </div>
    </aside>
  </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>