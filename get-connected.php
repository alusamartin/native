<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/church-functions.php'; ?>
<?php
$pageTitle = "Get Connected";
$pageEyebrow = "Your next step";
$pageBg = "images/photos/banner-visit.jpg";
$breadcrumbItems = array(array('label' => 'Connect'));
$pageBannerKey = 'get_connected';
include __DIR__ . '/includes/page-banner.php';

$type = trim($_GET['type'] ?? '');
$allowed = ['membership', 'volunteer', 'baptism', 'counselling'];
if (!in_array($type, $allowed)) $type = '';

$options = [
  'membership'   => ['icon' => 'fa-id-card',        'title' => 'Membership',        'desc' => "Belong officially: attend the newcomers' class and become part of the church family."],
  'volunteer'    => ['icon' => 'fa-hands-helping',  'title' => 'Volunteer / Serve', 'desc' => "Ushering, choir, media, kids, welfare, protocol — there's a team for your gift."],
  'baptism'      => ['icon' => 'fa-water',          'title' => 'Baptism',           'desc' => 'Declare your faith publicly through water baptism. Classes run before every baptism service.'],
  'counselling'  => ['icon' => 'fa-comments',       'title' => 'Counselling',       'desc' => 'Private pastoral care for marriage, family, grief, or personal struggles. Strictly confidential.'],
];
?>
<main id="main-content">
  <section class="section">
    <div class="container">
      <div class="section-header">
        <span class="section-eyebrow"><?php echo e(content('page.get_connected.intro_eyebrow')); ?></span>
        <h2 class="section-title"><?php echo e(content('page.get_connected.intro_title')); ?></h2>
        <div class="section-divider"></div>
        <p class="section-subtitle"><?php echo e(content('page.get_connected.intro_text')); ?></p>
      </div>

      <div class="connect-pills">
        <a href="get-connected.php" class="connect-pill <?= $type === '' ? 'active' : '' ?>">All</a>
        <?php foreach ($options as $key => $opt): ?>
        <a href="get-connected.php?type=<?= $key ?>" class="connect-pill <?= $type === $key ? 'active' : '' ?>">
          <i class="fa <?= $opt['icon'] ?>"></i> <?= $opt['title'] ?>
        </a>
        <?php endforeach; ?>
      </div>

      <div class="connect-layout">
        <div class="connect-options">
          <?php foreach ($options as $key => $opt): ?>
          <a href="get-connected.php?type=<?= $key ?>" class="connect-option <?= $type === $key ? 'active' : '' ?>" title="Choose <?= $opt['title'] ?>">
            <div class="connect-option-icon"><i class="fa <?= $opt['icon'] ?>"></i></div>
            <div>
              <h3 class="connect-option-title"><?= $opt['title'] ?></h3>
              <p class="connect-option-desc mb-0"><?= $opt['desc'] ?></p>
            </div>
          </a>
          <?php endforeach; ?>
        </div>

        <div class="connect-form-card animate-fade-in-up">
          <span class="section-eyebrow">Sign up</span>
          <h3 class="connect-form-title"><?= $type ? 'I\'m interested in: ' . e(ucfirst($type)) : 'Tell us your next step' ?></h3>
          <p class="connect-form-sub">Fill in the form and our team will reach out to you directly.</p>

          <?php if (isset($_GET['sent'])): ?>
          <div class="alert alert-success mb-5">
            <i class="fa fa-check-circle"></i>
            <div class="alert-content">
              <div class="alert-title">Received!</div>
              Our team will contact you shortly. God bless you.
            </div>
          </div>
          <?php endif; ?>
          <?php if (isset($_GET['error'])): ?>
          <div class="alert alert-danger mb-5">
            <i class="fa fa-exclamation-circle"></i>
            <div class="alert-content">
              <div class="alert-title">Almost there</div>
              Please enter your name, phone number, and a few details.
            </div>
          </div>
          <?php endif; ?>

          <form method="post" action="handlers/save-connect.php">
            <?= csrf_field() ?>
            <div class="form-group">
              <label class="form-label" for="conn-type">I'm interested in <span class="required">*</span></label>
              <div class="select-wrapper">
                <select id="conn-type" name="type" class="form-control" required>
                  <?php foreach ($options as $key => $opt): ?>
                  <option value="<?= $key ?>" <?= $type === $key ? 'selected' : '' ?>><?= $opt['title'] ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="row g-3">
              <div class="col-md-6">
                <div class="form-group">
                  <label class="form-label" for="conn-name">Full name <span class="required">*</span></label>
                  <input id="conn-name" type="text" name="name" class="form-control" placeholder="Full name" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label class="form-label" for="conn-phone">Phone / WhatsApp <span class="required">*</span></label>
                  <input id="conn-phone" type="tel" name="phone" class="form-control" placeholder="Phone / WhatsApp" required>
                </div>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label" for="conn-email">Email</label>
              <input id="conn-email" type="email" name="email" class="form-control" placeholder="you@example.com">
            </div>
            <div class="form-group">
              <label class="form-label" for="conn-details">Tell us a little more</label>
              <textarea id="conn-details" name="details" class="form-control" placeholder="e.g. preferred serve team, best time to call"></textarea>
            </div>
            <div class="connect-form-actions">
              <button type="submit" class="btn btn-primary btn-lg">Submit <i class="fa fa-paper-plane"></i></button>
              <p class="connect-form-note mb-0">Prefer to talk? See <a href="contact.php">Contact</a> or <a href="plan-your-visit.php">plan a visit</a>.</p>
            </div>
          </form>
        </div>
      </div>
    </div>
  </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
