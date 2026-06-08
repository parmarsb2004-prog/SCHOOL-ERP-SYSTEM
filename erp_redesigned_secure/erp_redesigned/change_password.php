<?php 
include 'db.php';

// SECURITY FIX 22: Auth check with exit
if (!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit; 
}

$user_id = (int)$_SESSION['user_id'];
$error = $success = '';

if (isset($_POST['change_pass'])) {
  if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $error = "Invalid request. Please try again.";
  } else {
    $old_pass     = $_POST['old_password'];
    $new_pass     = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];

    // SECURITY FIX 23: Fetch with prepared statement
    $stmt = $conn->prepare("SELECT password FROM users WHERE id=?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user || !password_verify($old_pass, $user['password'])) {
        $error = "Old password is incorrect!";
    } elseif ($new_pass !== $confirm_pass) {
        $error = "New password and confirm password do not match!";
    } elseif (strlen($new_pass) < 8) {
        // SECURITY FIX 24: Increased minimum from 6 to 8 chars
        $error = "Password must be at least 8 characters long!";
    } elseif (!preg_match('/[A-Z]/', $new_pass) || !preg_match('/[0-9]/', $new_pass)) {
        // SECURITY FIX 25: Enforce strong password (uppercase + number)
        $error = "Password must contain at least one uppercase letter and one number!";
    } else {
        $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
        // SECURITY FIX 26: Prepared statement for UPDATE
        $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
        $stmt->bind_param("si", $hashed, $user_id);
        $stmt->execute();
        $stmt->close();
        log_activity($conn, $user_id, 'password_changed', 'User changed password');
        $success = "Password changed successfully!";
    }
  }
}

include 'header.php';
?>

<div class="page-title">🔑 Change Password</div>
<div class="page-subtitle">Update your account password. Use a strong password for security.</div>

<div style="max-width:480px;">
  <div class="card">
    <div class="card-title">🔒 New Password</div>

    <?php if ($success): ?>
    <div class="alert alert-success">✅ <?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-danger">⚠️ <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST">
      <?php echo csrf_input_field(); ?>
      <div class="form-group">
        <label class="form-label">Current Password</label>
        <input type="password" name="old_password" class="form-control" placeholder="Enter current password" required>
      </div>
      <div class="form-group">
        <label class="form-label">New Password</label>
        <input type="password" name="new_password" class="form-control" placeholder="Min. 8 chars, 1 uppercase, 1 number" required>
      </div>
      <div class="form-group">
        <label class="form-label">Confirm New Password</label>
        <input type="password" name="confirm_password" class="form-control" placeholder="Repeat new password" required>
      </div>

      <div class="alert alert-warning" style="margin-bottom:18px;">
        🛡️ Password must be at least 8 characters with one uppercase letter and one number.
      </div>

      <button name="change_pass" class="btn btn-primary" style="width:100%;">🔑 Change Password</button>
    </form>
  </div>
</div>

<?php include 'footer.php'; ?>
