<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/church-functions.php'; ?>

<?php
$id = (int)($_GET['id'] ?? 0);
try {
  $q = $db->prepare("SELECT * FROM ministries WHERE id=:id AND status='active' LIMIT 1");
  $q->execute([':id' => $id]);
  $m = $q->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) { $m = false; }
if (!$m) {
  $pageTitle = "Not found";
  $pageEyebrow = "Ministries";
  $pageBg = "images/photos/banner-default.jpg";
  include __DIR__ . '/includes/page-banner.php';
  echo '<main id="main-content"><div class="container"><div class="card card-elevated text-center py-12"><p>Not found. <a href="ministries.php" class="btn btn-primary mt-3"><i class="fa fa-arrow-left"></i> Back to Ministries</a></p></div></div></main>';
  include __DIR__ . '/includes/footer.php'; exit;
}
$pageTitle = $m['name'];
$pageEyebrow = $m['category'] === 'group' ? 'Small Group' : 'Ministry';
$pageBg = "images/photos/banner-default.jpg";
$breadcrumbItems = [['label' => 'Ministries', 'url' => 'ministries.php'], ['label' => $m['name']]];
include __DIR__ . '/includes/page-banner.php';
?>

<main id="main-content">
  <div class="container">
    <!-- Ministry Hero -->
    <section class="ministry-hero mb-10 animate-fade-in-up" aria-labelledby="ministry-title">
      <div class="ministry-hero-content">
        <span class="ministry-category"><?= e(ucfirst($m['category'] === 'group' ? 'Small Group' : 'Ministry')) ?></span>
        <h1 id="ministry-title" class="ministry-title"><?= e($m['name']) ?></h1>
        <p class="ministry-lead"><?= e(mb_substr(strip_tags($m['description']), 0, 180)) ?>...</p>
        <div class="ministry-meta">
          <?php if ($m['leader']): ?>
          <div class="ministry-meta-item"><i class="fa fa-user"></i> Led by <?= e($m['leader']) ?></div>
          <?php endif; ?>
          <?php if ($m['meeting_day']): ?>
          <div class="ministry-meta-item"><i class="fa fa-calendar"></i> <?= e(trim($m['meeting_day'] . ' ' . $m['meeting_time'])) ?></div>
          <?php endif; ?>
          <?php if ($m['venue']): ?>
          <div class="ministry-meta-item"><i class="fa fa-map-marker-alt"></i> <?= e($m['venue']) ?></div>
          <?php endif; ?>
          <?php if ($m['whatsapp']): ?>
          <div class="ministry-meta-item"><i class="fa fa-whatsapp"></i> <a href="https://wa.me/<?= e(preg_replace('/[^0-9]/', '', $m['whatsapp'])) ?>" target="_blank" rel="noopener" style="color:inherit;">WhatsApp Group</a></div>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <div class="ministry-detail-grid">
      <!-- Main Content -->
      <div class="ministry-main">
        <article class="card card-flat mb-8 animate-fade-in-up">
          <div class="card-body">
            <h2 class="section-title mb-4">About This <?= $m['category'] === 'group' ? 'Small Group' : 'Ministry' ?></h2>
            <div class="intl-body-text"><?= nl2br(e($m['description'])) ?></div>
          </div>
        </article>

        <?php if ($m['whatsapp']): ?>
        <div class="d-grid animate-fade-in-up delay-1">
          <a href="https://wa.me/<?= e(preg_replace('/[^0-9]/', '', $m['whatsapp'])) ?>" target="_blank" rel="noopener" class="btn btn-accent btn-lg"><i class="fa-brands fa-whatsapp"></i> Join WhatsApp Group</a>
        </div>
        <?php endif; ?>
      </div>

      <!-- Sidebar -->
      <aside class="ministry-sidebar animate-fade-in-up" aria-label="Ministry actions">
        <!-- Info Card -->
        <div class="ministry-info-card mb-6">
          <h4 class="ministry-info-title">Details</h4>
          <ul class="ministry-info-list">
            <?php if ($m['leader']): ?>
            <li>
              <i class="fa fa-user"></i>
              <div>
                <span class="ministry-info-label">Leader</span>
                <span class="ministry-info-value"><?= e($m['leader']) ?></span>
              </div>
            </li>
            <?php endif; ?>
            <?php if ($m['meeting_day']): ?>
            <li>
              <i class="fa fa-calendar"></i>
              <div>
                <span class="ministry-info-label">When</span>
                <span class="ministry-info-value"><?= e(trim($m['meeting_day'] . ' ' . $m['meeting_time'])) ?></span>
              </div>
            </li>
            <?php endif; ?>
            <?php if ($m['venue']): ?>
            <li>
              <i class="fa fa-map-marker-alt"></i>
              <div>
                <span class="ministry-info-label">Where</span>
                <span class="ministry-info-value"><?= e($m['venue']) ?></span>
              </div>
            </li>
            <?php endif; ?>
            <?php if ($m['whatsapp']): ?>
            <li>
              <i class="fa fa-whatsapp"></i>
              <div>
                <span class="ministry-info-label">WhatsApp</span>
                <span class="ministry-info-value"><a href="https://wa.me/<?= e(preg_replace('/[^0-9]/', '', $m['whatsapp'])) ?>" target="_blank" rel="noopener">Join Group</a></span>
              </div>
            </li>
            <?php endif; ?>
          </ul>
        </div>

        <!-- Join Card -->
        <div class="ministry-join-card mb-6">
          <h3 class="ministry-join-title">Join This <?= $m['category'] === 'group' ? 'Small Group' : 'Ministry' ?></h3>
          <p class="ministry-join-desc">We'd love to connect you with this community. Fill out the form and the leader will reach out.</p>

          <?php if (isset($_GET['joined'])): ?>
          <div class="alert alert-success mb-4" role="alert"><i class="fa fa-check-circle"></i> Thank you! Your interest has been received. The ministry leader will contact you.</div>
          <?php endif; ?>
          <?php if (isset($_GET['error'])): ?>
          <div class="alert alert-danger mb-4" role="alert"><i class="fa fa-exclamation-circle"></i> Please enter your name and phone number.</div>
          <?php endif; ?>

          <form method="post" action="handlers/save-ministry-join.php">
            <?= csrf_field() ?>
            <input type="hidden" name="ministry_id" value="<?= (int)$m['id'] ?>">
            <div class="row g-3">
              <div class="col-md-6">
                <div class="form-group">
                  <label for="join-name" class="form-label">Full Name <span class="required">*</span></label>
                  <input type="text" name="name" id="join-name" class="form-control" placeholder="Your full name" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label for="join-phone" class="form-label">Phone <span class="required">*</span></label>
                  <input type="tel" name="phone" id="join-phone" class="form-control" placeholder="Phone / WhatsApp" required>
                </div>
              </div>
              <div class="col-12">
                <div class="form-group">
                  <label for="join-email" class="form-label">Email</label>
                  <input type="email" name="email" id="join-email" class="form-control" placeholder="Your email">
                </div>
              </div>
              <div class="col-12">
                <div class="form-group">
                  <label for="join-message" class="form-label">Anything We Should Know?</label>
                  <textarea name="message" id="join-message" rows="3" class="form-control" placeholder="Questions, availability, or anything else..."></textarea>
                </div>
              </div>
              <div class="col-12">
                <button type="submit" class="btn btn-accent btn-lg w-100"><i class="fa fa-users"></i> Join This Ministry</button>
              </div>
            </div>
          </form>
        </div>

        <!-- Other Ministries -->
        <div class="ministry-info-card">
          <h4 class="ministry-info-title">Other Ministries</h4>
          <?php
          try {
            $o = $db->prepare("SELECT id,name FROM ministries WHERE status='active' AND id<>:id ORDER BY name LIMIT 8");
            $o->execute([':id' => $m['id']]);
            $others = $o->fetchAll(PDO::FETCH_ASSOC);
          } catch (Exception $e) { $others = []; }
          ?>
          <?php if (!$others): ?>
          <p class="text-muted small">No other ministries at the moment.</p>
          <?php else: ?>
          <ul class="ministry-info-list">
            <?php foreach ($others as $r): ?>
            <li>
              <i class="fa fa-circle" style="font-size:0.5rem; margin-top:8px;"></i>
              <div>
                <a href="ministry-detail.php?id=<?= (int)$r['id'] ?>" class="ministry-info-value"><?= e($r['name']) ?></a>
              </div>
            </li>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>
          <a href="prayer.php" class="btn btn-primary btn-block mt-4"><i class="fa fa-heart"></i> Request Prayer</a>
        </div>
      </aside>
    </div>
  </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>