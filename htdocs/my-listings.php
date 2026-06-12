<?php
/** Seller's own listings. */
require_once __DIR__ . '/includes/auth.php';
require_login();
$u = current_user();

$stmt = db()->prepare(
    'SELECT * FROM listings WHERE seller_id = ? ORDER BY created_at DESC'
);
$stmt->execute([$u['id']]);
$rows = $stmt->fetchAll();

$pageTitle = 'My listings';
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="fw-bold mb-0">My listings</h3>
  <a href="sell.php" class="btn btn-primary"><i class="bi bi-plus-circle"></i> New listing</a>
</div>

<?php if (!$rows): ?>
  <div class="text-center text-muted py-5">
    <i class="bi bi-journal-x" style="font-size:3rem"></i>
    <p class="mt-3">You have not listed any books yet.</p>
  </div>
<?php else: ?>
<div class="table-responsive">
  <table class="table align-middle ub-table">
    <thead><tr><th>Book</th><th>Course</th><th>Price</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['title']) ?><br><span class="small text-muted"><?= e($r['author']) ?></span></td>
        <td><?= e($r['course_code'] ?: '-') ?></td>
        <td><?= money($r['price']) ?></td>
        <td><span class="badge ub-status ub-status-<?= e($r['status']) ?>"><?= e($r['status']) ?></span></td>
        <td class="text-end">
          <a href="listing.php?id=<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline-secondary">View</a>
          <?php if ($r['status'] === 'available'): ?>
            <a href="edit-listing.php?id=<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
            <form action="delete-listing.php" method="post" class="d-inline"
                  onsubmit="return confirm('Remove this listing?')">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="btn btn-sm btn-outline-danger">Delete</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
