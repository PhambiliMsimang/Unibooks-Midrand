<?php
/** Soft-remove a listing the user owns (only while still available). */
require_once __DIR__ . '/includes/auth.php';
require_login();
$u = current_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('my-listings.php');
}
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
$stmt = db()->prepare(
    "UPDATE listings SET status='removed'
     WHERE id=? AND seller_id=? AND status='available'"
);
$stmt->execute([$id, $u['id']]);

flash($stmt->rowCount() ? 'Listing removed.' : 'Listing could not be removed.',
      $stmt->rowCount() ? 'success' : 'warning');
redirect('my-listings.php');
