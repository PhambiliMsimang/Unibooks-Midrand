<?php
/** Home / browse + search page. */
require_once __DIR__ . '/includes/auth.php';

$q         = clean($_GET['q'] ?? '');
$campus    = clean($_GET['campus'] ?? '');
$maxPrice  = clean($_GET['max'] ?? '');

$sql = 'SELECT l.*, u.full_name AS seller, u.campus
        FROM listings l JOIN users u ON u.id = l.seller_id
        WHERE l.status = "available"';
$params = [];

if ($q !== '') {
    $sql .= ' AND (l.title LIKE ? OR l.isbn LIKE ? OR l.course_code LIKE ? OR l.author LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($campus !== '') {
    $sql .= ' AND u.campus = ?';
    $params[] = $campus;
}
if ($maxPrice !== '' && is_numeric($maxPrice)) {
    $sql .= ' AND l.price <= ?';
    $params[] = $maxPrice;
}
$sql .= ' ORDER BY l.created_at DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

$campuses = db()->query(
    'SELECT DISTINCT campus FROM users WHERE campus IS NOT NULL AND campus <> "" ORDER BY campus'
)->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Browse textbooks';
require __DIR__ . '/includes/header.php';
?>
<section class="ub-hero rounded-4 p-4 p-md-5 mb-4">
  <div class="row align-items-center">
    <div class="col-lg-7">
      <h1 class="fw-bold">Buy &amp; sell prescribed textbooks, safely.</h1>
      <p class="lead mb-3">A Consumer-to-Consumer marketplace for Midrand students.
         Every purchase is protected by escrow &mdash; the seller is only paid once
         you confirm you got the book.</p>
      <a href="register.php" class="btn btn-light btn-lg fw-semibold">Get started free</a>
      <a href="#listings" class="btn btn-outline-light btn-lg ms-2">Browse books</a>
    </div>
    <div class="col-lg-5 text-center d-none d-lg-block">
      <i class="bi bi-shield-lock-fill" style="font-size:7rem;opacity:.85"></i>
    </div>
  </div>
</section>

<div class="row g-4" id="listings">
  <aside class="col-lg-3">
    <form class="card ub-card p-3" method="get">
      <h6 class="fw-bold mb-3"><i class="bi bi-funnel"></i> Filter</h6>
      <label class="form-label small">Keyword / ISBN / course</label>
      <input class="form-control form-control-sm mb-3" name="q" value="<?= e($q) ?>"
             placeholder="e.g. Accounting or BMAN101">
      <label class="form-label small">Campus</label>
      <select class="form-select form-select-sm mb-3" name="campus">
        <option value="">All campuses</option>
        <?php foreach ($campuses as $c): ?>
          <option value="<?= e($c) ?>" <?= $campus === $c ? 'selected' : '' ?>><?= e($c) ?></option>
        <?php endforeach; ?>
      </select>
      <label class="form-label small">Max price (R)</label>
      <input class="form-control form-control-sm mb-3" name="max" type="number" min="0"
             value="<?= e($maxPrice) ?>" placeholder="Any">
      <button class="btn btn-primary btn-sm w-100">Apply filters</button>
      <a href="index.php" class="btn btn-link btn-sm w-100 mt-1">Clear</a>
    </form>
  </aside>

  <div class="col-lg-9">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h5 class="mb-0"><?= count($books) ?> book<?= count($books) === 1 ? '' : 's' ?> available
        <?= $q !== '' ? 'for &ldquo;' . e($q) . '&rdquo;' : '' ?></h5>
    </div>

    <?php if (!$books): ?>
      <div class="text-center text-muted py-5">
        <i class="bi bi-search" style="font-size:3rem"></i>
        <p class="mt-3">No textbooks match your search yet.
           <a href="sell.php">List one for sale?</a></p>
      </div>
    <?php else: ?>
      <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
        <?php foreach ($books as $b): ?>
          <div class="col">
            <div class="card ub-card h-100">
              <div class="ub-thumb">
                <?php if ($b['image']): ?>
                  <img src="<?= e(UPLOAD_URL . $b['image']) ?>" alt="<?= e($b['title']) ?>">
                <?php else: ?>
                  <i class="bi bi-book"></i>
                <?php endif; ?>
                <span class="badge ub-cond ub-cond-<?= e($b['condition_grade']) ?>">
                  <?= e(str_replace('_', ' ', $b['condition_grade'])) ?>
                </span>
              </div>
              <div class="card-body d-flex flex-column">
                <h6 class="card-title mb-1"><?= e($b['title']) ?></h6>
                <p class="small text-muted mb-2"><?= e($b['author'] ?: 'Unknown author') ?>
                  <?php if ($b['course_code']): ?>
                    &middot; <span class="badge bg-secondary"><?= e($b['course_code']) ?></span>
                  <?php endif; ?>
                </p>
                <div class="mt-auto d-flex justify-content-between align-items-center">
                  <span class="ub-price"><?= money($b['price']) ?></span>
                  <a href="listing.php?id=<?= (int)$b['id'] ?>" class="btn btn-sm btn-primary">View</a>
                </div>
                <p class="small text-muted mt-2 mb-0">
                  <i class="bi bi-geo-alt"></i> <?= e($b['campus'] ?: 'Midrand') ?></p>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
