<?php
/** Single textbook listing detail + buy entry point. */
require_once __DIR__ . '/includes/auth.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare(
    'SELECT l.*, u.full_name AS seller, u.campus, u.phone, u.id AS seller_uid
     FROM listings l JOIN users u ON u.id = l.seller_id
     WHERE l.id = ? LIMIT 1'
);
$stmt->execute([$id]);
$b = $stmt->fetch();

if (!$b) {
    http_response_code(404);
    $pageTitle = 'Not found';
    require __DIR__ . '/includes/header.php';
    echo '<div class="text-center py-5"><h3>Listing not found</h3>'
       . '<a href="index.php" class="btn btn-primary mt-3">Back to browse</a></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$u = current_user();
$isOwner = $u && (int)$u['id'] === (int)$b['seller_uid'];

$pageTitle = $b['title'];
require __DIR__ . '/includes/header.php';
?>
<nav aria-label="breadcrumb">
  <ol class="breadcrumb small">
    <li class="breadcrumb-item"><a href="index.php">Browse</a></li>
    <li class="breadcrumb-item active"><?= e($b['title']) ?></li>
  </ol>
</nav>

<div class="row g-4">
  <div class="col-md-5">
    <div class="card ub-card">
      <div class="ub-thumb ub-thumb-lg">
        <?php if ($b['image']): ?>
          <img src="<?= e(UPLOAD_URL . $b['image']) ?>" alt="<?= e($b['title']) ?>">
        <?php else: ?>
          <i class="bi bi-book"></i>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-md-7">
    <span class="badge ub-cond ub-cond-<?= e($b['condition_grade']) ?> mb-2">
      <?= e(str_replace('_', ' ', $b['condition_grade'])) ?> condition
    </span>
    <h2 class="fw-bold"><?= e($b['title']) ?></h2>
    <p class="text-muted mb-1"><?= e($b['author'] ?: 'Unknown author') ?>
       <?= $b['edition'] ? '&middot; ' . e($b['edition']) . ' edition' : '' ?></p>
    <p class="mb-3">
      <?php if ($b['course_code']): ?>
        <span class="badge bg-secondary me-1">Course: <?= e($b['course_code']) ?></span>
      <?php endif; ?>
      <?php if ($b['isbn']): ?>
        <span class="badge bg-light text-dark border">ISBN: <?= e($b['isbn']) ?></span>
      <?php endif; ?>
    </p>

    <div class="ub-price display-6 fw-bold mb-3"><?= money($b['price']) ?></div>

    <p><?= nl2br(e($b['description'] ?: 'No description provided.')) ?></p>

    <ul class="list-unstyled small text-muted">
      <li><i class="bi bi-person"></i> Seller: <strong><?= e($b['seller']) ?></strong></li>
      <li><i class="bi bi-geo-alt"></i> Campus: <?= e($b['campus'] ?: 'Midrand') ?></li>
      <?php if (!empty($b['phone'])): ?>
        <li><i class="bi bi-telephone"></i> Contact seller:
          <strong><?= e($b['phone']) ?></strong>
          <a class="ms-1" target="_blank" rel="noopener"
             href="https://wa.me/<?= e(preg_replace('/\D/', '', '27' . ltrim($b['phone'], '0'))) ?>">
            (WhatsApp)
          </a>
        </li>
      <?php endif; ?>
    </ul>

    <hr>

    <?php if ($b['status'] !== 'available'): ?>
      <div class="alert alert-secondary">This book is no longer available
        (<?= e($b['status']) ?>).</div>
    <?php elseif ($isOwner): ?>
      <div class="alert alert-info">This is your own listing.
        <a href="edit-listing.php?id=<?= (int)$b['id'] ?>">Edit it</a>.</div>
    <?php elseif (!$u): ?>
      <a href="login.php" class="btn btn-primary btn-lg">Log in to buy</a>
    <?php else: ?>
      <a href="checkout.php?id=<?= (int)$b['id'] ?>" class="btn btn-primary btn-lg">
        <i class="bi bi-shield-lock"></i> Buy with escrow protection
      </a>
      <p class="small text-muted mt-2">
        Your <?= money($b['price']) ?> is held in escrow. The seller is only paid
        after you confirm you received the textbook.</p>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
