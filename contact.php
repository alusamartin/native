<?php include __DIR__ . '/includes/header.php'; ?>

<?php
$pageTitle = "Contact Us";
$pageEyebrow = "We'd love to hear from you";
$pageBg = "images/photos/banner-contact.jpg";
$pageBannerKey = 'contact';
include __DIR__ . '/includes/page-banner.php';

$contactSettings = null;
try {
    $result = $db->prepare("SELECT * FROM settings LIMIT 1");
    $result->execute();
    $contactSettings = $result->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $contactSettings = null;
}
$cPhone = ($contactSettings && !empty($contactSettings['phone'])) ? e($contactSettings['phone']) : '+254 712 345 678';
$cEmail = ($contactSettings && !empty($contactSettings['email'])) ? e($contactSettings['email']) : 'info@gracefellowship.co.ke';
$cStreet = ($contactSettings && !empty($contactSettings['street'])) ? e($contactSettings['street']) : '';
$cCity = ($contactSettings && !empty($contactSettings['city'])) ? e($contactSettings['city']) : 'Nairobi';
$cCountry = ($contactSettings && !empty($contactSettings['country'])) ? e($contactSettings['country']) : 'Kenya';
$cLocation = trim($cStreet . ', ' . $cCity, ', ');
if ($cCountry !== '' && stripos($cCity, $cCountry) === false) {
    $cLocation .= ', ' . $cCountry;
}
$cMapQuery = rawurlencode(html_entity_decode($cLocation, ENT_QUOTES, 'UTF-8'));
?>

<main id="main-content">
  <div class="container">
    <!-- Contact Info Cards -->
    <div class="contact-grid animate-fade-in-up">
      <article class="contact-info-card">
        <div class="contact-info-icon"><i class="fa fa-phone"></i></div>
        <h3 class="contact-info-title">Call Us</h3>
        <p class="contact-info-value"><a href="tel:<?= preg_replace('/[^0-9+]/', '', $cPhone) ?>"><?= $cPhone ?></a></p>
      </article>
      <article class="contact-info-card">
        <div class="contact-info-icon"><i class="fa fa-envelope"></i></div>
        <h3 class="contact-info-title">Email Us</h3>
        <p class="contact-info-value"><a href="mailto:<?= $cEmail ?>"><?= $cEmail ?></a></p>
      </article>
      <article class="contact-info-card">
        <div class="contact-info-icon"><i class="fa fa-map-marker-alt"></i></div>
        <h3 class="contact-info-title">Visit Us</h3>
        <p class="contact-info-value"><?= $cLocation ?></p>
      </article>
    </div>

    <section class="mt-10 animate-fade-in-up delay-1" aria-labelledby="contact-form-title">
      <div class="row g-8">
        <!-- Map & Info -->
        <div class="col-lg-6">
          <div class="card card-elevated overflow-hidden">
            <div class="card-body p-0">
              <div class="aspect-ratio-16x9">
                <iframe src="https://maps.google.com/maps?q=<?= $cMapQuery ?>&amp;t=&amp;z=13&amp;ie=UTF8&amp;iwloc=&amp;output=embed" width="100%" height="350" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
              </div>
            </div>
          </div>
        </div>

        <!-- Contact Form -->
        <div class="col-lg-6">
          <article class="contact-form-card">
            <div class="card-body">
              <div class="section-header section-header-left mb-6">
                <span class="section-eyebrow"><?php echo e(content('page.contact.form_eyebrow')); ?></span>
                <h2 id="contact-form-title" class="section-title"><?php echo e(content('page.contact.form_title')); ?></h2>
                <div class="section-divider"></div>
              </div>
              <p class="text-muted mb-6"><?php echo e(content('page.contact.form_text')); ?></p>

              <?php if (isset($_GET['success'])): ?>
              <div class="alert alert-success mb-5" role="alert"><i class="fa fa-check-circle"></i> Thank you! Your message has been sent.</div>
              <?php endif; ?>
              <?php if (isset($_GET['error'])): ?>
              <div class="alert alert-danger mb-5" role="alert"><i class="fa fa-exclamation-circle"></i> Please fill in all required fields.</div>
              <?php endif; ?>

              <form method="post" action="handlers/contact-form-handler.php" class="contact-form" novalidate>
                <?= csrf_field() ?>
                <div class="row g-3">
                  <div class="col-md-6">
                    <div class="form-group">
                      <label for="contact-name" class="form-label">Name <span class="required">*</span></label>
                      <input type="text" name="name" id="contact-name" class="form-control" placeholder="Your name" required>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="form-group">
                      <label for="contact-email" class="form-label">Email <span class="required">*</span></label>
                      <input type="email" name="email" id="contact-email" class="form-control" placeholder="Your email" required>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="form-group">
                      <label for="contact-phone" class="form-label">Phone</label>
                      <input type="tel" name="phone" id="contact-phone" class="form-control" placeholder="Phone number">
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="form-group">
                      <label for="contact-subject" class="form-label">Subject</label>
                      <div class="select-wrapper">
                        <select name="subject" id="contact-subject" class="form-control">
                          <option value="general">General Inquiry</option>
                          <option value="prayer">Prayer Request</option>
                          <option value="visit">Plan a Visit</option>
                          <option value="giving">Giving / Support</option>
                          <option value="other">Other</option>
                        </select>
                      </div>
                    </div>
                  </div>
                  <div class="col-12">
                    <div class="form-group">
                      <label for="contact-message" class="form-label">Message <span class="required">*</span></label>
                      <textarea name="message" id="contact-message" rows="5" class="form-control" placeholder="Your message" required></textarea>
                    </div>
                  </div>
                  <div class="col-12">
                    <button type="submit" class="btn btn-primary btn-lg w-100"><i class="fa fa-paper-plane"></i> Send Message</button>
                  </div>
                </div>
              </form>
            </div>
          </article>
        </div>
      </div>
    </section>
  </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>