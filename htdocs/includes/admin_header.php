<?php
require_once __DIR__ . '/auth.php';
$admin = current_user();
$pageTitle = $pageTitle ?? 'Admin';
$active = $active ?? '';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> &middot; UniBooks Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="ub-admin">
<nav class="navbar ub-admin-bar">
  <div class="container-fluid px-4">
    <span class="navbar-brand fw-bold text-white">
      <i class="bi bi-shield-lock-fill"></i> UniBooks <span class="ub-accent">Admin</span>
    </span>
    <span class="text-white-50 small">
      <?= e($admin['full_name']) ?> (admin)
      &nbsp;|&nbsp; <a class="link-light" href="../index.php">View site</a>
      &nbsp;|&nbsp; <a class="link-light" href="logout.php">Log out</a>
    </span>
  </div>
</nav>
<div class="container-fluid px-4 py-4">
  <div class="row g-4">
    <aside class="col-lg-2">
      <div class="list-group ub-admin-nav">
        <a href="index.php"    class="list-group-item <?= $active==='dash'?'active':'' ?>">
          <i class="bi bi-speedometer2"></i> Dashboard</a>
        <a href="users.php"    class="list-group-item <?= $active==='users'?'active':'' ?>">
          <i class="bi bi-people"></i> Users (RBAC)</a>
        <a href="listings.php" class="list-group-item <?= $active==='listings'?'active':'' ?>">
          <i class="bi bi-journals"></i> Listings</a>
        <a href="orders.php"   class="list-group-item <?= $active==='orders'?'active':'' ?>">
          <i class="bi bi-shield-check"></i> Escrow / Orders</a>
      </div>
    </aside>
    <main class="col-lg-10">
      <?= render_flashes() ?>
