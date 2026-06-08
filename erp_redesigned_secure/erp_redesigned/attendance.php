<?php 
include 'db.php';

// SECURITY FIX 13: Strict auth check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') { 
    header("Location: login.php"); 
    exit; 
}

$user_id = (int)$_SESSION['user_id'];

// SECURITY FIX 14: Prepared statement for fetching teacher
$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$teacher = $stmt->get_result()->fetch_assoc();
$stmt->close();

$class_id = (int)$teacher['assigned_class_id'];

if (isset($_POST['submit_attendance'])) {
  if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $msg = "Invalid request. Please try again.";
  } else {
    $date = date('Y-m-d');
    $saved = 0;
    // SECURITY FIX 15: Validate each status value via whitelist
    if (isset($_POST['status']) && is_array($_POST['status'])) {
        foreach ($_POST['status'] as $student_id => $status) {
            $student_id = (int)$student_id;
            if (!in_array($status, ['Present', 'Absent'])) continue; // whitelist
            
            // SECURITY FIX 16: Prepared statements for all INSERTs
            $chk = $conn->prepare("SELECT id FROM attendance WHERE student_id=? AND date=?");
            $chk->bind_param("is", $student_id, $date);
            $chk->execute();
            $chk->store_result();
            if ($chk->num_rows == 0) {
                $chk->close();
                $ins = $conn->prepare("INSERT INTO attendance (student_id, class_id, date, status, marked_by) VALUES (?, ?, ?, ?, ?)");
                $ins->bind_param("iissi", $student_id, $class_id, $date, $status, $user_id);
                $ins->execute();
                $ins->close();
                $saved++;
            } else {
                $chk->close();
            }
        }
    }
    $msg = "Attendance saved for $saved students!";
}

// SECURITY FIX 17: Prepared statements for data fetch
$stmt = $conn->prepare("SELECT * FROM students WHERE class_id=? ORDER BY roll_no");
$stmt->bind_param("i", $class_id);
$stmt->execute();
$students = $stmt->get_result();
$stmt->close();

$stmt = $conn->prepare("SELECT * FROM classes WHERE id=?");
$stmt->bind_param("i", $class_id);
$stmt->execute();
$class_name = $stmt->get_result()->fetch_assoc();
$stmt->close();

include 'header.php';
?>

<div class="page-title">✅ Mark Attendance</div>
<div class="page-subtitle">
  Class <?php echo htmlspecialchars($class_name['class_name'] . '-' . $class_name['section']); ?> &bull; 
  <?php echo date('l, d F Y'); ?>
</div>

<?php if (isset($msg)): ?>
<div class="alert alert-success">✅ <?php echo htmlspecialchars($msg); ?></div>
<?php endif; ?>

<div class="card">
  <div class="card-title">📋 Student List</div>
  
  <form method="POST">
    <?php echo csrf_input_field(); ?>
  <div style="overflow-x:auto;">
  <table class="erp-table">
    <thead>
      <tr>
        <th style="width:80px;">Roll No</th>
        <th>Student Name</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
    <?php 
    $today = date('Y-m-d');
    $total = 0; $present_count = 0;
    while ($stu = $students->fetch_assoc()):
        $sid = (int)$stu['id'];
        $chk = $conn->prepare("SELECT status FROM attendance WHERE student_id=? AND date=?");
        $chk->bind_param("is", $sid, $today);
        $chk->execute();
        $att = $chk->get_result()->fetch_assoc();
        $chk->close();
        $current_status = $att['status'] ?? '';
        if ($current_status == 'Present') $present_count++;
        $total++;
    ?>
    <tr>
      <td><strong><?php echo htmlspecialchars($stu['roll_no']); ?></strong></td>
      <td><?php echo htmlspecialchars($stu['name']); ?></td>
      <td>
        <div class="radio-group">
          <label class="radio-label radio-present">
            <input type="radio" name="status[<?php echo $sid; ?>]" value="Present" 
              <?php if ($current_status == 'Present') echo 'checked'; ?> required>
            ✅ Present
          </label>
          <label class="radio-label radio-absent">
            <input type="radio" name="status[<?php echo $sid; ?>]" value="Absent" 
              <?php if ($current_status == 'Absent') echo 'checked'; ?>>
            ❌ Absent
          </label>
        </div>
      </td>
    </tr>
    <?php endwhile; ?>
    </tbody>
  </table>
  </div>

  <div style="display:flex;justify-content:space-between;align-items:center;margin-top:20px;flex-wrap:wrap;gap:12px;">
    <div style="font-size:13px;color:var(--text-muted);">
      Total Students: <strong><?php echo $total; ?></strong> &bull; 
      Already Marked Present: <strong style="color:var(--success);"><?php echo $present_count; ?></strong>
    </div>
    <button name="submit_attendance" class="btn btn-accent">💾 Submit Attendance</button>
  </div>
  </form>
</div>

<?php include 'footer.php'; ?>
