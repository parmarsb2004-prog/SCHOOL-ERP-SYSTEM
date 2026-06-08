<?php
function is_https_request(): bool {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
}

function force_https(): void {
    if (!is_https_request()) {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        header('Location: https://' . $host . $uri, true, 301);
        exit;
    }
}

function secure_session_start(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => is_https_request(),
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        session_start();
    }
}

function disable_error_display(): void {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(E_ALL);
}

function enforce_session_timeout(int $timeout_seconds = 1800): void {
    if (!empty($_SESSION['user_id'])) {
        $now = time();
        $last = $_SESSION['last_activity'] ?? $now;
        if ($now - $last > $timeout_seconds) {
            session_unset();
            session_destroy();
            header('Location: login.php?timeout=1');
            exit;
        }
        $_SESSION['last_activity'] = $now;
    }
}

function is_login_rate_limited(): bool {
    $limit = 5;
    $window = 900; // 15 minutes
    $now = time();
    $firstAttempt = $_SESSION['login_first_attempt'] ?? $now;
    $attempts = $_SESSION['login_attempts'] ?? 0;

    if ($firstAttempt + $window < $now) {
        $_SESSION['login_attempts'] = 0;
        $_SESSION['login_first_attempt'] = $now;
        return false;
    }

    return $attempts >= $limit;
}

function record_login_attempt(bool $success): void {
    $window = 900; // 15 minutes
    $now = time();

    if ($success) {
        $_SESSION['login_attempts'] = 0;
        $_SESSION['login_first_attempt'] = $now;
        return;
    }

    $firstAttempt = $_SESSION['login_first_attempt'] ?? $now;
    if ($firstAttempt + $window < $now) {
        $_SESSION['login_attempts'] = 1;
        $_SESSION['login_first_attempt'] = $now;
    } else {
        $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
    }
}

function ensure_activity_log_table($conn): void {
    static $created = false;
    if ($created || !$conn) {
        return;
    }

    $sql = "CREATE TABLE IF NOT EXISTS activity_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT DEFAULT 0,
        event VARCHAR(100) NOT NULL,
        details TEXT,
        ip_address VARCHAR(45),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    $conn->query($sql);
    $created = true;
}

function log_activity($conn, int $user_id, string $event, string $details = ''): void {
    if (!$conn) {
        return;
    }

    ensure_activity_log_table($conn);
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $stmt = $conn->prepare("INSERT INTO activity_log (user_id, event, details, ip_address) VALUES (?, ?, ?, ?)");
    if (!$stmt) {
        error_log("log_activity prepare failed: " . $conn->error);
        return;
    }
    $stmt->bind_param('isss', $user_id, $event, $details, $ip);
    $stmt->execute();
    $stmt->close();
}
