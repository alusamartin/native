<?php include __DIR__ . '/includes/header.php'; ?>

<?php
$pageTitle = "Photo Gallery";
$pageEyebrow = "Moments & memories";
$pageBg = "images/photos/banner-gallery.jpg";
$pageBannerKey = 'gallery';
include __DIR__ . '/includes/page-banner.php';

if (!isset($_GET["page"])) { $_GET["page"] = 1; }
$limit = 16;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;
$start = ($page - 1) * $limit;

try {
  $countStmt = $db->query("SELECT COUNT(*) FROM gallery");
  $total_pages = $countStmt->fetchColumn();

  $stmt = $db->prepare("SELECT * FROM gallery ORDER BY id DESC LIMIT $start, $limit");
  $stmt->execute();
  $gallery = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $gallery = []; $total_pages = 0; }
?>

<main id="main-content">
  <div class="container">
    <div class="section-header mb-8 animate-fade-in-up">
      <span class="section-eyebrow"><?php echo e(content('page.gallery.intro_eyebrow')); ?></span>
      <h2 class="section-title"><?php echo e(content('page.gallery.intro_title')); ?></h2>
      <div class="section-divider"></div>
      <p class="section-subtitle"><?php echo e(content('page.gallery.intro_text')); ?></p>
    </div>

    <?php if (count($gallery) > 0): ?>
    <div class="gallery-grid animate-fade-in-up" role="list">
      <?php foreach ($gallery as $row):
        $img = media_url($row['file'] ?? '', 'images/photos/gallery-fallback.jpg');
      ?>
      <article class="gallery-item" role="listitem">
        <a href="<?= e($img) ?>" data-rel="prettyPhoto[gallery]" aria-label="<?= htmlspecialchars($row['caption']) ?>">
          <img src="<?= e($img) ?>" alt="<?= htmlspecialchars($row['caption']) ?>" loading="lazy">
        </a>
        <?php if (!empty($row['caption'])): ?>
        <div class="gallery-overlay">
          <p class="gallery-caption"><?= htmlspecialchars($row['caption']) ?></p>
        </div>
        <?php endif; ?>
      </article>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="text-center py-12 animate-fade-in-up">
      <i class="fa fa-images" style="font-size:3rem; color:var(--gfc-300);"></i>
      <h3 class="mt-3">Gallery Coming Soon</h3>
      <p class="text-muted">No photos in gallery yet.</p>
    </div>
    <?php endif; ?>

    <!-- Pagination -->
    <?php if ($total_pages > 0): ?>
    <nav class="mt-10" aria-label="Gallery pagination">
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