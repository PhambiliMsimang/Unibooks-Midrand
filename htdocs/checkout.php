<?php
/**
 * Sandbox payment gateway checkout.
 *
 * Shows the order summary and a card form. The form posts to buy.php which
 * does a format check on the card number, generates a sandbox gateway
 * reference (SBX-XXXXXXXX), and creates the held escrow order.
 *
 * No card data is ever stored or transmitted to a real gateway — this is
 * a coursework prototype that imitates the secure flow with mock data,
 * per the Deliverable 1 proposal.
 */
require_once __DIR__ . '/includes/auth.php';
require_login();
$u = current_user();

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare(
    'SELECT l.*, u.full_name AS seller, u.campus
     FROM listings l JOIN users u ON u.id = l.seller_id
     WHERE l.id = ? AND l.status = "available" LIMIT 1'
);
$stmt->execute([$id]);
$b = $stmt->fetch();

if (!$b) {
    flash('That book is no longer available.', 'warning');
    redirect('index.php');
}
if ((int) $b['seller_id'] === (int) $u['id']) {
    flash('You cannot buy your own listing.', 'warning');
    redirect('listing.php?id=' . $id);
}

$pageTitle = 'Checkout';
require __DIR__ . '/includes/header.php';
?>
<nav aria-label="breadcrumb">
  <ol class="breadcrumb small">
    <li class="breadcrumb-item"><a href="index.php">Browse</a></li>
    <li class="breadcrumb-item"><a href="listing.php?id=<?= (int)$b['id'] ?>"><?= e($b['title']) ?></a></li>
    <li class="breadcrumb-item active">Checkout</li>
  </ol>
</nav>

<div class="alert alert-warning d-flex align-items-center" role="alert">
  <i class="bi bi-info-circle-fill fs-4 me-2"></i>
  <div>
    <strong>Sandbox payment gateway.</strong>
    This is a test environment — no real money is processed. Use any test card
    number (e.g. <code>4242 4242 4242 4242</code>), any future expiry date,
    and any 3-digit CVV.
  </div>
</div>

<div class="row g-4">
  <!-- ---- Order summary ---- -->
  <div class="col-lg-5 order-lg-2">
    <div class="card ub-card">
      <div class="card-header bg-white fw-bold">Order summary</div>
      <div class="card-body">
        <h6 class="fw-bold mb-1"><?= e($b['title']) ?></h6>
        <p class="small text-muted mb-2"><?= e($b['author'] ?: 'Unknown author') ?>
          <?= $b['course_code'] ? ' &middot; ' . e($b['course_code']) : '' ?></p>
        <ul class="list-unstyled small text-muted">
          <li><i class="bi bi-person"></i> Seller: <?= e($b['seller']) ?></li>
          <li><i class="bi bi-geo-alt"></i> Collection: <?= e($b['campus'] ?: 'Midrand') ?></li>
        </ul>
        <hr>
        <div class="d-flex justify-content-between">
          <span class="text-muted">Book price</span>
          <span><?= money($b['price']) ?></span>
        </div>
        <div class="d-flex justify-content-between">
          <span class="text-muted">Escrow handling fee</span>
          <span>R 0.00</span>
        </div>
        <hr>
        <div class="d-flex justify-content-between fs-5">
          <strong>Total held in escrow</strong>
          <strong class="ub-price"><?= money($b['price']) ?></strong>
        </div>
        <p class="small text-muted mt-3 mb-0">
          <i class="bi bi-shield-lock"></i>
          Funds are released to the seller only after you confirm receipt of
          the textbook.
        </p>
      </div>
    </div>
  </div>

  <!-- ---- Card form ---- -->
  <div class="col-lg-7 order-lg-1">
    <div class="card ub-card">
      <div class="card-header bg-white fw-bold">Payment details</div>
      <div class="card-body">
        <form action="buy.php" method="post" autocomplete="off">
          <?= csrf_field() ?>
          <input type="hidden" name="listing_id" value="<?= (int)$b['id'] ?>">

          <div class="mb-3">
            <label class="form-label">Cardholder name</label>
            <input class="form-control" name="card_name"
                   value="<?= e($u['full_name']) ?>" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Card number</label>
            <input class="form-control" name="card_number"
                   inputmode="numeric" maxlength="19"
                   placeholder="4242 4242 4242 4242"
                   pattern="[0-9 ]{13,19}" required>
            <div class="form-text">Any 13–19 digit number is accepted in sandbox.</div>
          </div>

          <div class="row">
            <div class="col-7 mb-3">
              <label class="form-label">Expiry (MM/YY)</label>
              <input class="form-control" name="card_expiry"
                     placeholder="12/29" pattern="[0-9]{2}/[0-9]{2}" required>
            </div>
            <div class="col-5 mb-3">
              <label class="form-label">CVV</label>
              <input class="form-control" name="card_cvv"
                     inputmode="numeric" maxlength="4"
                     pattern="[0-9]{3,4}" required>
            </div>
          </div>

          <button class="btn btn-primary btn-lg w-100" type="submit">
            <i class="bi bi-shield-lock"></i>
            Pay <?= money($b['price']) ?> into escrow
          </button>
          <a href="listing.php?id=<?= (int)$b['id'] ?>"
             class="btn btn-link w-100 mt-2">Cancel</a>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
