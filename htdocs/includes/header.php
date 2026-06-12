<?php
require_once __DIR__ . '/auth.php';
$u = current_user();
$pageTitle = $pageTitle ?? APP_NAME;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> &middot; <?= e(APP_NAME) ?></title>
  <meta name="description" content="<?= e(APP_TAGLINE) ?>">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg ub-navbar sticky-top">
  <div class="container">
    <a class="navbar-brand fw-bold" href="index.php">
      <i class="bi bi-journal-bookmark-fill"></i> UniBooks <span class="ub-accent">Midrand</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="nav">
      <form class="d-flex ms-lg-4 my-2 my-lg-0 flex-grow-1" role="search" action="index.php" method="get">
        <input id="searchBox" class="form-control me-2" type="search" name="q"
               placeholder="Search by title, ISBN or course code (e.g. BMAN101)"
               value="<?= e($_GET['q'] ?? '') ?>" autocomplete="off">
        <button class="btn btn-light" type="submit"><i class="bi bi-search"></i></button>
      </form>
      <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
        <li class="nav-item"><a class="nav-link" href="index.php">Browse</a></li>
        <?php if ($u): ?>
          <li class="nav-item"><a class="nav-link" href="sell.php"><i class="bi bi-plus-circle"></i> Sell a book</a></li>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
              <i class="bi bi-person-circle"></i> <?= e($u['full_name']) ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="my-listings.php">My listings</a></li>
              <li><a class="dropdown-item" href="my-orders.php">My purchases</a></li>
              <li><a class="dropdown-item" href="my-sales.php">My sales</a></li>
              <li><a class="dropdown-item" href="profile.php">Profile</a></li>
              <?php if ($u['role_name'] === 'admin'): ?>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="admin/index.php">Admin dashboard</a></li>
              <?php endif; ?>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item text-danger" href="logout.php">Log out</a></li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="login.php">Log in</a></li>
          <li class="nav-item"><a class="btn btn-light ms-lg-2" href="register.php">Sign up</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<main class="container py-4">
  <?= render_flashes() ?>
