<?php
/**
 * RBAC user management - DISPLAY all user types.
 * Create / Update handled by user-form.php, Delete by user-delete.php.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('admin', 'login.php');

$roleFilter = clean($_GET['role'] ?? '');
$sql = 'SELECT u.*, r.name AS role_name FROM users u
        JOIN roles r ON r.id = u.role_id';
$params = [];
if ($roleFilter !== '') {
    $sql .= ' WHERE r.name = ?';
    $params[] = $roleFilter;
}
$sql .= ' ORDER BY u.created_at DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Users';
$active = 'users';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h3 class="fw-bold mb-0">User management <span class="text-muted fs-6">(RBAC)</span></h3>
  <div>
    <a href="users.php" class="btn btn-sm <?= $roleFilter===''?'btn-secondary':'btn-outline-secondary' ?>">All</a>
    <a href="users.php?role=admin" class="btn btn-sm <?= $roleFilter==='admin'?'btn-secondary':'btn-outline-secondary' ?>">Admins</a>
    <a href="users.php?role=student" class="btn btn-sm <?= $roleFilter==='student'?'btn-secondary':'btn-outline-secondary' ?>">Students</a>
    <a href="user-form.php" class="btn btn-sm btn-primary ms-2"><i class="bi bi-person-plus"></i> Create user</a>
  </div>
</div>

<div class="card ub-card">
  <div class="table-responsive">
    <table class="table align-middle mb-0 ub-table">
      <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Campus</th>
        <th>ID number</th><th>Status</th><th>Joined</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($users as $usr): ?>
        <tr>
          <td><?= e($usr['full_name']) ?></td>
          <td class="small"><?= e($usr['email']) ?></td>
          <td><span class="badge <?= $usr['role_name']==='admin'?'bg-danger':'bg-info' ?>">
            <?= e($usr['role_name']) ?></span></td>
          <td class="small"><?= e($usr['campus'] ?: '-') ?></td>
          <td class="small text-muted"><?= e($usr['id_number'] ?: '-') ?></td>
          <td><span class="badge ub-status ub-status-<?= e($usr['status']) ?>">
            <?= e($usr['status']) ?></span></td>
          <td class="small text-muted"><?= e(substr($usr['created_at'],0,10)) ?></td>
          <td class="text-end text-nowrap">
            <a href="user-form.php?id=<?= (int)$usr['id'] ?>"
               class="btn btn-sm btn-outline-primary">Edit</a>
            <form action="user-delete.php" method="post" class="d-inline"
                  onsubmit="return confirm('Delete this user permanently?')">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$usr['id'] ?>">
              <button class="btn btn-sm btn-outline-danger">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<p class="small text-muted mt-2"><?= count($users) ?> user(s).
   Role-Based Access Control: only the <code>admin</code> role can reach these pages.</p>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
