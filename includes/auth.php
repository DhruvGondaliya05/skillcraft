<?php
/**
 * Authentication & Session Helper - auth.php
 * SkillCraft - Personal Skill Development Platform
 * 
 * Provides procedural authentication helpers, session security,
 * and role-based access control (Learner vs Administrator).
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

/**
 * Check if the current visitor is authenticated
 * 
 * @return bool True if logged in, false otherwise
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if the current logged-in user is an Administrator
 * 
 * @return bool True if role is admin, false otherwise
 */
function isAdmin(): bool {
    return isLoggedIn() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Get current authenticated user details from session
 * 
 * @return array Associative array with id, name, email, and role
 */
function getCurrentUser(): array {
    return [
        'id'    => $_SESSION['user_id'] ?? null,
        'name'  => $_SESSION['user_name'] ?? 'Guest',
        'email' => $_SESSION['user_email'] ?? '',
        'role'  => $_SESSION['user_role'] ?? 'user'
    ];
}

/**
 * Guard: Enforce login requirement on protected pages
 * Redirects unauthenticated visitors to login.php
 */
function requireLogin(): void {
    if (!isLoggedIn()) {
        setFlashMessage('error', 'Please log in to access this page.');
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        header('Location: login.php?msg=login_required');
        exit;
    }
}

/**
 * Guard: Enforce administrator privileges
 * Redirects non-admins to dashboard.php
 */
function requireAdmin(): void {
    requireLogin();
    if (!isAdmin()) {
        setFlashMessage('error', 'Access restricted. Administrator privileges required.');
        header('Location: dashboard.php');
        exit;
    }
}

/**
 * Establish a secure session after successful credential verification
 * Regenerates session ID to prevent Session Fixation attacks.
 * 
 * @param array $user Database user row (id, name, email, role)
 */
function loginUserSession(array $user): void {
    // Regenerate session ID to prevent session fixation
    session_regenerate_id(true);

    $_SESSION['user_id']    = (int)$user['id'];
    $_SESSION['user_name']  = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role']  = $user['role'] ?? 'user';
}

/**
 * Set a one-time flash message for user notifications
 * 
 * @param string $type Message type ('success', 'error', 'warning', 'info')
 * @param string $message The notification text
 */
function setFlashMessage(string $type, string $message): void {
    $_SESSION['flash_' . $type] = $message;
}

/**
 * Retrieve and clear a one-time flash message
 * 
 * @param string $type Message type ('success', 'error', 'warning', 'info')
 * @return string|null The message or null if not set
 */
function getFlashMessage(string $type): ?string {
    $key = 'flash_' . $type;
    if (isset($_SESSION[$key])) {
        $msg = $_SESSION[$key];
        unset($_SESSION[$key]);
        return $msg;
    }
    return null;
}

/**
 * Check if a flash message exists
 * 
 * @param string $type Message type ('success', 'error', 'warning', 'info')
 * @return bool
 */
function hasFlashMessage(string $type): bool {
    return isset($_SESSION['flash_' . $type]);
}
