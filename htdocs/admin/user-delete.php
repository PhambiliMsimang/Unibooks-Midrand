<?php
/** RBAC user management - DELETE a user. */
require_once __DIR__ . '/../includes/auth.php';
require_role('admin', 'login.php');
$admin = current_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('users.php');
}
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);

if ($id === (int) $admin['id']) {
    flash('You cannot delete your own account.', 'warning');
    redirect('users.php');
}

// Block deletion if the user has trade history (foreign key safety) - suspend instead.
$hasOrders = db()->prepare(
    'SELECT COUNT(*) FROM orders WHERE buyer_id=? OR seller_id=?'
);
$hasOrders->execute([$id, $id]);

if ((int) $hasOrders->fetchColumn() > 0) {
    db()->prepare("UPDATE users SET status='suspended' WHERE id=?")->execute([$id]);
    flash('User has trade history, so the account was suspended instead of deleted.', 'warning');
} else {
    db()->prepare('DELETE FROM listings WHERE seller_id=?')->execute([$id]);
    db()->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
    flash('User deleted.');
}
redirect('users.php');
