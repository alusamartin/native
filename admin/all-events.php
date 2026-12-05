<?php include "header.php"; ?>
<div id="page-wrapper">
  <div class="graphs">
    <h3 class="blank1">All Events</h3>

    <?php if (get("success")): ?>
      <div><?= App::message("success", "Event deleted successfully!") ?></div>
    <?php endif; ?>
    <?php if (get("failed") === 'csrf'): ?>
      <div><?= App::message("error", "Security token expired. Please try again.") ?></div>
    <?php endif; ?>

    <table class="table">
      <thead>
        <tr>
          <th>#</th>
          <th>Title</th>
          <th>Date</th>
          <th>Venue</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $stmt = $db->query("SELECT * FROM events ORDER BY id DESC");
        $events = $stmt->fetchAll();
        ?>
        <?php if (count($events) > 0): ?>
          <?php foreach ($events as $row): ?>
            <tr>
              <th scope="row"><?= $row['id'] ?></th>
              <td><?= e($row['title']) ?></td>
              <td><?= e($row['date']) ?></td>
              <td><?= e($row['venue']) ?></td>
              <td>
                <a href="../event-detail.php?id=<?= $row['id'] ?>" target="_blank" class="btn btn-xs btn-primary">
                  <i class="fa fa-eye-slash"></i> View
                </a>
                <a href="edit-event.php?id=<?= $row['id'] ?>" class="btn btn-xs btn-warning">
                  <i class="fa fa-pencil"></i> Edit
                </a>
                <form method="post" action="delete-event.php?id=<?= $row['id'] ?>" class="inline-form" style="display:inline;">
                  <?= csrf_field() ?>
                  <button type="submit" class="btn btn-xs btn-success delbtn" onclick="return confirm('Delete this event?')">
                    <i class="fa fa-eraser"></i> Delete
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="5" class="text-center">No events found.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php include "footer.php"; ?>
