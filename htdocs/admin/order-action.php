<?php
/**
 * Admin escrow resolution.
 *   release -> pay the seller, listing marked sold
 *   refund  -> refund the buyer, listing back to available
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('admin', 'login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('orders.php');
}
verify_csrf();

$id     = (int) ($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';

$stmt = db()->prepare(
    "SELECT * FROM orders WHERE id=? AND escrow_status IN ('held','disputed') LIMIT 1"
);
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    flash('Order cannot be resolved.', 'warning');
    redirect('orders.php');
}

if ($action === 'release') {
    db()->prepare("UPDATE orders SET escrow_status='released' WHERE id=?")->execute([$id]);
    db()->prepare("UPDATE listings SET status='sold' WHERE id=?")
        ->execute([$order['listing_id']]);
    flash('Funds released to the seller.');
} elseif ($action === 'refund') {
    db()->prepare("UPDATE orders SET escrow_status='refunded' WHERE id=?")->execute([$id]);
    db()->prepare("UPDATE listings SET status='available' WHERE id=?")
        ->execute([$order['listing_id']]);
    flash('Buyer refunded; the book is back on sale.');
}

redirect('orders.php');
