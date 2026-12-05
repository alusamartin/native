<?php include "header.php"; ?>
<!-- //header-ends -->
<div id="page-wrapper" style="height:calc(100vh - 50px); overflow-y:auto;">
  <div class="graphs">
    <div class="xs">
      <div class="col-md-12">
        <div class="Compose-Message">
          <div class="panel panel-default" style="margin-bottom:0;">
            <div class="panel-heading" style="position:sticky; top:0; z-index:10; background:#fff;">
              Site Settings
            </div>
            <?php if(get("success")):?>
              <div>
                <?=App::message("success", "Settings saved successfully!")?>
              </div>
            <?php endif;?>
            <?php if(get("failed")):?>
              <div>
                <?=App::message("error", "Please correct the errors below.")?>
              </div>
            <?php endif;?>

            <?php
            $stmt = $db->prepare("SELECT * FROM settings WHERE id = 1");
            $stmt->execute();
            $settings = $stmt->fetch();
            if (!$settings) {
                // Create default settings row if not exists
                $db->prepare("INSERT IGNORE INTO settings (id) VALUES (1)")->execute();
                $stmt2 = $db->prepare("SELECT * FROM settings WHERE id = 1");
                $stmt2->execute();
                $settings = $stmt2->fetch();
            }
            // Ensure theme column exists
            try {
                $check = $db->query("SHOW COLUMNS FROM settings LIKE 'theme'");
                if (!$check->fetch()) {
                    $db->exec("ALTER TABLE settings ADD COLUMN theme VARCHAR(50) NOT NULL DEFAULT 'classic' AFTER target_date");
                    // Re-fetch with new column
                    $stmt3 = $db->prepare("SELECT * FROM settings WHERE id = 1");
                    $stmt3->execute();
                    $settings = $stmt3->fetch();
                }
            } catch (Exception $e) {
                // Column creation failed - continue without theme
            }
            ?>

            <div class="panel-body" style="max-height:calc(100vh - 160px); overflow-y:auto;">
              <form method="post" action="save-setting.php" class="form-horizontal">
                <?=csrf_field()?>

                <div class="form-group">
                  <label class="col-sm-3 control-label">Site Name</label>
                  <div class="col-sm-9">
                    <input type="text" name="site_name" class="form-control" value="<?=htmlspecialchars($settings['site_name'] ?? '')?>">
                  </div>
                </div>

                <div class="form-group">
                  <label class="col-sm-3 control-label">Site Title</label>
                  <div class="col-sm-9">
                    <input type="text" name="site_title" class="form-control" value="<?=htmlspecialchars($settings['site_title'] ?? '')?>">
                  </div>
                </div>

                <div class="form-group">
                  <label class="col-sm-3 control-label">Email</label>
                  <div class="col-sm-9">
                    <input type="email" name="email" class="form-control" value="<?=htmlspecialchars($settings['email'] ?? '')?>">
                  </div>
                </div>

                <div class="form-group">
                  <label class="col-sm-3 control-label">Website address</label>
                  <div class="col-sm-9">
                    <input type="url" name="site_url" class="form-control" value="<?=htmlspecialchars($settings['site_url'] ?? '')?>" placeholder="https://gracefellowship.or.ke">
                    <p class="help-block" style="margin:6px 0 0;">The public address visitors use. Newsletter emails build their unsubscribe links from this, so they stay correct when you send from localhost or behind a proxy. Leave blank to use the address in the browser.</p>
                  </div>
                </div>

                <div class="form-group">
                  <label class="col-sm-3 control-label">SMTP Host</label>
                  <div class="col-sm-9">
                    <input type="text" name="smtp_host" class="form-control" value="<?=htmlspecialchars($settings['smtp_host'] ?? '')?>" placeholder="smtp.gracefellowship.or.ke">
                    <p class="help-block" style="margin:6px 0 0;">Newsletters, confirmations and unsubscribe links are sent only through this SMTP server; PHP's <code>mail()</code> is not used. If this is blank, sending fails with a clear error. The Email above is the From address.</p>
                  </div>
                </div>

                <div class="form-group">
                  <label class="col-sm-3 control-label">SMTP Port</label>
                  <div class="col-sm-9">
                    <input type="number" name="smtp_port" class="form-control" min="1" max="65535" value="<?= (int) ($settings['smtp_port'] ?? 587) ?: 587 ?>">
                    <p class="help-block" style="margin:6px 0 0;">Usually 587 for STARTTLS or 465 for direct SSL.</p>
                  </div>
                </div>

                <div class="form-group">
                  <label class="col-sm-3 control-label">SMTP Encryption</label>
                  <div class="col-sm-9">
                    <?php $smtpSecure = strtolower((string) ($settings['smtp_secure'] ?? 'tls')); if (!in_array($smtpSecure, ['tls', 'ssl', ''], true)) { $smtpSecure = 'tls'; } ?>
                    <select name="smtp_secure" class="form-control">
                      <option value="tls" <?= $smtpSecure === 'tls' ? 'selected' : '' ?>>STARTTLS (usual on port 587)</option>
                      <option value="ssl" <?= $smtpSecure === 'ssl' ? 'selected' : '' ?>>SSL / TLS from the start (usual on port 465)</option>
                      <option value="" <?= $smtpSecure === '' ? 'selected' : '' ?>>None — plain SMTP, for a local relay only</option>
                    </select>
                  </div>
                </div>

                <div class="form-group">
                  <label class="col-sm-3 control-label">SMTP Username</label>
                  <div class="col-sm-9">
                    <input type="text" name="smtp_username" class="form-control" value="<?=htmlspecialchars($settings['smtp_username'] ?? '')?>" placeholder="office@gracefellowship.or.ke" autocomplete="off">
                    <p class="help-block" style="margin:6px 0 0;">Leave blank if the server needs no login.</p>
                  </div>
                </div>

                <?php $smtpPasswordSaved = trim((string) ($settings['smtp_password'] ?? '')) !== ''; ?>
                <div class="form-group">
                  <label class="col-sm-3 control-label">SMTP Password</label>
                  <div class="col-sm-9">
                    <input type="password" name="smtp_password" class="form-control" value="" autocomplete="new-password" placeholder="<?= $smtpPasswordSaved ? 'Saved — leave blank to keep it' : 'Not saved yet' ?>">
                    <p class="help-block" style="margin:6px 0 0;">Stored on the settings row and never shown again.<?= $smtpPasswordSaved ? ' Leave blank to keep it, or tick the box below to delete it for a server that needs no login.' : ' Leave blank if the server needs no login.' ?></p>
                    <?php if ($smtpPasswordSaved): ?>
                    <div class="checkbox" style="margin:0;">
                      <label><input type="checkbox" name="smtp_password_clear" value="1"> Remove the saved password</label>
                    </div>
                    <?php endif; ?>
                  </div>
                </div>

                <div class="form-group">
                  <label class="col-sm-3 control-label">Site Description</label>
                  <div class="col-sm-9">
                    <textarea name="site_desc" class="form-control" rows="2"><?=htmlspecialchars($settings['site_desc'] ?? '')?></textarea>
                  </div>
                </div>

                <div class="form-group">
                  <label class="col-sm-3 control-label">Site Keywords</label>
                  <div class="col-sm-9">
                    <input type="text" name="site_keyword" class="form-control" value="<?=htmlspecialchars($settings['site_keyword'] ?? '')?>">
                  </div>
                </div>

                <div class="form-group">
                  <label class="col-sm-3 control-label">Google Analytics Code</label>
                  <div class="col-sm-9">
                    <textarea name="google_code" class="form-control" rows="2"><?=htmlspecialchars($settings['google_code'] ?? '')?></textarea>
                  </div>
                </div>

                <hr class="hr-sep">

                <div class="form-group">
                  <label class="col-sm-3 control-label">Street Address</label>
                  <div class="col-sm-9">
                    <input type="text" name="street" class="form-control" value="<?=htmlspecialchars($settings['street'] ?? '')?>">
                  </div>
                </div>

                <div class="form-group">
                  <label class="col-sm-3 control-label">City</label>
                  <div class="col-sm-9">
                    <input type="text" name="city" class="form-control" value="<?=htmlspecialchars($settings['city'] ?? '')?>">
                  </div>
                </div>

                <div class="form-group">
                  <label class="col-sm-3 control-label">Country</label>
                  <div class="col-sm-9">
                    <input type="text" name="country" class="form-control" value="<?=htmlspecialchars($settings['country'] ?? '')?>">
                  </div>
                </div>

                <div class="form-group">
                  <label class="col-sm-3 control-label">Phone</label>
                  <div class="col-sm-9">
                    <input type="text" name="phone" class="form-control" value="<?=htmlspecialchars($settings['phone'] ?? '')?>">
                  </div>
                </div>

                <div class="form-group">
                  <label class="col-sm-3 control-label">Social Links</label>
                  <div class="col-sm-9">
                    <p class="help-block" style="margin:0;">Facebook, WhatsApp, Twitter and Instagram are managed together under Messaging → Social.</p>
                  </div>
                </div>

                <hr class="hr-sep">

                <div class="form-group">
                  <label class="col-sm-3 control-label">M-Pesa Till Number</label>
                  <div class="col-sm-9">
                    <input type="text" name="till_number" class="form-control" value="<?=htmlspecialchars($settings['till_number'] ?? '')?>">
                  </div>
                </div>

                <div class="form-group">
                  <label class="col-sm-3 control-label">M-Pesa Paybill</label>
                  <div class="col-sm-9">
                    <input type="text" name="paybill" class="form-control" value="<?=htmlspecialchars($settings['paybill'] ?? '')?>">
                  </div>
                </div>

                <div class="form-group">
                  <label class="col-sm-3 control-label">Paybill Account</label>
                  <div class="col-sm-9">
                    <input type="text" name="paybill_account" class="form-control" value="<?=htmlspecialchars($settings['paybill_account'] ?? '')?>">
                  </div>
                </div>

                <div class="form-group">
                  <label class="col-sm-3 control-label">Target Amount (KES)</label>
                  <div class="col-sm-9">
                    <input type="text" name="target_amount" class="form-control" value="<?=htmlspecialchars($settings['target_amount'] ?? '')?>">
                  </div>
                </div>

                <div class="form-group">
                  <label class="col-sm-3 control-label">Collected Amount (KES)</label>
                  <div class="col-sm-9">
                    <input type="text" name="collected_amount" class="form-control" value="<?=htmlspecialchars($settings['collected_amount'] ?? '')?>">
                  </div>
                </div>

                <div class="form-group">
                  <label class="col-sm-3 control-label">Target Date</label>
                  <div class="col-sm-9">
                    <input type="text" name="target_date" class="form-control" value="<?=htmlspecialchars($settings['target_date'] ?? '')?>">
                  </div>
                </div>

                <hr class="hr-sep">
                <h4>Live Stream &amp; Media</h4>

                <div class="form-group">
                  <label class="col-sm-3 control-label">Live Now</label>
                  <div class="col-sm-9">
                    <label style="font-weight:normal; display:block; margin-top:7px;">
                      <input type="checkbox" name="livestream_active" value="1" <?= !empty($settings['livestream_active']) ? 'checked' : '' ?>>
                      Switch on while you are streaming: Watch Live then shows the LIVE badge and autoplays the player.
                    </label>
                  </div>
                </div>

                <div class="form-group">
                  <label class="col-sm-3 control-label">YouTube Channel</label>
                  <div class="col-sm-9">
                    <input type="text" name="youtube_channel" class="form-control" value="<?=htmlspecialchars($settings['youtube_channel'] ?? '')?>" placeholder="@YourChannel or full URL">
                  </div>
                </div>

                <div class="form-group">
                  <label class="col-sm-3 control-label">Live Stream URL</label>
                  <div class="col-sm-9">
                    <input type="text" name="livestream_url" class="form-control" value="<?=htmlspecialchars($settings['livestream_url'] ?? '')?>" placeholder="YouTube live / watch URL">
                    <p class="help-block">Shown on the Watch Live page. Paste a YouTube live link (or the broadcast video id) for auto-embed. A channel address (/@name or /channel/UC…) only gets a link to its live page: YouTube no longer plays a live channel inside another website.</p>
                  </div>
                </div>

                <div class="form-group">
                  <label class="col-sm-3 control-label">Live Embed Code (optional)</label>
                  <div class="col-sm-9">
                    <textarea name="livestream_embed" class="form-control" rows="3" placeholder='<iframe ...></iframe>'><?=htmlspecialchars($settings['livestream_embed'] ?? '')?></textarea>
                    <p class="help-block">If set, this exact player is used on Watch Live (Facebook/YouTube/Vimeo iframe).</p>
                  </div>
                </div>

                <hr class="hr-sep">
                <h4>Podcast Feed</h4>

                <div class="form-group">
                  <label class="col-sm-3 control-label">Podcast Cover</label>
                  <div class="col-sm-9">
                    <input type="text" name="podcast_cover" class="form-control" value="<?=htmlspecialchars($settings['podcast_cover'] ?? '')?>" placeholder="podcast-cover.jpg">
                    <p class="help-block">Square JPG or PNG, 1400×1400 or larger, uploaded in the Media library — Apple Podcasts and Spotify require one. Leave empty to use the built-in cover.</p>
                  </div>
                </div>

                <div class="form-group">
                  <label class="col-sm-3 control-label">Feed Address</label>
                  <div class="col-sm-9">
                    <p class="form-control-static"><a href="../podcast.php" target="_blank" rel="noopener">podcast.php</a> — submit this address in Apple Podcasts Connect or Spotify for Podcasters. It lists every published sermon that has audio.</p>
                  </div>
                </div>

                <hr class="hr-sep">

                <div class="form-group">
                  <label class="col-sm-3 control-label">Site Theme</label>
                  <div class="col-sm-9">
                    <?php
                    $currentTheme = $settings['theme'] ?? 'classic';
                    $themes = [
                        'classic'  => ['label' => 'Classic',  'desc' => 'Warm, traditional, trustworthy. Deep navy + burgundy + gold. Georgia serif.', 'color' => '#1B3A5C', 'accent' => '#C4A265'],
                        'modern'   => ['label' => 'Modern',   'desc' => 'Clean, bold, contemporary. Deep teal + gold accent. System sans-serif.', 'color' => '#0D5C63', 'accent' => '#E8B84A'],
                        'elegant'  => ['label' => 'Elegant',  'desc' => 'Soft, refined, premium. Warm espresso + soft gold. Georgia serif.', 'color' => '#4A3F35', 'accent' => '#C9A96E'],
                        'vibrant'  => ['label' => 'Vibrant',  'desc' => 'Energetic, outreach. Deep teal + coral + amber. Bold sans-serif, rounded UI.', 'color' => '#0E7C7B', 'accent' => '#F26B4E'],
                        'minimal'  => ['label' => 'Minimal',  'desc' => 'Clean, airy, editorial. Light grey + deep indigo + sharp blue. System sans-serif.', 'color' => '#1A2740', 'accent' => '#2B6CB0'],
                    ];
                    ?>
                    <div class="row">
                      <?php foreach ($themes as $key => $theme): ?>
                      <div class="col-md-4 col-sm-6" style="margin-bottom:15px;">
                        <label class="theme-card" data-theme="<?= $key ?>" style="display:block; border:2px solid <?= ($currentTheme === $key) ? $theme['accent'] : '#ddd' ?>; border-radius:8px; padding:12px; cursor:pointer; position:relative; background:<?= ($currentTheme === $key) ? '#f9f9f9' : '#fff' ?>;">
                          <input type="radio" name="theme" value="<?= $key ?>" <?= ($currentTheme === $key) ? 'checked' : '' ?> onchange="selectTheme(this.value)" style="position:absolute; opacity:0; width:0; height:0;">
                          <div style="height:8px; border-radius:4px 4px 0 0; margin:-12px -12px 10px -12px; background:linear-gradient(135deg, <?= $theme['color'] ?>, <?= $theme['accent'] ?>);"></div>
                          <strong style="color:<?= $theme['color'] ?>;"><?= $theme['label'] ?></strong>
                          <?php if ($currentTheme === $key): ?>
                            <span class="active-badge" style="position:absolute; top:8px; right:8px; background:<?= $theme['accent'] ?>; color:#fff; font-size:10px; padding:2px 8px; border-radius:10px; font-weight:700;">ACTIVE</span>
                          <?php endif; ?>
                          <p style="font-size:12px; color:#666; margin:6px 0 0 0; line-height:1.4;"><?= $theme['desc'] ?></p>
                        </label>
                      </div>
                      <?php endforeach; ?>
                    </div>
                    <script>
                    function selectTheme(theme) {
                      var colors = {
                        classic: {color:'#1B3A5C', accent:'#C4A265'},
                        modern:  {color:'#0D5C63', accent:'#E8B84A'},
                        elegant: {color:'#4A3F35', accent:'#C9A96E'},
                        vibrant: {color:'#0E7C7B', accent:'#F26B4E'},
                        minimal: {color:'#1A2740', accent:'#2B6CB0'}
                      };
                      document.querySelectorAll('.theme-card').forEach(function(card) {
                        var t = card.getAttribute('data-theme');
                        var c = colors[t];
                        card.style.borderColor = (t === theme) ? c.accent : '#ddd';
                        card.style.background = (t === theme) ? '#f9f9f9' : '#fff';
                        var badge = card.querySelector('.active-badge');
                        if (badge) badge.remove();
                        if (t === theme) {
                          var span = document.createElement('span');
                          span.className = 'active-badge';
                          span.style.cssText = 'position:absolute;top:8px;right:8px;background:'+c.accent+';color:#fff;font-size:10px;padding:2px 8px;border-radius:10px;font-weight:700;';
                          span.textContent = 'ACTIVE';
                          card.appendChild(span);
                        }
                      });
                    }
                    </script>
                  </div>
                </div>

                <hr>
                <div class="form-group">
                  <div class="col-sm-offset-3 col-sm-9">
                    <input type="submit" value="Save All Settings" class="btn btn-primary btn-lg">
                  </div>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
      <div class="clearfix"></div>
    </div>
  </div>
  <?php include "footer.php"; ?>
