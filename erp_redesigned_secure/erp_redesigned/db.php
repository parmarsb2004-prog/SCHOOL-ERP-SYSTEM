<?php
require_once __DIR__ . '/security.php';

secure_session_start();

if (getenv('FORCE_HTTPS') === '1') {
    force_https();
}

if (getenv('PRODUCTION') === '1') {
    disable_error_display();
}

enforce_session_timeout(1800);

// Security HTTP headers
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:;");
if (is_https_request()) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
}

// Include CSRF helpers
require_once __DIR__ . '/csrf.php';

// SECURITY FIX 1: Move credentials to environment variables or config outside web root
// SECURITY FIX 2: Never use empty password for DB in production
// SECURITY FIX 3: Use environment variables for sensitive config
$db_host = getenv('DB_HOST') ?: 'localhost';  // ← ye theek hai
$db_user = getenv('DB_USER') ?: 'root';       // ← XAMPP mein root hi rehta hai
$db_pass = getenv('DB_PASS') ?: '';           // ← XAMPP mein password blank hota hai
$db_name = getenv('DB_NAME') ?: 'erpjadi';   // ← ye theek hai

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    // SECURITY FIX 4: Never expose DB error details to browser
    error_log("DB Connection failed: " . $conn->connect_error);
    die("Database connection error. Please contact administrator.");
}

// SECURITY FIX 5: Set charset to prevent charset-based injection
$conn->set_charset("utf8mb4");

// SECURITY FIX 6: Create activity log table if it does not exist
ensure_activity_log_table($conn);

/**
 * SECURITY HELPER: Safe query using prepared statements
 * Use this function instead of direct $conn->query() for user input
 * 
 * Usage: safe_query($conn, "SELECT * FROM users WHERE id=?", "i", [$id])
 */
function safe_query($conn, $sql, $types = '', $params = []) {
    if (empty($params)) {
        return $conn->query($sql);
    }
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error);
        return false;
    }
    if (!empty($types) && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt->get_result();
}
?>
