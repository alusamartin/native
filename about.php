<?php include __DIR__ . '/includes/header.php'; ?>

<?php
$pageTitle = "About Us";
$pageEyebrow = "Who we are";
$pageBg = "images/photos/banner-about.jpg";
$pageBannerKey = 'about';
include __DIR__ . '/includes/page-banner.php';
?>

<main id="main-content">
  <div class="container">
    <!-- Our Story -->
    <section class="about-story mb-12 animate-fade-in-up" aria-labelledby="our-story-title">
      <div class="about-story-grid">
        <div class="about-story-media">
          <img src="<?php echo e(asset_versioned('images/photos/welcome-section.jpg')); ?>" alt="Grace Fellowship Church Kenya - Our Community" loading="lazy">
        </div>
        <div class="about-story-content">
          <div class="section-header section-header-left mb-5">
            <span class="section-eyebrow"><?php echo e(content('page.about.story_eyebrow')); ?></span>
            <h2 id="our-story-title" class="section-title"><?php echo e(content('page.about.story_title')); ?></h2>
            <div class="section-divider"></div>
          </div>
          <?php
          try {
            $result = $db->prepare("SELECT * FROM tbl_about LIMIT 1");
            $result->execute();
            $row = $result->fetch(PDO::FETCH_ASSOC);
            if ($row && !empty($row['body'])) {
              echo '<div class="about-story-text">' . $row['body'] . '</div>';
            } else {
          ?>
          <div class="about-story-text">
            <p class="about-story-text">Grace Fellowship Church Kenya was founded with a vision to create a vibrant community of believers dedicated to worshipping God, growing in faith, and serving our nation. Located in the heart of Nairobi, we welcome people from all walks of life to experience the love of Christ.</p>
            <h3 class="mt-6 mb-3">Our Mission</h3>
            <p class="about-story-text">To glorify God by making disciples through the preaching of the Gospel, building Christ-centered relationships, and serving our community with compassion and excellence.</p>
            <h3 class="mt-6 mb-3">Our Vision</h3>
            <p class="about-story-text">To be a thriving church that transforms lives, families, and communities across Kenya through the power of Jesus Christ.</p>
          </div>
          <?php
            }
          } catch (Exception $e) {
          ?>
          <div class="about-story-text">
            <p class="about-story-text">We are a community of believers committed to worshipping God and serving our nation. Welcome to our church family!</p>
          </div>
          <?php } ?>
        </div>
      </div>
    </section>

    <!-- Our Values -->
    <section class="section-alt mb-12 animate-fade-in-up" aria-labelledby="our-values-title">
      <div class="container">
        <div class="section-header mb-8">
          <span class="section-eyebrow">What we believe</span>
          <h2 id="our-values-title" class="section-title">Our Core Values</h2>
          <div class="section-divider"></div>
          <p class="section-subtitle">These principles guide everything we do as a church family.</p>
        </div>
        <div class="beliefs-grid">
          <article class="belief-card">
            <div class="belief-number">01</div>
            <h3 class="belief-title">Faith</h3>
            <p class="belief-desc">We believe in the power of faith to move mountains. Our trust in God's promises shapes every decision we make.</p>
          </article>
          <article class="belief-card">
            <div class="belief-number">02</div>
            <h3 class="belief-title">Community</h3>
            <p class="belief-desc">We are stronger together as the body of Christ. Authentic relationships fuel our growth and witness.</p>
          </article>
          <article class="belief-card">
            <div class="belief-number">03</div>
            <h3 class="belief-title">Service</h3>
            <p class="belief-desc">We serve others as Christ served us. Every member is called to use their gifts for God's glory.</p>
          </article>
          <article class="belief-card">
            <div class="belief-number">04</div>
            <h3 class="belief-title">Excellence</h3>
            <p class="belief-desc">We give our best in everything we do for God's glory. Quality honors the One we serve.</p>
          </article>
          <article class="belief-card">
            <div class="belief-number">05</div>
            <h3 class="belief-title">Generosity</h3>
            <p class="belief-desc">We live open-handed, knowing God provides. Our giving advances His kingdom locally and globally.</p>
          </article>
          <article class="belief-card">
            <div class="belief-number">06</div>
            <h3 class="belief-title">Prayer</h3>
            <p class="belief-desc">We depend on God through prayer. It's our first response, not our last resort.</p>
          </article>
        </div>
      </div>
    </section>

    <!-- Leadership -->
    <section class="about-leadership mb-12 animate-fade-in-up" aria-labelledby="leadership-title">
      <div class="container">
        <div class="section-header mb-8">
          <span class="section-eyebrow">Church leadership</span>
          <h2 id="leadership-title" class="section-title">Our Pastors & Leaders</h2>
          <div class="section-divider"></div>
          <p class="section-subtitle">Serving faithfully to shepherd God's people.</p>
        </div>
        <div class="leadership-grid">
          <?php
          try {
            $leaders = $db->query("SELECT * FROM excos ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
          } catch (Exception $e) { $leaders = []; }
          if ($leaders): foreach ($leaders as $leader): ?>
          <article class="leader-card">
            <img src="images/brand/logo.svg" class="leader-img" alt="<?= htmlspecialchars($leader['name']) ?>" onerror="this.style.display='none'">
            <div class="leader-info">
              <h3 class="leader-name"><?= htmlspecialchars($leader['name']) ?></h3>
              <p class="leader-role"><?= htmlspecialchars($leader['office']) ?></p>
              <p class="leader-bio"><?= htmlspecialchars($leader['zone']) ?> Zone</p>
            </div>
          </article>
          <?php endforeach; else: ?>
          <div class="col-12 text-center py-8">
            <i class="fa fa-users" style="font-size:3rem; color:var(--gfc-300);"></i>
            <h3 class="mt-3">Leadership Team</h3>
            <p class="text-muted">Leadership information coming soon.</p>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <!-- Service Times Quick Reference -->
    <section class="service-strip mb-12 animate-fade-in-up" aria-label="Weekly service schedule">
      <div class="container">
        <div class="service-grid">
          <?php
          $aboutServiceIcons = ['fa-music', 'fa-book', 'fa-fire', 'fa-users'];
          for ($slot = 1; $slot <= 4; $slot++):
          ?>
          <div class="service-item">
            <div class="service-icon"><i class="fa <?php echo $aboutServiceIcons[$slot - 1]; ?>"></i></div>
            <span class="service-day"><?php echo e(content("home.services.{$slot}.day")); ?></span>
            <span class="service-time"><?php echo e(content("home.services.{$slot}.time")); ?></span>
            <span class="service-name"><?php echo e(content("home.services.{$slot}.name")); ?></span>
          </div>
          <?php endfor; ?>
        </div>
      </div>
    </section>

    <!-- CTA -->
    <section class="text-center animate-fade-in-up" aria-labelledby="visit-cta-title">
      <h2 id="visit-cta-title" class="section-title mb-4">Ready to Visit?</h2>
      <p class="section-subtitle mb-6">We'd love to welcome you this Sunday. Let us know you're coming!</p>
      <div class="d-flex flex-wrap justify-content-center gap-3">
        <a href="plan-your-visit.php" class="btn btn-primary btn-lg"><i class="fa fa-map-marker-alt"></i> Plan Your Visit</a>
        <a href="watch-live.php" class="btn btn-outline-primary btn-lg"><i class="fa fa-video"></i> Watch Live</a>
        <a href="contact.php" class="btn btn-accent btn-lg"><i class="fa fa-envelope"></i> Contact Us</a>
      </div>
    </section>
  </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>