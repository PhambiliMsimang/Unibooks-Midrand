<?php
/**
 * Admin escrow resolution.
 *   release -> pay the seller, listing marked sold
 *   refund  -> refund the buyer, listing back to available
 *
 * Disputed orders that the admin resolves count as "strikes" against the
 * losing party. Three strikes auto-suspends the account:
 *   - release on a disputed order -> +1 strike against the BUYER (false dispute)
 *   - refund  on a disputed order -> +1 strike against the SELLER (bad listing)
 *
 * Only disputes (where dispute_reason IS NOT NULL) count toward strikes; a
 * straight 'held' release with no dispute history is not a strike.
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

$wasDisputed = !empty($order['dispute_reason']);
$strikeThreshold = 3;

if ($action === 'release') {
    // Simulate the escrow -> seller payout (no real money moves).
    $payoutRef = 'PAYOUT-' . strtoupper(bin2hex(random_bytes(3)));
    $sellerStmt = db()->prepare(
        'SELECT payout_method, payout_details FROM users WHERE id = ?'
    );
    $sellerStmt->execute([$order['seller_id']]);
    $seller = $sellerStmt->fetch();

    db()->prepare("UPDATE orders SET escrow_status='released', payout_ref=? WHERE id=?")
        ->execute([$payoutRef, $id]);
    db()->prepare("UPDATE listings SET status='sold' WHERE id=?")
        ->execute([$order['listing_id']]);

    $dest = $seller && $seller['payout_details']
        ? ' to ' . $seller['payout_method'] . ' (' . $seller['payout_details'] . ')'
        : '';
    flash('Funds released to the seller' . $dest . '. Payout reference ' . $payoutRef . '.');

    if ($wasDisputed) {
        // Buyer raised a dispute that admin decided against - strike on buyer.
        $countStmt = db()->prepare(
            "SELECT COUNT(*) FROM orders
             WHERE buyer_id = ? AND escrow_status = 'released'
               AND dispute_reason IS NOT NULL"
        );
        $countStmt->execute([$order['buyer_id']]);
        $strikes = (int) $countStmt->fetchColumn();

        if ($strikes >= $strikeThreshold) {
            db()->prepare("UPDATE users SET status='suspended' WHERE id=?")
                ->execute([$order['buyer_id']]);
            flash("Buyer has $strikes upheld disputes against them - account auto-suspended.",
                  'warning');
        }
    }
} elseif ($action === 'refund') {
    db()->prepare("UPDATE orders SET escrow_status='refunded' WHERE id=?")->execute([$id]);
    db()->prepare("UPDATE listings SET status='available' WHERE id=?")
        ->execute([$order['listing_id']]);
    flash('Buyer refunded; the book is back on sale.');

    if ($wasDisputed) {
        // Seller's listing was bad - strike on seller.
        $countStmt = db()->prepare(
            "SELECT COUNT(*) FROM orders
             WHERE seller_id = ? AND escrow_status = 'refunded'
               AND dispute_reason IS NOT NULL"
        );
        $countStmt->execute([$order['seller_id']]);
        $strikes = (int) $countStmt->fetchColumn();

        if ($strikes >= $strikeThreshold) {
            db()->prepare("UPDATE users SET status='suspended' WHERE id=?")
                ->execute([$order['seller_id']]);
            flash("Seller has $strikes upheld disputes against them - account auto-suspended.",
                  'warning');
        }
    }
}

redirect('orders.php');
