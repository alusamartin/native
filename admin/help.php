<?php
$asPageTitle = 'Help & guide';
$asPageIntro = 'A five-minute guide to keeping the website up to date. Nothing here can break the site — and every change can be edited again.';
include "header.php";
?>
<div class="graphs">

  <div class="as-card">
    <div class="as-card-head"><h2><i class="lnr lnr-question-circle"></i> The five things you will do most</h2></div>
    <div class="as-card-body">
      <div class="as-check">
        <div class="as-check-icon ok">1</div>
        <div>
          <strong>Change the home page words</strong>
          <p>Open <a href="site-content.php">Website content</a>. Everything on the home page is grouped: the big banner, service times, the welcome note, the three value cards, the watch-online band and the footer. The <strong>Pages</strong> row covers every other public page — its banner title, small label, background photo and intro text. Edit, then press <em>Save changes</em>.</p>
        </div>
      </div>
      <div class="as-check">
        <div class="as-check-icon ok">2</div>
        <div>
          <strong>Post news</strong>
          <p><a href="compose-news.php">Write news</a> &rarr; add a title, the story, and one photo. It appears on the home page and the News page immediately. Use <a href="all-news.php">All news</a> to edit or remove it later.</p>
        </div>
      </div>
      <div class="as-check">
        <div class="as-check-icon ok">3</div>
        <div>
          <strong>Add an event</strong>
          <p><a href="add-event.php">New event</a> &rarr; title, date, time and venue. Events show on the home page, the Events page and the detail page visitors can share.</p>
        </div>
      </div>
      <div class="as-check">
        <div class="as-check-icon ok">4</div>
        <div>
          <strong>Add photos</strong>
          <p>Upload once in the <a href="media.php">Media library</a>, then use <a href="add-photo.php">Add photo</a> for the public gallery. Press <em>Copy name</em> in the library to reuse an image in news or sermons.</p>
        </div>
      </div>
      <div class="as-check">
        <div class="as-check-icon ok">5</div>
        <div>
          <strong>Keep contact details current</strong>
          <p><a href="settings.php">Site settings</a> holds the church name, phone, email, address, social links, M-Pesa details and the live-stream link. These appear across the whole site.</p>
        </div>
      </div>
    </div>
  </div>

  <div class="as-grid as-grid-2">
    <div class="as-card">
      <div class="as-card-head"><h3><i class="lnr lnr-thumbs-up"></i> Good habits</h3></div>
      <div class="as-card-body">
        <ul class="as-list">
          <li><div class="as-list-main"><strong>Write for a first-time visitor</strong><span>Short sentences. Say what happens, when, and where.</span></div></li>
          <li><div class="as-list-main"><strong>One good photo beats five blurry ones</strong><span>Use landscape images around 1600px wide.</span></div></li>
          <li><div class="as-list-main"><strong>Press Save, then check the site</strong><span>Every page has a “View website” link in the menu.</span></div></li>
          <li><div class="as-list-main"><strong>Clearing a field is safe</strong><span>The original wording comes back instead of a blank space.</span></div></li>
          <li><div class="as-list-main"><strong>One name per series</strong><span>A typo splits a series in two. Fix or combine the names once on Series &amp; archive.</span></div><div class="as-list-side"><a href="series.php" class="as-btn as-btn-light as-btn-sm">Open</a></div></li>
        </ul>
      </div>
    </div>

    <div class="as-card">
      <div class="as-card-head"><h3><i class="lnr lnr-lock"></i> If something looks wrong</h3></div>
      <div class="as-card-body">
        <ul class="as-list">
          <li><div class="as-list-main"><strong>An image is missing</strong><span>It may have been deleted. Upload it again in the Media library.</span></div><div class="as-list-side"><a href="media.php" class="as-btn as-btn-light as-btn-sm">Open</a></div></li>
          <li><div class="as-list-main"><strong>“Session expired”</strong><span>You were signed out. Sign in again and re-save.</span></div><div class="as-list-side"><a href="sign-in.php" class="as-btn as-btn-light as-btn-sm">Sign in</a></div></li>
          <li><div class="as-list-main"><strong>A change is not showing</strong><span>Refresh the public page with Ctrl+F5 to clear the browser cache.</span></div><div class="as-list-side"><a href="../index.php" target="_blank" rel="noopener" class="as-btn as-btn-light as-btn-sm">View site</a></div></li>
        </ul>
      </div>
    </div>
  </div>

  <div class="as-card">
    <div class="as-card-head"><h3><i class="lnr lnr-list"></i> Who can do what</h3></div>
    <div class="as-card-body">
      <p style="color:#667085;font-size:13px;line-height:1.7;margin:0 0 12px;">
        Every account signs in with one role. The role decides the menu this person sees and which screens the
        system will open — a screen outside their role is refused even if they type its address. Rights take
        effect as soon as they are saved.
      </p>
      <div class="table-responsive">
        <table class="table" style="font-size:13px;margin-bottom:14px;">
          <thead>
            <tr><th>Role</th><th>What it is for</th><th>People</th></tr>
          </thead>
          <tbody>
            <?php
            try {
                $helpRoles = $db->query(
                    "SELECT r.*, (SELECT COUNT(*) FROM table_admin a WHERE a.role_id = r.id) AS people
                     FROM roles r ORDER BY r.is_system DESC, r.name ASC"
                )->fetchAll(PDO::FETCH_ASSOC);
            } catch (Exception $e) {
                $helpRoles = [];
            }
            ?>
            <?php if (!$helpRoles): ?>
              <tr><td colspan="3" class="text-muted">No roles yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($helpRoles as $helpRole): ?>
              <tr>
                <td><strong><?= e($helpRole['name']) ?></strong></td>
                <td style="color:#667085;"><?= e($helpRole['description']) ?></td>
                <td><?= (int) $helpRole['people'] ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <?php if (admin_can('users.manage')): ?>
          <a href="adminlist.php" class="as-btn as-btn-light"><i class="lnr lnr-users"></i> Manage admin accounts</a>
        <?php endif; ?>
        <?php if (admin_can('roles.manage')): ?>
          <a href="roles.php" class="as-btn as-btn-light"><i class="lnr lnr-lock"></i> Roles &amp; rights</a>
        <?php endif; ?>
      </div>
    </div>
  </div>

</div>
<?php include "footer.php"; ?>
