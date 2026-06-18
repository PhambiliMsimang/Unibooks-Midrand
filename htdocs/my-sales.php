<?php
/** Seller's sales + escrow status. */
require_once __DIR__ . '/includes/auth.php';
require_login();
$u = current_user();

$stmt = db()->prepare(
    'SELECT o.*, l.title, b.full_name AS buyer
     FROM orders o
     JOIN listings l ON l.id = o.listing_id
     JOIN users b    ON b.id = o.buyer_id
     WHERE o.seller_id = ?
     ORDER BY o.created_at DESC'
);
$stmt->execute([$u['id']]);
$sales = $stmt->fetchAll();

$payoutDest = $u['payout_details']
    ? $u['payout_method'] . ' (' . $u['payout_details'] . ')'
    : 'not set yet';

$earned = 0;
foreach ($sales as $s) {
    if ($s['escrow_status'] === 'released') {
        $earned += $s['amount'];
    }
}

$pageTitle = 'My sales';
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="fw-bold mb-0">My sales</h3>
  <div class="text-end">
    <div class="small text-muted">Paid out to date</div>
    <div class="ub-price fs-4"><?= money($earned) ?></div>
  </div>
</div>

<div class="alert alert-light border d-flex align-items-center mb-3">
  <i class="bi bi-cash-coin fs-4 me-2 text-success"></i>
  <div class="small">
    Your payouts go to: <strong><?= e($payoutDest) ?></strong>.
    <a href="profile.php">Change</a>
  </div>
</div>

<?php if (!$sales): ?>
  <div class="text-center text-muted py-5">
    <i class="bi bi-cash-stack" style="font-size:3rem"></i>
    <p class="mt-3">No sales yet. <a href="sell.php">List a textbook</a>.</p>
  </div>
<?php else: ?>
<div class="table-responsive">
  <table class="table align-middle ub-table">
<thead><tr><th>Book</th><th>Buyer</th><th>Amount</th><th>Escrow</th>
      <th>Payout</th><th>Date</th></tr></thead>
    <tbody>
    <?php foreach ($sales as $s): ?>
      <tr>
        <td><?= e($s['title']) ?></td>
        <td><?= e($s['buyer']) ?></td>
        <td><?= money($s['amount']) ?></td>
        <td><span class="badge ub-escrow ub-escrow-<?= e($s['escrow_status']) ?>">
          <?= e($s['escrow_status']) ?></span></td>
        <td class="small">
          <?php if ($s['escrow_status'] === 'released' && !empty($s['payout_ref'])): ?>
            <span class="text-success"><i class="bi bi-check-circle"></i> Paid out</span>
            <br><span class="text-muted"><?= e($s['payout_ref']) ?></span>
          <?php elseif ($s['escrow_status'] === 'held'): ?>
            <span class="text-muted">awaiting buyer</span>
          <?php else: ?>
            <span class="text-muted">&mdash;</span>
          <?php endif; ?>
        </td>
        <td class="small text-muted"><?= e(substr($s['created_at'], 0, 10)) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
