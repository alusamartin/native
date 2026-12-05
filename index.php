<?php include __DIR__ . '/includes/header.php'; ?>
<?php include_once __DIR__ . '/includes/church-functions.php'; ?>

<main id="main-content">

<!-- Hero Section. The photo is set inline (not in the theme stylesheet) so it
     can carry the same mtime cache-buster as every other image, and so the
     relative path resolves against this page rather than css/.
     The stylesheet's own url() stays as the no-PHP fallback. -->
<section class="hero" aria-labelledby="hero-title" style="background-image:url('<?php echo e(asset_versioned('images/photos/hero-welcome.jpg')); ?>');">
  <div class="container">
    <div class="hero-content">
      <span class="hero-eyebrow animate-fade-in-up"><?php
        $heroEyebrow = trim((string) content('home.hero.eyebrow'));
        echo e($heroEyebrow !== '' ? $heroEyebrow : $churchName . ' • ' . $churchCity);
      ?></span>
      <h1 id="hero-title" class="hero-title animate-fade-in-up delay-1"><?php echo e(content('home.hero.title')); ?></h1>
      <p class="hero-subtitle animate-fade-in-up delay-2"><?php echo e(content('home.hero.subtitle')); ?></p>
      <div class="hero-cta-group animate-fade-in-up delay-3">
        <a href="<?php echo e(content('home.hero.cta1.url')); ?>" class="btn btn-accent btn-lg"><?php echo e(content('home.hero.cta1.label')); ?></a>
        <a href="<?php echo e(content('home.hero.cta3.url')); ?>" class="btn btn-outline-white btn-lg"><?php echo e(content('home.hero.cta3.label')); ?></a>
        <a href="<?php echo e(content('home.hero.cta2.url')); ?>" class="btn btn-outline-white btn-lg"><?php echo e(content('home.hero.cta2.label')); ?></a>
      </div>
      <div class="hero-stats animate-fade-in-up delay-4">
        <?php for ($stat = 1; $stat <= 4; $stat++):
            $statNumber = content("home.hero.stat{$stat}.number");
        ?>
        <div class="hero-stat">
          <div class="hero-stat-number" data-count="<?php echo e(preg_replace('/[^0-9.]/', '', $statNumber)); ?>"><?php echo e($statNumber); ?></div>
          <div class="hero-stat-label"><?php echo e(content("home.hero.stat{$stat}.label")); ?></div>
        </div>
        <?php endfor; ?>
      </div>
    </div>
  </div>
</section>

<!-- Brand marquee — a value ticker, not a repeat of the hero headline. The
     track holds two identical halves so the -50% translate loops seamlessly. -->
<?php $marqueeItems = ['Worship', 'Community', 'Discipleship', 'Service']; ?>
<div class="marquee" aria-hidden="true">
  <div class="marquee-track">
    <?php for ($pass = 0; $pass < 2; $pass++): ?>
    <?php for ($repeat = 0; $repeat < 3; $repeat++): ?>
    <?php foreach ($marqueeItems as $item): ?>
    <span><?php echo e($item); ?></span><i>&#9670;</i>
    <?php endforeach; ?>
    <?php endfor; ?>
    <?php endfor; ?>
  </div>
</div>

<!-- Image mosaic: the three doors into the church -->
<section class="home-mosaic" aria-label="Explore Grace Fellowship">
  <a class="mosaic-tile" href="about.php">
    <img src="<?php echo e(asset_versioned('images/photos/mosaic-1.jpg')); ?>" alt="" loading="lazy">
    <span class="mosaic-copy"><strong>Get to Know Us</strong><span>Our story &amp; mission</span></span>
  </a>
  <a class="mosaic-tile" href="events.php">
    <img src="<?php echo e(asset_versioned('images/photos/mosaic-2.jpg')); ?>" alt="" loading="lazy">
    <span class="mosaic-copy"><strong>Events</strong><span>What's coming up</span></span>
  </a>
  <a class="mosaic-tile" href="plan-your-visit.php">
    <img src="<?php echo e(asset_versioned('images/photos/mosaic-3.jpg')); ?>" alt="" loading="lazy">
    <span class="mosaic-copy"><strong>Plan a Visit</strong><span>We saved you a seat</span></span>
  </a>
</section>

<!-- Service Times Strip -->
<div class="service-strip" id="service-times" aria-label="Weekly service schedule">
  <div class="container">
    <div class="service-grid">
      <?php
      $serviceIcons = ['fa-music', 'fa-book', 'fa-fire', 'fa-users'];
      for ($slot = 1; $slot <= 4; $slot++):
      ?>
      <div class="service-item">
        <div class="service-icon"><i class="fa <?php echo $serviceIcons[$slot - 1]; ?>"></i></div>
        <span class="service-day"><?php echo e(content("home.services.{$slot}.day")); ?></span>
        <span class="service-time"><?php echo e(content("home.services.{$slot}.time")); ?></span>
        <span class="service-name"><?php echo e(content("home.services.{$slot}.name")); ?></span>
      </div>
      <?php endfor; ?>
    </div>
  </div>
</div>

<!-- Welcome / About Section -->
<section class="welcome-section section" aria-labelledby="welcome-title">
  <div class="container">
    <div class="welcome-grid">
      <div class="welcome-media animate-slide-in-right">
        <img src="<?php echo e(asset_versioned('images/photos/welcome-section.jpg')); ?>" alt="Grace Fellowship Church Kenya - Our Community">
      </div>
      <div class="welcome-content animate-fade-in-up">
        <div class="section-header section-header-left">
          <span class="section-eyebrow"><?php echo e(content('home.welcome.eyebrow')); ?></span>
          <h2 id="welcome-title" class="section-title"><?php echo e(content('home.welcome.title')); ?></h2>
          <div class="section-divider"></div>
        </div>
        <?php
        try {
          $result = $db->prepare("SELECT * FROM welcome LIMIT 1");
          $result->execute();
          $row = $result->fetch(PDO::FETCH_ASSOC);
          if ($row && !empty($row['body'])) {
            echo '<div class="welcome-text">' . $row['body'] . '</div>';
          } else {
        ?>
        <p class="welcome-text">We are a community of believers dedicated to worshipping God, growing in faith, and serving our nation. Located in the heart of <?php echo $churchCity; ?>, we welcome people from all walks of life to experience the love of Christ.</p>
        <?php
          }
        } catch (Exception $e) {
        ?>
        <p class="welcome-text">We are a community of believers dedicated to worshipping God, growing in faith, and serving our nation. Welcome to our church family!</p>
        <?php } ?>
        <blockquote class="welcome-quote">&ldquo;<?php echo e(content('home.welcome.quote')); ?>&rdquo;</blockquote>
        <a href="about.php" class="btn btn-primary"><i class="fa fa-arrow-right"></i> <?php echo e(content('home.welcome.button')); ?></a>
      </div>
    </div>

    <!-- What we're about — a compact strip, not another full section with its
         own eyebrow, title and subtitle. -->
    <div class="values-strip">
      <?php for ($card = 1; $card <= 3; $card++): ?>
      <div class="values-strip-item">
        <h3 class="values-strip-title"><?php echo e(content("home.values.{$card}.title")); ?></h3>
        <p class="values-strip-desc"><?php echo e(content("home.values.{$card}.desc")); ?></p>
      </div>
      <?php endfor; ?>
    </div>
  </div>
</section>

<!-- Upcoming Events -->
<section class="section" aria-labelledby="events-title">
  <div class="container">
    <div class="section-header">
      <span class="section-eyebrow">Stay connected</span>
      <h2 id="events-title" class="section-title">Upcoming Events</h2>
      <div class="section-divider"></div>
    </div>
    <div class="events-grid">
      <?php
      try {
        $result = $db->prepare("SELECT * FROM events WHERE date >= CURDATE() ORDER BY date ASC, id ASC LIMIT 3");
        $result->execute();
        $eventItems = $result->fetchAll(PDO::FETCH_ASSOC);
        if (count($eventItems) > 0) {
          foreach ($eventItems as $row) {
            // Parse date for badge
            $eventDate = $row['date'] ?? '';
            $day = '';
            $month = '';
            if ($eventDate) {
              try {
                $dt = new DateTime($eventDate);
                $day = $dt->format('d');
                $month = $dt->format('M');
              } catch (Exception $e) {
                // fallback: try to extract day from string
                if (preg_match('/(\d{1,2})/', $eventDate, $m)) $day = $m[1];
                if (preg_match('/(Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)/i', $eventDate, $m)) $month = strtoupper(substr($m[1], 0, 3));
              }
            }
      ?>
      <article class="event-card animate-fade-in-up">
        <img class="event-card-img" src="<?php echo e(church_event_image($row)); ?>" alt="" loading="lazy">
        <div class="event-date-badge">
          <div class="day"><?php echo $day ?: '??'; ?></div>
          <div class="month"><?php echo $month ?: '---'; ?></div>
        </div>
        <div class="event-card-body">
          <h3 class="event-card-title"><a href="event-detail.php?id=<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['title']); ?></a></h3>
          <div class="event-card-meta">
            <?php if (!empty($row['time'])) { ?><span><i class="fa fa-clock"></i> <?php echo htmlspecialchars($row['time']); ?></span><?php } ?>
            <?php if (!empty($row['venue'])) { ?><span><i class="fa fa-map-marker-alt"></i> <?php echo htmlspecialchars($row['venue']); ?></span><?php } ?>
          </div>
          <p class="event-card-desc"><?php echo strip_tags(substr($row['detail'], 0, 110)); ?>...</p>
          <a href="event-detail.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-primary btn-sm">Event Details <i class="fa fa-arrow-right"></i></a>
        </div>
      </article>
      <?php
          }
        } else {
      ?>
      <div class="col-12 text-center py-12">
        <i class="fa fa-calendar-times" style="font-size:3rem; color:var(--gfc-300);"></i>
        <p class="text-muted mt-3">No upcoming events at the moment. Check back soon!</p>
      </div>
      <?php
        }
      } catch (Exception $e) {
      ?>
      <div class="col-12 text-center py-12">
        <i class="fa fa-calendar-times" style="font-size:3rem; color:var(--gfc-300);"></i>
        <p class="text-muted mt-3">Events coming soon!</p>
      </div>
      <?php } ?>
    </div>
    <div class="text-center mt-8">
      <a href="events.php" class="btn btn-primary btn-lg">View All Events <i class="fa fa-arrow-right"></i></a>
    </div>
  </div>
</section>

<!-- Latest News -->
<section class="section section-alt" aria-labelledby="news-title">
  <div class="container">
    <div class="section-header">
      <span class="section-eyebrow">News & updates</span>
      <h2 id="news-title" class="section-title">Latest News</h2>
      <div class="section-divider"></div>
    </div>
    <div class="news-grid">
      <?php
      try {
        $result = $db->prepare("SELECT * FROM news ORDER BY id DESC LIMIT 3");
        $result->execute();
        $newsItems = $result->fetchAll(PDO::FETCH_ASSOC);
        if (count($newsItems) > 0) {
          foreach ($newsItems as $row) {
            $newsImg = media_url($row['file'] ?? '', 'images/photos/blog-fallback.jpg');
      ?>
      <article class="news-card animate-fade-in-up">
        <div class="news-img">
          <a href="news_post.php?id=<?php echo $row['id']; ?>">
            <img src="<?php echo $newsImg; ?>" alt="<?php echo htmlspecialchars($row['news_title']); ?>" loading="lazy">
          </a>
          <span class="news-date"><i class="fa fa-calendar"></i> <?php echo htmlspecialchars($row['date']); ?></span>
        </div>
        <div class="card-body">
          <h3 class="card-title"><a href="news_post.php?id=<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['news_title']); ?></a></h3>
          <p class="card-text"><?php echo strip_tags(substr($row['news_detail'], 0, 130)); ?>...</p>
          <a href="news_post.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-primary btn-sm">Read More <i class="fa fa-arrow-right"></i></a>
        </div>
      </article>
      <?php
          }
        } else {
      ?>
      <div class="col-12 text-center py-12">
        <i class="fa fa-newspaper" style="font-size:3rem; color:var(--gfc-300);"></i>
        <p class="text-muted mt-3">No news available at the moment. Check back soon!</p>
      </div>
      <?php
        }
      } catch (Exception $e) {
      ?>
      <div class="col-12 text-center py-12">
        <i class="fa fa-newspaper" style="font-size:3rem; color:var(--gfc-300);"></i>
        <p class="text-muted mt-3">News updates coming soon!</p>
      </div>
      <?php } ?>
    </div>
    <div class="text-center mt-8">
      <a href="news-updates.php" class="btn btn-primary btn-lg">All News <i class="fa fa-arrow-right"></i></a>
    </div>
  </div>
</section>

<!-- Gallery Strip -->
<section class="section gallery-strip-section" aria-labelledby="gallery-title">
  <div class="container">
    <div class="gallery-strip-head">
      <h2 id="gallery-title" class="gallery-strip-title">Moments &amp; memories</h2>
      <a href="gallery.php" class="gallery-strip-link">View full gallery <i class="fa fa-arrow-right"></i></a>
    </div>
    <div class="gallery-grid" role="list">
      <?php
      try {
        $result = $db->prepare("SELECT * FROM gallery ORDER BY id DESC LIMIT 4");
        $result->execute();
        $galleryItems = $result->fetchAll(PDO::FETCH_ASSOC);
        if (count($galleryItems) > 0) {
          foreach ($galleryItems as $row) {
            $galleryImg = media_url($row['file'] ?? '', 'images/photos/gallery-fallback.jpg');
      ?>
      <div class="gallery-item" role="listitem">
        <a href="<?php echo e($galleryImg); ?>" data-rel="prettyPhoto[gallery]" aria-label="<?php echo htmlspecialchars($row['caption']); ?>">
          <img src="<?php echo e($galleryImg); ?>" alt="<?php echo htmlspecialchars($row['caption']); ?>" loading="lazy">
        </a>
        <div class="gallery-overlay">
          <p class="gallery-caption"><?php echo htmlspecialchars($row['caption']); ?></p>
        </div>
      </div>
      <?php
          }
        } else {
          for ($i = 0; $i < 4; $i++) {
      ?>
      <div class="gallery-item" role="listitem">
        <a href="gallery.php">
          <img src="<?php echo e(asset_versioned('images/photos/gallery-fallback.jpg')); ?>" alt="Grace Fellowship Church Kenya" loading="lazy">
        </a>
        <div class="gallery-overlay">
          <p class="gallery-caption">Gallery Image</p>
        </div>
      </div>
      <?php
          }
        }
      } catch (Exception $e) {
        for ($i = 0; $i < 4; $i++) {
      ?>
      <div class="gallery-item" role="listitem">
        <a href="gallery.php">
          <img src="<?php echo e(asset_versioned('images/photos/gallery-fallback.jpg')); ?>" alt="Grace Fellowship Church Kenya" loading="lazy">
        </a>
        <div class="gallery-overlay">
          <p class="gallery-caption">Gallery Image</p>
        </div>
      </div>
      <?php
        }
      }
      ?>
    </div>
  </div>
</section>

<!-- Home Band: Watch Live / Sermons / Ministries / Prayer / Give -->
<section class="section section-alt" style="padding-top:0;" aria-labelledby="next-steps-title">
  <div class="container">
    <div class="home-band">
      <span class="section-eyebrow" style="color:var(--gfc-accent);">Join us online or in person</span>
      <h2 class="home-band-title"><?php echo e(content('home.band.title')); ?></h2>
      <p class="home-band-subtitle"><?php echo e(content('home.band.subtitle')); ?></p>
      <div class="home-band-cta">
        <a href="watch-live.php" class="btn btn-accent btn-lg"><i class="fa fa-video"></i> Watch Live</a>
        <a href="sermons.php" class="btn btn-outline-white btn-lg"><i class="fa fa-play"></i> Recent Sermons</a>
        <a href="plan-your-visit.php" class="btn btn-outline-white btn-lg">Plan Your Visit</a>
      </div>
    </div>
    <div class="home-grid">
      <?php
      try {
        $homeSermon = $db->query("SELECT * FROM sermons WHERE status='published' ORDER BY sermon_date DESC, id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
      } catch (Exception $e) { $homeSermon = false; }
      ?>
      <article class="home-card animate-fade-in-up">
        <div class="home-card-icon"><i class="fa fa-microphone"></i></div>
        <h3 class="home-card-title">Latest Message</h3>
        <?php if ($homeSermon): ?>
        <p class="home-card-desc"><strong><?php echo htmlspecialchars($homeSermon['title']); ?></strong><br><?php echo htmlspecialchars(trim(($homeSermon['speaker'] ?: '') . ' ' . ($homeSermon['sermon_date'] ?: ''))); ?></p>
        <a href="sermon-detail.php?id=<?php echo (int)$homeSermon['id']; ?>" class="home-card-link">Watch now <i class="fa fa-arrow-right"></i></a>
        <?php else: ?>
        <p class="home-card-desc">Messages are being prepared. Check back soon.</p>
        <a href="sermons.php" class="home-card-link">Browse sermons <i class="fa fa-arrow-right"></i></a>
        <?php endif; ?>
      </article>
      <article class="home-card animate-fade-in-up delay-1">
        <div class="home-card-icon"><i class="fa fa-users"></i></div>
        <h3 class="home-card-title">Find Your Ministry</h3>
        <p class="home-card-desc">Men, Women, Youth, Kids, Choir, Outreach — plus midweek small groups.</p>
        <a href="ministries.php" class="home-card-link">Explore ministries <i class="fa fa-arrow-right"></i></a>
      </article>
      <article class="home-card animate-fade-in-up delay-2">
        <div class="home-card-icon"><i class="fa fa-heart"></i></div>
        <h3 class="home-card-title">Need Prayer?</h3>
        <p class="home-card-desc">Share a request privately, or be encouraged by testimonies of grace.</p>
        <a href="prayer.php" class="home-card-link">Prayer & testimonies <i class="fa fa-arrow-right"></i></a>
      </article>
      <article class="home-card animate-fade-in-up delay-3">
        <div class="home-card-icon"><i class="fa fa-gift"></i></div>
        <h3 class="home-card-title">Give Online</h3>
        <p class="home-card-desc">Tithes, offerings and seeds via M-Pesa, bank or in person.</p>
        <a href="donate.php" class="home-card-link">Ways to give <i class="fa fa-arrow-right"></i></a>
      </article>
    </div>
  </div>
</section>

</main>

<?php include __DIR__ . '/includes/footer.php'; ?>