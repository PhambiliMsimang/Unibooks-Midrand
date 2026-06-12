<?php
/** Customer login. */
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('index.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email    = strtolower(clean($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $user = attempt_login($email, $password);
    if ($user) {
        flash('Welcome back, ' . $user['full_name'] . '!');
        redirect($user['role_name'] === 'admin' ? 'admin/index.php' : 'index.php');
    }
    $error = 'Invalid email or password, or the account is suspended.';
}

$pageTitle = 'Log in';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-5 col-lg-4">
    <div class="card ub-card p-4">
      <h4 class="fw-bold mb-3">Log in</h4>
      <?php if ($error): ?>
        <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
      <?php endif; ?>
      <form method="post">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label">Email</label>
          <input class="form-control" type="email" name="email" value="<?= e($email) ?>" required autofocus>
        </div>
        <div class="mb-3">
          <label class="form-label">Password</label>
          <input class="form-control" type="password" name="password" required>
        </div>
        <button class="btn btn-primary w-100">Log in</button>
      </form>
      <p class="small text-center mt-3 mb-0">New here? <a href="register.php">Create an account</a></p>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
