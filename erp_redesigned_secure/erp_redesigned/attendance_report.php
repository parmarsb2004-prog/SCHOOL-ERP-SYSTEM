<?php 
include 'db.php';

// SECURITY FIX 18: Admin-only, strict check + exit
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { 
    header("Location: login.php"); 
    exit; // SECURITY FIX 19: Never use die("Access Denied") alone - redirect properly
}

$classes = $conn->query("SELECT * FROM classes ORDER BY class_name");

$report_data = null;
$class_info = null;
$view_date = null;
$present = $absent = $not_marked = 0;

if (isset($_GET['date'], $_GET['class_id'])) {
    // SECURITY FIX 20: Validate date format
    $view_date = $_GET['date'];
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $view_date)) {
        $view_date = date('Y-m-d');
    }
    $class_id = (int)$_GET['class_id'];

    // SECURITY FIX 21: Prepared statement
    $stmt = $conn->prepare("SELECT * FROM classes WHERE id=?");
    $stmt->bind_param("i", $class_id);
    $stmt->execute();
    $class_info = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $stmt = $conn->prepare(
        "SELECT s.roll_no, s.name, IFNULL(a.status, 'Not Marked') as status 
         FROM students s 
         LEFT JOIN attendance a ON s.id=a.student_id AND a.date=? 
         WHERE s.class_id=? 
         ORDER BY s.roll_no"
    );
    $stmt->bind_param("si", $view_date, $class_id);
    $stmt->execute();
    $report_data = $stmt->get_result();
    $stmt->close();
}

include 'header.php';
?>

<div class="page-title">📊 Attendance Report</div>
<div class="page-subtitle">View and analyze student attendance by class and date</div>

<div class="card" style="margin-bottom:24px;">
  <div class="card-title">🔍 Filter Report</div>
  <form method="GET" style="display:flex;gap:16px;flex-wrap:wrap;align-items:flex-end;">
    <div class="form-group" style="margin:0;">
      <label class="form-label">Date</label>
      <input type="date" name="date" class="form-control" 
             value="<?php echo htmlspecialchars($_GET['date'] ?? date('Y-m-d')); ?>" required>
    </div>
    <div class="form-group" style="margin:0;min-width:200px;">
      <label class="form-label">Class</label>
      <select name="class_id" class="form-control" required>
        <option value="">— Select Class —</option>
        <?php while ($c = $classes->fetch_assoc()): ?>
        <option value="<?php echo $c['id']; ?>" 
          <?php if (isset($_GET['class_id']) && (int)$_GET['class_id'] == $c['id']) echo 'selected'; ?>>
          Class <?php echo htmlspecialchars($c['class_name'] . '-' . $c['section']); ?>
        </option>
        <?php endwhile; ?>
      </select>
    </div>
    <button class="btn btn-primary">📋 View Report</button>
  </form>
</div>

<?php if ($report_data && $class_info): ?>
<div class="card">
  <div class="card-title">
    📋 Class <?php echo htmlspecialchars($class_info['class_name'] . '-' . $class_info['section']); ?> 
    — <?php echo date('d M Y', strtotime($view_date)); ?>
  </div>
  
  <!-- Temporarily buffer data for stats -->
  <?php
  $rows = [];
  while ($row = $report_data->fetch_assoc()) {
      $rows[] = $row;
      if ($row['status'] == 'Present') $present++;
      elseif ($row['status'] == 'Absent') $absent++;
      else $not_marked++;
  }
  $total_s = count($rows);
  $pct = $total_s > 0 ? round(($present / $total_s) * 100) : 0;
  ?>

  <!-- Stats -->
  <div class="grid-4" style="margin-bottom:24px;">
    <div class="stat-card">
      <div class="stat-icon">👥</div>
      <div class="stat-value"><?php echo $total_s; ?></div>
      <div class="stat-label">Total Students</div>
    </div>
    <div class="stat-card" style="border-top-color:var(--success);">
      <div class="stat-icon">✅</div>
      <div class="stat-value" style="color:var(--success);"><?php echo $present; ?></div>
      <div class="stat-label">Present</div>
    </div>
    <div class="stat-card" style="border-top-color:var(--danger);">
      <div class="stat-icon">❌</div>
      <div class="stat-value" style="color:var(--danger);"><?php echo $absent; ?></div>
      <div class="stat-label">Absent</div>
    </div>
    <div class="stat-card" style="border-top-color:var(--accent);">
      <div class="stat-icon">📊</div>
      <div class="stat-value" style="color:var(--accent);"><?php echo $pct; ?>%</div>
      <div class="stat-label">Attendance %</div>
    </div>
  </div>

  <div style="overflow-x:auto;">
  <table class="erp-table">
    <thead>
      <tr><th>Roll No</th><th>Student Name</th><th>Status</th></tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $row): ?>
    <tr>
      <td><strong><?php echo htmlspecialchars($row['roll_no']); ?></strong></td>
      <td><?php echo htmlspecialchars($row['name']); ?></td>
      <td>
        <?php 
        $badge_class = $row['status'] == 'Present' ? 'badge-present' : ($row['status'] == 'Absent' ? 'badge-absent' : '');
        ?>
        <span class="badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars($row['status']); ?></span>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>
<?php endif; ?>

<?php include 'footer.php'; ?>
