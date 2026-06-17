<?php
/**
 * Escrow purchase (the core C2C transactional logic).
 *
 * Receives the POST from checkout.php with sandbox card details, runs a
 * format check on them, generates a sandbox gateway reference and creates
 * the order with escrow_status='held'. The listing is locked to 'pending'.
 * Funds are only released to the seller once the buyer confirms receipt
 * (see confirm-receipt.php) or an administrator releases them.
 *
 * Card details are NEVER stored. Only the sandbox reference (e.g. SBX-A4F7B2C9)
 * is persisted on the order.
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

// ----- Sandbox card format check (NOT a real validation) -----------------
$cardName   = trim((string) ($_POST['card_name']   ?? ''));
$cardNumber = preg_replace('/\s+/', '', (string) ($_POST['card_number'] ?? ''));
$cardExpiry = trim((string) ($_POST['card_expiry'] ?? ''));
$cardCvv    = trim((string) ($_POST['card_cvv']    ?? ''));

if ($cardName === ''
    || !preg_match('/^[0-9]{13,19}$/', $cardNumber)
    || !preg_match('/^[0-9]{2}\/[0-9]{2}$/', $cardExpiry)
    || !preg_match('/^[0-9]{3,4}$/', $cardCvv)) {
    flash('Card details are invalid. Please try again.', 'danger');
    redirect('checkout.php?id=' . $listingId);
}

// Generate a sandbox gateway reference. We DELIBERATELY do not store the
// card number, name, expiry or CVV anywhere. Only this reference persists.
$paymentRef = 'SBX-' . strtoupper(bin2hex(random_bytes(4)));

// Create the escrow order and lock the listing.
$ins = db()->prepare(
    'INSERT INTO orders (listing_id, buyer_id, seller_id, amount, payment_ref, escrow_status)
     VALUES (?, ?, ?, ?, ?, "held")'
);
$ins->execute([$listingId, $u['id'], $listing['seller_id'],
               $listing['price'], $paymentRef]);

db()->prepare('UPDATE listings SET status = "pending" WHERE id = ?')
    ->execute([$listingId]);

flash('Payment of ' . money($listing['price']) . ' is now held in escrow '
    . '(reference ' . $paymentRef . '). '
    . 'Confirm receipt once you have the textbook to release it to the seller.');
redirect('my-orders.php');
