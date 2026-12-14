<?php
/**
 * Logout Page - logout.php
 * Personal Skill Development Platform
 */
require_once 'includes/config.php';

// Unset all session variables
$_SESSION = array();

// Destroy session
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

// Redirect to login
header("Location: login.php");
exit;
