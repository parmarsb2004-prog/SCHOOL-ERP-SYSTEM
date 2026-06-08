<?php
// Ensure a session is active when header is requested directly
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

// If user is not logged in, redirect to login. This prevents direct access
// to header.php or any page that includes it without prior authentication.
if (empty($_SESSION['user_id'])) {
  header('Location: login.php');
  exit;
}

$current_page = basename($_SERVER['PHP_SELF'], '.php');
$user_name = htmlspecialchars($_SESSION['name'] ?? '');
$user_role = htmlspecialchars($_SESSION['role'] ?? '');
$initials = strtoupper(substr($user_name, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Shree Matrukrupa Chhagankunvarba School ERP</title>
<link rel="stylesheet" href="style.css">
<link rel="icon" href="logo.png" type="image/png">
</head>
<body>

<!-- HEADER -->
<header class="erp-header">
  <a href="dashboard.php" class="brand">
    <img src="logo.png" alt="School Logo">
    <div class="brand-text">
      <h1>Shree Matrukrupa Chhagankunvarba Secondary &amp; Higher Secondary School</h1>
      <span>Jari &bull; Est. 2009 &bull; ERP System</span>
    </div>
  </a>
  <div class="header-right">
    <div class="header-user">
      <div class="avatar"><?php echo $initials; ?></div>
      <div>
        <div style="font-weight:600;font-size:13px;"><?php echo $user_name; ?></div>
        <span class="header-badge"><?php echo $user_role; ?></span>
      </div>
    </div>
    <a href="change_password.php" class="btn-logout">🔑 Password</a>
    <a href="logout.php" class="btn-logout">↩ Logout</a>
  </div>
</header>

<div class="erp-layout">
<!-- SIDEBAR -->
<aside class="erp-sidebar">
  <div class="sidebar-section">
    <div class="sidebar-label">Navigation</div>
    <a href="dashboard.php" class="sidebar-link <?php echo $current_page=='dashboard'?'active':''; ?>">
      <span class="icon">🏠</span> Dashboard
    </a>
    <?php if($user_role == 'admin'): ?>
    <a href="attendance_report.php" class="sidebar-link <?php echo $current_page=='attendance_report'?'active':''; ?>">
      <span class="icon">📊</span> Attendance Report
    </a>
    <a href="manage_users.php" class="sidebar-link <?php echo $current_page=='manage_users'?'active':''; ?>">
      <span class="icon">👥</span> Manage Users
    </a>
    <a href="edit_users.php" class="sidebar-link <?php echo $current_page=='edit_users'?'active':''; ?>">
      <span class="icon">✏️</span> Edit / Delete Users
    </a>
    <div class="sidebar-label" style="margin-top:16px;">Finance</div>
    <a href="report.php" class="sidebar-link <?php echo $current_page=='report'?'active':''; ?>">
      <span class="icon">📄</span> Monthly Report PDF
    </a>
    <?php else: ?>
    <a href="attendance.php" class="sidebar-link <?php echo $current_page=='attendance'?'active':''; ?>">
      <span class="icon">✅</span> Mark Attendance
    </a>
    <a href="manage_users.php" class="sidebar-link <?php echo $current_page=='manage_users'?'active':''; ?>">
      <span class="icon">👤</span> Add Student
    </a>
    <?php endif; ?>
    <div class="sidebar-label" style="margin-top:16px;">Account</div>
    <a href="change_password.php" class="sidebar-link <?php echo $current_page=='change_password'?'active':''; ?>">
      <span class="icon">🔑</span> Change Password
    </a>
    <a href="logout.php" class="sidebar-link">
      <span class="icon">↩</span> Logout
    </a>
  </div>
</aside>

<!-- MAIN CONTENT STARTS -->
<main class="erp-main">
