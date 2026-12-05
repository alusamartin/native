<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/church-functions.php'; ?>

<?php
$pageTitle = "Ministries & Small Groups";
$pageEyebrow = "Find your place";
$pageBg = "images/photos/banner-default.jpg";
$pageBannerKey = 'ministries';
include __DIR__ . '/includes/page-banner.php';

$cat = trim($_GET['cat'] ?? '');
try {
  if ($cat !== '') {
    $q = $db->prepare("SELECT * FROM ministries WHERE status='active' AND category=:c ORDER BY name");
    $q->execute([':c' => $cat]);
  } else {
    $q = $db->prepare("SELECT * FROM ministries WHERE status='active' ORDER BY category, name");
    $q->execute();
  }
  $items = $q->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $items = []; }
?>

<main id="main-content">
  <div class="container">
    <section class="mb-8 animate-fade-in-up" aria-labelledby="ministries-intro-title">
      <div class="section-header">
        <span class="section-eyebrow"><?php echo e(content('page.ministries.intro_eyebrow')); ?></span>
        <h2 id="ministries-intro-title" class="section-title"><?php echo e(content('page.ministries.intro_title')); ?></h2>
        <div class="section-divider"></div>
        <p class="section-subtitle"><?php echo e(content('page.ministries.intro_text')); ?></p>
      </div>
    </section>

    <!-- Category Tabs -->
    <div class="ministries-tabs animate-fade-in-up" role="tablist" aria-label="Ministry categories">
      <a href="ministries.php" class="ministries-tab <?= $cat===''?'active':'' ?>" role="tab" aria-selected="<?= $cat===''?'true':'false' ?>">All</a>
      <a href="ministries.php?cat=ministry" class="ministries-tab <?= $cat==='ministry'?'active':'' ?>" role="tab" aria-selected="<?= $cat==='ministry'?'true':'false' ?>">Ministries</a>
      <a href="ministries.php?cat=group" class="ministries-tab <?= $cat==='group'?'active':'' ?>" role="tab" aria-selected="<?= $cat==='group'?'true':'false' ?>">Small Groups</a>
    </div>

    <?php if (!$items): ?>
    <div class="text-center py-12 animate-fade-in-up">
      <i class="fa fa-users" style="font-size:3rem; color:var(--gfc-300);"></i>
      <h3 class="mt-3">Ministries Being Updated</h3>
      <p class="text-muted">Please <a href="contact.php">contact us</a> to get connected.</p>
    </div>
    <?php else: ?>
    <div class="ministries-grid animate-fade-in-up">
      <?php foreach ($items as $m): ?>
      <article class="ministry-card animate-fade-in-up">
        <div class="intl-ministry-top">
          <span class="badge <?= $m['category'] === 'group' ? 'badge-outline' : 'badge-primary' ?>"><?= e(ucfirst($m['category'] === 'group' ? 'Small Group' : 'Ministry')) ?></span>
          <h3 class="intl-ministry-title"><?= e($m['name']) ?></h3>
          <?php if ($m['leader']): ?><p class="text-muted"><i class="fa fa-user"></i> <?= e($m['leader']) ?></p><?php endif; ?>
        </div>
        <p><?= e(mb_substr(strip_tags($m['description']), 0, 140)) ?>...</p>
        <p class="text-muted small">
          <?php if ($m['meeting_day']): ?><i class="fa fa-calendar"></i> <?= e(trim($m['meeting_day'] . ' ' . $m['meeting_time'])) ?><br><?php endif; ?>
          <?php if ($m['venue']): ?><i class="fa fa-map-marker-alt"></i> <?= e($m['venue']) ?><?php endif; ?>
        </p>
        <a href="ministry-detail.php?id=<?= (int)$m['id'] ?>" class="btn btn-primary btn-block mt-3">View & Join <i class="fa fa-arrow-right"></i></a>
      </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>