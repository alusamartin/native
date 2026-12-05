<?php
/**
 * Church Website Header — Modern Redesign (Bootstrap 5.3)
 * Loads modern-design.css which replaces all legacy CSS files
 */
include __DIR__ . "/connect.php";
include_once __DIR__ . '/nav.php';
include_once __DIR__ . '/content.php';

// Fetch site settings
$siteSettings = null;
try {
    $result = $db->prepare("SELECT * FROM settings LIMIT 1");
    $result->execute();
    $siteSettings = $result->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $siteSettings = null;
}

$churchName = ($siteSettings && !empty($siteSettings['site_name'])) ? htmlspecialchars($siteSettings['site_name']) : 'Grace Fellowship Church';
$churchPhone = ($siteSettings && !empty($siteSettings['phone'])) ? htmlspecialchars($siteSettings['phone']) : '+254 712 345 678';
$churchEmail = ($siteSettings && !empty($siteSettings['email'])) ? htmlspecialchars($siteSettings['email']) : 'info@gracefellowship.co.ke';
$churchStreet = ($siteSettings && !empty($siteSettings['street'])) ? htmlspecialchars($siteSettings['street']) : '';
$churchCity = ($siteSettings && !empty($siteSettings['city'])) ? htmlspecialchars($siteSettings['city']) : 'Nairobi';
$churchCountry = ($siteSettings && !empty($siteSettings['country'])) ? htmlspecialchars($siteSettings['country']) : 'Kenya';
$churchLocation = trim($churchStreet . ', ' . $churchCity, ', ');
if ($churchCountry !== '' && stripos($churchCity, $churchCountry) === false) {
    $churchLocation .= ', ' . $churchCountry;
}

// SEO: per-page title, description, canonical URL and social card.
include_once __DIR__ . '/page-meta.php';
$pageMeta = site_page_meta();

// Canonical, Open Graph and structured-data URLs share the newsletter/robots
// base: the configured site address, or the request host when it is blank.
$seoBase = site_base_url();

$ogTitle = strip_tags(html_entity_decode($pageMeta['title'], ENT_QUOTES, 'UTF-8'));
$ogDesc = mb_substr($pageMeta['description'], 0, 200);
$ogImage = $pageMeta['image'];
$ogUrl = $pageMeta['url'];
$ogType = $pageMeta['type'];
$pageNoIndex = $pageMeta['noindex'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<title><?php echo htmlspecialchars($pageMeta['title'], ENT_QUOTES, 'UTF-8'); ?></title>
<meta name="description" content="<?php echo htmlspecialchars($pageMeta['description'], ENT_QUOTES, 'UTF-8'); ?>">
<meta name="keywords" content="<?php echo ($siteSettings && !empty($siteSettings['site_keyword'])) ? htmlspecialchars($siteSettings['site_keyword']) : 'church, kenya, nairobi, worship, fellowship, christian'; ?>">
<meta name="author" content="<?php echo $churchName; ?>">
<?php if ($pageNoIndex): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="format-detection" content="telephone=no">

<!-- Open Graph / Social -->
<meta property="og:type" content="<?php echo htmlspecialchars($ogType, ENT_QUOTES, 'UTF-8'); ?>">
<meta property="og:site_name" content="<?php echo $churchName; ?>">
<meta property="og:title" content="<?php echo htmlspecialchars($ogTitle, ENT_QUOTES, 'UTF-8'); ?>">
<meta property="og:description" content="<?php echo htmlspecialchars($ogDesc, ENT_QUOTES, 'UTF-8'); ?>">
<?php if ($ogUrl !== '') { ?><meta property="og:url" content="<?php echo htmlspecialchars($ogUrl, ENT_QUOTES, 'UTF-8'); ?>"><?php } ?>
<meta property="og:image" content="<?php echo htmlspecialchars($ogImage, ENT_QUOTES, 'UTF-8'); ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?php echo htmlspecialchars($ogTitle, ENT_QUOTES, 'UTF-8'); ?>">
<meta name="twitter:description" content="<?php echo htmlspecialchars($ogDesc, ENT_QUOTES, 'UTF-8'); ?>">
<meta name="twitter:image" content="<?php echo htmlspecialchars($ogImage, ENT_QUOTES, 'UTF-8'); ?>">
<?php if ($ogUrl !== '') { ?><link rel="canonical" href="<?php echo htmlspecialchars($ogUrl, ENT_QUOTES, 'UTF-8'); ?>"><?php } ?>
<link rel="alternate" type="application/rss+xml" title="Sermon podcast" href="podcast.php">

<!-- JSON-LD Structured Data -->
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Church",
  "name": <?php echo json_encode(strip_tags(html_entity_decode($churchName, ENT_QUOTES, 'UTF-8'))); ?>,
  "telephone": <?php echo json_encode(strip_tags(html_entity_decode($churchPhone, ENT_QUOTES, 'UTF-8'))); ?>,
  "email": <?php echo json_encode(strip_tags(html_entity_decode($churchEmail, ENT_QUOTES, 'UTF-8'))); ?>,
  "address": {
    "@type": "PostalAddress",
    "streetAddress": <?php echo json_encode($churchStreet ? strip_tags(html_entity_decode($churchStreet, ENT_QUOTES, 'UTF-8')) : ''); ?>,
    "addressLocality": <?php echo json_encode(strip_tags(html_entity_decode($churchCity, ENT_QUOTES, 'UTF-8'))); ?>,
    "addressCountry": <?php echo json_encode(strip_tags(html_entity_decode($churchCountry, ENT_QUOTES, 'UTF-8'))); ?>
  }
  <?php if ($ogUrl !== '') { ?>,"url": <?php echo json_encode($seoBase); ?> <?php } ?>
}
</script>

<!-- Favicon -->
<link rel="icon" type="image/svg+xml" href="images/brand/logo.svg">

<!-- Preconnect for fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

<!-- Bootstrap 5.3 (CSS only) -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">

<!-- Icons: local subset of the Font Awesome glyphs this site uses, as SVG
     masks — replaces the full FA CSS + solid/brands webfonts. -->
<link rel="stylesheet" href="css/icons.min.css?v=<?php echo (int) @filemtime(__DIR__ . '/../css/icons.min.css'); ?>">

<!-- Modern Design System (replaces all legacy CSS) -->
<link href="css/modern-design.min.css?v=<?php echo (int) @filemtime(__DIR__ . '/../css/modern-design.min.css'); ?>" rel="stylesheet">

<!-- Legacy themes/*.css are no longer loaded: their rules are scoped to body
     classes the site never sets, so they only cost a request. -->

<!-- CRTV editorial theme (layered on top of the design system).
     Versioned by mtime so refinements are never masked by a cached copy. -->
<link href="css/thechurchco.min.css?v=<?php echo (int) @filemtime(__DIR__ . '/../css/thechurchco.min.css'); ?>" rel="stylesheet">

<!-- Responsive & touch hardening, loaded last so it can safely adjust the
     layers above on phones, tablets and touch-screen laptops. -->
<link href="css/responsive-touch.min.css?v=<?php echo (int) @filemtime(__DIR__ . '/../css/responsive-touch.min.css'); ?>" rel="stylesheet">

<!-- Palette for the theme chosen in Settings. The stylesheets only declare the
     brand colours once, in :root, and every rule reads them through var(), so
     overriding those few tokens re-themes the whole public site. -->
<?php
if (!function_exists('gfc_theme_shade')) {
    /** Lighten (+) or darken (-) a #rrggbb colour by a fraction of full range. */
    function gfc_theme_shade($hex, $amount)
    {
        $hex = ltrim((string) $hex, '#');
        if (strlen($hex) !== 6) {
            return '#' . $hex;
        }
        $out = '#';
        foreach ([0, 2, 4] as $offset) {
            $channel = hexdec(substr($hex, $offset, 2));
            $channel = max(0, min(255, (int) round($channel + ($amount * 255))));
            $out .= str_pad(dechex($channel), 2, '0', STR_PAD_LEFT);
        }
        return $out;
    }
}
$gfcThemes = [
    'classic' => ['#1B3A5C', '#C4A265'],
    'modern'  => ['#0D5C63', '#E8B84A'],
    'elegant' => ['#4A3F35', '#C9A96E'],
    'vibrant' => ['#0E7C7B', '#F26B4E'],
    'minimal' => ['#1A2740', '#2B6CB0'],
];
$gfcTheme = strtolower(trim((string) ($siteSettings['theme'] ?? 'classic')));
if (!isset($gfcThemes[$gfcTheme])) {
    $gfcTheme = 'classic';
}
list($gfcPrimary, $gfcAccent) = $gfcThemes[$gfcTheme];
?>
<?php
// The office can paste either the full Google Analytics snippet or a
// measurement ID. An ID is expanded into the standard gtag snippet.
$googleCode = trim((string) ($siteSettings['google_code'] ?? ''));
if ($googleCode !== ''):
    if (stripos($googleCode, '<script') !== false):
        echo $googleCode;
    else:
?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo e($googleCode); ?>"></script>
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());
gtag('config', <?php echo json_encode($googleCode); ?>);
</script>
<?php
    endif;
endif;
?>
<style id="gfc-theme-palette">
:root {
  --blue: <?php echo $gfcPrimary; ?>;
  --blue-deep: <?php echo gfc_theme_shade($gfcPrimary, -0.14); ?>;
  --blue-bright: <?php echo gfc_theme_shade($gfcPrimary, 0.16); ?>;
  --gold: <?php echo $gfcAccent; ?>;
  --gold-deep: <?php echo gfc_theme_shade($gfcAccent, -0.12); ?>;
}
</style>
</head>
<?php
$isHomePage = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php') === 'index.php';
?>
<body class="<?php echo $isHomePage ? 'site-home' : 'site-inner'; ?>">
<a href="#main-content" class="skip-link">Skip to main content</a>

<!-- Site Header -->
<header class="site-header" id="siteHeader">
  <!-- Top Bar -->
  <div class="topbar">
    <div class="container">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <ul class="topbar-contact d-flex flex-wrap align-items-center gap-4 mb-0">
          <li><i class="fa fa-phone"></i> <a href="tel:<?php echo preg_replace('/[^0-9+]/', '', $churchPhone); ?>"><?php echo $churchPhone; ?></a></li>
          <li><i class="fa fa-envelope"></i> <a href="mailto:<?php echo $churchEmail; ?>"><?php echo $churchEmail; ?></a></li>
          <li><i class="fa fa-map-marker-alt"></i> <?php echo $churchLocation; ?></li>
        </ul>
        <div class="topbar-actions d-flex align-items-center gap-3">
          <a href="donate.php" class="btn btn-accent btn-sm d-none d-md-inline-flex"><i class="fa fa-heart"></i> Give / Support</a>
        </div>
      </div>
    </div>
  </div>

  <!-- Main Navigation -->
  <div class="main-nav-wrapper">
    <div class="container">
      <nav class="navbar" role="navigation" aria-label="Main navigation">
        <!-- Brand -->
        <a href="index.php" class="navbar-brand" aria-label="<?php echo $churchName; ?> - Home">
          <img src="images/brand/logo-white.svg" alt="" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';" width="48" height="48">
          <span class="navbar-brand-text" style="display:none;">
            <span class="navbar-brand-name"><?php echo $churchName; ?></span>
            <span class="navbar-brand-tagline"><?php echo $churchCountry; ?></span>
          </span>
        </a>

        <!-- Desktop menu: rendered from $mainNav (nav.php) -->
        <ul class="navbar-menu d-none d-xl-flex" role="menubar" aria-label="Main navigation" aria-orientation="horizontal"><?php renderDesktopNav($mainNav); ?></ul>

        <!-- Desktop CTA Buttons -->
        <div class="navbar-cta d-none d-xl-flex">
          <a href="watch-live.php" class="btn btn-outline-primary"><i class="fa fa-video"></i> Watch Live</a>
          <a href="plan-your-visit.php" class="btn btn-primary">Plan Your Visit</a>
        </div>

        <!-- Mobile menu toggle (sits on the nav row so the fixed header stays short) -->
        <button class="mobile-menu-btn d-xl-none" aria-label="Open menu" aria-expanded="false" aria-controls="mobileMenu"><i class="fa fa-bars"></i></button>
      </nav>
    </div>
  </div>

  <!-- Reading progress indicator -->
  <div class="scroll-progress" aria-hidden="true"><span id="scrollProgressBar"></span></div>
</header>

<!-- Mobile Menu Overlay -->
<div class="mobile-menu-overlay" id="mobileMenuOverlay" aria-hidden="true">
  <div class="mobile-menu-panel" id="mobileMenuPanel" role="dialog" aria-modal="true" aria-labelledby="mobileMenuTitle" aria-hidden="true">
    <div class="mobile-menu-header">
      <a href="index.php" class="navbar-brand">
        <img src="images/brand/logo-white.svg" alt="" width="40" height="40">
        <span class="navbar-brand-text" style="display:flex; flex-direction:column;">
          <span id="mobileMenuTitle" class="navbar-brand-name" style="font-size:1.125rem;"><?php echo $churchName; ?></span>
          <span class="navbar-brand-tagline" style="font-size:0.625rem;"><?php echo $churchCountry; ?></span>
        </span>
      </a>
      <button class="mobile-menu-close" aria-label="Close menu" aria-controls="mobileMenuPanel"><i class="fa fa-times"></i></button>
    </div>
    <nav class="mobile-menu-nav" role="navigation" aria-label="Mobile navigation">
      <ul><?php renderMobileNav($mainNav); ?></ul>
    </nav>
    <div class="mobile-menu-cta">
      <a href="watch-live.php" class="btn btn-outline-primary btn-block"><i class="fa fa-video"></i> Watch Live</a>
      <a href="plan-your-visit.php" class="btn btn-primary btn-block">Plan Your Visit</a>
      <a href="donate.php" class="btn btn-accent btn-block"><i class="fa fa-heart"></i> Give / Support</a>
    </div>
  </div>
</div>

<!-- Main Content Wrapper -->
<div class="body">
