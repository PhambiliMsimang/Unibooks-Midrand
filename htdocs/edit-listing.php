<?php
/** Edit one of the current user's available listings. */
require_once __DIR__ . '/includes/auth.php';
require_login();
$u = current_user();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM listings WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$b = $stmt->fetch();

if (!$b || (int)$b['seller_id'] !== (int)$u['id']) {
    http_response_code(403);
    exit('You can only edit your own listings.');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $b['title']           = clean($_POST['title'] ?? $b['title']);
    $b['author']          = clean($_POST['author'] ?? '');
    $b['isbn']            = clean($_POST['isbn'] ?? '');
    $b['course_code']     = strtoupper(clean($_POST['course_code'] ?? ''));
    $b['edition']         = clean($_POST['edition'] ?? '');
    $b['condition_grade'] = clean($_POST['condition_grade'] ?? $b['condition_grade']);
    $b['price']           = clean($_POST['price'] ?? $b['price']);
    $b['description']     = clean($_POST['description'] ?? '');

    if ($b['title'] === '')                            $errors[] = 'Title is required.';
    if (!is_numeric($b['price']) || $b['price'] <= 0)  $errors[] = 'Enter a valid price.';

    $newImage = $b['image'];
    if (!$errors) {
        try {
            $up = handle_image_upload('image');
            if ($up !== '') {
                $newImage = $up;
            }
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }
    }

    if (!$errors) {
        $stmt = db()->prepare(
            'UPDATE listings SET title=?, author=?, isbn=?, course_code=?, edition=?,
             condition_grade=?, price=?, description=?, image=? WHERE id=? AND seller_id=?'
        );
        $stmt->execute([
            $b['title'], $b['author'], $b['isbn'], $b['course_code'], $b['edition'],
            $b['condition_grade'], $b['price'], $b['description'], $newImage,
            $id, $u['id'],
        ]);
        flash('Listing updated.');
        redirect('listing.php?id=' . $id);
    }
}

$pageTitle = 'Edit listing';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-lg-8">
    <h3 class="fw-bold mb-3">Edit listing</h3>
    <?php foreach ($errors as $err): ?>
      <div class="alert alert-danger py-2 small"><?= e($err) ?></div>
    <?php endforeach; ?>
    <form method="post" enctype="multipart/form-data" class="card ub-card p-4">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
      <div class="mb-3"><label class="form-label">Title *</label>
        <input class="form-control" name="title" value="<?= e($b['title']) ?>" required></div>
      <div class="row">
        <div class="col-md-7 mb-3"><label class="form-label">Author</label>
          <input class="form-control" name="author" value="<?= e($b['author']) ?>"></div>
        <div class="col-md-5 mb-3"><label class="form-label">Edition</label>
          <input class="form-control" name="edition" value="<?= e($b['edition']) ?>"></div>
      </div>
      <div class="row">
        <div class="col-md-6 mb-3"><label class="form-label">ISBN</label>
          <input class="form-control" name="isbn" value="<?= e($b['isbn']) ?>"></div>
        <div class="col-md-6 mb-3"><label class="form-label">Course code</label>
          <input class="form-control" name="course_code" value="<?= e($b['course_code']) ?>"></div>
      </div>
      <div class="row">
        <div class="col-md-6 mb-3"><label class="form-label">Condition</label>
          <select class="form-select" name="condition_grade">
            <?php foreach (['new'=>'New','like_new'=>'Like new','good'=>'Good','fair'=>'Fair'] as $k=>$v): ?>
              <option value="<?= $k ?>" <?= $b['condition_grade']===$k?'selected':'' ?>><?= $v ?></option>
            <?php endforeach; ?>
          </select></div>
        <div class="col-md-6 mb-3"><label class="form-label">Price (R) *</label>
          <input class="form-control" type="number" step="0.01" min="1" name="price"
                 value="<?= e($b['price']) ?>" required></div>
      </div>
      <div class="mb-3"><label class="form-label">Description</label>
        <textarea class="form-control" name="description" rows="3"><?= e($b['description']) ?></textarea></div>
      <div class="mb-3"><label class="form-label">Replace cover photo (optional)</label>
        <input class="form-control" type="file" name="image" accept="image/*">
        <?php if ($b['image']): ?><div class="form-text">Current image kept if none chosen.</div><?php endif; ?></div>
      <button class="btn btn-primary">Save changes</button>
      <a href="my-listings.php" class="btn btn-link">Cancel</a>
    </form>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
