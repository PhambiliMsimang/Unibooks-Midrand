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
    // Simulate the escrow -> seller payout. Generate a payout reference and
    // look up where the seller asked to be paid. No real money moves.
    $payoutRef = 'PAYOUT-' . strtoupper(bin2hex(random_bytes(3)));

    $sellerStmt = db()->prepare(
        'SELECT full_name, payout_method, payout_details FROM users WHERE id = ?'
    );
    $sellerStmt->execute([$order['seller_id']]);
    $seller = $sellerStmt->fetch();

    db()->prepare('UPDATE orders SET escrow_status = "released", payout_ref = ? WHERE id = ?')
        ->execute([$payoutRef, $orderId]);
    db()->prepare('UPDATE listings SET status = "sold" WHERE id = ?')
        ->execute([$order['listing_id']]);

    $dest = $seller && $seller['payout_details']
        ? ' to ' . $seller['payout_method'] . ' (' . $seller['payout_details'] . ')'
        : '';
    flash('Thank you! ' . money($order['amount']) . ' has been released from escrow'
        . $dest . '. Payout reference ' . $payoutRef . '. Enjoy your textbook.');
} elseif ($action === 'dispute') {
    $reason = trim((string) ($_POST['reason'] ?? ''));
    if (strlen($reason) < 10) {
        flash('Please describe the problem in at least 10 characters.', 'danger');
        redirect('my-orders.php');
    }
    db()->prepare('UPDATE orders SET escrow_status = "disputed", dispute_reason = ? WHERE id = ?')
        ->execute([$reason, $orderId]);
    flash('Dispute raised. An administrator will review this order shortly.', 'warning');
}

redirect('my-orders.php');
