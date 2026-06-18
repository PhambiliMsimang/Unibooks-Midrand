<?php
/** Create a new textbook listing (seller side of C2C). */
require_once __DIR__ . '/includes/auth.php';
require_login();

$u = current_user();
$errors = [];
$old = ['title'=>'','author'=>'','isbn'=>'','course_code'=>'','edition'=>'',
        'condition_grade'=>'good','price'=>'','description'=>'',
        'payout_method'=>$u['payout_method'] ?? 'Bank transfer (EFT)',
        'payout_details'=>$u['payout_details'] ?? ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($old as $k => $_) {
        $old[$k] = clean($_POST[$k] ?? $old[$k]);
    }

    if ($old['title'] === '')                       $errors[] = 'Book title is required.';
    if (!is_numeric($old['price']) || $old['price'] <= 0) $errors[] = 'Enter a valid price.';
    if (!in_array($old['condition_grade'], ['new','like_new','good','fair'], true)) {
        $errors[] = 'Choose a valid condition.';
    }
    if ($old['payout_details'] === '') {
        $errors[] = 'Enter your payout details so you can be paid when the book sells.';
    }

    $image = '';
    if (!$errors) {
        try {
            $image = handle_image_upload('image');
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }
    }

    if (!$errors) {
        // Save the seller's payout details to their profile (they belong to the
        // user, not the listing - a seller is paid the same way for every book).
        db()->prepare('UPDATE users SET payout_method=?, payout_details=? WHERE id=?')
            ->execute([$old['payout_method'], $old['payout_details'], $u['id']]);

        $stmt = db()->prepare(
            'INSERT INTO listings
               (seller_id, title, author, isbn, course_code, edition,
                condition_grade, price, description, image)
             VALUES (?,?,?,?,?,?,?,?,?,?)'
        );
        $stmt->execute([
            $u['id'], $old['title'], $old['author'], $old['isbn'],
            strtoupper($old['course_code']), $old['edition'],
            $old['condition_grade'], $old['price'], $old['description'],
            $image ?: null,
        ]);
        flash('Your textbook is now listed for sale.');
        redirect('listing.php?id=' . db()->lastInsertId());
    }
}

$pageTitle = 'Sell a book';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-lg-8">
    <h3 class="fw-bold mb-1">List a textbook for sale</h3>
    <p class="text-muted">Reach students at every Midrand campus. Payment is held
       in escrow until your buyer confirms receipt.</p>

    <?php foreach ($errors as $err): ?>
      <div class="alert alert-danger py-2 small"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="post" enctype="multipart/form-data" class="card ub-card p-4">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label">Book title *</label>
        <input class="form-control" name="title" value="<?= e($old['title']) ?>" required>
      </div>
      <div class="row">
        <div class="col-md-7 mb-3">
          <label class="form-label">Author</label>
          <input class="form-control" name="author" value="<?= e($old['author']) ?>">
        </div>
        <div class="col-md-5 mb-3">
          <label class="form-label">Edition</label>
          <input class="form-control" name="edition" value="<?= e($old['edition']) ?>"
                 placeholder="e.g. 11th">
        </div>
      </div>
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label">ISBN</label>
          <input class="form-control" name="isbn" value="<?= e($old['isbn']) ?>">
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">Course code</label>
          <input class="form-control" name="course_code" value="<?= e($old['course_code']) ?>"
                 placeholder="e.g. BMAN101">
        </div>
      </div>
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label">Condition *</label>
          <select class="form-select" name="condition_grade">
            <?php foreach (['new'=>'New','like_new'=>'Like new','good'=>'Good','fair'=>'Fair'] as $k=>$v): ?>
              <option value="<?= $k ?>" <?= $old['condition_grade']===$k?'selected':'' ?>><?= $v ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">Price (R) *</label>
          <input class="form-control" type="number" step="0.01" min="1"
                 name="price" value="<?= e($old['price']) ?>" required>
        </div>
      </div>
      <div class="mb-3">
        <label class="form-label">Description</label>
        <textarea class="form-control" name="description" rows="3"
          placeholder="Highlighting? Missing pages? Why are you selling?"><?= e($old['description']) ?></textarea>
      </div>
      <div class="mb-3">
        <label class="form-label">Cover photo (JPG/PNG/WEBP, max 2 MB)</label>
        <input class="form-control" type="file" name="image" accept="image/*">
      </div>

      <hr>
      <h6 class="fw-bold"><i class="bi bi-cash-coin"></i> Payout details</h6>
      <p class="small text-muted">
        When a buyer confirms they received this book, the escrow is released
        and your money is paid out to the details below. These are saved to your
        profile and reused for future sales.
      </p>
      <div class="row">
        <div class="col-md-5 mb-3">
          <label class="form-label">Payout method *</label>
          <select class="form-select" name="payout_method">
            <?php foreach (['Bank transfer (EFT)', 'Cash on collection', 'Other'] as $m): ?>
              <option value="<?= e($m) ?>" <?= $old['payout_method']===$m?'selected':'' ?>>
                <?= e($m) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-7 mb-3">
          <label class="form-label">Payout details *</label>
          <input class="form-control" name="payout_details"
                 value="<?= e($old['payout_details']) ?>"
                 placeholder="e.g. FNB · 6271xxxx234  (or 'Cash when we meet')">
        </div>
      </div>

      <button class="btn btn-primary">Publish listing</button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
