<?php include "header.php"; ?>
<?php include "../includes/church-functions.php"; ?>
<div id="page-wrapper">
  <div class="graphs">
    <h3 class="blank1">Event RSVPs</h3>
    <div class="xs">
      <?php if(get("success")):?><div><?=App::message("success", "Updated.")?></div><?php endif;?>
      <?php
      $eid = (int)($_GET['event_id'] ?? 0);
      try { $events = $db->query("SELECT id,title FROM events ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC); }
      catch (Exception $e) { $events = []; }
      ?>
      <form method="get" class="form-inline" style="margin-bottom:15px;">
        <select name="event_id" class="form-control" onchange="this.form.submit()">
          <option value="0">All events</option>
          <?php foreach ($events as $ev): ?>
          <option value="<?= (int)$ev['id'] ?>" <?= $eid===(int)$ev['id']?'selected':'' ?>><?= e(mb_substr($ev['title'],0,60)) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if ($eid): ?><a href="manage-event-rsvps.php" class="btn btn-default btn-sm">Clear</a><?php endif; ?>
      </form>
      <div class="table-responsive">
        <table class="table table-striped">
          <thead><tr><th>#</th><th>Event</th><th>Name</th><th>Contact</th><th>Guests</th><th>Notes</th><th>Action</th></tr></thead>
          <tbody>
          <?php
          try {
            if ($eid > 0) { $q = $db->prepare("SELECT r.*, e.title FROM event_registrations r LEFT JOIN events e ON e.id=r.event_id WHERE r.event_id=:e ORDER BY r.id DESC LIMIT 300"); $q->execute([':e'=>$eid]); }
            else { $q = $db->query("SELECT r.*, e.title FROM event_registrations r LEFT JOIN events e ON e.id=r.event_id ORDER BY r.id DESC LIMIT 300"); }
            $rows = $q->fetchAll(PDO::FETCH_ASSOC);
          } catch (Exception $e) { $rows = []; }
          $totalGuests = 0;
          foreach ($rows as $r) { $totalGuests += (int)$r['guests']; }
          foreach ($rows as $r):
          ?>
            <tr>
              <td><?= (int)$r['id'] ?></td>
              <td><?= e($r['title'] ?: ('#'.$r['event_id'])) ?></td>
              <td><?= e($r['name']) ?><br><small><?= e($r['created_at']) ?></small></td>
              <td><?= e(trim($r['phone'] . ' / ' . $r['email'], ' /')) ?></td>
              <td><?= (int)$r['guests'] ?></td>
              <td><?= e(mb_substr($r['notes'],0,100)) ?></td>
              <td><?= as_post_button('delete-event-rsvp.php', 'Delete', ['id' => (int) $r['id']], 'btn btn-danger btn-xs', 'Delete this RSVP?') ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$rows): ?><tr><td colspan="7" class="text-center">No RSVPs yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
        <?php if ($rows): ?><p><strong>Total expected (incl. guests): <?= $totalGuests ?></strong></p><?php endif; ?>
      </div>
    </div>
  </div>
  <?php include "footer.php"; ?>
