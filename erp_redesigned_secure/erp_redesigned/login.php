<?php
include 'db.php';

// If already logged in, redirect
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';
if (isset($_GET['timeout'])) {
    $error = "Your session timed out due to inactivity. Please log in again.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (is_login_rate_limited()) {
      $error = "Too many failed login attempts. Please wait 15 minutes and try again.";
  } elseif (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $error = "Invalid request. Please try again.";
  } else {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = "Please enter username and password.";
    } else {
        // SECURITY FIX: Prepared statement for login
        $stmt = $conn->prepare("SELECT id, name, role, password FROM users WHERE username=? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            // SECURITY FIX: Regenerate session ID on login (prevents session fixation)
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['role']    = $user['role'];
            record_login_attempt(true);
            log_activity($conn, $user['id'], 'login_success', 'User logged in successfully');
            header("Location: dashboard.php");
            exit;
        } else {
            // SECURITY FIX: Generic error message (don't reveal if username exists)
            $error = "Invalid username or password.";
            record_login_attempt(false);
            log_activity($conn, 0, 'login_failed', 'Login attempt for username: ' . $username);
        }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — School ERP</title>
<link rel="stylesheet" href="style.css">
<link rel="icon" href="logo.png" type="image/png">
</head>
<body>
<div class="login-bg">
  <div class="login-card">
    <div class="login-logo">
      <img src="logo.png" alt="School Logo">
      <h2>Shree Matrukrupa Chhagankunvarba<br>Secondary &amp; Higher Secondary School</h2>
      <p>Jari &bull; Est. 2009 &bull; ERP Portal</p>
    </div>

    <div class="login-divider">Sign In to Continue</div>

    <?php if ($error): ?>
    <div class="alert alert-danger">⚠️ <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
      <?php echo csrf_input_field(); ?>
      <div class="form-group">
        <label class="form-label">Username</label>
        <input type="text" name="username" class="form-control" placeholder="Enter your username" 
               required autocomplete="username">
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" placeholder="Enter your password" 
               required autocomplete="current-password">
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:12px;">
        🔓 Login to ERP
      </button>
    </form>

    <p style="text-align:center;font-size:12px;color:var(--text-muted);margin-top:20px;">
      Forgot password? Contact your administrator.
    </p>
  </div>
</div>
</body>
</html>
