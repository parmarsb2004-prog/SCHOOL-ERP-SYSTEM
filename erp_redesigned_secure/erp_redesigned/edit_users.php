<?php
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php"); exit;
}

$success = $error = '';

// Fetch classes for dropdown
$classes_res = $conn->query("SELECT * FROM classes ORDER BY class_name");
$classes_list = [];
while ($c = $classes_res->fetch_assoc()) $classes_list[] = $c;

// ---- DELETE USER (now via POST with CSRF) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
  if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $error = "Invalid request. Please try again.";
  } else {
    $del_id = (int)$_POST['delete_id'];
    // Prevent self-delete
    if ($del_id === (int)$_SESSION['user_id']) {
      $error = "You cannot delete your own account!";
    } else {
      $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
      $stmt->bind_param("i", $del_id);
      $stmt->execute();
      $stmt->close();
      // Also remove from students table if exists (by user id)
      $stmt2 = $conn->prepare("DELETE FROM students WHERE id=?");
      $stmt2->bind_param("i", $del_id);
      $stmt2->execute();
      $stmt2->close();
      $success = "User deleted successfully.";
    }
  }
}

// ---- EDIT: Load user data into form ----
$edit_user = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $edit_user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// ---- SAVE EDIT ----
if (isset($_POST['save_edit'])) {
    $edit_id   = (int)$_POST['edit_id'];
    $new_name  = trim($_POST['name']);
    $new_role  = $_POST['role'];
    $class_id  = (int)$_POST['class_id'];
    $new_pass  = trim($_POST['new_password']);

    $allowed_roles = ['admin', 'teacher', 'student'];
    if (!in_array($new_role, $allowed_roles)) {
        $error = "Invalid role.";
    } elseif (empty($new_name)) {
        $error = "Name cannot be empty.";
    } else {
        if (!empty($new_pass)) {
            if (strlen($new_pass) < 6) {
                $error = "New password must be at least 6 characters.";
            } else {
                $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET name=?, role=?, assigned_class_id=?, password=? WHERE id=?");
                $stmt->bind_param("ssisi", $new_name, $new_role, $class_id, $hashed, $edit_id);
                $stmt->execute(); $stmt->close();
            }
        } else {
            $stmt = $conn->prepare("UPDATE users SET name=?, role=?, assigned_class_id=? WHERE id=?");
            $stmt->bind_param("ssii", $new_name, $new_role, $class_id, $edit_id);
            $stmt->execute(); $stmt->close();
        }
        if (empty($error)) {
            $success = "User updated successfully!";
            $edit_user = null;
        }
    }
}

// ---- FETCH ALL USERS ----
$users = $conn->query("SELECT u.*, c.class_name, c.section FROM users u LEFT JOIN classes c ON u.assigned_class_id=c.id ORDER BY u.role, u.name");

include 'header.php';
?>

<div class="page-title">✏️ Edit / Delete Users</div>
<div class="page-subtitle">Manage all users — edit details or remove accounts</div>

<?php if ($success): ?>
<div class="alert alert-success">✅ <?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-danger">⚠️ <?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($edit_user): ?>
<!-- EDIT FORM -->
<div style="max-width:520px;margin-bottom:28px;">
<div class="card" style="border-top:3px solid var(--accent);">
  <div class="card-title">✏️ Editing: <?php echo htmlspecialchars($edit_user['name']); ?></div>
  <form method="POST">
    <input type="hidden" name="edit_id" value="<?php echo $edit_user['id']; ?>">

    <div class="form-group">
      <label class="form-label">Full Name</label>
      <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($edit_user['name']); ?>" required>
    </div>
    <div class="form-group">
      <label class="form-label">Username <span style="color:var(--text-muted);font-weight:400;">(cannot change)</span></label>
      <input type="text" class="form-control" value="<?php echo htmlspecialchars($edit_user['username']); ?>" disabled>
    </div>
    <div class="form-group">
      <label class="form-label">Role</label>
      <select name="role" class="form-control">
        <option value="admin"   <?php if($edit_user['role']=='admin')   echo 'selected'; ?>>🛡️ Admin</option>
        <option value="teacher" <?php if($edit_user['role']=='teacher') echo 'selected'; ?>>👨‍🏫 Teacher</option>
        <option value="student" <?php if($edit_user['role']=='student') echo 'selected'; ?>>🎓 Student</option>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label">Assigned Class</label>
      <select name="class_id" class="form-control">
        <option value="0">— None —</option>
        <?php foreach ($classes_list as $c): ?>
        <option value="<?php echo $c['id']; ?>" <?php if($edit_user['assigned_class_id']==$c['id']) echo 'selected'; ?>>
          Class <?php echo htmlspecialchars($c['class_name'].'-'.$c['section']); ?>
        </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label">New Password <span style="color:var(--text-muted);font-weight:400;">(leave blank to keep current)</span></label>
      <input type="password" name="new_password" class="form-control" placeholder="Leave blank to keep current password" autocomplete="new-password">
    </div>
    <div style="display:flex;gap:12px;">
      <button name="save_edit" class="btn btn-accent">💾 Save Changes</button>
      <a href="edit_users.php" class="btn btn-outline">✕ Cancel</a>
    </div>
  </form>
</div>
</div>
<?php endif; ?>

<!-- USERS TABLE -->
<div class="card">
  <div class="card-title">👥 All Users</div>
  <div style="overflow-x:auto;">
  <table class="erp-table">
    <thead>
      <tr>
        <th>#</th>
        <th>Name</th>
        <th>Username</th>
        <th>Role</th>
        <th>Class</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
    <?php
    $i = 1;
    while ($u = $users->fetch_assoc()):
      $is_self = ($u['id'] == $_SESSION['user_id']);
    ?>
    <tr <?php if($is_self) echo 'style="background:#f0f7ff;"'; ?>>
      <td><?php echo $i++; ?></td>
      <td>
        <strong><?php echo htmlspecialchars($u['name']); ?></strong>
        <?php if($is_self) echo ' <span style="font-size:11px;color:var(--accent);font-weight:600;">(You)</span>'; ?>
      </td>
      <td style="color:var(--text-muted);"><?php echo htmlspecialchars($u['username']); ?></td>
      <td>
        <?php
        $badge = $u['role'] === 'admin' ? 'badge-admin' : ($u['role'] === 'teacher' ? 'badge-teacher' : 'badge-present');
        $icon  = $u['role'] === 'admin' ? '🛡️' : ($u['role'] === 'teacher' ? '👨‍🏫' : '🎓');
        ?>
        <span class="badge <?php echo $badge; ?>"><?php echo $icon . ' ' . ucfirst($u['role']); ?></span>
      </td>
      <td>
        <?php echo $u['class_name'] ? htmlspecialchars('Class '.$u['class_name'].'-'.$u['section']) : '<span style="color:var(--text-muted);">—</span>'; ?>
      </td>
      <td>
        <div style="display:flex;gap:8px;">
          <a href="edit_users.php?edit=<?php echo $u['id']; ?>" class="btn btn-outline btn-sm">✏️ Edit</a>
          <?php if (!$is_self): ?>
          <form method="POST" style="display:inline;" onsubmit="return confirm('Delete <?php echo htmlspecialchars(addslashes($u['name'])); ?>? This cannot be undone!')">
            <?php echo csrf_input_field(); ?>
            <input type="hidden" name="delete_id" value="<?php echo $u['id']; ?>">
            <button type="submit" class="btn btn-danger btn-sm">🗑️ Delete</button>
          </form>
          <?php endif; ?>
        </div>
      </td>
    </tr>
    <?php endwhile; ?>
    </tbody>
  </table>
  </div>
</div>

<?php include 'footer.php'; ?>
