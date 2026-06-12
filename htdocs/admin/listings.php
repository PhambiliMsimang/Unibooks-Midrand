<?php
/** Admin listing moderation. */
require_once __DIR__ . '/../includes/auth.php';
require_role('admin', 'login.php');

$rows = db()->query(
    'SELECT l.*, u.full_name AS seller
     FROM listings l JOIN users u ON u.id = l.seller_id
     ORDER BY l.created_at DESC'
)->fetchAll();

$pageTitle = 'Listings';
$active = 'listings';
require __DIR__ . '/../includes/admin_header.php';
?>
<h3 class="fw-bold mb-3">Listing moderation</h3>
<div class="card ub-card">
  <div class="table-responsive">
    <table class="table align-middle mb-0 ub-table">
      <thead><tr><th>Book</th><th>Seller</th><th>Course</th><th>Price</th>
        <th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= e($r['title']) ?><br>
            <span class="small text-muted"><?= e($r['author']) ?></span></td>
          <td class="small"><?= e($r['seller']) ?></td>
          <td><?= e($r['course_code'] ?: '-') ?></td>
          <td><?= money($r['price']) ?></td>
          <td><span class="badge ub-status ub-status-<?= e($r['status']) ?>">
            <?= e($r['status']) ?></span></td>
          <td class="text-end text-nowrap">
            <a href="../listing.php?id=<?= (int)$r['id'] ?>" target="_blank"
               class="btn btn-sm btn-outline-secondary">View</a>
            <form action="listing-action.php" method="post" class="d-inline">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <?php if ($r['status'] === 'removed'): ?>
                <button name="action" value="restore"
                        class="btn btn-sm btn-outline-success">Restore</button>
              <?php elseif ($r['status'] !== 'sold'): ?>
                <button name="action" value="remove"
                        class="btn btn-sm btn-outline-danger"
                        onclick="return confirm('Remove this listing?')">Remove</button>
              <?php endif; ?>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
