<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/church-functions.php'; ?>

<?php
// Banner eyebrow/background are editable; the title stays the event's own.
$pageBannerKey = 'event_detail';
$pageKeepDynamicTitle = true;

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
  $pageTitle = "Events";
  $pageEyebrow = "Stay connected";
  include __DIR__ . '/includes/page-banner.php';
  echo '<main id="main-content"><div class="container"><div class="card card-elevated text-center py-12"><h2>Event Not Found</h2><p>The event you are looking for does not exist.</p><a href="events.php" class="btn btn-primary mt-3"><i class="fa fa-arrow-left"></i> View All Events</a></div></div></main>';
  include __DIR__ . '/includes/footer.php'; exit;
}

try {
  $result = $db->prepare("SELECT * FROM events WHERE id = :post_id LIMIT 1");
  $result->bindParam(':post_id', $id, PDO::PARAM_INT);
  $result->execute();
  $row = $result->fetch(PDO::FETCH_ASSOC);
  if (!$row) {
    $pageTitle = "Events";
    $pageEyebrow = "Stay connected";
    include __DIR__ . '/includes/page-banner.php';
    echo '<main id="main-content"><div class="container"><div class="card card-elevated text-center py-12"><h2>Event Not Found</h2><p>The event you are looking for does not exist.</p><a href="events.php" class="btn btn-primary mt-3"><i class="fa fa-arrow-left"></i> View All Events</a></div></div></main>';
    include __DIR__ . '/includes/footer.php'; exit;
  }
} catch (Exception $e) {
  $pageTitle = "Events";
  $pageEyebrow = "Stay connected";
  include __DIR__ . '/includes/page-banner.php';
  echo '<main id="main-content"><div class="container"><div class="card card-elevated text-center py-12"><h2>Error</h2><p>Unable to load event.</p><a href="events.php" class="btn btn-primary mt-3"><i class="fa fa-arrow-left"></i> View All Events</a></div></div></main>';
  include __DIR__ . '/includes/footer.php'; exit;
}

// Structured data (Event), built the same way as the Church block in the header.
$evStart = church_event_start($row);
if (!$evStart && !empty($row['date'])) {
  $ts = strtotime($row['date'] . ' ' . (string) ($row['time'] ?? ''));
  if ($ts !== false) $evStart = (new DateTime())->setTimestamp($ts);
}
$evEnd = church_event_end($row, $evStart);
$eventAddress = array_filter([
  '@type' => 'PostalAddress',
  'streetAddress' => trim((string) ($siteSettings['street'] ?? '')),
  'addressLocality' => trim((string) ($siteSettings['city'] ?? '')),
  'addressCountry' => trim((string) ($siteSettings['country'] ?? '')),
], static fn ($v) => $v !== '');
$eventLd = [
  '@context' => 'https://schema.org',
  '@type' => 'Event',
  'name' => (string) $row['title'],
  'url' => $pageMeta['url'],
  'startDate' => $evStart ? $evStart->format('c') : null,
  'endDate' => $evEnd ? $evEnd->format('c') : null,
  'eventStatus' => 'https://schema.org/EventScheduled',
  'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
  'location' => [
    '@type' => 'Place',
    'name' => trim((string) ($row['venue'] ?? '')) !== '' ? $row['venue'] : (string) ($siteSettings['site_name'] ?? ''),
    'address' => $eventAddress,
  ],
  'organizer' => [
    '@type' => 'Church',
    'name' => (string) ($siteSettings['site_name'] ?? ''),
    'url' => $seoBase,
  ],
  'description' => mb_substr(trim(strip_tags(html_entity_decode((string) ($row['detail'] ?? ''), ENT_QUOTES, 'UTF-8'))), 0, 300),
  'image' => church_absolute_url(church_event_image($row)),
];
$eventLd = array_filter($eventLd, static fn ($v) => $v !== null && $v !== '');

$pageTitle = $row['title'];
$pageEyebrow = "Event details";
$breadcrumbItems = [['label' => 'Events', 'url' => 'events.php'], ['label' => $row['title']]];
include __DIR__ . '/includes/page-banner.php';
?>

<script type="application/ld+json"><?= json_encode($eventLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

<main id="main-content">
  <div class="container">
    <!-- Event Hero -->
    <section class="event-hero mb-10 animate-fade-in-up" aria-labelledby="event-title">
      <img src="<?= e(church_event_image($row)) ?>" alt="<?= e($row['title']) ?>" class="event-hero-img" loading="lazy">
      <div class="event-hero-overlay">
        <div class="container">
          <div class="event-hero-meta">
            <span class="badge badge-accent"><i class="fa fa-calendar"></i> <?= htmlspecialchars(event_date_long($row['date'])) ?></span>
            <?php if (!empty($row['time'])): ?><span class="badge badge-outline"><i class="fa fa-clock"></i> <?= htmlspecialchars($row['time']) ?></span><?php endif; ?>
            <?php if (!empty($row['venue'])): ?><span class="badge badge-outline"><i class="fa fa-map-marker-alt"></i> <?= htmlspecialchars($row['venue']) ?></span><?php endif; ?>
          </div>
          <h1 id="event-title" class="event-hero-title"><?= htmlspecialchars($row['title']) ?></h1>
        </div>
      </div>
    </section>

    <div class="event-detail-grid">
      <!-- Main Content -->
      <div class="event-main">
        <article class="card card-flat">
          <div class="card-body">
            <section class="mb-8" aria-labelledby="event-details-title">
              <h3 id="event-details-title" class="section-title mb-5">Event Details</h3>
              <ul class="event-info-list">
                <li>
                  <i class="fa fa-calendar"></i>
                  <div>
                    <span class="event-info-label">Date</span>
                    <span class="event-info-value"><?= htmlspecialchars(event_date_long($row['date'])) ?></span>
                  </div>
                </li>
                <?php if (!empty($row['time'])): ?>
                <li>
                  <i class="fa fa-clock"></i>
                  <div>
                    <span class="event-info-label">Time</span>
                    <span class="event-info-value"><?= htmlspecialchars($row['time']) ?></span>
                  </div>
                </li>
                <?php endif; ?>
                <?php if (!empty($row['venue'])): ?>
                <li>
                  <i class="fa fa-map-marker-alt"></i>
                  <div>
                    <span class="event-info-label">Venue</span>
                    <span class="event-info-value"><?= htmlspecialchars($row['venue']) ?></span>
                  </div>
                </li>
                <?php endif; ?>
                <?php if (!empty($row['phone'])): ?>
                <li>
                  <i class="fa fa-phone"></i>
                  <div>
                    <span class="event-info-label">Contact</span>
                    <span class="event-info-value"><a href="tel:<?= htmlspecialchars($row['phone']) ?>"><?= htmlspecialchars($row['phone']) ?></a></span>
                  </div>
                </li>
                <?php endif; ?>
              </ul>
            </section>

            <section class="event-description" aria-labelledby="event-description-title">
              <h3 id="event-description-title" class="section-title mb-4">Description</h3>
              <div class="intl-body-text"><?= $row['detail'] ?></div>
            </section>

            <!-- Calendar Links -->
            <?php if ($evStart && $evEnd): ?>
            <section class="mt-8 pt-8 border-top" aria-labelledby="calendar-title">
              <h3 id="calendar-title" class="section-title mb-4">Add to Calendar</h3>
              <div class="event-calendar-links">
                <a href="<?= e(church_gcal_link($row['title'], $evStart, $evEnd, $row['venue'], trim(strip_tags($row['detail'])))) ?>" target="_blank" rel="noopener" class="calendar-btn google"><i class="fa-brands fa-google"></i> Google Calendar</a>
                <a href="event-ics.php?id=<?= (int)$row['id'] ?>" class="calendar-btn ics"><i class="fa fa-download"></i> Download .ics (Apple/Outlook)</a>
              </div>
            </section>
            <?php endif; ?>

            <!-- RSVP Form -->
            <?php
            $rsvpCount = 0;
            try {
              $rc = $db->prepare("SELECT COUNT(*) FROM event_registrations WHERE event_id=:e AND status='registered'");
              $rc->execute([':e' => $row['id']]);
              $rsvpCount = (int)$rc->fetchColumn();
            } catch (Exception $e) {}
            ?>
            <section class="mt-8 pt-8 border-top" aria-labelledby="rsvp-title">
              <div class="card card-elevated">
                <div class="card-body">
                  <span class="section-eyebrow">Reserve your spot<?= $rsvpCount > 0 ? ' &middot; ' . $rsvpCount . ' going' : '' ?></span>
                  <h3 class="section-title mb-4">RSVP for This Event</h3>

                  <?php if (isset($_GET['rsvp'])): ?>
                  <div class="alert alert-success mb-4" role="alert"><i class="fa fa-check-circle"></i> Thank you! Your spot is reserved. We look forward to seeing you.</div>
                  <?php endif; ?>
                  <?php if (isset($_GET['rsvp_error'])): ?>
                  <div class="alert alert-danger mb-4" role="alert"><i class="fa fa-exclamation-circle"></i> Please enter your name and phone number.</div>
                  <?php endif; ?>

                  <form method="post" action="handlers/save-event-rsvp.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="event_id" value="<?= (int)$row['id'] ?>">
                    <div class="row g-3">
                      <div class="col-md-6">
                        <div class="form-group">
                          <label for="rsvp-name" class="form-label">Full Name <span class="required">*</span></label>
                          <input type="text" name="name" id="rsvp-name" class="form-control" placeholder="Your full name" required>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="form-group">
                          <label for="rsvp-phone" class="form-label">Phone / WhatsApp <span class="required">*</span></label>
                          <input type="tel" name="phone" id="rsvp-phone" class="form-control" placeholder="Phone / WhatsApp" required>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="form-group">
                          <label for="rsvp-email" class="form-label">Email</label>
                          <input type="email" name="email" id="rsvp-email" class="form-control" placeholder="Your email">
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="form-group">
                          <label for="rsvp-guests" class="form-label">Guests (incl. you)</label>
                          <input type="number" name="guests" id="rsvp-guests" class="form-control" min="1" max="20" value="1">
                        </div>
                      </div>
                      <div class="col-12">
                        <div class="form-group">
                          <label for="rsvp-notes" class="form-label">Anything We Should Know?</label>
                          <textarea name="notes" id="rsvp-notes" rows="2" class="form-control" placeholder="Dietary requirements, accessibility needs, etc."></textarea>
                        </div>
                      </div>
                      <div class="col-12">
                        <button type="submit" class="btn btn-accent btn-lg w-100"><i class="fa fa-ticket-alt"></i> Reserve My Spot</button>
                      </div>
                    </div>
                  </form>
                </div>
              </div>
            </section>

            <!-- Share -->
            <section class="mt-6 pt-6 border-top" aria-labelledby="share-title">
              <h5 id="share-title" class="mb-3">Share This Event</h5>
              <div class="intl-share-row">
                <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode((isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm"><i class="fa-brands fa-facebook-f"></i> Facebook</a>
                <a href="https://twitter.com/intent/tweet?text=<?= urlencode($row['title']) ?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm"><i class="fa-brands fa-twitter"></i> Twitter</a>
                <a href="https://wa.me/?text=<?= urlencode($row['title'] . ' - ' . (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a>
                <a href="mailto:?subject=<?= urlencode($row['title']) ?>&body=<?= urlencode((isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>" class="btn btn-outline-primary btn-sm"><i class="fa fa-envelope"></i> Email</a>
              </div>
            </section>
          </div>
        </article>
      </div>

      <!-- Sidebar -->
      <aside class="event-sidebar" aria-label="Event actions">
        <div class="card card-elevated sticky-top" style="top: 100px;">
          <div class="card-body">
            <h4 class="section-title mb-4">Quick Actions</h4>
            <div class="d-grid gap-3">
              <a href="events.php" class="btn btn-outline-primary"><i class="fa fa-arrow-left"></i> All Events</a>
              <a href="watch-live.php" class="btn btn-primary"><i class="fa fa-video"></i> Watch Live</a>
              <a href="plan-your-visit.php" class="btn btn-accent"><i class="fa fa-map-marker-alt"></i> Plan a Visit</a>
            </div>
          </div>
        </div>
      </aside>
    </div>
  </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>