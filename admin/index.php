<?php
include "header.php";
include_once __DIR__ . '/../includes/content.php';
include_once __DIR__ . '/../includes/church-functions.php';

/** Query helpers — a missing table must never break the dashboard. */
function as_one(PDO $db, $sql)
{
    try {
        return $db->query($sql)->fetchColumn();
    } catch (Exception $e) {
        return '';
    }
}

function as_rows(PDO $db, $sql)
{
    try {
        return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function as_count(PDO $db, $sql)
{
    return (int) as_one($db, $sql);
}

$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

$newsCount      = as_count($db, "SELECT COUNT(*) FROM news");
$galleryCount   = as_count($db, "SELECT COUNT(*) FROM gallery");
$sermonCount    = as_count($db, "SELECT COUNT(*) FROM sermons WHERE status='published'");
$seriesCount    = as_count($db, "SELECT COUNT(DISTINCT series) FROM sermons WHERE status='published' AND series<>''");
$unfiledCount   = as_count($db, "SELECT COUNT(*) FROM sermons WHERE status='published' AND (series='' OR series IS NULL)");
$latestNewsDate = (string) as_one($db, "SELECT MAX(date) FROM news");
$upcomingEvents = as_count($db, "SELECT COUNT(*) FROM events WHERE date >= CURDATE()");
$contentTouched = content_store() !== [];
$settingsRow    = as_rows($db, "SELECT phone, email FROM settings LIMIT 1")[0] ?? [];
$contactReady   = trim((string) ($settingsRow['phone'] ?? '')) !== ''
    && trim((string) ($settingsRow['email'] ?? '')) !== '';

$checks = [
    [
        'ok'      => $contentTouched,
        'title'   => 'Home page wording',
        'message' => $contentTouched
            ? 'Your own wording is live on the website.'
            : 'The site is still using the starter wording. Make the headline, welcome note and footer your own.',
        'link'    => 'site-content.php',
        'action'  => $contentTouched ? 'Review' : 'Personalise it',
    ],
    [
        'ok'      => $latestNewsDate !== '',
        'title'   => 'News & updates',
        'message' => $latestNewsDate !== ''
            ? 'Latest story published on ' . e(date('j M Y', strtotime($latestNewsDate))) . '.'
            : 'Nothing has been published yet. A short welcome story is a great first post.',
        'link'    => $latestNewsDate !== '' ? 'all-news.php' : 'compose-news.php',
        'action'  => $latestNewsDate !== '' ? 'Manage news' : 'Write the first story',
    ],
    [
        'ok'      => $upcomingEvents > 0,
        'title'   => 'Upcoming events',
        'message' => $upcomingEvents > 0
            ? $upcomingEvents . ' event' . ($upcomingEvents === 1 ? '' : 's') . ' coming up on the calendar.'
            : 'No upcoming events. Add Sunday service or your next gathering so visitors know when to come.',
        'link'    => 'add-event.php',
        'action'  => $upcomingEvents > 0 ? 'Add another' : 'Add an event',
    ],
    [
        'ok'      => trim((string) content('home.services.1.day')) !== '' && trim((string) content('home.services.1.time')) !== '',
        'title'   => 'Service times',
        'message' => 'Shown on the home page and in the footer. Keep them current for visitors.',
        'link'    => 'site-content.php#services',
        'action'  => 'Check times',
    ],
    [
        'ok'      => $seriesCount > 0,
        'title'   => 'Sermon series',
        'message' => $seriesCount > 0
            ? $seriesCount . ' series for visitors to browse.' . ($unfiledCount > 0
                ? ' ' . $unfiledCount . ' published message' . ($unfiledCount === 1 ? '' : 's') . ' still ' . ($unfiledCount === 1 ? 'has' : 'have') . ' no series.'
                : ' Every message belongs to one.')
            : 'Give related messages the same series name so visitors can follow a whole series.',
        'link'    => 'series.php',
        'action'  => $seriesCount > 0 && $unfiledCount > 0 ? 'File messages' : ($seriesCount > 0 ? 'Review' : 'Group messages'),
    ],
    [
        'ok'      => $galleryCount > 0,
        'title'   => 'Photo gallery',
        'message' => $galleryCount > 0
            ? $galleryCount . ' photo' . ($galleryCount === 1 ? '' : 's') . ' in the gallery.'
            : 'Add a few photos from your last service or event — it helps new visitors feel at home.',
        'link'    => 'add-photo.php',
        'action'  => 'Add photos',
    ],
    [
        'ok'      => $contactReady,
        'title'   => 'Contact details',
        'message' => $contactReady
            ? 'Phone, email and address are showing on the site.'
            : 'Add a phone number and email so people can reach the church.',
        'link'    => 'settings.php',
        'action'  => $contactReady ? 'Review' : 'Add contact details',
    ],
];
/* A health check that links to a screen this person cannot open is noise. */
$checks = array_values(array_filter($checks, function ($c) {
    return admin_can(admin_permission_for($c['link']));
}));
$checksOk = count(array_filter($checks, function ($c) { return !empty($c['ok']); }));

// Each entry says what actually needs doing: an RSVP is not "waiting for a
// reply", and a testimony is waiting for review, not for an answer.
$attention = [
    ['label' => 'Contact messages', 'note' => 'to answer', 'count' => as_count($db, "SELECT COUNT(*) FROM contact_messages WHERE status='new'"), 'link' => 'manage-messages.php'],
    ['label' => 'Prayer requests', 'note' => 'to pray through', 'count' => as_count($db, "SELECT COUNT(*) FROM prayer_requests WHERE status IN ('new','pending')"), 'link' => 'manage-prayers.php'],
    ['label' => 'Connect requests', 'note' => 'to follow up', 'count' => as_count($db, "SELECT COUNT(*) FROM connect_requests WHERE status IN ('new','pending')"), 'link' => 'manage-connect.php'],
    ['label' => 'Testimonies', 'note' => 'to review', 'count' => as_count($db, "SELECT COUNT(*) FROM testimonies WHERE status='pending'"), 'link' => 'manage-testimonies.php'],
    ['label' => 'Ministry join requests', 'note' => 'to welcome', 'count' => as_count($db, "SELECT COUNT(*) FROM ministry_joins"), 'link' => 'ministry-joins.php'],
    ['label' => 'Event RSVPs', 'note' => 'to plan for', 'count' => as_count($db, "SELECT COUNT(*) FROM event_registrations"), 'link' => 'manage-event-rsvps.php'],
];

/* Only the queues this role is allowed to work on. */
$attention = array_values(array_filter($attention, function ($item) {
    return admin_can(admin_permission_for($item['link']));
}));
$attentionTotal = array_sum(array_column($attention, 'count'));

$quickActions = [
    ['Write a news story', 'Share what God is doing', 'compose-news.php', 'lnr-bullhorn'],
    ['Add an event', 'Dates, venue, details', 'add-event.php', 'lnr-calendar-full'],
    ['Upload photos', 'Gallery and news images', 'add-photo.php', 'lnr-camera'],
    ['Add a sermon', 'Audio, video or notes', 'add-sermon.php', 'lnr-mic'],
    ['Edit home page', 'Headline, times, footer', 'site-content.php', 'lnr-pencil'],
    ['Media library', 'All uploaded images', 'media.php', 'lnr-picture'],
    ['Add a leader', 'Pastors and elders', 'add-exco.php', 'lnr-user'],
    ['Send an SMS or email', 'One message to the church family', 'messaging.php', 'lnr-bullhorn'],
    ['Count the offering', 'Sunday cash and M-Pesa totals', 'service-offering.php', 'lnr-gift'],
    ['Record a contribution', 'Receipt, cash or pledge payment', 'record-contribution.php', 'lnr-license'],
    ['Open the inbox', 'Contact and visit messages', 'manage-messages.php', 'lnr-envelope'],
    ['Follow up prayer', 'Requests and pastoral flags', 'manage-prayers.php', 'lnr-heart'],
    ['Site settings', 'Name, contacts, socials', 'settings.php', 'lnr-cog'],
];

/* Quick actions follow the same rights as the menu. */
$quickActions = array_values(array_filter($quickActions, function ($qa) {
    return admin_can(admin_permission_for($qa[2]));
}));

$recentPledges = as_rows($db, "SELECT * FROM pledges ORDER BY id DESC LIMIT 4");
$givingMonth   = (float) (as_one($db, "SELECT COALESCE(SUM(amount),0) FROM giving_transactions WHERE direction='in' AND status<>'excluded' AND DATE_FORMAT(txn_date,'%Y-%m')='" . date('Y-m') . "'") ?: 0);
$recentNews    = as_rows($db, "SELECT id, news_title, date FROM news ORDER BY id DESC LIMIT 4");
$nextEvents    = as_rows($db, "SELECT title, date, venue FROM events ORDER BY id DESC LIMIT 4");
?>
<div class="graphs">

  <div class="as-hello">
    <span class="as-hello-date"><?php echo e(date('l, j F Y')); ?></span>
    <h2><?php echo e($greeting); ?>, <?php echo e($asFirstName); ?>.</h2>
    <p><?php if (admin_can('content.manage')): ?>
      Everything you see on the website can be updated from here — no coding, no designer needed. Start with the home page, then keep news and events fresh.
    <?php else: ?>
      This is your desk: the menu shows only the work your role allows, and the queues below are the ones waiting on you.
    <?php endif; ?></p>
    <div class="as-hello-actions">
      <?php if (admin_can('content.manage')): ?>
      <a href="site-content.php" class="as-btn as-btn-gold"><i class="lnr lnr-pencil"></i> Edit website content</a>
      <?php endif; ?>
      <?php if (admin_can('news.manage')): ?>
      <a href="compose-news.php" class="as-btn as-btn-light"><i class="lnr lnr-bullhorn"></i> Post news</a>
      <?php endif; ?>
      <a href="../index.php" target="_blank" rel="noopener" class="as-btn as-btn-light"><i class="lnr lnr-enter"></i> View website</a>
    </div>
  </div>

  <?php
  $statCards = [
      ['all-news.php', 'news.manage', 'tone-blue', 'lnr-bullhorn', (int) $newsCount, 'News stories'],
      ['all-events.php', 'events.manage', 'tone-gold', 'lnr-calendar-full', (int) $upcomingEvents, 'Upcoming events'],
      ['all-photos.php', 'gallery.manage', 'tone-green', 'lnr-picture', (int) $galleryCount, 'Gallery photos'],
      ['manage-sermons.php', 'sermons.manage', 'tone-amber', 'lnr-volume', (int) $sermonCount, 'Sermons online'],
  ];
  $statCards = array_values(array_filter($statCards, function ($c) {
      return admin_can($c[1]);
  }));
  ?>
  <?php if ($statCards): ?>
  <div class="as-grid as-grid-4" style="margin-bottom:20px;">
    <?php foreach ($statCards as $card): ?>
    <a class="as-stat" href="<?php echo e($card[0]); ?>">
      <div class="as-stat-icon <?php echo e($card[2]); ?>"><i class="lnr <?php echo e($card[3]); ?>"></i></div>
      <div>
        <div class="as-stat-value"><?php echo (int) $card[4]; ?></div>
        <div class="as-stat-label"><?php echo e($card[5]); ?></div>
      </div>
    </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if ($checks || $quickActions): ?>
  <div class="as-grid as-grid-2">
    <?php if ($checks): ?>
    <div class="as-card">
      <div class="as-card-head">
        <h2><i class="lnr lnr-checkmark-circle"></i> Website health</h2>
        <span class="as-badge <?php echo $checksOk === count($checks) ? 'green' : 'amber'; ?>">
          <?php echo $checksOk; ?>/<?php echo count($checks); ?> ready
        </span>
      </div>
      <div class="as-card-body tight">
        <?php foreach ($checks as $check): ?>
        <div class="as-check">
          <div class="as-check-icon <?php echo $check['ok'] ? 'ok' : 'warn'; ?>">
            <i class="lnr <?php echo $check['ok'] ? 'lnr-checkmark-circle' : 'lnr-warning'; ?>"></i>
          </div>
          <div>
            <strong><?php echo e($check['title']); ?></strong>
            <p><?php echo $check['message']; ?><a href="<?php echo e($check['link']); ?>"><?php echo e($check['action']); ?> &rarr;</a></p>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <?php if ($quickActions): ?>
    <div class="as-card">
      <div class="as-card-head">
        <h2><i class="lnr lnr-bolt"></i> Quick actions</h2>
      </div>
      <div class="as-card-body">
        <div class="as-grid as-grid-2">
          <?php foreach ($quickActions as $qa): ?>
          <a class="as-quick" href="<?php echo e($qa[2]); ?>">
            <div class="as-quick-icon"><i class="lnr <?php echo e($qa[3]); ?>"></i></div>
            <div>
              <strong><?php echo e($qa[0]); ?></strong>
              <small><?php echo e($qa[1]); ?></small>
            </div>
          </a>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <div class="as-grid as-grid-3">
    <div class="as-card">
      <div class="as-card-head">
        <h3><i class="lnr lnr-file-empty"></i> Latest news</h3>
        <?php if (admin_can('news.manage')): ?><a href="all-news.php">View all &rarr;</a><?php endif; ?>
      </div>
      <div class="as-card-body tight">
        <?php if ($recentNews): ?>
        <ul class="as-list">
          <?php foreach ($recentNews as $item): ?>
          <li>
            <div class="as-list-main">
              <strong><?php echo e($item['news_title']); ?></strong>
              <span><?php echo e($item['date']); ?></span>
            </div>
            <?php if (admin_can('news.manage')): ?>
            <div class="as-list-side"><a href="edit-news.php?id=<?php echo (int) $item['id']; ?>" class="as-btn as-btn-light as-btn-sm">Edit</a></div>
            <?php endif; ?>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php else: ?>
        <div class="as-empty"><i class="lnr lnr-file-empty"></i>No news yet.<?php if (admin_can('news.manage')): ?> <a href="compose-news.php">Write the first story</a>.<?php endif; ?></div>
        <?php endif; ?>
      </div>
    </div>

    <div class="as-card">
      <div class="as-card-head">
        <h3><i class="lnr lnr-calendar-full"></i> Events</h3>
        <?php if (admin_can('events.manage')): ?><a href="all-events.php">View all &rarr;</a><?php endif; ?>
      </div>
      <div class="as-card-body tight">
        <?php if ($nextEvents): ?>
        <ul class="as-list">
          <?php foreach ($nextEvents as $ev): ?>
          <li>
            <div class="as-list-main">
              <strong><?php echo e($ev['title']); ?></strong>
              <span><?php echo e($ev['date']); ?><?php echo !empty($ev['venue']) ? ' · ' . e($ev['venue']) : ''; ?></span>
            </div>
            <?php if (admin_can('events.manage')): ?>
            <div class="as-list-side"><a href="edit-event.php?id=<?php echo (int) ($ev['id'] ?? 0); ?>" class="as-btn as-btn-light as-btn-sm">Edit</a></div>
            <?php endif; ?>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php else: ?>
        <div class="as-empty"><i class="lnr lnr-calendar-full"></i>No events yet.<?php if (admin_can('events.manage')): ?> <a href="add-event.php">Add one</a>.<?php endif; ?></div>
        <?php endif; ?>
      </div>
    </div>

    <?php if (admin_can('giving.ledger') || admin_can('pledges.manage')): ?>
    <div class="as-card">
      <div class="as-card-head">
        <h3><i class="lnr lnr-gift"></i> Recent giving</h3>
        <?php if (admin_can('giving.ledger')): ?>
          <a href="giving-transactions.php">Giving ledger &rarr;</a>
        <?php elseif (admin_can('pledges.manage')): ?>
          <a href="manage-pledges.php">Pledges &rarr;</a>
        <?php endif; ?>
      </div>
      <div class="as-card-body tight">
        <?php if (admin_can('giving.ledger')): ?>
        <div class="as-hint" style="padding:0 0 8px;">KES <?php echo number_format($givingMonth); ?> received in <?php echo e(date('F Y')); ?>.</div>
        <?php endif; ?>
        <?php if (!admin_can('pledges.manage')): ?>
        <div class="as-empty"><i class="lnr lnr-gift"></i>Open the ledger for the full picture.</div>
        <?php elseif ($recentPledges): ?>
        <ul class="as-list">
          <?php foreach ($recentPledges as $row):
              $tone = 'grey';
              if (($row['status'] ?? '') === 'confirmed') $tone = 'green';
              elseif (($row['status'] ?? '') === 'fulfilled') $tone = 'blue';
              elseif (($row['status'] ?? '') === 'pledged') $tone = 'amber';
          ?>
          <li>
            <div class="as-list-main">
              <strong><?php echo e($row['name']); ?></strong>
              <span>KES <?php echo number_format((float) $row['amount']); ?> · <?php echo e($row['date']); ?></span>
            </div>
            <div class="as-list-side"><span class="as-badge <?php echo $tone; ?>"><?php echo e(ucfirst((string) $row['status'])); ?></span></div>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php else: ?>
        <div class="as-empty"><i class="lnr lnr-gift"></i>No giving records yet.</div>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <div class="as-card">
    <div class="as-card-head">
      <h3><i class="lnr lnr-inbox"></i> Waiting on you</h3>
      <?php if ($attentionTotal > 0): ?><span class="as-badge red"><?php echo (int) $attentionTotal; ?> new</span><?php endif; ?>
    </div>
    <div class="as-card-body tight">
      <?php if ($attentionTotal > 0): ?>
        <ul class="as-list">
          <?php foreach ($attention as $item): if ($item['count'] < 1) continue; ?>
          <li>
            <div class="as-list-main">
              <strong><?php echo e($item['label']); ?></strong>
              <span><?php echo (int) $item['count']; ?> <?php echo e($item['note'] ?? 'waiting'); ?></span>
            </div>
            <div class="as-list-side"><a href="<?php echo e($item['link']); ?>" class="as-btn as-btn-primary as-btn-sm">Open</a></div>
          </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <div class="as-empty"><i class="lnr lnr-checkmark-circle"></i>Nothing in your area needs you right now.</div>
      <?php endif; ?>
    </div>
  </div>

</div>
<?php include "footer.php"; ?>
