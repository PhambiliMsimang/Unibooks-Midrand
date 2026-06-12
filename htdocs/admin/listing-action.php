<?php
/** Admin remove / restore a listing. */
require_once __DIR__ . '/../includes/auth.php';
require_role('admin', 'login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('listings.php');
}
verify_csrf();

$id     = (int) ($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';

if ($action === 'remove') {
    db()->prepare("UPDATE listings SET status='removed' WHERE id=? AND status<>'sold'")
        ->execute([$id]);
    flash('Listing removed.');
} elseif ($action === 'restore') {
    db()->prepare("UPDATE listings SET status='available' WHERE id=? AND status='removed'")
        ->execute([$id]);
    flash('Listing restored.');
}
redirect('listings.php');
