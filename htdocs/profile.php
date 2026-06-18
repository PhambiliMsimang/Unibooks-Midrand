<?php
/** View / update own profile + change password. */
require_once __DIR__ . '/includes/auth.php';
require_login();
$u = current_user();
$errors = [];
$ok = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name    = clean($_POST['full_name'] ?? $u['full_name']);
    $campus  = clean($_POST['campus'] ?? '');
    $phone   = clean($_POST['phone'] ?? '');
    $payMeth = clean($_POST['payout_method'] ?? '');
    $payDet  = clean($_POST['payout_details'] ?? '');
    $new     = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');

    if ($name === '') {
        $errors[] = 'Name cannot be empty.';
    }
    if ($new !== '' && (strlen($new) < 8 || $new !== $confirm)) {
        $errors[] = 'New password must be 8+ characters and match the confirmation.';
    }

    if (!$errors) {
        db()->prepare('UPDATE users SET full_name=?, campus=?, phone=?, payout_method=?, payout_details=? WHERE id=?')
            ->execute([$name, $campus, $phone, $payMeth, $payDet, $u['id']]);
        if ($new !== '') {
            db()->prepare('UPDATE users SET password_hash=? WHERE id=?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), $u['id']]);
        }
        $ok = true;
        $stmt = db()->prepare('SELECT u.*, r.name AS role_name FROM users u
                 JOIN roles r ON r.id=u.role_id WHERE u.id=?');
        $stmt->execute([$u['id']]);
        $u = $stmt->fetch();
    }
}

$pageTitle = 'My profile';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-lg-7">
    <h3 class="fw-bold mb-3">My profile</h3>
    <?php if ($ok): ?><div class="alert alert-success py-2">Profile saved.</div><?php endif; ?>
    <?php foreach ($errors as $err): ?>
      <div class="alert alert-danger py-2 small"><?= e($err) ?></div>
    <?php endforeach; ?>
    <form method="post" class="card ub-card p-4">
      <?= csrf_field() ?>
      <div class="mb-3"><label class="form-label">Full name</label>
        <input class="form-control" name="full_name" value="<?= e($u['full_name']) ?>"></div>
      <div class="mb-3"><label class="form-label">Email (read only)</label>
        <input class="form-control" value="<?= e($u['email']) ?>" disabled></div>
      <div class="row">
        <div class="col-md-7 mb-3"><label class="form-label">Campus</label>
          <input class="form-control" name="campus" value="<?= e($u['campus']) ?>"></div>
        <div class="col-md-5 mb-3"><label class="form-label">Phone</label>
          <input class="form-control" name="phone" value="<?= e($u['phone']) ?>"></div>
      </div>

      <hr>
      <h6 class="fw-bold"><i class="bi bi-cash-coin"></i> Payout details (for sellers)</h6>
      <p class="small text-muted">Where your money is paid out when a buyer confirms
        receipt of a book you sold.</p>
      <div class="row">
        <div class="col-md-5 mb-3"><label class="form-label">Payout method</label>
          <select class="form-select" name="payout_method">
            <?php foreach (['Bank transfer (EFT)', 'Cash on collection', 'Other'] as $m): ?>
              <option value="<?= e($m) ?>" <?= ($u['payout_method']??'')===$m?'selected':'' ?>>
                <?= e($m) ?></option>
            <?php endforeach; ?>
          </select></div>
        <div class="col-md-7 mb-3"><label class="form-label">Payout details</label>
          <input class="form-control" name="payout_details"
                 value="<?= e($u['payout_details'] ?? '') ?>"
                 placeholder="e.g. FNB · 6271xxxx234"></div>
      </div>

      <hr><p class="small text-muted">Leave blank to keep your current password.</p>
      <div class="row">
        <div class="col-md-6 mb-3"><label class="form-label">New password</label>
          <input class="form-control" type="password" name="password"></div>
        <div class="col-md-6 mb-3"><label class="form-label">Confirm</label>
          <input class="form-control" type="password" name="confirm"></div>
      </div>
      <button class="btn btn-primary">Save changes</button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
