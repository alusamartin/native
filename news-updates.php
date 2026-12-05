<?php include __DIR__ . '/includes/header.php'; ?>

<?php
$pageTitle = "Latest News";
$pageEyebrow = "News & updates";
$pageBg = "images/photos/banner-news.jpg";
include __DIR__ . '/includes/page-banner.php';

if (!isset($_GET["page"])) { $_GET["page"] = 1; }
$limit = 6;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;
$start = ($page - 1) * $limit;

try {
  $countStmt = $db->query("SELECT COUNT(*) FROM news");
  $total_pages = $countStmt->fetchColumn();

  $stmt = $db->prepare("SELECT * FROM news ORDER BY id DESC LIMIT $start, $limit");
  $stmt->execute();
  $news = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $news = []; $total_pages = 0; }
?>

<main id="main-content">
  <div class="container">
    <div class="section-header mb-8 animate-fade-in-up">
      <span class="section-eyebrow">News & updates</span>
      <h2 class="section-title">Latest News</h2>
      <div class="section-divider"></div>
      <p class="section-subtitle">Stay up to date with what God is doing in and through our church.</p>
    </div>

    <?php if (count($news) > 0): ?>
    <div class="news-grid animate-fade-in-up">
      <?php foreach ($news as $row):
        $newsImg = media_url($row['file'] ?? '', 'images/photos/blog-fallback.jpg');
      ?>
      <article class="news-card">
        <div class="news-img">
          <a href="news_post.php?id=<?= $row['id'] ?>">
            <img src="<?= $newsImg ?>" alt="<?= htmlspecialchars($row['news_title']) ?>" loading="lazy">
          </a>
          <span class="news-date"><i class="fa fa-calendar"></i> <?= htmlspecialchars($row['date']) ?></span>
        </div>
        <div class="card-body">
          <h3 class="card-title"><a href="news_post.php?id=<?= $row['id'] ?>"><?= htmlspecialchars($row['news_title']) ?></a></h3>
          <p class="card-text"><?= strip_tags(substr($row['news_detail'], 0, 130)) ?>...</p>
          <a href="news_post.php?id=<?= $row['id'] ?>" class="btn btn-outline-primary btn-sm">Read More <i class="fa fa-arrow-right"></i></a>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="text-center py-12 animate-fade-in-up">
      <i class="fa fa-newspaper" style="font-size:3rem; color:var(--gfc-300);"></i>
      <h3 class="mt-3">No News Articles Found</h3>
      <p class="text-muted">Check back soon for updates.</p>
    </div>
    <?php endif; ?>

    <!-- Pagination -->
    <?php if ($total_pages > 0): ?>
    <nav class="mt-10" aria-label="News pagination">
      <?php
      $prev = $page - 1;
      $next = $page + 1;
      $lastpage = ($total_pages > 0) ? ceil($total_pages / $limit) : 1;
      ?>
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <span class="text-muted small">
          Showing
          <?php if ($lastpage == $next - 1): ?>
            <?= $total_pages ?>
          <?php else: ?>
            <?= min($page * $limit, $total_pages) ?>
          <?php endif; ?>
          of <?= $total_pages ?>
        </span>
        <div class="d-flex gap-2">
          <?php if ($page != 1): ?>
            <a href="?page=<?= $prev ?>" class="btn btn-outline-primary btn-sm"><i class="fa fa-chevron-left"></i> Previous</a>
          <?php endif; ?>
          <?php if ($lastpage != $page): ?>
            <a href="?page=<?= $next ?>" class="btn btn-primary btn-sm">Next <i class="fa fa-chevron-right"></i></a>
          <?php endif; ?>
        </div>
      </div>
    </nav>
    <?php endif; ?>
  </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>