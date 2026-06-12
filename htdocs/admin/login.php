<?php
/** Dedicated admin-website login. */
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in() && has_role('admin')) {
    redirect('index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email    = strtolower(clean($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $user = attempt_login($email, $password);
    if ($user && $user['role_name'] === 'admin') {
        flash('Welcome to the admin console.');
        redirect('index.php');
    }
    if ($user && $user['role_name'] !== 'admin') {
        logout();
        session_start();
    }
    $error = 'Invalid credentials or this account is not an administrator.';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin login &middot; UniBooks</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="ub-admin-login d-flex align-items-center">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-5 col-lg-4">
        <div class="card ub-card p-4">
          <h4 class="fw-bold text-center mb-1">
            <i class="bi bi-shield-lock-fill"></i> UniBooks Admin</h4>
          <p class="text-center text-muted small mb-3">Restricted &mdash; administrators only</p>
          <?php if ($error): ?>
            <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
          <?php endif; ?>
          <form method="post">
            <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label">Email</label>
              <input class="form-control" type="email" name="email" required autofocus></div>
            <div class="mb-3"><label class="form-label">Password</label>
              <input class="form-control" type="password" name="password" required></div>
            <button class="btn btn-primary w-100">Log in</button>
          </form>
          <p class="text-center small mt-3 mb-0"><a href="../index.php">&larr; Back to site</a></p>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
