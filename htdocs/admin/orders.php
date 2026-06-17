<?php
/** Admin escrow / order management. */
require_once __DIR__ . '/../includes/auth.php';
require_role('admin', 'login.php');

$rows = db()->query(
    'SELECT o.*, l.title,
            b.full_name AS buyer, s.full_name AS seller
     FROM orders o
     JOIN listings l ON l.id = o.listing_id
     JOIN users b    ON b.id = o.buyer_id
     JOIN users s    ON s.id = o.seller_id
     ORDER BY (o.escrow_status="disputed") DESC, o.created_at DESC'
)->fetchAll();

$pageTitle = 'Escrow / Orders';
$active = 'orders';
require __DIR__ . '/../includes/admin_header.php';
?>
<h3 class="fw-bold mb-3">Escrow &amp; order management</h3>
<p class="text-muted small">Resolve disputes by either releasing the held funds to
   the seller or refunding the buyer.</p>

<div class="card ub-card">
  <div class="table-responsive">
    <table class="table align-middle mb-0 ub-table">
<thead><tr><th>#</th><th>Book</th><th>Buyer</th><th>Seller</th>
        <th>Amount</th><th>Escrow</th><th>Resolve</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $o): ?>
        <tr class="<?= $o['escrow_status']==='disputed' ? 'table-warning' : '' ?>">
          <td><?= (int)$o['id'] ?></td>
          <td class="small">
            <?= e($o['title']) ?>
            <?php if (!empty($o['payment_ref'])): ?>
              <br><span class="text-muted">Ref: <?= e($o['payment_ref']) ?></span>
            <?php endif; ?>
          </td>
          <td class="small"><?= e($o['buyer']) ?></td>
          <td class="small"><?= e($o['seller']) ?></td>
          <td><?= money($o['amount']) ?></td>
          <td><span class="badge ub-escrow ub-escrow-<?= e($o['escrow_status']) ?>">
            <?= e($o['escrow_status']) ?></span></td>
          <td class="text-nowrap">
            <?php if (in_array($o['escrow_status'], ['held','disputed'], true)): ?>
              <form action="order-action.php" method="post" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
                <button name="action" value="release"
                        class="btn btn-sm btn-outline-success"
                        onclick="return confirm('Release funds to the seller?')">Release</button>
                <button name="action" value="refund"
                        class="btn btn-sm btn-outline-danger"
                        onclick="return confirm('Refund the buyer?')">Refund</button>
              </form>
            <?php else: ?>
              <span class="small text-muted">closed</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php if (!empty($o['dispute_reason'])): ?>
          <tr class="<?= $o['escrow_status']==='disputed' ? 'table-warning' : '' ?>">
            <td colspan="7" class="small">
              <strong>Dispute reason:</strong> <em><?= e($o['dispute_reason']) ?></em>
            </td>
          </tr>
        <?php endif; ?>
      <?php endforeach; ?>
      <?php if (!$rows): ?>
        <tr><td colspan="7" class="text-center text-muted py-4">No orders yet.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
