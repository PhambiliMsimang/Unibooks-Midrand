<?php
/** RBAC user management - CREATE and UPDATE any user type. */
require_once __DIR__ . '/../includes/auth.php';
require_role('admin', 'login.php');
$admin = current_user();

$roles = db()->query('SELECT id, name FROM roles ORDER BY name')->fetchAll();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$editing = $id > 0;
$user = ['full_name'=>'','email'=>'','campus'=>'','phone'=>'','id_number'=>'',
         'role_id'=>2,'status'=>'active'];

if ($editing) {
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    if (!$user) {
        flash('User not found.', 'danger');
        redirect('users.php');
    }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $user['full_name'] = clean($_POST['full_name'] ?? '');
    $user['email']     = strtolower(clean($_POST['email'] ?? ''));
    $user['campus']    = clean($_POST['campus'] ?? '');
    $user['phone']     = clean($_POST['phone'] ?? '');
    $user['id_number'] = clean($_POST['id_number'] ?? '');
    $user['role_id']   = (int) ($_POST['role_id'] ?? 2);
    $user['status']    = in_array($_POST['status'] ?? '', ['active','suspended'], true)
                         ? $_POST['status'] : 'active';
    $password          = (string) ($_POST['password'] ?? '');

    if ($user['full_name'] === '')                          $errors[] = 'Name is required.';
    if (!filter_var($user['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required.';
    if (!$editing && strlen($password) < 8)                 $errors[] = 'Password (8+ chars) required for new users.';
    if ($password !== '' && strlen($password) < 8)          $errors[] = 'Password must be 8+ characters.';

    if (!$errors) {
        $dup = db()->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
        $dup->execute([$user['email'], $id]);
        if ($dup->fetch()) $errors[] = 'That email is already in use.';
    }

    if (!$errors) {
        if ($editing) {
            db()->prepare(
                'UPDATE users SET full_name=?, email=?, campus=?, phone=?, id_number=?,
                                  role_id=?, status=? WHERE id=?'
            )->execute([$user['full_name'],$user['email'],$user['campus'],$user['phone'],
                        $user['id_number'] ?: null,
                        $user['role_id'],$user['status'],$id]);
            if ($password !== '') {
                db()->prepare('UPDATE users SET password_hash=? WHERE id=?')
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
            }
            flash('User updated.');
        } else {
            db()->prepare(
                'INSERT INTO users (full_name,email,password_hash,role_id,campus,phone,id_number,status)
                 VALUES (?,?,?,?,?,?,?,?)'
            )->execute([$user['full_name'],$user['email'],
                        password_hash($password, PASSWORD_DEFAULT),
                        $user['role_id'],$user['campus'],$user['phone'],
                        $user['id_number'] ?: null, $user['status']]);
            flash('User created.');
        }
        redirect('users.php');
    }
}

$pageTitle = $editing ? 'Edit user' : 'Create user';
$active = 'users';
require __DIR__ . '/../includes/admin_header.php';
?>
<h3 class="fw-bold mb-3"><?= $editing ? 'Edit' : 'Create' ?> user</h3>
<?php foreach ($errors as $err): ?>
  <div class="alert alert-danger py-2 small"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="row">
  <div class="col-lg-7">
    <form method="post" class="card ub-card p-4">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int)$id ?>">
      <div class="mb-3"><label class="form-label">Full name *</label>
        <input class="form-control" name="full_name" value="<?= e($user['full_name']) ?>" required></div>
      <div class="mb-3"><label class="form-label">Email *</label>
        <input class="form-control" type="email" name="email" value="<?= e($user['email']) ?>" required></div>
      <div class="row">
        <div class="col-md-6 mb-3"><label class="form-label">Role *</label>
          <select class="form-select" name="role_id">
            <?php foreach ($roles as $r): ?>
              <option value="<?= (int)$r['id'] ?>" <?= (int)$user['role_id']===(int)$r['id']?'selected':'' ?>>
                <?= e(ucfirst($r['name'])) ?></option>
            <?php endforeach; ?>
          </select></div>
        <div class="col-md-6 mb-3"><label class="form-label">Status</label>
          <select class="form-select" name="status">
            <option value="active"    <?= $user['status']==='active'?'selected':'' ?>>Active</option>
            <option value="suspended" <?= $user['status']==='suspended'?'selected':'' ?>>Suspended</option>
          </select></div>
      </div>
      <div class="row">
        <div class="col-md-7 mb-3"><label class="form-label">Campus</label>
          <input class="form-control" name="campus" value="<?= e($user['campus']) ?>"></div>
        <div class="col-md-5 mb-3"><label class="form-label">Phone</label>
          <input class="form-control" name="phone" value="<?= e($user['phone']) ?>"></div>
      </div>
      <div class="mb-3">
        <label class="form-label">ID number</label>
        <input class="form-control" name="id_number"
               value="<?= e($user['id_number'] ?? '') ?>"
               placeholder="13-digit South African ID number">
      </div>
      <div class="mb-3">
        <label class="form-label">Password <?= $editing ? '(leave blank to keep)' : '*' ?></label>
        <input class="form-control" type="password" name="password" <?= $editing?'':'required' ?>>
      </div>
      <button class="btn btn-primary"><?= $editing ? 'Save changes' : 'Create user' ?></button>
      <a href="users.php" class="btn btn-link">Cancel</a>
    </form>
  </div>
  <div class="col-lg-5">
    <div class="card ub-card p-3 small text-muted">
      <h6 class="fw-bold">RBAC roles</h6>
      <p><strong>admin</strong> &mdash; full access to this admin console: manage
         users, moderate listings and resolve escrow disputes.</p>
      <p class="mb-0"><strong>student</strong> &mdash; standard marketplace member;
         can list books to sell and buy books from others.</p>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
