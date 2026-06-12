<?php
/**
 * Authentication + Role-Based Access Control (RBAC).
 *
 * Roles live in the `roles` table. Every user has exactly one role.
 *   - admin   : full access to the admin website
 *   - student : marketplace user; can both sell and buy textbooks
 *
 * RBAC is enforced by require_login() / require_role() guards placed at the
 * top of every protected page.
 */
require_once __DIR__ . '/functions.php';

/** Currently logged-in user row, or null. */
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    $stmt = db()->prepare(
        'SELECT u.*, r.name AS role_name
         FROM users u JOIN roles r ON r.id = u.role_id
         WHERE u.id = ? AND u.status = "active" LIMIT 1'
    );
    $stmt->execute([$_SESSION['user_id']]);
    $cached = $stmt->fetch() ?: null;
    return $cached;
}

function is_logged_in(): bool { return current_user() !== null; }

function user_role(): ?string { return current_user()['role_name'] ?? null; }

function has_role(string $role): bool { return user_role() === $role; }

/** Attempt login; returns the user row on success, false otherwise. */
function attempt_login(string $email, string $password)
{
    $stmt = db()->prepare(
        'SELECT u.*, r.name AS role_name
         FROM users u JOIN roles r ON r.id = u.role_id
         WHERE u.email = ? LIMIT 1'
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return false;
    }
    if ($user['status'] !== 'active') {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    return $user;
}

function logout(): void
{
    $_SESSION = [];
    session_destroy();
}

/** Guard: require any authenticated user. */
function require_login(string $loginPath = 'login.php'): void
{
    if (!is_logged_in()) {
        flash('Please log in to continue.', 'warning');
        redirect($loginPath);
    }
}

/** Guard: require a specific role (RBAC). */
function require_role(string $role, string $redirectPath = '../login.php'): void
{
    if (!is_logged_in()) {
        flash('Please log in to continue.', 'warning');
        redirect($redirectPath);
    }
    if (!has_role($role)) {
        http_response_code(403);
        exit('403 Forbidden - your account does not have the "' . e($role) . '" role.');
    }
}
