<?php
include 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

// Teachers can only add students; admins can add both
$role = $_SESSION['role'];
if (!in_array($role, ['admin', 'teacher'])) { header("Location: dashboard.php"); exit; }

$success = $error = '';

// Fetch classes for dropdown
$classes = $conn->query("SELECT * FROM classes ORDER BY class_name");

// Handle form submission
if (isset($_POST['add_user'])) {
  if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $error = "Invalid request. Please try again.";
  } else {
    $new_name     = trim($_POST['name']);
    $new_username = trim($_POST['username']);
    $new_password = trim($_POST['password']);
    $new_role     = $_POST['new_role'] ?? 'student';
    $class_id     = (int)($_POST['class_id'] ?? 0);
    $roll_no      = trim($_POST['roll_no'] ?? '');

    // Whitelist role
    $allowed_roles = $role === 'admin' ? ['admin', 'teacher', 'student'] : ['student'];
    if (!in_array($new_role, $allowed_roles)) {
        $error = "Invalid role selected.";
    } elseif (empty($new_name) || empty($new_username) || empty($new_password)) {
        $error = "All fields are required.";
    } elseif (strlen($new_password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        // Check username duplicate
        $chk = $conn->prepare("SELECT id FROM users WHERE username=?");
        $chk->bind_param("s", $new_username);
        $chk->execute();
        $chk->store_result();
        if ($chk->num_rows > 0) {
            $error = "Username '$new_username' already exists!";
        } else {
            $chk->close();
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);

            if ($new_role === 'student') {
                // Insert into users
                $stmt = $conn->prepare("INSERT INTO users (name, username, password, role, assigned_class_id) VALUES (?, ?, ?, 'student', ?)");
                $stmt->bind_param("sssi", $new_name, $new_username, $hashed, $class_id);
                $stmt->execute();
                $user_id = $stmt->insert_id;
                $stmt->close();

                // Insert into students table too
                $stmt2 = $conn->prepare("INSERT INTO students (name, username, class_id, roll_no) VALUES (?, ?, ?, ?)");
                $stmt2->bind_param("ssis", $new_name, $new_username, $class_id, $roll_no);
                $stmt2->execute();
                $stmt2->close();
            } else {
                // Teacher or Admin
                $assigned_class = $new_role === 'teacher' ? $class_id : 0;
                $stmt = $conn->prepare("INSERT INTO users (name, username, password, role, assigned_class_id) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssi", $new_name, $new_username, $hashed, $new_role, $assigned_class);
                $stmt->execute();
                $stmt->close();
            }
            $success = ucfirst($new_role) . " '$new_name' added successfully!";
        }
        if (isset($chk) && !$chk->errno) {} // already closed above
    }
}

include 'header.php';
?>

<div class="page-title">👥 Manage Users</div>
<div class="page-subtitle">Add new students<?php echo $role === 'admin' ? ', teachers, or admins' : ''; ?> to the system</div>

<?php if ($success): ?>
<div class="alert alert-success">✅ <?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-danger">⚠️ <?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div style="max-width:560px;">
<div class="card">
  <div class="card-title">➕ Add New User</div>

  <form method="POST" id="addForm">
    <?php echo csrf_input_field(); ?>
    <div class="form-group">
      <label class="form-label">Full Name</label>
      <input type="text" name="name" class="form-control" placeholder="Enter full name" maxlength="100" required>
    </div>

    <div class="form-group">
      <label class="form-label">Username</label>
      <input type="text" name="username" class="form-control" placeholder="Login username" maxlength="50" required autocomplete="off">
    </div>

    <div class="form-group">
      <label class="form-label">Password</label>
      <input type="password" name="password" class="form-control" placeholder="Min. 6 characters" required autocomplete="new-password">
    </div>

    <?php if ($role === 'admin'): ?>
    <div class="form-group">
      <label class="form-label">Role</label>
      <select name="new_role" class="form-control" id="roleSelect" onchange="toggleFields()">
        <option value="student">🎓 Student</option>
        <option value="teacher">👨‍🏫 Teacher</option>
        <option value="admin">🛡️ Admin</option>
      </select>
    </div>
    <?php else: ?>
    <input type="hidden" name="new_role" value="student">
    <?php endif; ?>

    <div id="classField" class="form-group">
      <label class="form-label">Assign Class</label>
      <select name="class_id" class="form-control">
        <option value="">— Select Class —</option>
        <?php
        // Reset classes pointer
        $classes->data_seek(0);
        while ($c = $classes->fetch_assoc()): ?>
        <option value="<?php echo $c['id']; ?>">
          Class <?php echo htmlspecialchars($c['class_name'] . '-' . $c['section']); ?>
        </option>
        <?php endwhile; ?>
      </select>
    </div>

    <div id="rollField" class="form-group">
      <label class="form-label">Roll Number <span style="color:var(--text-muted);font-weight:400;">(Students only)</span></label>
      <input type="text" name="roll_no" class="form-control" placeholder="e.g. 01" maxlength="10">
    </div>

    <button name="add_user" class="btn btn-accent" style="width:100%;justify-content:center;">
      ➕ Add User
    </button>
  </form>
</div>
</div>

<script>
function toggleFields() {
  const role = document.getElementById('roleSelect')?.value;
  const rollField = document.getElementById('rollField');
  if (role === 'admin') {
    document.getElementById('classField').style.display = 'none';
    rollField.style.display = 'none';
  } else {
    document.getElementById('classField').style.display = '';
    rollField.style.display = role === 'student' ? '' : 'none';
  }
}
</script>

<?php include 'footer.php'; ?>
