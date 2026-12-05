<?php include __DIR__ . '/includes/header.php'; ?>
<?php include_once __DIR__ . '/includes/church-functions.php'; ?>

<?php
$pageTitle = "Events";
$pageEyebrow = "Stay connected";
$pageBg = "images/photos/banner-events.jpg";
$pageBannerKey = 'events';
include __DIR__ . '/includes/page-banner.php';

if (!isset($_GET["page"])) { $_GET["page"] = 1; }
$limit = 6;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;
$start = ($page - 1) * $limit;

try {
  $countStmt = $db->query("SELECT COUNT(*) FROM events");
  $total_pages = $countStmt->fetchColumn();

  // Upcoming gatherings first, soonest at the top; past events follow, newest
  // first. Ordering by id alone showed an October event above next Sunday's.
  $stmt = $db->prepare("SELECT * FROM events
    ORDER BY (date >= CURDATE()) DESC,
             CASE WHEN date >= CURDATE() THEN date END ASC,
             CASE WHEN date < CURDATE() THEN date END DESC,
             id DESC
    LIMIT $start, $limit");
  $stmt->execute();
  $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $events = []; $total_pages = 0; }
?>

<main id="main-content">
  <div class="container">
    <div class="section-header mb-8 animate-fade-in-up">
      <span class="section-eyebrow"><?php echo e(content('page.events.intro_eyebrow')); ?></span>
      <h2 class="section-title"><?php echo e(content('page.events.intro_title')); ?></h2>
      <div class="section-divider"></div>
    </div>

    <?php if (count($events) > 0): ?>
    <div class="events-grid animate-fade-in-up">
      <?php foreach ($events as $row):
        $eventDate = strtotime($row['date']);
        $day = date('d', $eventDate);
        $month = date('M', $eventDate);
        $year = date('Y', $eventDate);
        $dayName = date('l', $eventDate);
        $isPast = $eventDate < strtotime('today');
      ?>
      <article class="event-card">
        <img class="event-card-img" src="<?= e(church_event_image($row)) ?>" alt="" loading="lazy">
        <div class="event-date-badge">
          <div class="day"><?= $day ?></div>
          <div class="month"><?= $month ?></div>
        </div>
        <div class="event-card-body">
          <h3 class="event-card-title"><a href="event-detail.php?id=<?= $row['id'] ?>"><?= htmlspecialchars($row['title']) ?></a></h3>
          <div class="event-card-meta">
            <?php if (!empty($row['time'])): ?><span><i class="fa fa-clock"></i> <?= htmlspecialchars($row['time']) ?></span><?php endif; ?>
            <?php if (!empty($row['venue'])): ?><span><i class="fa fa-map-marker-alt"></i> <?= htmlspecialchars($row['venue']) ?></span><?php endif; ?>
          </div>
          <?php if (!empty($row['detail'])): ?>
          <p class="event-card-desc"><?= htmlspecialchars(strip_tags(substr($row['detail'], 0, 160))) ?>...</p>
          <?php endif; ?>
          <div class="event-card-footer">
            <a href="event-detail.php?id=<?= $row['id'] ?>" class="btn btn-outline-primary btn-sm">View Details <i class="fa fa-arrow-right"></i></a>
            <?php if ($isPast): ?><span class="badge badge-outline">Past Event</span><?php endif; ?>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="text-center py-12 animate-fade-in-up">
      <i class="fa fa-calendar-times" style="font-size:3rem; color:var(--gfc-300);"></i>
      <h3 class="mt-3">No Events Found</h3>
      <p class="text-muted">Check back soon for upcoming events.</p>
    </div>
    <?php endif; ?>

    <!-- Pagination -->
    <?php if ($total_pages > 0): ?>
    <nav class="mt-10" aria-label="Event pagination">
      <?php
      $prev = $page - 1;
      $next = $page + 1;
      $lastpage = ($total_pages > 0) ? ceil($total_pages / $limit) : 1;
      ?>
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <span class="text-muted small">
          Showing
          <?php if ($lastpage == $next - 1): ?>
            <?= $total_pages ?>
          <?php else: ?>
            <?= min($page * $limit, $total_pages) ?>
          <?php endif; ?>
          of <?= $total_pages ?>
        </span>
        <div class="d-flex gap-2">
          <?php if ($page != 1): ?>
            <a href="?page=<?= $prev ?>" class="btn btn-outline-primary btn-sm"><i class="fa fa-chevron-left"></i> Previous</a>
          <?php endif; ?>
          <?php if ($lastpage != $page): ?>
            <a href="?page=<?= $next ?>" class="btn btn-primary btn-sm">Next <i class="fa fa-chevron-right"></i></a>
          <?php endif; ?>
        </div>
      </div>
    </nav>
    <?php endif; ?>
  </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>