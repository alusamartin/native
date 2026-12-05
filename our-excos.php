<?php include __DIR__ . '/includes/header.php'; ?>
<?php
$pageTitle = "Church Leadership";
$pageEyebrow = "Our leaders";
$pageBg = "images/photos/banner-about.jpg";
$breadcrumbItems = array(array('label' => 'About', 'url' => 'about.php'), array('label' => 'Leadership'));
include __DIR__ . '/includes/page-banner.php';

$limit = 9;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;
$start = ($page - 1) * $limit;

$total = 0;
$leaders = [];
try {
  $total = (int) $db->query("SELECT COUNT(*) FROM excos")->fetchColumn();
  $stmt = $db->prepare("SELECT * FROM excos ORDER BY id DESC LIMIT :start, :limit");
  $stmt->bindValue(':start', $start, PDO::PARAM_INT);
  $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
  $stmt->execute();
  $leaders = $stmt->fetchAll();
} catch (Exception $e) {
  $leaders = [];
}
$lastpage = $total > 0 ? (int) ceil($total / $limit) : 1;
?>
<main id="main-content">
  <section class="section">
    <div class="container">
      <div class="section-header">
        <span class="section-eyebrow">Serving with joy</span>
        <h2 class="section-title">Church Leadership Team</h2>
        <div class="section-divider"></div>
        <p class="section-subtitle">The men and women God has entrusted to shepherd His people.</p>
      </div>

      <div class="leaders-layout">
        <div>
          <?php if ($leaders): ?>
          <div class="leaders-grid">
            <?php foreach ($leaders as $row): ?>
            <article class="leader-card">
              <div class="leader-img d-flex align-items-center justify-content-center" style="background:var(--gfc-bg-gradient); color:var(--gfc-white); font-family:var(--gfc-font-serif); font-size:3rem; font-weight:700;">
                <?php echo htmlspecialchars(mb_strtoupper(mb_substr($row['name'], 0, 1))); ?>
              </div>
              <div class="leader-info">
                <h3 class="leader-name"><?php echo htmlspecialchars($row['name']); ?></h3>
                <p class="leader-role"><?php echo htmlspecialchars($row['office']); ?></p>
                <p class="leader-bio mb-0">
                  <?php if (!empty($row['zone'])): ?><i class="fa fa-map-marker-alt"></i> <?php echo htmlspecialchars($row['zone']); ?> Zone<br><?php endif; ?>
                  <?php if (!empty($row['phone'])): ?><i class="fa fa-phone"></i> <?php echo htmlspecialchars($row['phone']); ?><br><?php endif; ?>
                  <?php if (!empty($row['email'])): ?><i class="fa fa-envelope"></i> <?php echo htmlspecialchars($row['email']); ?><?php endif; ?>
                </p>
              </div>
            </article>
            <?php endforeach; ?>
          </div>
          <?php else: ?>
          <div class="card card-flat">
            <div class="card-body text-center py-8">
              <i class="fa fa-users" style="font-size:3rem; color:var(--gfc-300);"></i>
              <h3 class="mt-3">Leadership Team</h3>
              <p class="text-muted mb-0">Leadership information coming soon.</p>
            </div>
          </div>
          <?php endif; ?>

          <?php if ($total > 0 && $lastpage > 1): ?>
          <div class="pagination-modern">
            <span class="page-info">Showing <?php echo min($page * $limit, $total); ?> of <?php echo $total; ?> leaders</span>
            <div class="page-actions">
              <?php if ($page > 1): ?>
              <a class="btn btn-outline-primary btn-sm" href="?page=<?php echo $page - 1; ?>"><i class="fa fa-chevron-left"></i> Previous</a>
              <?php endif; ?>
              <?php if ($page < $lastpage): ?>
              <a class="btn btn-primary btn-sm" href="?page=<?php echo $page + 1; ?>">Next <i class="fa fa-chevron-right"></i></a>
              <?php endif; ?>
            </div>
          </div>
          <?php endif; ?>
        </div>

        <aside>
          <?php include __DIR__ . '/includes/side-bar.php'; ?>
        </aside>
      </div>
    </div>
  </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
