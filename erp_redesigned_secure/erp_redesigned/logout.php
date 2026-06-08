<?php
include 'db.php';

$user_id = $_SESSION['user_id'] ?? 0;
if ($user_id) {
    log_activity($conn, $user_id, 'logout', 'User logged out');
}

// SECURITY FIX: Properly destroy session
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();
header("Location: login.php");
exit;
?>
