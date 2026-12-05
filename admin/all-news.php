<?php include "header.php"; ?>
<div id="page-wrapper">
  <div class="graphs">
    <h3 class="blank1">All News</h3>
    <div class="xs tabls">
      <div class="panel-body1">
        <?php if (get("success")): ?>
          <div><?= App::message("success", "News deleted successfully!") ?></div>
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
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php
            if (!isset($_GET["page"])) {
                $_GET["page"] = 1;
            }
            $limit  = 10;
            $page   = isset($_GET['page']) ? intval($_GET['page']) : 1;
            if ($page < 1) $page = 1;
            $start  = ($page - 1) * $limit;

            $total_pages = $db->query("SELECT COUNT(*) FROM news")->fetchColumn();
            $stmt = $db->prepare("SELECT * FROM news ORDER BY id DESC LIMIT $start, $limit");
            $stmt->execute();
            $newsItems = $stmt->fetchAll();

            $page     = (int)$page;
            $lastpage = ceil($total_pages / $limit);
            $prev     = $page - 1;
            $next     = $page + 1;
            ?>

            <?php if (count($newsItems) > 0): ?>
              <?php foreach ($newsItems as $row): ?>
                <tr>
                  <th scope="row"><?= $row['id'] ?></th>
                  <td><?= e($row['news_title']) ?></td>
                  <td><?= e($row['date']) ?></td>
                  <td>
                    <a href="../news_post.php?id=<?= $row['id'] ?>" target="_blank" class="btn btn-xs btn-primary">
                      <i class="fa fa-eye-slash"></i> View
                    </a>
                    <a href="edit-news.php?id=<?= $row['id'] ?>" class="btn btn-xs btn-warning">
                      <i class="fa fa-pencil"></i> Edit
                    </a>
                    <form method="post" action="deletenews.php?id=<?= $row['id'] ?>" class="inline-form" style="display:inline;">
                      <?= csrf_field() ?>
                      <button type="submit" class="btn btn-xs btn-success delbtn" onclick="return confirm('Delete this news item?')">
                        <i class="fa fa-eraser"></i> Delete
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="4" class="text-center">No news articles found.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>

        <span class="text-muted m-r-sm">
          Showing
          <?php if ($lastpage == $next - 1): ?>
            <?= $total_pages ?>
          <?php else: ?>
            <?= $page * $limit ?>
          <?php endif; ?>
          of <?= $total_pages ?>
        </span>

        <div class="btn-group">
          <?php if ($page != 1): ?>
            <a class="btn btn-default" href="?page=<?= $prev ?>"><i class="fa fa-angle-left"></i></a>
          <?php endif; ?>
          <?php if ($lastpage != $page): ?>
            <a class="btn btn-default" href="?page=<?= $next ?>"><i class="fa fa-angle-right"></i></a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
<?php include "footer.php"; ?>
