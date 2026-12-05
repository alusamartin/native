<?php
$asPageTitle = 'Website content';
$asPageIntro = 'These are the words visitors read on the home page and in the footer. Edit a field and press Save — the website updates straight away. Empty fields fall back to the original wording.';
include "header.php";
include_once __DIR__ . '/../includes/content.php';

$groups = content_fields();
?>
<div class="graphs">

  <?php
  $siteGroups = array_filter($groups, function ($g) { return empty($g['page']); });
  $pageGroups = array_filter($groups, function ($g) { return !empty($g['page']); });
  ?>
  <div class="as-tabsbar">
    <div class="as-tabsnav" aria-label="Website sections">
      <span class="as-tabsnav-label">Website</span>
      <?php foreach ($siteGroups as $key => $group): ?>
      <a href="#<?php echo e($key); ?>"><i class="lnr <?php echo e($group['icon'] ?? 'lnr-picture'); ?>"></i><?php echo e($group['short'] ?? $group['title']); ?></a>
      <?php endforeach; ?>
    </div>
    <div class="as-tabsnav" aria-label="Page banners and intros">
      <span class="as-tabsnav-label">Pages</span>
      <?php foreach ($pageGroups as $key => $group): ?>
      <a href="#<?php echo e($key); ?>"><i class="lnr <?php echo e($group['icon']); ?>"></i><?php echo e($group['short']); ?></a>
      <?php endforeach; ?>
    </div>
  </div>

  <form method="post" action="save-site-content.php" autocomplete="off">
    <?= csrf_field() ?>

    <?php foreach ($groups as $key => $group): ?>
    <section class="as-group" id="<?php echo e($key); ?>">
      <div class="as-group-head">
        <div class="as-stat-icon tone-gold"><i class="lnr <?php echo e($group['icon'] ?? 'lnr-picture'); ?>"></i></div>
        <div>
          <h2><?php echo e($group['title']); ?></h2>
          <p><?php echo e($group['desc']); ?></p>
        </div>
      </div>
      <div class="as-group-body">
        <div class="as-grid as-grid-2">
          <?php foreach ($group['fields'] as $field):
              [$fieldKey, $label, $type, $hint] = $field;
              $value = content($fieldKey);
              $inputId = 'f_' . str_replace(['.', '-'], '_', $fieldKey);
              $isLong = $type === 'textarea';
              $isImage = $type === 'image';
          ?>
          <div class="as-field"<?php echo $isLong ? ' style="grid-column:1/-1;"' : ''; ?>>
            <label class="as-label" for="<?php echo e($inputId); ?>"><?php echo e($label); ?></label>
            <?php if ($isLong): ?>
              <textarea class="as-input" id="<?php echo e($inputId); ?>" name="fields[<?php echo e($fieldKey); ?>]" rows="3"><?php echo e($value); ?></textarea>
            <?php elseif ($isImage):
                $imageChoices = content_image_options();
                if ($value !== '' && !in_array($value, $imageChoices, true)) {
                    array_unshift($imageChoices, $value);
                }
            ?>
              <select class="as-input" id="<?php echo e($inputId); ?>" name="fields[<?php echo e($fieldKey); ?>]">
                <?php foreach ($imageChoices as $choice): ?>
                <option value="<?php echo e($choice); ?>"<?php echo $choice === $value ? ' selected' : ''; ?>><?php echo e($choice); ?></option>
                <?php endforeach; ?>
              </select>
              <?php if ($value !== ''): ?>
              <img class="as-image-preview" src="../<?php echo e($value); ?>" alt="Current banner">
              <?php endif; ?>
            <?php else: ?>
              <input class="as-input" type="text" id="<?php echo e($inputId); ?>" name="fields[<?php echo e($fieldKey); ?>]" value="<?php echo e($value); ?>">
            <?php endif; ?>
            <?php if ($hint !== ''): ?><span class="as-hint"><?php echo e($hint); ?></span><?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
    <?php endforeach; ?>

    <div class="as-savebar">
      <p><i class="lnr lnr-warning"></i> Nothing changes on the live website until you press <strong>Save changes</strong>.</p>
      <div class="as-savebar-actions">
        <a href="../index.php" target="_blank" rel="noopener" class="as-btn as-btn-light"><i class="lnr lnr-enter"></i> Preview site</a>
        <button type="submit" class="as-btn as-btn-primary"><i class="lnr lnr-checkmark-circle"></i> Save changes</button>
      </div>
    </div>
  </form>

</div>
<?php include "footer.php"; ?>
