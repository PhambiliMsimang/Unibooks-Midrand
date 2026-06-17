<?php
/** Student self-registration. */
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$old = ['full_name' => '', 'email' => '', 'campus' => '', 'phone' => '', 'id_number' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $old['full_name'] = clean($_POST['full_name'] ?? '');
    $old['email']     = strtolower(clean($_POST['email'] ?? ''));
    $old['campus']    = clean($_POST['campus'] ?? '');
    $old['phone']     = clean($_POST['phone'] ?? '');
    $old['id_number'] = clean($_POST['id_number'] ?? '');
    $password         = (string) ($_POST['password'] ?? '');
    $confirm          = (string) ($_POST['confirm'] ?? '');

    if ($old['full_name'] === '')                 $errors[] = 'Full name is required.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
    if (!preg_match('/^[0-9]{13}$/', $old['id_number'])) {
        $errors[] = 'Please enter a valid 13-digit South African ID number.';
    }
    if (strlen($password) < 8)                    $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm)                   $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $exists = db()->prepare('SELECT id FROM users WHERE email = ?');
        $exists->execute([$old['email']]);
        if ($exists->fetch()) {
            $errors[] = 'That email is already registered.';
        }
    }
    if (!$errors) {
        $dup = db()->prepare('SELECT id FROM users WHERE id_number = ?');
        $dup->execute([$old['id_number']]);
        if ($dup->fetch()) {
            $errors[] = 'That ID number is already linked to an account.';
        }
    }

    if (!$errors) {
        $roleStudent = (int) db()->query("SELECT id FROM roles WHERE name='student'")->fetchColumn();
        $stmt = db()->prepare(
            'INSERT INTO users (full_name, email, password_hash, role_id, campus, phone, id_number)
             VALUES (?,?,?,?,?,?,?)'
        );
        $stmt->execute([
            $old['full_name'], $old['email'],
            password_hash($password, PASSWORD_DEFAULT),
            $roleStudent, $old['campus'], $old['phone'], $old['id_number'],
        ]);
        $_SESSION['user_id'] = (int) db()->lastInsertId();
        flash('Welcome to UniBooks, ' . $old['full_name'] . '!');
        redirect('index.php');
    }
}

$pageTitle = 'Sign up';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-6 col-lg-5">
    <div class="card ub-card p-4">
      <h4 class="fw-bold mb-1">Create your account</h4>
      <p class="text-muted small mb-3">Join the Midrand student textbook marketplace.</p>
      <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger py-2 small mb-2"><?= e($err) ?></div>
      <?php endforeach; ?>
      <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label">Full name</label>
          <input class="form-control" name="full_name" value="<?= e($old['full_name']) ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Student email</label>
          <input class="form-control" type="email" name="email" value="<?= e($old['email']) ?>" required>
        </div>
        <div class="row">
          <div class="col-7 mb-3">
            <label class="form-label">Campus</label>
            <input class="form-control" name="campus" list="campusList"
                   value="<?= e($old['campus']) ?>" placeholder="Eduvos Midrand">
            <datalist id="campusList">
              <option>Eduvos Midrand</option><option>Stadio Midrand</option>
              <option>Emeris Midrand</option><option>Other Midrand</option>
            </datalist>
          </div>
          <div class="col-5 mb-3">
            <label class="form-label">Phone</label>
            <input class="form-control" name="phone" value="<?= e($old['phone']) ?>">
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">ID number</label>
          <input class="form-control" name="id_number"
                 inputmode="numeric" maxlength="13" pattern="[0-9]{13}"
                 value="<?= e($old['id_number']) ?>" required
                 placeholder="13-digit South African ID number">
          <div class="form-text">Used only for account verification &mdash;
            after three upheld disputes against you, your account will be
            automatically suspended.</div>
        </div>
        <div class="mb-3">
          <label class="form-label">Password</label>
          <input class="form-control" type="password" name="password" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Confirm password</label>
          <input class="form-control" type="password" name="confirm" required>
        </div>
        <button class="btn btn-primary w-100">Sign up</button>
      </form>
      <p class="small text-center mt-3 mb-0">Already a member? <a href="login.php">Log in</a></p>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
