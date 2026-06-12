<?php
/** Admin dashboard - overview statistics. */
require_once __DIR__ . '/../includes/auth.php';
require_role('admin', 'login.php');

$pdo = db();
$stat = fn(string $sql) => $pdo->query($sql)->fetchColumn();

$users    = (int) $stat('SELECT COUNT(*) FROM users');
$students = (int) $stat("SELECT COUNT(*) FROM users u JOIN roles r ON r.id=u.role_id WHERE r.name='student'");
$listings = (int) $stat("SELECT COUNT(*) FROM listings WHERE status='available'");
$sold     = (int) $stat("SELECT COUNT(*) FROM listings WHERE status='sold'");
$held     = (float) $stat("SELECT COALESCE(SUM(amount),0) FROM orders WHERE escrow_status='held'");
$disputes = (int) $stat("SELECT COUNT(*) FROM orders WHERE escrow_status='disputed'");

$pageTitle = 'Dashboard';
$active = 'dash';
require __DIR__ . '/../includes/admin_header.php';
?>
<h3 class="fw-bold mb-4">Dashboard</h3>

<div class="row g-3">
  <?php
  $cards = [
    ['Total users',     $users,     'people',                'primary'],
    ['Students',        $students,  'mortarboard',           'info'],
    ['Books available', $listings,  'journals',              'success'],
    ['Books sold',      $sold,      'bag-check',             'secondary'],
    ['Held in escrow',  money($held), 'shield-lock',         'warning'],
    ['Open disputes',   $disputes,  'exclamation-triangle',  'danger'],
  ];
  foreach ($cards as [$label, $value, $icon, $color]): ?>
    <div class="col-6 col-lg-4">
      <div class="card ub-card ub-stat border-start border-4 border-<?= $color ?>">
        <div class="card-body">
          <div class="text-muted small text-uppercase"><?= e($label) ?></div>
          <div class="fs-4 fw-bold"><?= e($value) ?></div>
          <i class="bi bi-<?= $icon ?> ub-stat-icon text-<?= $color ?>"></i>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
