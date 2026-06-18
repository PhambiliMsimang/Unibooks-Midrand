<?php
/**
 * One-time installer / seeder.
 *
 * Run this ONCE in the browser after importing database/schema.sql.
 * It creates the admin + demo student accounts (passwords hashed with
 * password_hash) and inserts sample textbook listings plus one sample
 * escrow order so the marketplace has data to demonstrate.
 *
 * DELETE this file after running it on the live server.
 */
require_once __DIR__ . '/includes/db.php';

$pdo = db();

try {
    // Guard: refuse to run twice.
    $count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($count > 0) {
        echo '<p style="font-family:sans-serif">Setup has already been run ('
           . $count . ' users exist). Delete the data first if you want to re-seed.</p>';
        exit;
    }

    $roleAdmin   = (int) $pdo->query("SELECT id FROM roles WHERE name='admin'")->fetchColumn();
    $roleStudent = (int) $pdo->query("SELECT id FROM roles WHERE name='student'")->fetchColumn();
    $hash = fn(string $pw) => password_hash($pw, PASSWORD_DEFAULT);

    $insertUser = $pdo->prepare(
        'INSERT INTO users (full_name, email, password_hash, role_id, campus, phone,
                            id_number, payout_method, payout_details)
         VALUES (?,?,?,?,?,?,?,?,?)'
    );

    // --- Admin ---
    $insertUser->execute(['Site Administrator', 'admin@unibooks.co.za',
        $hash('Admin@123'), $roleAdmin, 'Midrand HQ', '0110000000',
        null, null, null]);

    // --- Demo students ---  (ID numbers + bank details are fake demo placeholders)
    $insertUser->execute(['Thabo Mokoena', 'thabo@student.co.za',
        $hash('Student@123'), $roleStudent, 'Eduvos Midrand', '0821112222',
        '0001015800082', 'Bank transfer (EFT)', 'FNB · 6271xxxx234']);
    $thabo = (int) $pdo->lastInsertId();

    $insertUser->execute(['Aisha Patel', 'aisha@student.co.za',
        $hash('Student@123'), $roleStudent, 'Stadio Midrand', '0833334444',
        '0002020800089', 'Bank transfer (EFT)', 'Capitec · 1489xxxx556']);
    $aisha = (int) $pdo->lastInsertId();

    $insertUser->execute(['Lerato Dlamini', 'lerato@student.co.za',
        $hash('Student@123'), $roleStudent, 'Eduvos Midrand', '0845556666',
        '0003150800086', 'Cash on collection', 'Cash when we meet on campus']);
    $lerato = (int) $pdo->lastInsertId();

    // --- Sample listings ---
    $insertListing = $pdo->prepare(
        'INSERT INTO listings
           (seller_id, title, author, isbn, course_code, edition, condition_grade, price, description)
         VALUES (?,?,?,?,?,?,?,?,?)'
    );
    $listings = [
        [$thabo,  'Introduction to Business Management', 'GS du Toit', '9780190721818', 'BMAN101', '11th', 'good',     650.00, 'Used for one semester, no missing pages, light highlighting.'],
        [$thabo,  'South African Mercantile & Company Law', 'C Visser', '9780702199851', 'LAW201', '10th', 'like_new', 1450.00, 'Almost new, switched modules so selling.'],
        [$aisha,  'About Financial Accounting Volume 1',   'D Doussy', '9780639006390', 'FACC102', '8th',  'good',      780.00, 'All chapters intact, worked examples in margins.'],
        [$aisha,  'Discovering Computers',                  'Vermaat',  '9781473751163', 'ITSY101', '1st',  'fair',      420.00, 'Cover slightly worn, content perfectly readable.'],
        [$lerato, 'Fundamentals of Database Systems',       'Elmasri',  '9780133970777', 'DBMS301', '7th',  'good',      990.00, 'Standard DB module text, no writing inside.'],
        [$lerato, 'Calculus: Early Transcendentals',        'J Stewart','9781337613927', 'MATH101', '9th',  'like_new', 1200.00, 'Practically untouched.'],
    ];
    foreach ($listings as $l) {
        $insertListing->execute($l);
    }

    // --- One sample escrow order (Aisha buys Thabo's BMAN book) ---
    $bmanId = (int) $pdo->query(
        "SELECT id FROM listings WHERE course_code='BMAN101' LIMIT 1"
    )->fetchColumn();
    $pdo->prepare(
        "INSERT INTO orders (listing_id, buyer_id, seller_id, amount, payment_ref, escrow_status)
         VALUES (?,?,?,?,?, 'held')"
    )->execute([$bmanId, $aisha, $thabo, 650.00,
                'SBX-' . strtoupper(bin2hex(random_bytes(4)))]);
    $pdo->prepare("UPDATE listings SET status='pending' WHERE id=?")->execute([$bmanId]);

} catch (Throwable $ex) {
    http_response_code(500);
    echo '<pre style="font-family:monospace;color:#b00">Setup failed: '
       . htmlspecialchars($ex->getMessage()) . '</pre>';
    exit;
}
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><title>UniBooks Setup</title>
<style>body{font-family:Segoe UI,Arial,sans-serif;max-width:640px;margin:60px auto;color:#1d2733}
.box{border:1px solid #d7dee6;border-radius:10px;padding:24px}
code{background:#eef3f8;padding:2px 6px;border-radius:4px}
.ok{color:#157347;font-weight:600}</style></head>
<body>
<div class="box">
  <h2>UniBooks Midrand &mdash; Setup complete</h2>
  <p class="ok">Database seeded successfully.</p>
  <h3>Demo accounts</h3>
  <ul>
    <li><strong>Admin</strong> &mdash; <code>admin@unibooks.co.za</code> / <code>Admin@123</code></li>
    <li><strong>Student</strong> &mdash; <code>thabo@student.co.za</code> / <code>Student@123</code></li>
    <li><strong>Student</strong> &mdash; <code>aisha@student.co.za</code> / <code>Student@123</code></li>
    <li><strong>Student</strong> &mdash; <code>lerato@student.co.za</code> / <code>Student@123</code></li>
  </ul>
  <p><strong>Important:</strong> delete <code>setup.php</code> from the server now.</p>
  <p><a href="index.php">Go to the marketplace &rarr;</a> &nbsp;|&nbsp;
     <a href="admin/login.php">Admin login &rarr;</a></p>
</div>
</body>
</html>
