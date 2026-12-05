<?php include "header.php"; ?>
<div id="page-wrapper">
  <div class="graphs">
    <h3 class="blank1">All Leadership (Excos)</h3>

    <?php if (get("success")): ?>
      <div><?= App::message("success", "Exco added successfully!") ?></div>
    <?php endif; ?>
    <?php if (get("failed") === 'csrf'): ?>
      <div><?= App::message("error", "Security token expired. Please try again.") ?></div>
    <?php endif; ?>

    <table class="table">
      <thead>
        <tr>
          <th>#</th>
          <th>Name</th>
          <th>Office</th>
          <th>Zone</th>
          <th>Phone</th>
          <th>Email</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $stmt = $db->query("SELECT * FROM excos ORDER BY id DESC");
        $excos = $stmt->fetchAll();
        ?>
        <?php if (count($excos) > 0): ?>
          <?php foreach ($excos as $row): ?>
            <tr>
              <th scope="row"><?= $row['id'] ?></th>
              <td><?= e($row['name']) ?></td>
              <td><?= e($row['office']) ?></td>
              <td><?= e($row['zone']) ?></td>
              <td><?= e($row['phone']) ?></td>
              <td><?= e($row['email']) ?></td>
              <td>
                <a href="edit-exco.php?id=<?= $row['id'] ?>" class="btn btn-xs btn-warning">
                  <i class="fa fa-pencil"></i> Edit
                </a>
                <form method="post" action="delete-exco.php?id=<?= $row['id'] ?>" class="inline-form" style="display:inline;">
                  <?= csrf_field() ?>
                  <button type="submit" class="btn btn-xs btn-danger delbtn" onclick="return confirm('Delete this exco?')">
                    <i class="fa fa-eraser"></i> Delete
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="7" class="text-center">No leadership members found.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php include "footer.php"; ?>
