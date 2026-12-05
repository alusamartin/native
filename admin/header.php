<?php
/**
 * Church Admin Panel — Header & sidebar
 * Friendly, grouped navigation for members with minimal tech skills.
 */
require_once "../includes/connect.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: sign-in.php");
    exit;
}

$asCurrent   = basename($_SERVER['SCRIPT_NAME'] ?? '');
$asFirstName = (string) $_SESSION['SESS_FIRST_NAME'];
$asAuditGuards = admin_audit_guards_status($db);

/** True when the current page is part of a navigation group. */
function as_in_group(array $files, $current)
{
    return in_array($current, $files, true);
}

function as_link($file, array $groupFiles, $current, $class = '')
{
    $isCurrent = as_in_group($groupFiles, $current);
    $classes = trim($class . ($isCurrent ? ' is-current' : ''));
    $attr = $classes !== '' ? ' class="' . $classes . '"' : '';
    return '<a href="' . e($file) . '"' . $attr . ($isCurrent ? ' aria-current="page"' : '') . '>';
}

/**
 * Inline POST form styled as a button. Destructive and state-changing admin
 * actions must never run on a GET request, so every row action renders one of
 * these with the CSRF token attached.
 *
 * @param string $action  Endpoint, e.g. "delete-prayer.php"
 * @param string $label   Button text
 * @param array  $hidden  Extra name => value pairs (id, status, ...)
 * @param string $class   Button classes
 * @param string $confirm Optional confirmation text
 */
function as_post_button($action, $label, array $hidden = [], $class = 'btn btn-danger btn-xs', $confirm = '')
{
    $html = '<form method="post" action="' . e($action) . '" class="as-inline-form"';
    if ($confirm !== '') {
        $html .= ' onsubmit="return confirm(' . e(json_encode($confirm)) . ')"';
    }
    $html .= '>' . csrf_field();
    foreach ($hidden as $name => $value) {
        $html .= '<input type="hidden" name="' . e($name) . '" value="' . e((string) $value) . '">';
    }
    $html .= '<button type="submit" class="' . e($class) . '">' . e($label) . '</button></form>';
    return $html;
}

/**
 * Sidebar sections. Each entry is either a plain link
 * [label, icon, file] or a collapsible group
 * [label, icon, [[label, file, extra files that also open it], ...]].
 */
$asNav = [
    'Overview' => [
        ['Dashboard', 'lnr-home', 'index.php'],
        ['Media library', 'lnr-picture', 'media.php'],
        ['Help & guide', 'lnr-question-circle', 'help.php'],
    ],
    'Website content' => [
        ['Page content', 'lnr-pencil', [
            ['Home page & footer', 'site-content.php'],
            ['Welcome note', 'add-welcome.php'],
            ['About us', 'add-about.php'],
            ['Our programmes', 'add-program.php'],
            ['Site settings', 'settings.php'],
        ]],
        ['News', 'lnr-bullhorn', [
            ['Write news', 'compose-news.php', ['add-news.php', 'save-news.php']],
            ['All news', 'all-news.php', ['edit-news.php', 'update-news.php', 'deletenews.php']],
        ]],
        ['Events', 'lnr-calendar-full', [
            ['New event', 'add-event.php', ['save-event.php']],
            ['All events', 'all-events.php', ['edit-event.php', 'update-event.php', 'delete-event.php']],
            ['RSVPs', 'manage-event-rsvps.php', ['delete-event-rsvp.php']],
        ]],
        ['Photo gallery', 'lnr-picture', [
            ['Add photo', 'add-photo.php', ['save-photo.php']],
            ['All photos', 'all-photos.php', ['delete-photo.php']],
        ]],
        ['Sermons', 'lnr-volume', [
            ['Add sermon', 'add-sermon.php', ['save-sermon.php']],
            ['All sermons', 'manage-sermons.php', ['edit-sermon.php', 'update-sermon.php', 'delete-sermon.php']],
            ['Series & archive', 'series.php', ['save-series.php']],
        ]],
        ['Leadership', 'lnr-users', [
            ['Add leader', 'add-exco.php', ['save-exco.php']],
            ['All leaders', 'all-excos.php', ['edit-exco.php', 'update-exco.php', 'delete-exco.php']],
        ]],
        ['Ministries', 'lnr-flag', [
            ['Add ministry', 'add-ministry.php', ['save-ministry.php']],
            ['All ministries', 'manage-ministries.php', ['edit-ministry.php', 'update-ministry.php', 'delete-ministry.php']],
            ['Join requests', 'ministry-joins.php'],
        ]],
    ],
    'Church life' => [
        ['Care & prayer', 'lnr-heart', [
            ['Contact messages', 'manage-messages.php', ['delete-message.php', 'update-message.php']],
            ['Prayer requests', 'manage-prayers.php', ['update-prayer.php', 'delete-prayer.php']],
            ['Testimonies', 'manage-testimonies.php', ['update-testimony.php', 'delete-testimony.php']],
            ['Connect requests', 'manage-connect.php', ['update-connect.php', 'delete-connect.php']],
        ]],
        ['Giving', 'lnr-gift', [
            ['Service offering', 'service-offering.php', ['save-service-offering.php', 'service-offering-action.php']],
            ['Pledges & contributions', 'manage-pledges.php', ['delete-pledge.php']],
            ['Record contribution', 'record-contribution.php', ['save-contribution.php', 'confirm-contribution.php']],
            ['Import statement', 'import-statements.php', ['save-import.php']],
            ['Giving ledger', 'giving-transactions.php', ['update-transaction.php', 'delete-transaction.php', 'export-transactions.php']],
            ['Monthly report', 'giving-report.php'],
        ]],
    ],
    'Messaging' => [
        ['Message centre', 'lnr-bullhorn', 'messaging.php', ['send-messaging.php', 'save-messaging-settings.php']],
        ['SMS opt-outs', 'lnr-phone', 'manage-sms-optouts.php'],
        ['Newsletter', 'lnr-envelope', [
            ['Write & send', 'newsletter.php', ['send-newsletter.php', 'newsletter-history.php']],
            ['Subscriber list', 'manage-subscribers.php', ['delete-subscriber.php', 'export-subscribers.php', 'resend-confirmation.php']],
        ]],
    ],
    'Client billing' => [
        ['Quotes & invoices', 'lnr-file-empty', [
            ['All quotes', 'quotes.php', ['quote-view.php', 'quote-action.php']],
            ['New quote', 'quote-edit.php', ['save-quote.php']],
            ['Price list', 'billing-settings.php', ['save-billing-settings.php']],
        ]],
    ],
    'Administration' => [
        ['Admin accounts', 'lnr-lock', [
            ['Add admin', 'add-admin.php', ['save-admin.php']],
            ['Admin list', 'adminlist.php', ['edit-admin.php', 'update-admin.php', 'delete-admin.php']],
            ['Roles & rights', 'roles.php', ['save-role.php', 'delete-role.php']],
            ['Audit log', 'admin-audit.php'],
            ['Export audit log', 'export-audit.php'],
        ]],
    ],
];

/* The client-billing section is removed once the module is retired. */
if (function_exists('billing_module_retired') && billing_module_retired($db)) {
    unset($asNav['Client billing']);
}

/* Show only the sections this person's role may open. */
$asNav      = admin_nav_filter($asNav);
$asRoleName = admin_role_label($db);

$asFlash = $_SESSION['as_flash'] ?? null;
unset($_SESSION['as_flash']);
?>
<!DOCTYPE HTML>
<html lang="en">
<head>
<title><?php echo !empty($asPageTitle) ? e($asPageTitle) . ' | ' : ''; ?>Church Admin Panel | Grace Fellowship Church Kenya</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<!-- Bootstrap Core CSS -->
<link href="css/bootstrap.min.css" rel='stylesheet' type='text/css' />
<!-- Custom CSS -->
<link href="css/style.css" rel='stylesheet' type='text/css' />
<!-- Modern admin UI -->
<link href="css/admin-ui.css" rel='stylesheet' type='text/css' />
<!-- Responsive & touch hardening (loaded last) -->
<link href="css/admin-responsive.css?v=<?php echo (int) @filemtime(__DIR__ . '/css/admin-responsive.css'); ?>" rel='stylesheet' type='text/css' />
<!-- Graph CSS -->
<link href="css/font-awesome.css" rel="stylesheet">
<!-- lined-icons -->
<link rel="stylesheet" href="css/icon-font.min.css" type='text/css' />
<!-- chart -->
<script src="js/Chart.js"></script>
<!--animate-->
<link href="css/animate.css" rel="stylesheet" type="text/css" media="all">
<script src="js/wow.min.js"></script>
<script>
  new WOW().init();
</script>
<!----webfonts--->
<link href='//fonts.googleapis.com/css?family=Cabin:400,400italic,500,500italic,600,600italic,700,700italic' rel='stylesheet' type='text/css'>
<!---//webfonts--->
<script src="js/jquery-1.10.2.min.js"></script>
<!-- Use the copy bundled with the panel. The 4.23+ "LTS" builds on cdn.ckeditor.com
     are commercial: without a paid license key CKEditor logs an error and tears the
     editor down, leaving a plain textarea. admin/ckeditor/ is GPL and works offline. -->
<script src="ckeditor/ckeditor.js"></script>
</head>
<body class="sticky-header">
  <section>
    <!-- left side start-->
    <div class="left-side sticky-left-side" id="asSidebar">
      <!--logo and iconic logo start-->
      <div class="logo">
        <h1><a href="index.php">Grace <span>Admin</span></a></h1>
        <button type="button" class="as-drawer-close" aria-label="Close menu"><i class="lnr lnr-cross"></i></button>
      </div>
      <div class="logo-icon text-center">
        <a href="index.php" title="Dashboard"><i class="lnr lnr-home"></i> </a>
      </div>
      <!--logo and iconic logo end-->
      <div class="left-side-inner">

        <div class="as-side-cta">
          <?php if (admin_can('content.manage')): ?>
          <a href="site-content.php" class="as-side-primary"><i class="lnr lnr-pencil"></i> Edit website</a>
          <?php endif; ?>
          <a href="../index.php" target="_blank" rel="noopener" class="as-side-secondary"><i class="lnr lnr-enter"></i> View website</a>
        </div>

        <!--sidebar nav start-->
        <ul class="nav nav-pills nav-stacked custom-nav">
          <?php foreach ($asNav as $section => $entries): ?>
          <li class="as-nav-label"><?php echo e($section); ?></li>
            <?php foreach ($entries as $entry): ?>
              <?php if (!is_array($entry[2])): ?>
          <li><?php echo as_link($entry[2], [$entry[2]], $asCurrent); ?><i class="lnr <?php echo e($entry[1]); ?>"></i><span><?php echo e($entry[0]); ?></span></a></li>
              <?php else:
                  $open = false;
                  foreach ($entry[2] as $link) {
                      if (as_in_group(array_merge([$link[1]], $link[2] ?? []), $asCurrent)) {
                          $open = true;
                      }
                  }
              ?>
          <li class="menu-list<?php echo $open ? ' is-open nav-active' : ''; ?>">
            <a href="#"><i class="lnr <?php echo e($entry[1]); ?>"></i><span><?php echo e($entry[0]); ?></span></a>
            <ul class="sub-menu-list">
              <?php foreach ($entry[2] as $link): ?>
              <li><?php echo as_link($link[1], array_merge([$link[1]], $link[2] ?? []), $asCurrent); ?><?php echo e($link[0]); ?></a></li>
              <?php endforeach; ?>
            </ul>
          </li>
              <?php endif; ?>
            <?php endforeach; ?>
          <?php endforeach; ?>
          <li><a href="logout.php"><i class="lnr lnr-exit"></i><span>Log out</span></a></li>
        </ul>
        <!--sidebar nav end-->
      </div>
    </div>
    <!-- left side end-->
    <!-- main content start-->
    <div class="main-content">
      <!-- header-starts -->
      <div class="header-section">
        <!--toggle button start-->
        <button type="button" class="as-mobile-nav-btn" aria-label="Open admin menu" aria-expanded="false" aria-controls="asSidebar"><i class="lnr lnr-menu"></i></button>
        <a class="toggle-btn" href="#" aria-label="Collapse menu"><i class="fa fa-bars"></i></a>
        <!--toggle button end-->
        <!--notification menu start -->
        <div class="menu-right">
          <div class="user-panel-top">
            <div class="profile_details">
              <ul>
                <li class="dropdown profile_details_drop">
                  <a href="#" class="dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                    <div class="profile_img">
                      <span style="background:url(images/1.jpg) no-repeat center"> </span>
                      <div class="user-name">
                        <p><?php echo e($asFirstName); ?><span><?php echo e($asRoleName); ?></span></p>
                      </div>
                      <i class="lnr lnr-chevron-down"></i>
                      <i class="lnr lnr-chevron-up"></i>
                      <div class="clearfix"></div>
                    </div>
                  </a>
                  <ul class="dropdown-menu drp-mnu">
                    <?php if (admin_can('content.manage')): ?>
                    <li> <a href="site-content.php"><i class="lnr lnr-pencil"></i> Edit website</a> </li>
                    <?php endif; ?>
                    <?php if (admin_can('roles.manage')): ?>
                    <li> <a href="roles.php"><i class="lnr lnr-lock"></i> Roles &amp; rights</a> </li>
                    <?php endif; ?>
                    <?php if (admin_can('dashboard.view')): ?>
                    <li> <a href="security.php"><i class="lnr lnr-lock"></i> Two-step verification</a> </li>
                    <?php endif; ?>
                    <li> <a href="../index.php" target="_blank" rel="noopener"><i class="lnr lnr-enter"></i> View website</a> </li>
                    <?php if (admin_can('settings.manage')): ?>
                    <li> <a href="settings.php"><i class="lnr lnr-cog"></i> Settings</a> </li>
                    <?php endif; ?>
                    <li> <a href="logout.php"><i class="lnr lnr-exit"></i> Logout</a> </li>
                  </ul>
                </li>
                <div class="clearfix"> </div>
              </ul>
            </div>
            <div class="clearfix"></div>
          </div>
        </div>
        <!--notification menu end -->
      </div>
      <!-- //header-ends -->

      <?php if (!empty($asPageTitle)): ?>
      <div class="as-page-head">
        <h1><?php echo e($asPageTitle); ?></h1>
        <?php if (!empty($asPageIntro)): ?><p><?php echo e($asPageIntro); ?></p><?php endif; ?>
      </div>
      <?php endif; ?>

      <div class="as-shell">
        <?php if (empty($asAuditGuards['ok'])): ?>
        <div class="as-flash error" role="alert">
          <i class="lnr lnr-warning"></i>
          <div>
            <strong>Audit protection is incomplete.</strong>
            Missing append-only guard<?= count($asAuditGuards['missing']) === 1 ? '' : 's' ?>:
            <code><?= e(implode(', ', $asAuditGuards['missing'])) ?></code>.
            Role and administrator-account changes are blocked until both guards are present.
            Run <code>php database/migrate.php</code> with the privileged migration account.
          </div>
        </div>
        <?php endif; ?>
        <?php if ($asFlash && !empty($asFlash['message'])): ?>
        <?php $flashType = ($asFlash['type'] ?? 'success') === 'error' ? 'error' : 'success'; ?>
        <div class="as-flash <?= $flashType ?>" role="status">
          <i class="lnr <?= $flashType === 'error' ? 'lnr-warning' : 'lnr-checkmark-circle' ?>"></i>
          <div><?php echo e($asFlash['message']); ?></div>
        </div>
        <?php endif; ?>
