<?php
// =========================================================================
// LOGOUT HANDLER
// =========================================================================

// 1. Initialize the session
session_start();

// 2. Unset all of the session variables
$_SESSION = array();

// 3. Delete the session cookie (if it exists)
// This is important for completely destroying the session on the client side
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 4. Destroy the session
session_destroy();

// 5. Redirect to Home Page
header("Location: index.php");
exit();
?>