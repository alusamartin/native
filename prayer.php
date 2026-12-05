<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/church-functions.php'; ?>

<?php
$pageTitle = "Prayer & Testimonies";
$pageEyebrow = "We stand with you";
$pageBg = "images/photos/banner-default.jpg";
$pageBannerKey = 'prayer';
include __DIR__ . '/includes/page-banner.php';

try {
  $t = $db->query("SELECT * FROM testimonies WHERE status='approved' ORDER BY id DESC LIMIT 9")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $t = []; }
?>

<main id="main-content">
  <div class="container">
    <div class="row g-5">
      <!-- Prayer Request Form -->
      <div class="col-lg-6 animate-fade-in-up">
        <article class="card card-elevated">
          <div class="card-body">
            <span class="section-eyebrow">Prayer request</span>
            <h2 class="section-title"><?php echo e(content('page.prayer.request_title')); ?></h2>
            <p class="text-muted"><?php echo e(content('page.prayer.request_text')); ?></p>

            <?php if (isset($_GET['prayer'])): ?>
            <div class="alert alert-success" role="alert">Received. We are praying with you. God bless you.</div>
            <?php endif; ?>
            <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger" role="alert">Please enter your name and prayer request.</div>
            <?php endif; ?>

            <form method="post" action="handlers/save-prayer.php">
              <?= csrf_field() ?>
              <div class="form-group">
                <label for="prayer-name" class="form-label">Your Name <span class="required">*</span></label>
                <input type="text" name="name" id="prayer-name" class="form-control" placeholder="Your name" required>
              </div>
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="prayer-email" class="form-label">Email</label>
                    <input type="email" name="email" id="prayer-email" class="form-control" placeholder="Email">
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="prayer-phone" class="form-label">Phone / WhatsApp</label>
                    <input type="tel" name="phone" id="prayer-phone" class="form-control" placeholder="Phone / WhatsApp">
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="prayer-category" class="form-label">Category</label>
                    <div class="select-wrapper">
                      <select name="category" id="prayer-category" class="form-control">
                        <option value="general">General</option>
                        <option value="healing">Healing</option>
                        <option value="family">Family / Marriage</option>
                        <option value="finances">Finances / Work</option>
                        <option value="salvation">Salvation</option>
                        <option value="thanksgiving">Thanksgiving</option>
                      </select>
                    </div>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="prayer-privacy" class="form-label">Privacy</label>
                    <div class="select-wrapper">
                      <select name="privacy" id="prayer-privacy" class="form-control">
                        <option value="private">Keep private (pastors only)</option>
                        <option value="share">You may share to encourage others</option>
                      </select>
                    </div>
                  </div>
                </div>
              </div>
              <div class="form-group">
                <label for="prayer-request" class="form-label">Your Prayer Request <span class="required">*</span></label>
                <textarea name="request_text" id="prayer-request" rows="4" class="form-control" placeholder="Share your prayer request" required></textarea>
              </div>
              <button type="submit" class="btn btn-primary btn-lg btn-block"><i class="fa fa-paper-plane"></i> Send Prayer Request</button>
              <p class="small text-center mt-3 mb-0">Urgent? Call/WhatsApp us — see <a href="contact.php">Contact</a>.</p>
            </form>
          </div>
        </article>
      </div>

      <!-- Testimony Form -->
      <div class="col-lg-6 animate-fade-in-up delay-1">
        <article class="card card-elevated">
          <div class="card-body">
            <span class="section-eyebrow">Testimony</span>
            <h2 class="section-title"><?php echo e(content('page.prayer.testimony_title')); ?></h2>
            <p class="text-muted"><?php echo e(content('page.prayer.testimony_text')); ?></p>

            <?php if (isset($_GET['testimony'])): ?>
            <div class="alert alert-success" role="alert">Thank you! Your testimony was received and is awaiting review.</div>
            <?php endif; ?>

            <form method="post" action="handlers/save-testimony.php">
              <?= csrf_field() ?>
              <div class="form-group">
                <label for="testimony-name" class="form-label">Your Name <span class="required">*</span></label>
                <input type="text" name="name" id="testimony-name" class="form-control" placeholder="Your name" required>
              </div>
              <div class="form-group">
                <label for="testimony-title" class="form-label">Testimony Title</label>
                <input type="text" name="title" id="testimony-title" class="form-control" placeholder="e.g. Healed / New job / Restored">
              </div>
              <div class="form-group">
                <label for="testimony-body" class="form-label">Your Testimony <span class="required">*</span></label>
                <textarea name="body" id="testimony-body" rows="4" class="form-control" placeholder="Share your testimony" required></textarea>
              </div>
              <button type="submit" class="btn btn-accent btn-lg btn-block"><i class="fa fa-share"></i> Share Testimony</button>
            </form>
          </div>
        </article>
      </div>
    </div>

    <!-- Approved Testimonies -->
    <section class="mt-12 animate-fade-in-up" aria-labelledby="testimonies-title">
      <div class="card card-flat">
        <div class="card-body">
          <div class="section-header">
            <span class="section-eyebrow"><?php echo e(content('page.prayer.stories_eyebrow')); ?></span>
            <h2 id="testimonies-title" class="section-title"><?php echo e(content('page.prayer.stories_title')); ?></h2>
            <div class="section-divider"></div>
          </div>
          <div class="testimonies-grid">
            <?php if (!$t): ?>
            <div class="col-12 text-center py-8">
              <i class="fa fa-star" style="font-size:3rem; color:var(--gfc-300);"></i>
              <h3 class="mt-3">Testimonies Coming Soon</h3>
              <p class="text-muted">Be the first to share yours above.</p>
            </div>
            <?php else: ?>
            <?php foreach ($t as $row): ?>
            <blockquote class="testimony-card">
              <h4><?= e($row['title'] ?: 'Testimony') ?></h4>
              <p>"<?= e(mb_substr(strip_tags($row['body']), 0, 220)) ?><?= mb_strlen(strip_tags($row['body'])) > 220 ? '...' : '' ?>"</p>
              <footer>— <?= e($row['name']) ?></footer>
            </blockquote>
            <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </section>
  </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>