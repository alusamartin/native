<?php
// Modern Sidebar Widgets — compatible with Bootstrap 5 grid
// Usage: include this inside a <aside class="col-lg-4"> or similar
?>

<!-- Plan Your Visit CTA -->
<div class="widget sidebar-widget mb-5 animate-fade-in-up">
  <div class="card card-elevated overflow-hidden">
    <div class="card-body p-5 text-center" style="background:var(--gfc-primary); color:var(--gfc-white);">
      <div class="feature-icon mx-auto mb-3" style="background:var(--gfc-accent); color:var(--gfc-primary);"><i class="fa fa-heart"></i></div>
      <h4 class="mb-3">New Here?</h4>
      <p class="mb-4" style="color:rgba(255,255,255,0.85);">We'd love to welcome you this Sunday. Come as you are — there's a place for you here.</p>
      <a href="plan-your-visit.php" class="btn btn-accent btn-lg w-100">Plan Your Visit</a>
    </div>
  </div>
</div>

<!-- Upcoming Events -->
<div class="widget sidebar-widget mb-5 animate-fade-in-up delay-1">
  <div class="card card-flat">
    <div class="card-body">
      <h4 class="sidebar-widget-title">Upcoming Events</h4>
      <ul class="list-unstyled">
        <?php
        try {
          $result = $db->prepare("SELECT * FROM events WHERE date >= CURDATE() ORDER BY date ASC, id ASC LIMIT 3");
          $result->execute();
          $events = $result->fetchAll(PDO::FETCH_ASSOC);
          if (count($events) > 0) {
            foreach ($events as $row) {
              $day = '';
              $month = '';
              if ($row['date']) {
                try {
                  $dt = new DateTime($row['date']);
                  $day = $dt->format('d');
                  $month = strtoupper($dt->format('M'));
                } catch (Exception $e) {}
              }
        ?>
        <li class="mb-3 pb-3 border-bottom last:mb-0 last:pb-0 last:border-0">
          <a href="event-detail.php?id=<?= $row['id'] ?>" class="d-flex gap-3 text-decoration-none">
            <div class="badge badge-primary text-white d-flex flex-column align-items-center justify-content-center" style="min-width:56px; height:56px;">
              <span class="fw-bold" style="font-size:1.25rem;"><?= $day ?: '?' ?></span>
              <span class="text-xs text-uppercase"><?= $month ?: '---' ?></span>
            </div>
            <div>
              <h5 class="mb-1 text-dark"><?= htmlspecialchars($row['title']) ?></h5>
              <small class="text-muted"><i class="fa fa-calendar"></i> <?= htmlspecialchars($row['date']) ?> <?php if (!empty($row['time'])) { echo '| <i class="fa fa-clock"></i> ' . htmlspecialchars($row['time']); } ?></small>
            </div>
          </a>
        </li>
        <?php
            }
          } else {
            echo '<li class="text-center text-muted py-3">No upcoming events.</li>';
          }
        } catch (Exception $e) {
          echo '<li class="text-center text-muted py-3">Events coming soon!</li>';
        }
        ?>
      </ul>
    </div>
  </div>
</div>

<!-- Facebook Page -->
<div class="widget sidebar-widget mb-5 animate-fade-in-up delay-2">
  <div class="card card-flat">
    <div class="card-body">
      <h4 class="sidebar-widget-title">Connect on Facebook</h4>
      <?php
      $fbPage = 'gracefellowshipkenya';
      try {
        $result = $db->prepare("SELECT * FROM settings LIMIT 1");
        $result->execute();
        $fbRow = $result->fetch(PDO::FETCH_ASSOC);
        if ($fbRow && !empty($fbRow['facebook'])) {
          $fbValue = trim((string) $fbRow['facebook']);
          if (preg_match('#^https?://#i', $fbValue)) {
            $fbPath = parse_url($fbValue, PHP_URL_PATH);
            $fbPage = trim((string) $fbPath, '/');
          } else {
            $fbPage = trim($fbValue, '@/');
          }
          if ($fbPage === '') {
            $fbPage = 'gracefellowshipkenya';
          }
        }
      } catch (Exception $e) {}
      ?>
      <div style="padding:8px;">
        <iframe title="Grace Fellowship Church Facebook page" src="https://www.facebook.com/plugins/page.php?href=https%3A%2F%2Fwww.facebook.com%2F<?= urlencode($fbPage) ?>%2F&tabs=timeline&width=340&height=215&small_header=false&adapt_container_width=true&hide_cover=false&show_facepile=true&appId=403202216515066"
          width="100%" height="215" style="border:none;overflow:hidden;border-radius:var(--gfc-radius-lg);" scrolling="no" frameborder="0" allowTransparency="true"></iframe>
      </div>
    </div>
  </div>
</div>

<!-- Recent News -->
<div class="widget sidebar-widget animate-fade-in-up delay-3">
  <div class="card card-flat">
    <div class="card-body">
      <h4 class="sidebar-widget-title">Recent News</h4>
      <ul class="list-unstyled">
        <?php
        try {
          $result = $db->prepare("SELECT * FROM news ORDER BY id DESC LIMIT 3");
          $result->execute();
          $newsItems = $result->fetchAll(PDO::FETCH_ASSOC);
          if (count($newsItems) > 0) {
            foreach ($newsItems as $row) {
        ?>
        <li class="mb-3 pb-3 border-bottom last:mb-0 last:pb-0 last:border-0">
          <a href="news_post.php?id=<?= $row['id'] ?>" class="text-decoration-none d-flex gap-3">
            <?php
              $thumb = media_url($row['file'] ?? '', 'images/photos/blog-fallback.jpg');
            ?>
            <img src="<?= $thumb ?>" alt="" class="rounded-lg" style="width:64px; height:64px; object-fit:cover; flex-shrink:0;">
            <div class="flex-1 min-w-0">
              <h5 class="mb-1 text-dark line-clamp-2"><?= htmlspecialchars($row['news_title']) ?></h5>
              <small class="text-muted"><i class="fa fa-calendar"></i> <?= htmlspecialchars($row['date']) ?></small>
            </div>
          </a>
        </li>
        <?php
            }
          } else {
            echo '<li class="text-center text-muted py-3">No recent news.</li>';
          }
        } catch (Exception $e) {
          echo '<li class="text-center text-muted py-3">News coming soon!</li>';
        }
        ?>
      </ul>
    </div>
  </div>
</div>
