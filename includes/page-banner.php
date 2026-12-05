<?php
/**
 * Shared page banner — Modern Design System
 * Expects before include:
 *   $pageTitle    (string)  - main title
 *   $pageEyebrow  (string)  - small uppercase label above the title (optional)
 *   $pageBg       (string)  - background image path (optional, defaults to banner-default.svg)
 *   $breadcrumbItems (array) - trail items after Home, e.g. array(array('label'=>'Events'), array('label'=>'My Event','url'=>'...'))
 *   $pageBannerKey    (string) - Settings key for the wording and background (optional)
 *   $pageKeepDynamicTitle   (bool) - keep the caller's title, only take the background
 *   $pageKeepDynamicEyebrow (bool) - keep the caller's eyebrow, only take the background
 */
if (!isset($pageTitle)) $pageTitle = '';
if (!isset($pageEyebrow)) $pageEyebrow = '';
if (!isset($pageBg)) $pageBg = 'images/photos/banner-default.jpg';
if (!isset($breadcrumbItems)) $breadcrumbItems = array();
if (!isset($pageBannerKey)) $pageBannerKey = '';
if (!isset($pageKeepDynamicTitle)) $pageKeepDynamicTitle = false;
if (!isset($pageKeepDynamicEyebrow)) $pageKeepDynamicEyebrow = false;

// Banner wording and background are editable from Admin → Website content.
if ($pageBannerKey !== '' && function_exists('content')) {
    if (!$pageKeepDynamicEyebrow) {
        $pageEyebrow = content('page.' . $pageBannerKey . '.eyebrow', $pageEyebrow);
    }
    if (!$pageKeepDynamicTitle) {
        $pageTitle = content('page.' . $pageBannerKey . '.title', $pageTitle);
    }
    $bannerImage = content('page.' . $pageBannerKey . '.bg', $pageBg);
    if ($bannerImage !== '' && strpos($bannerImage, '..') === false) {
        $pageBg = $bannerImage;
    }
}
?>
<!-- Page Banner -->
<section class="page-banner" style="background-image:url(<?php echo htmlspecialchars(asset_versioned($pageBg)); ?>);">
  <div class="container">
    <div class="page-banner-content">
      <?php if ($pageEyebrow !== ''): ?>
      <span class="section-eyebrow"><?php echo htmlspecialchars($pageEyebrow); ?></span>
      <?php endif; ?>
      <h1 class="page-banner-title"><?php echo htmlspecialchars($pageTitle); ?></h1>
      <nav aria-label="Breadcrumb">
      <ol class="page-banner-breadcrumb">
        <li><a href="index.php"><i class="fa fa-home" aria-hidden="true"></i> Home</a></li>
        <?php foreach ($breadcrumbItems as $item): ?>
          <?php if (!empty($item['url'])): ?>
          <li class="separator" aria-hidden="true">/</li>
          <li><a href="<?php echo htmlspecialchars($item['url']); ?>"><?php echo htmlspecialchars($item['label']); ?></a></li>
          <?php else: ?>
          <li class="separator" aria-hidden="true">/</li>
          <li class="active" aria-current="page"><?php echo htmlspecialchars($item['label']); ?></li>
          <?php endif; ?>
        <?php endforeach; ?>
      </ol>
      </nav>
    </div>
  </div>
</section>
