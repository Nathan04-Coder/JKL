<?php
session_start();
require_once 'db_connect.php';
require_once 'Auth.php';

// Create Auth instance (it will handle database connection automatically)
$auth = new Auth();

// Destroy all session data
$_SESSION = array();

// If it's desired to kill the session, also delete the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Finally, destroy the session
session_destroy();

// Redirect to login page
header("Location: ../login.php");
exit();
?>