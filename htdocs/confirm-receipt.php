<?php
/**
 * Buyer escrow actions:
 *   action=confirm  -> release funds to the seller, listing marked sold
 *   action=dispute  -> flag the order for admin review
 */
require_once __DIR__ . '/includes/auth.php';
require_login();
$u = current_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('my-orders.php');
}
verify_csrf();

$orderId = (int) ($_POST['order_id'] ?? 0);
$action  = $_POST['action'] ?? '';

$stmt = db()->prepare(
    'SELECT * FROM orders WHERE id = ? AND buyer_id = ? AND escrow_status = "held" LIMIT 1'
);
$stmt->execute([$orderId, $u['id']]);
$order = $stmt->fetch();

if (!$order) {
    flash('That order cannot be updated.', 'warning');
    redirect('my-orders.php');
}

if ($action === 'confirm') {
    db()->prepare('UPDATE orders SET escrow_status = "released" WHERE id = ?')
        ->execute([$orderId]);
    db()->prepare('UPDATE listings SET status = "sold" WHERE id = ?')
        ->execute([$order['listing_id']]);
    flash('Thank you! The seller has been paid. Enjoy your textbook.');
} elseif ($action === 'dispute') {
    db()->prepare('UPDATE orders SET escrow_status = "disputed" WHERE id = ?')
        ->execute([$orderId]);
    flash('Dispute raised. An administrator will review this order shortly.', 'warning');
}

redirect('my-orders.php');
