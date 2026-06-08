<?php 
include 'db.php';

// SECURITY FIX 6: Proper auth check with redirect
if (!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit; // CRITICAL: always exit after redirect
}

// SECURITY FIX 7: Use prepared statements - NO raw user data in SQL
if (isset($_POST['add_entry']) && $_SESSION['role'] == 'admin') {
  if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $error_msg = "Invalid request. Please try again.";
  } else {
    $type   = $_POST['type'];
    $amount = (float)$_POST['amount']; // SECURITY FIX 8: Cast to float
    $desc   = trim($_POST['description']);
    $user_id = (int)$_SESSION['user_id'];

    // Whitelist type values
    if (!in_array($type, ['Income', 'Expense'])) {
        $error_msg = "Invalid entry type.";
    } elseif ($amount <= 0) {
        $error_msg = "Amount must be greater than 0.";
    } elseif (empty($desc)) {
        $error_msg = "Description cannot be empty.";
    } else {
        $date = date('Y-m-d'); 
        $time = date('H:i:s');
        // SECURITY FIX 9: Prepared statement instead of string interpolation
        $stmt = $conn->prepare("INSERT INTO daily_accounts (entry_date, entry_time, type, amount, description, entered_by) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssdsi", $date, $time, $type, $amount, $desc, $user_id);
        $stmt->execute();
        $stmt->close();
        log_activity($conn, $user_id, 'daily_entry_added', 'Added entry: ' . $type . ' ₹' . number_format($amount, 2));
        $success_msg = "Entry added successfully!";
    }
  }
}

$today = date('Y-m-d');
// SECURITY FIX 10: $today is server-generated, safe without preparation
$entries = $conn->query("SELECT * FROM daily_accounts WHERE entry_date='$today' ORDER BY entry_time DESC");

// Calendar view with prepared statement
if (isset($_GET['view_date'])) {
    // SECURITY FIX 11: Validate date format strictly
    $view_date = $_GET['view_date'];
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $view_date)) {
        $view_date = date('Y-m-d'); // fallback to today if invalid
    }
    $stmt = $conn->prepare("SELECT * FROM daily_accounts WHERE entry_date=?");
    $stmt->bind_param("s", $view_date);
    $stmt->execute();
    $old_entries = $stmt->get_result();
    $stmt->close();
}

include 'header.php';
?>

<div class="page-title">Dashboard</div>
<div class="page-subtitle">Welcome back, <?php echo htmlspecialchars($_SESSION['name']); ?> — <?php echo date('l, d F Y'); ?></div>

<?php if (isset($success_msg)): ?>
<div class="alert alert-success">✅ <?php echo htmlspecialchars($success_msg); ?></div>
<?php endif; ?>
<?php if (isset($error_msg)): ?>
<div class="alert alert-danger">⚠️ <?php echo htmlspecialchars($error_msg); ?></div>
<?php endif; ?>

<?php if ($_SESSION['role'] == 'admin'): ?>

<!-- QUICK ACTIONS -->
<div class="action-grid" style="margin-bottom:28px;">
  <a href="manage_users.php" class="action-card">
    <div class="ac-icon">👥</div>
    <div class="ac-label">Add Teacher / Student</div>
  </a>
  <a href="edit_users.php" class="action-card">
    <div class="ac-icon">✏️</div>
    <div class="ac-label">Edit / Delete Users</div>
  </a>
  <a href="attendance_report.php" class="action-card">
    <div class="ac-icon">📊</div>
    <div class="ac-label">Attendance Reports</div>
  </a>
  <a href="report.php" class="action-card">
    <div class="ac-icon">📄</div>
    <div class="ac-label">Monthly PDF Report</div>
  </a>
</div>

<!-- DAILY ACCOUNTS -->
<div class="card" style="margin-bottom:24px;">
  <div class="card-title">💰 Daily Hisab Kitab — <?php echo date('d M Y'); ?></div>

  <form method="POST" style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:20px;align-items:flex-end;">
    <?php echo csrf_input_field(); ?>
    <div class="form-group" style="margin:0;min-width:140px;">
      <label class="form-label">Type</label>
      <select name="type" class="form-control" required>
        <option value="Income">📈 Income</option>
        <option value="Expense">📉 Expense</option>
      </select>
    </div>
    <div class="form-group" style="margin:0;min-width:160px;">
      <label class="form-label">Amount (₹)</label>
      <input type="number" step="0.01" min="0.01" name="amount" class="form-control" placeholder="0.00" required>
    </div>
    <div class="form-group" style="margin:0;flex:1;min-width:200px;">
      <label class="form-label">Description</label>
      <input type="text" name="description" class="form-control" placeholder="Enter description..." maxlength="255" required>
    </div>
    <button name="add_entry" class="btn btn-accent">➕ Add Entry</button>
  </form>

  <div style="overflow-x:auto;">
  <table class="erp-table">
    <thead>
      <tr>
        <th>Time</th><th>Type</th><th>Amount</th><th>Description</th>
      </tr>
    </thead>
    <tbody>
    <?php 
    $total_income = 0; $total_expense = 0;
    if ($entries && $entries->num_rows > 0):
      while ($row = $entries->fetch_assoc()):
        if ($row['type'] == 'Income') $total_income += $row['amount']; 
        else $total_expense += $row['amount'];
    ?>
      <tr>
        <td><?php echo date('h:i A', strtotime($row['entry_time'])); ?></td>
        <td><span class="badge badge-<?php echo strtolower($row['type']); ?>"><?php echo htmlspecialchars($row['type']); ?></span></td>
        <td><strong>₹<?php echo number_format($row['amount'], 2); ?></strong></td>
        <!-- SECURITY FIX 12: Always htmlspecialchars output -->
        <td><?php echo htmlspecialchars($row['description']); ?></td>
      </tr>
    <?php endwhile; else: ?>
      <tr><td colspan="4" style="text-align:center;color:var(--text-muted);padding:24px;">No entries for today yet.</td></tr>
    <?php endif; ?>
    </tbody>
    <tfoot>
      <tr style="background:#f0f7ff;">
        <td colspan="2"><strong>📈 Total Income</strong></td>
        <td colspan="2" style="color:var(--success);font-weight:700;">₹<?php echo number_format($total_income, 2); ?></td>
      </tr>
      <tr style="background:#fff5f5;">
        <td colspan="2"><strong>📉 Total Expense</strong></td>
        <td colspan="2" style="color:var(--danger);font-weight:700;">₹<?php echo number_format($total_expense, 2); ?></td>
      </tr>
      <tr class="gold-row">
        <td colspan="2"><strong>💰 Net Balance</strong></td>
        <td colspan="2" style="color:var(--primary);font-weight:800;font-size:16px;">₹<?php echo number_format($total_income - $total_expense, 2); ?></td>
      </tr>
    </tfoot>
  </table>
  </div>
</div>

<!-- CALENDAR VIEW -->
<div class="card" style="margin-bottom:24px;">
  <div class="card-title">📅 View Previous Entries</div>
  <form method="GET" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
    <div class="form-group" style="margin:0;">
      <label class="form-label">Select Date</label>
      <input type="date" name="view_date" class="form-control" value="<?php echo htmlspecialchars($_GET['view_date'] ?? date('Y-m-d')); ?>">
    </div>
    <button class="btn btn-primary">🔍 View Entries</button>
  </form>

  <?php if (isset($old_entries) && $old_entries): ?>
  <div style="margin-top:20px;overflow-x:auto;">
    <table class="erp-table">
      <thead><tr><th>Time</th><th>Type</th><th>Amount</th><th>Description</th></tr></thead>
      <tbody>
      <?php 
      $vi=0; $vt_in=0; $vt_ex=0;
      while ($row = $old_entries->fetch_assoc()): 
        if ($row['type']=='Income') $vt_in+=$row['amount']; else $vt_ex+=$row['amount'];
        $vi++;
      ?>
        <tr>
          <td><?php echo date('h:i A', strtotime($row['entry_time'])); ?></td>
          <td><span class="badge badge-<?php echo strtolower($row['type']); ?>"><?php echo htmlspecialchars($row['type']); ?></span></td>
          <td><strong>₹<?php echo number_format($row['amount'], 2); ?></strong></td>
          <td><?php echo htmlspecialchars($row['description']); ?></td>
        </tr>
      <?php endwhile; ?>
      <?php if ($vi == 0): ?>
        <tr><td colspan="4" style="text-align:center;color:var(--text-muted);padding:20px;">No entries found for <?php echo htmlspecialchars($view_date); ?></td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<!-- MONTHLY REPORT -->
<div class="card">
  <div class="card-title">📊 Monthly Report</div>
  <form action="report.php" method="GET" target="_blank" style="display:flex;gap:12px;align-items:flex-end;">
    <div class="form-group" style="margin:0;">
      <label class="form-label">Select Month</label>
      <input type="month" name="month" class="form-control" value="<?php echo date('Y-m'); ?>" required>
    </div>
    <button type="submit" class="btn btn-accent">📥 Download PDF Report</button>
  </form>
</div>

<?php else: ?>
<!-- TEACHER PANEL -->
<div class="action-grid">
  <a href="attendance.php" class="action-card">
    <div class="ac-icon">✅</div>
    <div class="ac-label">Mark Today's Attendance</div>
  </a>
  <a href="manage_users.php" class="action-card">
    <div class="ac-icon">👤</div>
    <div class="ac-label">Add Student</div>
  </a>
</div>
<?php endif; ?>

<?php include 'footer.php'; ?>
