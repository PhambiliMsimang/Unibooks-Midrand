<?php
/** Buyer's purchases + escrow actions. */
require_once __DIR__ . '/includes/auth.php';
require_login();
$u = current_user();

$stmt = db()->prepare(
    'SELECT o.*, l.title, l.image, s.full_name AS seller, s.phone AS seller_phone
     FROM orders o
     JOIN listings l ON l.id = o.listing_id
     JOIN users s    ON s.id = o.seller_id
     WHERE o.buyer_id = ?
     ORDER BY o.created_at DESC'
);
$stmt->execute([$u['id']]);
$orders = $stmt->fetchAll();

$pageTitle = 'My purchases';
require __DIR__ . '/includes/header.php';
?>
<h3 class="fw-bold mb-3">My purchases</h3>

<?php if (!$orders): ?>
  <div class="text-center text-muted py-5">
    <i class="bi bi-bag" style="font-size:3rem"></i>
    <p class="mt-3">You have not bought anything yet.
      <a href="index.php">Browse books</a>.</p>
  </div>
<?php else: ?>
<div class="row g-3">
  <?php foreach ($orders as $o): ?>
    <div class="col-md-6">
      <div class="card ub-card h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between">
            <h6 class="fw-bold mb-1"><?= e($o['title']) ?></h6>
            <span class="badge ub-escrow ub-escrow-<?= e($o['escrow_status']) ?>">
              <?= e($o['escrow_status']) ?>
            </span>
          </div>
          <p class="small text-muted mb-2">Seller: <?= e($o['seller']) ?>
             &middot; Order #<?= (int)$o['id'] ?> &middot; <?= e($o['created_at']) ?></p>
          <p class="ub-price mb-2"><?= money($o['amount']) ?></p>

          <?php if ($o['escrow_status'] === 'held'): ?>
            <div class="alert alert-info py-2 small mb-2">
              <i class="bi bi-shield-lock"></i> Your money is safely held.
              Contact the seller (<?= e($o['seller_phone'] ?: 'n/a') ?>) to collect
              the book, then confirm below.
            </div>
            <form action="confirm-receipt.php" method="post" class="d-inline"
                  onsubmit="return confirm('Confirm you received the book? This pays the seller.')">
              <?= csrf_field() ?>
              <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
              <input type="hidden" name="action" value="confirm">
              <button class="btn btn-success btn-sm"><i class="bi bi-check2-circle"></i> Confirm receipt</button>
            </form>
            <form action="confirm-receipt.php" method="post" class="d-inline"
                  onsubmit="return confirm('Raise a dispute? An admin will review this order.')">
              <?= csrf_field() ?>
              <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
              <input type="hidden" name="action" value="dispute">
              <button class="btn btn-outline-danger btn-sm">Raise dispute</button>
            </form>
          <?php elseif ($o['escrow_status'] === 'released'): ?>
            <div class="alert alert-success py-2 small mb-0">
              <i class="bi bi-check2-all"></i> Completed &mdash; seller paid out.</div>
          <?php elseif ($o['escrow_status'] === 'refunded'): ?>
            <div class="alert alert-secondary py-2 small mb-0">
              Refunded to you by an administrator.</div>
          <?php else: ?>
            <div class="alert alert-warning py-2 small mb-0">
              <i class="bi bi-exclamation-triangle"></i> Disputed &mdash; under admin review.</div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
