<?php
$asPageTitle = 'Outreach & messaging';
$asPageIntro = 'Send an SMS broadcast and keep WhatsApp and Facebook within reach.';
include 'header.php';
include_once __DIR__ . '/../includes/church-functions.php';
require_once __DIR__ . '/../includes/site-url.php';
require_once __DIR__ . '/../includes/messaging.php';

$tab = strtolower(trim((string) get('tab')));
if (!in_array($tab, ['overview', 'sms', 'social'], true)) {
    $tab = 'overview';
}

$audiences = messaging_audiences();
$phoneContacts = messaging_phone_recipients(messaging_contacts($db, 'all'), $db);
$totals = messaging_campaign_totals($db, 30);
$recent = messaging_recent_campaigns($db, 12);
$sms = messaging_sms_settings();
$smsReady = messaging_sms_configured();
$smsKeySaved = $sms['key'] !== '';
$social = messaging_social_links();
$settings = messaging_settings();
$socialWhatsapp = trim((string) ($settings['whatsapp_number'] ?? ''));
if ($socialWhatsapp === '') {
    // Older rows kept the same number in linkedin; show it rather than a
    // blank field that would silently leave the footer link in place.
    $socialWhatsapp = trim((string) ($settings['linkedin'] ?? ''));
}
$siteUrl = site_base_url();
$canMessagingSettings = admin_can('settings.manage');

$smsAudienceCounts = [];
foreach (array_keys($audiences) as $slug) {
    $smsAudienceCounts[$slug] = count(messaging_phone_recipients(messaging_contacts($db, $slug), $db));
}
$smsDefaultAudience = 'all';
foreach ($smsAudienceCounts as $slug => $count) {
    if ($count > 0) {
        $smsDefaultAudience = $slug;
        break;
    }
}

$errorDetails = trim((string) ($_SESSION['messaging_errors'] ?? ''));
unset($_SESSION['messaging_errors']);
?>
<div class="as-hello">
  <span class="as-hello-date">Outreach &amp; care</span>
  <h2>One place to reach the church family.</h2>
  <p>Send a short SMS broadcast or open the church WhatsApp and Facebook pages.</p>
  <div class="as-hello-actions">
    <a class="as-btn as-btn-gold" href="messaging.php?tab=sms"><i class="lnr lnr-phone"></i> Send an SMS</a>
    <?php if ($social['whatsapp'] !== ''): ?>
    <a class="as-btn as-btn-light" href="<?= e($social['whatsapp']) ?>" target="_blank" rel="noopener"><i class="lnr lnr-bubble"></i> WhatsApp</a>
    <?php endif; ?>
  </div>
</div>

<?php if ($errorDetails !== ''): ?>
<div class="as-card msg-error-card">
  <div class="as-card-head">
    <h2><i class="lnr lnr-warning"></i> What the server said</h2>
    <span class="as-badge red">last attempt</span>
  </div>
  <div class="as-card-body">
    <div class="msg-error-text"><?= e($errorDetails) ?></div>
    <p class="as-hint" style="margin:10px 0 0;">Fix the reason above, then send again. This is the last attempt only.</p>
  </div>
</div>
<?php endif; ?>

<div class="as-grid as-grid-3 msg-stats">
  <a class="as-stat" href="messaging.php?tab=sms">
    <span class="as-stat-icon tone-blue"><i class="lnr lnr-phone"></i></span>
    <div><div class="as-stat-value"><?= count($phoneContacts) ?></div><div class="as-stat-label">Phone contacts</div></div>
  </a>
  <a class="as-stat" href="messaging.php?tab=sms">
    <span class="as-stat-icon tone-gold"><i class="lnr lnr-bullhorn"></i></span>
    <div><div class="as-stat-value"><?= $totals['sent'] ?></div><div class="as-stat-label">SMS sent · 30 days</div></div>
  </a>
  <a class="as-stat" href="messaging.php">
    <span class="as-stat-icon <?= $totals['failed'] > 0 ? 'tone-amber' : 'tone-green' ?>"><i class="lnr lnr-checkmark-circle"></i></span>
    <div><div class="as-stat-value"><?= $totals['failed'] ?></div><div class="as-stat-label">Failed · 30 days</div></div>
  </a>
</div>

<div class="as-tabsnav msg-tabs">
  <a class="<?= $tab === 'overview' ? 'is-current' : '' ?>" href="messaging.php"><i class="lnr lnr-chart-bars"></i> Overview</a>
  <a class="<?= $tab === 'sms' ? 'is-current' : '' ?>" href="messaging.php?tab=sms"><i class="lnr lnr-phone"></i> SMS broadcast</a>
  <a class="<?= $tab === 'social' ? 'is-current' : '' ?>" href="messaging.php?tab=social"><i class="lnr lnr-bubble"></i> Social</a>
</div>

<?php if ($tab === 'overview'): ?>
<div class="as-grid as-grid-2">
  <div class="as-card msg-channel">
    <div class="as-card-body">
      <div class="msg-channel-top">
        <span class="msg-icon tone-blue"><i class="lnr lnr-phone"></i></span>
        <span class="as-badge <?= $smsReady ? 'green' : 'amber' ?>"><?= $smsReady ? 'Ready' : 'Setup needed' ?></span>
      </div>
      <h3>SMS broadcast</h3>
      <p>Send one short message to the phone numbers people already left with the church.</p>
      <div class="msg-channel-meta">
        <span><strong><?= count($phoneContacts) ?></strong> phone contacts</span>
        <span><strong><?= $totals['campaigns'] ?></strong> sends / 30 days</span>
      </div>
      <a class="as-btn as-btn-primary" href="messaging.php?tab=sms"><i class="lnr lnr-bullhorn"></i> Open SMS broadcast</a>
    </div>
  </div>

  <div class="as-card msg-channel">
    <div class="as-card-body">
      <div class="msg-channel-top">
        <span class="msg-icon tone-gold"><i class="lnr lnr-bubble"></i></span>
        <span class="as-badge blue">Social</span>
      </div>
      <h3>WhatsApp &amp; Facebook</h3>
      <p>Keep the church's social pages one tap away, and share a notice straight to WhatsApp.</p>
      <div class="msg-channel-meta">
        <span><strong><?= $social['whatsapp'] !== '' ? 'Set' : 'Not set' ?></strong> WhatsApp line</span>
        <span><strong><?= $social['facebook'] !== '' ? 'Set' : 'Not set' ?></strong> Facebook page</span>
      </div>
      <a class="as-btn as-btn-primary" href="messaging.php?tab=social"><i class="lnr lnr-share"></i> Open social links</a>
    </div>
  </div>
</div>

<div class="as-card msg-history">
  <div class="as-card-head">
    <h2><i class="lnr lnr-history"></i> Recent SMS sends</h2>
  </div>
  <div class="as-card-body">
    <?php if (!$recent): ?>
      <div class="as-empty"><i class="lnr lnr-bullhorn"></i>No SMS broadcasts yet. The first send will appear here.</div>
    <?php else: ?>
    <div class="table-responsive">
      <table class="table msg-table">
        <thead><tr><th>When</th><th>Audience</th><th>Message</th><th>Delivered</th><th>Failed</th><th>Sent by</th></tr></thead>
        <tbody>
        <?php foreach ($recent as $row): ?>
          <?php
          $when = trim((string) ($row['sent_at'] ?? ''));
          $whenLabel = $when !== '' ? date('j M, H:i', strtotime($when)) : '—';
          $label = $audiences[$row['audience']]['label'] ?? ucfirst((string) ($row['audience'] ?? ''));
          $preview = trim((string) ($row['message'] ?? ''));
          $preview = mb_substr(preg_replace('/\s+/', ' ', $preview), 0, 70);
          ?>
          <tr>
            <td><?= e($whenLabel) ?></td>
            <td><?= e($label) ?></td>
            <td><?= e($preview !== '' ? $preview : '—') ?></td>
            <td><strong><?= (int) ($row['sent_count'] ?? 0) ?></strong></td>
            <td><?= (int) ($row['failed_count'] ?? 0) > 0 ? '<span class="msg-bad">' . (int) $row['failed_count'] . '</span>' : '0' ?></td>
            <td><?= e((string) ($row['sent_by'] ?? '—')) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<?php if ($tab === 'sms'): ?>
<div class="msg-split">
  <div class="as-card">
    <div class="as-card-head">
      <h2><i class="lnr lnr-bullhorn"></i> Send an SMS</h2>
      <span class="as-badge <?= $smsReady ? 'green' : 'amber' ?>"><?= $smsReady ? 'Gateway ready' : 'Not connected' ?></span>
    </div>
    <div class="as-card-body">
      <?php if (!$smsReady): ?>
      <div class="msg-notice amber"><i class="lnr lnr-warning"></i><div><strong>SMS is not connected yet.</strong> Save the gateway details in the panel beside this form, then come back and send.</div></div>
      <?php endif; ?>
      <form method="post" action="send-messaging.php" id="msg-sms-form">
        <?= csrf_field() ?>
        <?= send_once_field('messaging:sms') ?>
        <input type="hidden" name="channel" value="sms">
        <div class="form-group">
          <label class="as-label" for="msg-audience">Who should receive it?</label>
          <select class="as-input" id="msg-audience" name="audience">
            <?php foreach ($smsAudienceCounts as $slug => $count): ?>
            <option value="<?= e($slug) ?>" data-count="<?= (int) $count ?>" data-hint="<?= e($audiences[$slug]['hint']) ?>" <?= $slug === $smsDefaultAudience ? 'selected' : '' ?>>
              <?= e($audiences[$slug]['label']) ?> — <?= (int) $count ?> number<?= $count === 1 ? '' : 's' ?>
            </option>
            <?php endforeach; ?>
          </select>
          <span class="as-hint" id="msg-audience-hint"><?= e($audiences[$smsDefaultAudience]['hint'] ?? '') ?></span>
        </div>
        <div class="form-group">
          <label class="as-label" for="msg-text">Message</label>
          <textarea class="as-input" id="msg-text" name="message" rows="6" maxlength="480" required placeholder="e.g. Reminder: Sunday service starts at 9:00 AM. Bring a friend — Grace Fellowship."></textarea>
          <div class="msg-count"><span id="msg-chars">0</span>/480 characters · about <span id="msg-segments">1</span> SMS per person</div>
          <span class="as-hint">Keep it short and sign the church name. One SMS is 160 characters; this form allows up to three.</span>
        </div>
        <div class="msg-recipient-line">
          <span><i class="lnr lnr-users"></i> Sending to <strong id="msg-recipient-count"><?= (int) ($smsAudienceCounts[$smsDefaultAudience] ?? 0) ?></strong> phone number<span id="msg-recipient-s"><?= (int) ($smsAudienceCounts[$smsDefaultAudience] ?? 0) === 1 ? '' : 's' ?></span>.</span>
        </div>
        <label class="msg-check">
          <input type="checkbox" name="confirm" id="msg-confirm" value="1" required <?= $smsReady ? '' : 'disabled' ?>>
          <span>I am sending only to people who expect to hear from the church, and I have checked the message.</span>
        </label>
        <button type="submit" class="as-btn as-btn-primary" id="msg-send" data-blocked="<?= $smsReady ? '0' : '1' ?>" disabled>
          <i class="lnr lnr-lock"></i> Send SMS
        </button>
      </form>
    </div>
  </div>

  <div class="as-card">
    <div class="as-card-head">
      <h2><i class="lnr lnr-cog"></i> SMS gateway</h2>
      <?php if ($smsKeySaved): ?><span class="as-badge green">Key saved</span><?php endif; ?>
    </div>
    <div class="as-card-body">
      <p class="as-hint" style="margin:0 0 14px;">These details come from the church's <strong>Africa's Talking</strong> account. The API key is stored securely and is never shown again.</p>
      <?php if ($canMessagingSettings): ?>
      <form method="post" action="save-messaging-settings.php">
        <?= csrf_field() ?>
        <input type="hidden" name="return" value="sms">
        <div class="form-group">
          <label class="as-label" for="sms-username">Username</label>
          <input class="as-input" id="sms-username" type="text" name="sms_username" maxlength="100" value="<?= e($sms['username']) ?>" autocomplete="off" placeholder="e.g. gracefellowship">
          <span class="as-hint">The Africa's Talking application username. Use <strong>sandbox</strong> only while testing.</span>
        </div>
        <div class="form-group">
          <label class="as-label" for="sms-sender-id">Sender ID or short code</label>
          <input class="as-input" id="sms-sender-id" type="text" name="sms_sender_id" maxlength="50" value="<?= e($sms['sender']) ?>" autocomplete="off" placeholder="e.g. GRACE">
          <span class="as-hint">The registered name or short code shown on the phone.</span>
        </div>
        <div class="form-group">
          <label class="as-label" for="sms-api-key">API key</label>
          <input class="as-input" id="sms-api-key" type="password" name="sms_api_key" maxlength="255" value="" autocomplete="new-password" placeholder="<?= $smsKeySaved ? 'Saved — type a new key to replace it' : 'Paste the API key' ?>">
          <?php if ($smsKeySaved): ?>
          <label class="msg-check" style="margin-top:8px;"><input type="checkbox" name="sms_api_key_clear" value="1"> <span>Remove the saved key</span></label>
          <?php endif; ?>
        </div>
        <button type="submit" class="as-btn as-btn-primary"><i class="lnr lnr-checkmark-circle"></i> Save SMS settings</button>
      </form>
      <?php else: ?>
      <p class="as-hint" style="margin:0;">A church administrator manages these gateway details. You can send an SMS once the gateway is connected.</p>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if ($tab === 'social'): ?>
<div class="msg-split">
  <div class="as-card">
    <div class="as-card-head">
      <h2><i class="lnr lnr-bubble"></i> Church social pages</h2>
      <span class="as-badge blue">WhatsApp · Facebook</span>
    </div>
    <div class="as-card-body">
      <div class="msg-social">
        <div class="msg-social-card">
          <span class="msg-icon tone-green"><i class="lnr lnr-bubble"></i></span>
          <div>
            <h3>WhatsApp</h3>
            <?php if ($social['whatsapp'] !== ''): ?>
              <p><?= e((string) ($settings['whatsapp_number'] ?? '')) ?></p>
              <a class="as-btn as-btn-primary as-btn-sm" href="<?= e($social['whatsapp']) ?>" target="_blank" rel="noopener"><i class="lnr lnr-exit-up"></i> Open WhatsApp</a>
            <?php else: ?>
              <p>Add the church WhatsApp number below to make a one-tap chat link.</p>
            <?php endif; ?>
          </div>
        </div>
        <div class="msg-social-card">
          <span class="msg-icon tone-blue"><i class="lnr lnr-facebook"></i></span>
          <div>
            <h3>Facebook</h3>
            <?php if ($social['facebook'] !== ''): ?>
              <a class="as-btn as-btn-primary as-btn-sm" href="<?= e($social['facebook']) ?>" target="_blank" rel="noopener"><i class="lnr lnr-exit-up"></i> Open Facebook page</a>
            <?php else: ?>
              <p>Add the church Facebook page address below so the office can open it quickly.</p>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <?php if ($canMessagingSettings): ?>
      <form method="post" action="save-messaging-settings.php" style="margin-top:20px;">
        <?= csrf_field() ?>
        <input type="hidden" name="return" value="social">
        <div class="form-group">
          <label class="as-label" for="whatsapp-number">WhatsApp number</label>
          <input class="as-input" id="whatsapp-number" type="tel" name="whatsapp_number" maxlength="50" value="<?= e($socialWhatsapp) ?>" placeholder="e.g. 0712 345 678">
          <span class="as-hint">A phone that receives WhatsApp messages for the church, not a personal number.</span>
        </div>
        <div class="form-group">
          <label class="as-label" for="facebook-page">Facebook page</label>
          <input class="as-input" id="facebook-page" type="text" name="facebook" maxlength="255" value="<?= e((string) ($settings['facebook'] ?? '')) ?>" placeholder="e.g. gracefellowship">
          <span class="as-hint">Use the page handle, or paste the full Facebook address.</span>
        </div>
        <div class="form-group">
          <label class="as-label" for="twitter-handle">Twitter handle</label>
          <input class="as-input" id="twitter-handle" type="text" name="twitter" maxlength="100" value="<?= e((string) ($settings['twitter'] ?? '')) ?>" placeholder="e.g. gfc_kenya">
          <span class="as-hint">Use the handle, or paste the full profile address.</span>
        </div>
        <div class="form-group">
          <label class="as-label" for="instagram-handle">Instagram handle</label>
          <input class="as-input" id="instagram-handle" type="text" name="status" maxlength="100" value="<?= e((string) ($settings['status'] ?? '')) ?>" placeholder="e.g. gfc_kenya">
          <span class="as-hint">Use the handle, or paste the full profile address.</span>
        </div>
        <button type="submit" class="as-btn as-btn-primary"><i class="lnr lnr-checkmark-circle"></i> Save social links</button>
      </form>
      <?php else: ?>
      <p class="as-hint" style="margin-top:18px;">A church administrator keeps the church WhatsApp and Facebook details up to date.</p>
      <?php endif; ?>
    </div>
  </div>

  <div class="as-card">
    <div class="as-card-head">
      <h2><i class="lnr lnr-share"></i> Share a notice</h2>
      <span class="as-badge grey">WhatsApp / Facebook</span>
    </div>
    <div class="as-card-body">
      <div class="form-group">
        <label class="as-label" for="social-text">Message to share</label>
        <textarea class="as-input" id="social-text" rows="6" maxlength="800" placeholder="e.g. Join us this Sunday at 9:00 AM for worship and the Word."></textarea>
      </div>
      <div class="msg-share-actions">
        <a class="as-btn as-btn-primary" id="social-whatsapp" href="https://wa.me/?text=<?= e(rawurlencode('Join us this Sunday at ' . ($siteUrl !== '' ? $siteUrl : 'Grace Fellowship Church.'))) ?>" target="_blank" rel="noopener"><i class="lnr lnr-bubble"></i> Share on WhatsApp</a>
        <a class="as-btn as-btn-light" id="social-facebook" href="https://www.facebook.com/sharer/sharer.php?u=<?= e(rawurlencode($siteUrl !== '' ? $siteUrl : 'https://gracefellowship.co.ke')) ?>" target="_blank" rel="noopener"><i class="lnr lnr-facebook"></i> Share page on Facebook</a>
      </div>
      <p class="as-hint" style="margin:14px 0 0;">WhatsApp shares the message above. Facebook shares the church website link, then you can add a note in the post.</p>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
(function () {
  var text = document.getElementById('msg-text');
  if (text) {
    var chars = document.getElementById('msg-chars');
    var segments = document.getElementById('msg-segments');
    function countText() {
      var value = text.value || '';
      var length = value.length;
      if (chars) chars.textContent = length;
      if (segments) segments.textContent = Math.max(1, Math.ceil(length / 160));
    }
    text.addEventListener('input', countText);
    countText();
  }

  var audience = document.getElementById('msg-audience');
  var recipientCount = document.getElementById('msg-recipient-count');
  var recipientPlural = document.getElementById('msg-recipient-s');
  var audienceHint = document.getElementById('msg-audience-hint');
  if (audience) {
    function updateRecipients() {
      var option = audience.options[audience.selectedIndex];
      var count = option ? parseInt(option.getAttribute('data-count') || '0', 10) : 0;
      if (recipientCount) recipientCount.textContent = count;
      if (recipientPlural) recipientPlural.textContent = count === 1 ? '' : 's';
      if (audienceHint) {
        audienceHint.textContent = option ? (option.getAttribute('data-hint') || '') : '';
      }
    }
    audience.addEventListener('change', updateRecipients);
  }

  function enableOnConfirm(boxId, buttonId) {
    var box = document.getElementById(boxId);
    var button = document.getElementById(buttonId);
    if (!box || !button) return;
    function sync() {
      button.disabled = !box.checked || button.getAttribute('data-blocked') === '1';
    }
    box.addEventListener('change', sync);
    sync();
  }
  enableOnConfirm('msg-confirm', 'msg-send');

  var socialText = document.getElementById('social-text');
  var whatsapp = document.getElementById('social-whatsapp');
  if (socialText && whatsapp) {
    function syncShare() {
      var message = (socialText.value || '').trim();
      whatsapp.href = 'https://wa.me/?text=' + encodeURIComponent(message || 'Join us at Grace Fellowship Church.');
    }
    socialText.addEventListener('input', syncShare);
    syncShare();
  }
})();
</script>

<?php include 'footer.php'; ?>
