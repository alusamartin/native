<?php include __DIR__ . '/includes/header.php'; ?>

<?php
$pageTitle = "Plan Your Visit";
$pageEyebrow = "We can't wait to meet you";
$pageBg = "images/photos/banner-visit.jpg";
$pageBannerKey = 'visit';
include __DIR__ . '/includes/page-banner.php';

$visitSettings = null;
try {
    $result = $db->prepare("SELECT * FROM settings LIMIT 1");
    $result->execute();
    $visitSettings = $result->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $visitSettings = null;
}
$vPhone = ($visitSettings && !empty($visitSettings['phone'])) ? e($visitSettings['phone']) : '+254 712 345 678';
$vEmail = ($visitSettings && !empty($visitSettings['email'])) ? e($visitSettings['email']) : 'info@gracefellowship.co.ke';
$vStreet = ($visitSettings && !empty($visitSettings['street'])) ? e($visitSettings['street']) : '';
$vCity = ($visitSettings && !empty($visitSettings['city'])) ? e($visitSettings['city']) : 'Nairobi';
$vCountry = ($visitSettings && !empty($visitSettings['country'])) ? e($visitSettings['country']) : 'Kenya';
$vLocation = trim($vStreet . ', ' . $vCity, ', ');
if ($vCountry !== '' && stripos($vCity, $vCountry) === false) {
    $vLocation .= ', ' . $vCountry;
}
?>

<main id="main-content">
  <!-- Welcome Intro -->
  <section class="visit-hero animate-fade-in-up" aria-labelledby="visit-welcome-title">
    <div class="container text-center">
      <span class="section-eyebrow" style="color:var(--gfc-accent);"><?php echo e(content('page.visit.hero_eyebrow')); ?></span>
      <h2 id="visit-welcome-title" class="visit-hero-title"><?php echo e(content('page.visit.hero_title')); ?></h2>
      <p class="visit-hero-subtitle"><?php echo e(content('page.visit.hero_text')); ?></p>
    </div>
  </section>

  <!-- What to Expect -->
  <section class="section section-alt" aria-labelledby="what-to-expect-title">
    <div class="container">
      <div class="section-header mb-8">
        <span class="section-eyebrow"><?php echo e(content('page.visit.expect_eyebrow')); ?></span>
        <h2 id="what-to-expect-title" class="section-title"><?php echo e(content('page.visit.expect_title')); ?></h2>
        <div class="section-divider"></div>
        <p class="section-subtitle"><?php echo e(content('page.visit.expect_text')); ?></p>
      </div>
      <div class="visit-grid">
        <article class="visit-card animate-fade-in-up">
          <div class="visit-icon"><i class="fa fa-music"></i></div>
          <h3 class="visit-title">Worship</h3>
          <p class="visit-desc">Our services blend vibrant praise and worship with practical teaching from God's Word.</p>
        </article>
        <article class="visit-card animate-fade-in-up delay-1">
          <div class="visit-icon"><i class="fa fa-clock"></i></div>
          <h3 class="visit-title">Service Length</h3>
          <p class="visit-desc"><?php echo e(content('home.services.1.day')); ?> services run <?php echo e(content('home.services.1.time')); ?>, with Sunday School for kids.</p>
        </article>
        <article class="visit-card animate-fade-in-up delay-2">
          <div class="visit-icon"><i class="fa fa-tshirt"></i></div>
          <h3 class="visit-title">What to Wear</h3>
          <p class="visit-desc">Come as you are — casual or formal, it doesn't matter. You'll fit right in either way.</p>
        </article>
        <article class="visit-card animate-fade-in-up delay-3">
          <div class="visit-icon"><i class="fa fa-child"></i></div>
          <h3 class="visit-title">Kids & Youth</h3>
          <p class="visit-desc">Children's Church runs during the main service, and our <?php echo e(content('home.services.4.name')); ?> meets every <?php echo e(content('home.services.4.day')); ?>, <?php echo e(content('home.services.4.time')); ?>.</p>
        </article>
      </div>
    </div>
  </section>

  <!-- Service Times -->
  <div class="service-strip" aria-label="Weekly service schedule">
    <div class="container">
      <div class="service-grid">
        <?php
        $visitServiceIcons = ['fa-music', 'fa-book', 'fa-fire', 'fa-users'];
        for ($slot = 1; $slot <= 4; $slot++):
        ?>
        <div class="service-item">
          <div class="service-icon"><i class="fa <?php echo $visitServiceIcons[$slot - 1]; ?>"></i></div>
          <span class="service-day"><?php echo e(content("home.services.{$slot}.day")); ?></span>
          <span class="service-time"><?php echo e(content("home.services.{$slot}.time")); ?></span>
          <span class="service-name"><?php echo e(content("home.services.{$slot}.name")); ?></span>
        </div>
        <?php endfor; ?>
      </div>
    </div>
  </div>

  <!-- Directions & Map -->
  <section class="section" aria-labelledby="directions-title">
    <div class="container">
      <div class="row g-8 align-items-start">
        <!-- Directions Info -->
        <div class="col-lg-6 animate-fade-in-up">
          <div class="section-header section-header-left mb-5">
            <span class="section-eyebrow">Find us</span>
            <h2 id="directions-title" class="section-title">Directions</h2>
            <div class="section-divider"></div>
          </div>
          <div class="card card-elevated h-100">
            <div class="card-body">
              <div class="contact-info-list">
                <div class="contact-info-item">
                  <div class="contact-info-icon"><i class="fa fa-map-marker-alt"></i></div>
                  <div class="contact-info-content">
                    <div class="contact-info-label">Address</div>
                    <div class="contact-info-value"><strong><?= $vLocation ?></strong></div>
                  </div>
                </div>
                <div class="contact-info-item">
                  <div class="contact-info-icon"><i class="fa fa-phone"></i></div>
                  <div class="contact-info-content">
                    <div class="contact-info-label">Phone</div>
                    <div class="contact-info-value"><a href="tel:<?= preg_replace('/[^0-9+]/', '', $vPhone) ?>"><?= $vPhone ?></a></div>
                  </div>
                </div>
                <div class="contact-info-item">
                  <div class="contact-info-icon"><i class="fa fa-envelope"></i></div>
                  <div class="contact-info-content">
                    <div class="contact-info-label">Email</div>
                    <div class="contact-info-value"><a href="mailto:<?= $vEmail ?>"><?= $vEmail ?></a></div>
                  </div>
                </div>
              </div>
              <div class="mt-5">
                <a href="https://www.google.com/maps/dir/?api=1&destination=<?= urlencode($vLocation) ?>" target="_blank" rel="noopener" class="btn btn-accent btn-lg w-100"><i class="fa fa-location-arrow"></i> Get Directions</a>
              </div>
              <p class="text-muted small mt-4 mb-0">Ample parking is available at the church grounds, and our ushers are happy to help you find your way around when you arrive. Don't be shy — we're glad you're here!</p>
            </div>
          </div>
        </div>

        <!-- Map -->
        <div class="col-lg-6 animate-fade-in-up delay-1">
          <div class="section-header section-header-left mb-3">
            <span class="section-eyebrow">Our location</span>
            <h3 class="section-title">Map</h3>
            <div class="section-divider"></div>
          </div>
          <div class="card card-elevated overflow-hidden h-100">
            <div class="card-body p-0">
              <div class="aspect-ratio-16x9">
                <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d255281.19898947306!2d36.68258821783684!3d-1.302861294383194!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x182f1172d84d49a7%3A0xf7cf0254b297924c!2sNairobi%2C%20Kenya!5e0!3m2!1sen!2sus!4v1699999999999!5m2!1sen!2sus" width="100%" height="360" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Plan Your Visit Form -->
  <section class="visit-form-section" aria-labelledby="visit-form-title">
    <div class="container">
      <div class="visit-form-card animate-fade-in-up">
        <div class="section-header mb-6">
          <span class="section-eyebrow">Let us know you're coming</span>
          <h2 id="visit-form-title" class="section-title">Plan Your Visit</h2>
          <div class="section-divider"></div>
          <p class="section-subtitle">Tell us a little about yourself and we'll be ready to welcome you when you arrive.</p>
        </div>

        <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success mb-5" role="alert"><i class="fa fa-check-circle"></i> Thank you! Your visit request has been received. We look forward to welcoming you!</div>
        <?php endif; ?>
        <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger mb-5" role="alert"><i class="fa fa-exclamation-circle"></i> Please fill in your name, email, and a short message before submitting.</div>
        <?php endif; ?>

        <form method="post" action="handlers/contact-form-handler.php" class="contact-form" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="form" value="visit">
          <div class="row g-3">
            <div class="col-md-6">
              <div class="form-group">
                <label for="visit-name" class="form-label">Your Name <span class="required">*</span></label>
                <input type="text" name="name" id="visit-name" class="form-control" placeholder="Your name" required>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label for="visit-email" class="form-label">Email Address <span class="required">*</span></label>
                <input type="email" name="email" id="visit-email" class="form-control" placeholder="Email address" required>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label for="visit-phone" class="form-label">Phone Number</label>
                <input type="tel" name="phone" id="visit-phone" class="form-control" placeholder="Phone number">
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label for="visit-service" class="form-label">Which Service?</label>
                <div class="select-wrapper">
                  <select name="service" id="visit-service" class="form-control">
                    <option value="">Select a service</option>
                    <?php for ($slot = 1; $slot <= 5; $slot++):
                      $slotDay = trim((string) content("home.services.{$slot}.day"));
                      $slotName = trim((string) content("home.services.{$slot}.name"));
                      $slotTime = trim((string) content("home.services.{$slot}.time"));
                      if ($slotDay === '') { continue; }
                      $slotLabel = $slotName !== '' ? $slotName : 'Service';
                    ?>
                    <option value="<?php echo e($slotDay . ' — ' . $slotLabel); ?>"><?php echo e($slotLabel); ?> (<?php echo e($slotDay); ?><?php echo $slotTime !== '' ? ', ' . e($slotTime) : ''; ?>)</option>
                    <?php endfor; ?>
                  </select>
                </div>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label for="visit-date" class="form-label">Preferred Date</label>
                <input type="date" name="visit_date" id="visit-date" class="form-control" min="<?= date('Y-m-d') ?>">
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label for="visit-count" class="form-label">How Many?</label>
                <input type="number" name="how_many" id="visit-count" class="form-control" placeholder="Number of guests" min="1">
              </div>
            </div>
            <div class="col-12">
              <div class="form-group">
                <label for="visit-message" class="form-label">Questions or Anything We Should Know? <span class="required">*</span></label>
                <textarea name="message" id="visit-message" rows="4" class="form-control" placeholder="Questions, special needs, or anything else..." required></textarea>
              </div>
            </div>
            <div class="col-12">
              <button type="submit" class="btn btn-accent btn-lg w-100"><i class="fa fa-calendar-check"></i> I'm Planning My Visit</button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </section>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>