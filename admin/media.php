<?php
/**
 * Media Library — upload photos once, then use them anywhere.
 */
$asPageTitle = 'Media library';
include_once "../includes/church-functions.php"; // sermon media columns on a fresh install
$asPageIntro = 'Every image you upload is stored in one place. Upload here, then use the copy button to paste the file name into a news story, sermon or gallery item. Sermon audio and video files kept on this server are listed below with their size, a play link and the message that uses them.';
include "header.php";

$uploadDir = realpath(__DIR__ . '/../uploads');
if ($uploadDir === false) {
    @mkdir(__DIR__ . '/../uploads', 0775, true);
    $uploadDir = realpath(__DIR__ . '/../uploads');
}

$allowedExt  = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
$allowedMime = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

/** Redirect back to the library with a one-time message. */
function media_flash($type, $message)
{
    $_SESSION['as_flash'] = ['type' => $type, 'message' => $message];
    header("location: media.php");
    exit;
}

/** Why one uploaded file is not acceptable, or '' when it is fine. */
function media_problem(array $file, $ext, array $allowedExt, array $allowedMime)
{
    if (!in_array($ext, $allowedExt, true)) {
        return 'is not a supported image';
    }
    if (($file['size'] ?? 0) > 10 * 1024 * 1024) {
        return 'is larger than 10 MB';
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    return in_array($mime, $allowedMime, true) ? '' : 'is not a valid image file';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        media_flash('error', 'Your session expired. Please try again.');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'upload' && $uploadDir) {
        $uploaded = 0;
        $errors   = [];

        $files = $_FILES['images'] ?? null;
        if ($files && is_array($files['name'])) {
            foreach ($files['name'] as $i => $original) {
                if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    continue;
                }
                $original = (string) $original;
                $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
                $problem = media_problem([
                    'size'     => $files['size'][$i] ?? 0,
                    'tmp_name' => $files['tmp_name'][$i],
                ], $ext, $allowedExt, $allowedMime);
                if ($problem !== '') {
                    $errors[] = $original . ' ' . $problem . '.';
                    continue;
                }
                $newName = 'efac_' . bin2hex(random_bytes(8)) . '.' . $ext;
                if (move_uploaded_file($files['tmp_name'][$i], $uploadDir . DIRECTORY_SEPARATOR . $newName)) {
                    $uploaded++;
                } else {
                    $errors[] = 'Could not save ' . $original . '.';
                }
            }
        }

        if ($uploaded > 0) {
            $message = $uploaded . ' image' . ($uploaded === 1 ? '' : 's') . ' uploaded. Copy a file name below to use it on the website.';
            if ($errors) {
                $message .= ' Skipped: ' . implode(' ', $errors);
            }
            media_flash('success', $message);
        }
        media_flash('error', $errors ? implode(' ', $errors) : 'Please choose at least one image before uploading.');
    }

    if ($action === 'delete' && $uploadDir) {
        $name = basename((string) ($_POST['name'] ?? ''));
        $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $path = $uploadDir . DIRECTORY_SEPARATOR . $name;
        $real = realpath($path);
        if ($name !== '' && in_array($ext, $allowedExt, true) && $real && strpos($real, $uploadDir) === 0) {
            @unlink($real);
            media_flash('success', 'Image deleted. Any page still using it will show a placeholder instead.');
        }
        media_flash('error', 'That file could not be found.');
    }
}

$search = trim((string) get('q'));
$images = [];
if ($uploadDir) {
    foreach (scandir($uploadDir) ?: [] as $file) {
        if ($file === '.' || $file === '..' || $file[0] === '.') {
            continue;
        }
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExt, true)) {
            continue;
        }
        if (strpos($file, 'sermon_poster_') === 0) {
            continue; // video poster frames belong to their sermon, not the image library
        }
        if ($search !== '' && stripos($file, $search) === false) {
            continue;
        }
        $images[] = [
            'name' => $file,
            'size' => @filesize($uploadDir . DIRECTORY_SEPARATOR . $file) ?: 0,
            'time' => @filemtime($uploadDir . DIRECTORY_SEPARATOR . $file) ?: 0,
        ];
    }
    usort($images, function ($a, $b) {
        return $b['time'] <=> $a['time'];
    });
}
$imageCount = count($images);
$totalSize  = array_sum(array_column($images, 'size'));

// --- Sermon audio/video files on disk, and the rows that still use them ---
$mediaExt = ['mp4', 'm4v', 'webm', 'ogv', 'mp3', 'm4a', 'wav', 'ogg', 'aac'];
$videoExt = ['mp4', 'm4v', 'webm', 'ogv'];
$usage = [];
try {
    foreach ($db->query("SELECT id, title, video_file, audio_file FROM sermons")->fetchAll(PDO::FETCH_ASSOC) as $row) {
        foreach ([$row['video_file'] ?? '', $row['audio_file'] ?? ''] as $file) {
            $file = basename(trim((string) $file));
            if ($file !== '') {
                $usage[$file] = ['id' => (int) $row['id'], 'title' => (string) $row['title']];
            }
        }
    }
} catch (Exception $e) {
    $usage = [];
}
$sermonFiles = [];
if ($uploadDir) {
    foreach (scandir($uploadDir) ?: [] as $file) {
        if ($file === '.' || $file === '..' || $file[0] === '.') {
            continue;
        }
        $path = $uploadDir . DIRECTORY_SEPARATOR . $file;
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (!is_file($path) || !in_array($ext, $mediaExt, true)) {
            continue;
        }
        if ($search !== '' && stripos($file, $search) === false) {
            continue;
        }
        $sermonFiles[] = [
            'name'   => $file,
            'size'   => @filesize($path) ?: 0,
            'time'   => @filemtime($path) ?: 0,
            'video'  => in_array($ext, $videoExt, true),
            'sermon' => $usage[$file] ?? null,
        ];
    }
    usort($sermonFiles, function ($a, $b) {
        return $b['time'] <=> $a['time'];
    });
}
$sermonCount = count($sermonFiles);
$sermonSize  = array_sum(array_column($sermonFiles, 'size'));
$orphanCount = count(array_filter($sermonFiles, function ($f) { return $f['sermon'] === null; }));
?>
<div class="graphs">

  <div class="as-card">
    <div class="as-card-head">
      <h2><i class="lnr lnr-upload"></i> Upload images</h2>
      <span class="as-badge grey"><?php echo $imageCount; ?> file<?php echo $imageCount === 1 ? '' : 's'; ?> · <?php echo number_format($totalSize / 1048576, 1); ?> MB</span>
    </div>
    <div class="as-card-body">
      <form method="post" action="media.php" enctype="multipart/form-data" id="mediaUploadForm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="upload">
        <div class="as-drop" id="dropZone">
          <i class="lnr lnr-picture"></i>
          <strong>Drag photos here, or choose them from your computer</strong>
          <p>JPG, PNG, GIF or WebP · up to 10 MB each · you can select several at once.</p>
          <label class="as-btn as-btn-gold" for="mediaFiles"><i class="lnr lnr-upload"></i> Choose photos</label>
          <span class="as-drop-name" id="mediaChosen">No photos chosen yet</span>
          <input type="file" name="images[]" id="mediaFiles" class="as-visually-hidden" accept="image/jpeg,image/png,image/gif,image/webp" multiple>
        </div>
        <div style="margin-top:14px;">
          <button type="submit" class="as-btn as-btn-primary"><i class="lnr lnr-upload"></i> Upload selected images</button>
        </div>
      </form>
    </div>
  </div>

  <div class="as-card">
    <div class="as-card-head">
      <h2><i class="lnr lnr-picture"></i> Library</h2>
      <form method="get" style="display:flex;gap:8px;">
        <input type="text" name="q" class="as-input" style="width:220px;padding:7px 10px;font-size:12.5px;" placeholder="Search file names" value="<?php echo e($search); ?>">
        <button type="submit" class="as-btn as-btn-light as-btn-sm">Search</button>
      </form>
    </div>
    <div class="as-card-body">
      <?php if (!$images): ?>
        <div class="as-empty"><i class="lnr lnr-picture"></i>No images yet. Upload your first photo above.</div>
      <?php else: ?>
        <div class="as-media-grid">
          <?php foreach ($images as $img):
              $url = '../uploads/' . rawurlencode($img['name']);
          ?>
          <div class="as-media-card">
            <a href="<?php echo e($url); ?>" target="_blank" rel="noopener">
              <img src="<?php echo e($url); ?>" alt="<?php echo e($img['name']); ?>" loading="lazy">
            </a>
            <div class="as-media-meta">
              <?php echo e($img['name']); ?><br>
              <?php echo number_format($img['size'] / 1024, 0); ?> KB · <?php echo e(date('j M Y', $img['time'])); ?>
            </div>
            <div class="as-media-actions">
              <button type="button" class="as-btn as-btn-light as-btn-sm as-copy" data-path="uploads/<?php echo e($img['name']); ?>"><i class="lnr lnr-link"></i> Copy name</button>
              <form method="post" action="media.php" style="display:inline;" onsubmit="return confirm('Delete this image permanently?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="name" value="<?php echo e($img['name']); ?>">
                <button type="submit" class="as-btn as-btn-danger as-btn-sm" title="Delete"><i class="lnr lnr-trash"></i></button>
              </form>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="as-card">
    <div class="as-card-head">
      <h2><i class="lnr lnr-volume"></i> Sermon audio &amp; video</h2>
      <span class="as-badge grey">
        <?php echo $sermonCount; ?> file<?php echo $sermonCount === 1 ? '' : 's'; ?> ·
        <?php echo number_format($sermonSize / 1048576, 1); ?> MB<?php
        if ($orphanCount > 0) {
            echo ' · ' . $orphanCount . ' orphaned';
        }
        ?>
      </span>
    </div>
    <div class="as-card-body">
      <?php if (!$sermonFiles): ?>
        <div class="as-empty"><i class="lnr lnr-volume"></i>No sermon audio or video files on the server yet. Add one on the sermon form.</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-striped">
            <thead>
              <tr><th>File</th><th>Kind</th><th>Size</th><th>Uploaded</th><th>Used by</th><th>Play</th></tr>
            </thead>
            <tbody>
              <?php foreach ($sermonFiles as $f):
                  $bytes = (int) $f['size'];
                  $sizeText = $bytes >= 1048576
                      ? number_format($bytes / 1048576, 1) . ' MB'
                      : number_format($bytes / 1024, 0) . ' KB';
              ?>
              <tr>
                <td><?php echo e($f['name']); ?></td>
                <td><?php echo $f['video'] ? '<span class="label label-primary">Video</span>' : '<span class="label label-info">Audio</span>'; ?></td>
                <td><?php echo e($sizeText); ?></td>
                <td><?php echo e($f['time'] ? date('j M Y', $f['time']) : '—'); ?></td>
                <td>
                  <?php if ($f['sermon']): ?>
                    <a href="edit-sermon.php?id=<?php echo (int) $f['sermon']['id']; ?>">#<?php echo (int) $f['sermon']['id']; ?> <?php echo e($f['sermon']['title']); ?></a>
                  <?php else: ?>
                    <span class="label label-warning" title="No sermon uses this file. It was left behind by a deleted sermon or a restored database.">Orphaned</span>
                  <?php endif; ?>
                </td>
                <td><a href="<?php echo e('../uploads/' . rawurlencode($f['name'])); ?>" target="_blank" rel="noopener" class="btn btn-default btn-xs"><i class="fa fa-play"></i> Play</a></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php if ($orphanCount > 0): ?>
          <p class="help-block" style="margin:10px 0 0;">Orphaned files belong to no sermon row, usually a message deleted outside the panel or an old database restore. Check the date and the play link before removing them from <code>uploads/</code>.</p>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>

</div>
<script>
(function () {
  var zone = document.getElementById('dropZone');
  var input = document.getElementById('mediaFiles');
  var chosen = document.getElementById('mediaChosen');
  if (input && chosen) {
    input.addEventListener('change', function () {
      var n = input.files ? input.files.length : 0;
      chosen.textContent = n ? n + ' photo' + (n === 1 ? '' : 's') + ' chosen' : 'No photos chosen yet';
    });
  }
  if (zone && input) {
    ['dragenter', 'dragover'].forEach(function (evt) {
      zone.addEventListener(evt, function (e) {
        e.preventDefault();
        zone.classList.add('is-hot');
      });
    });
    ['dragleave', 'drop'].forEach(function (evt) {
      zone.addEventListener(evt, function (e) {
        e.preventDefault();
        zone.classList.remove('is-hot');
      });
    });
    zone.addEventListener('drop', function (e) {
      if (e.dataTransfer && e.dataTransfer.files.length) {
        input.files = e.dataTransfer.files;
      }
    });
  }

  document.querySelectorAll('.as-copy').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var text = btn.getAttribute('data-path');
      var done = function () {
        var original = btn.innerHTML;
        btn.innerHTML = '<i class="lnr lnr-checkmark-circle"></i> Copied';
        setTimeout(function () { btn.innerHTML = original; }, 1600);
      };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(done).catch(function () { window.prompt('Copy this file name:', text); });
      } else {
        window.prompt('Copy this file name:', text);
      }
    });
  });
})();
</script>
<?php include "footer.php"; ?>
