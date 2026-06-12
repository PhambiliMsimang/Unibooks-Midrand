<?php
/**
 * Escrow purchase (the core C2C transactional logic).
 *
 * The buyer pays for a listing. The order is created with escrow_status='held'
 * and the listing is marked 'pending' so nobody else can buy it. Funds are
 * only released to the seller once the buyer confirms receipt (see
 * confirm-receipt.php) or an administrator releases them.
 */
require_once __DIR__ . '/includes/auth.php';
require_login();
$u = current_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
verify_csrf();

$listingId = (int) ($_POST['listing_id'] ?? 0);

// Re-fetch the listing to make sure it is still available.
$stmt = db()->prepare(
    'SELECT * FROM listings WHERE id = ? AND status = "available" LIMIT 1'
);
$stmt->execute([$listingId]);
$listing = $stmt->fetch();

if (!$listing) {
    flash('Sorry, this book is no longer available.', 'warning');
    redirect('index.php');
}
if ((int) $listing['seller_id'] === (int) $u['id']) {
    flash('You cannot buy your own listing.', 'warning');
    redirect('listing.php?id=' . $listingId);
}

// Create the escrow order and lock the listing.
$ins = db()->prepare(
    'INSERT INTO orders (listing_id, buyer_id, seller_id, amount, escrow_status)
     VALUES (?, ?, ?, ?, "held")'
);
$ins->execute([$listingId, $u['id'], $listing['seller_id'], $listing['price']]);

db()->prepare('UPDATE listings SET status = "pending" WHERE id = ?')
    ->execute([$listingId]);

flash('Payment of ' . money($listing['price']) . ' is now held in escrow. '
    . 'Confirm receipt once you have the textbook to release it to the seller.');
redirect('my-orders.php');
