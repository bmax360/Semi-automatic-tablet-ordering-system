<?php
require '../auth/auth.php';
require '../config/db.php';

checkAdmin();

/* ===========================
   GET USER
=========================== */
if (!isset($_GET['id'])) {
    header("Location: users.php");
    exit;
}

$user_id = intval($_GET['id']);

$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User not found");
}

if ($user['email'] === 'admin@gmail.com') {
    die("This account can only be managed from the profile page.");
}

$roles = $conn->query("SELECT * FROM roles")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {

    $stmt = $conn->prepare("
        UPDATE users 
        SET username=?, email=?, role_id=?, status=? 
        WHERE id=?
    ");
    $stmt->execute([
        $_POST['username'],
        $_POST['email'],
        $_POST['role_id'],
        $_POST['status'],
        $user_id
    ]);

    header("Location: users.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {

    if ($_SESSION['user_id'] == $user_id) {
        die("You cannot delete your own account.");
    }

    $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
    $stmt->execute([$user_id]);

    header("Location: users.php");
    exit;
}

$title = "Edit User";
$activePage = "users";

ob_start();
?>

<style>
body {
  background: #f4f4f4;
}

.edit-card {
  max-width: 650px;
  margin: auto;
  border-radius: 16px;
  overflow: hidden;
}

.edit-header {
  background: linear-gradient(135deg, #000, #b00000);
  color: #fff;
  padding: 20px 24px;
}

.form-control,
.form-select {
  border-radius: 10px;
}

.form-control:focus,
.form-select:focus {
  border-color: #b00000;
  box-shadow: 0 0 0 0.15rem rgba(176,0,0,.25);
}

.btn-danger {
  background-color: #b00000;
  border: none;
}

.btn-danger:hover {
  background-color: #900000;
}

.btn-outline-danger:hover {
  background-color: #b00000;
  color: #fff;
}
</style>

<div class="card edit-card shadow-sm border-0">

  <!-- HEADER -->
  <div class="edit-header">
    <h4 class="fw-bold mb-0">Edit User Account</h4>
    <small class="opacity-75">Modify user details and permissions</small>
  </div>

  <!-- BODY -->
  <div class="card-body p-4">

    <form method="POST">

      <div class="mb-3">
        <label class="form-label fw-semibold">Username</label>
        <input type="text" name="username" class="form-control"
               value="<?= htmlspecialchars($user['username']) ?>" required>
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Email</label>
        <input type="email" name="email" class="form-control"
               value="<?= htmlspecialchars($user['email']) ?>" required>
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Role</label>
        <select name="role_id" class="form-select">
          <?php foreach ($roles as $r): ?>
            <option value="<?= $r['id'] ?>"
              <?= $r['id'] == $user['role_id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($r['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="mb-4">
        <label class="form-label fw-semibold">Status</label>
        <select name="status" class="form-select">
          <option value="Active" <?= $user['status']=='Active'?'selected':'' ?>>Active</option>
          <option value="Pending" <?= $user['status']=='Pending'?'selected':'' ?>>Pending</option>
          <option value="Inactive" <?= $user['status']=='Inactive'?'selected':'' ?>>Inactive</option>
        </select>
      </div>

      <div class="d-flex justify-content-between align-items-center">

        <!-- LEFT -->
        <div>
          <button type="submit" name="update" class="btn btn-danger px-4">
            Update User
          </button>
          <a href="users.php" class="btn btn-secondary ms-2">
            Cancel
          </a>
        </div>

        <!-- DELETE -->
        <button type="submit"
                name="delete"
                class="btn btn-outline-danger"
                onclick="return confirm('This will permanently delete the user. Continue?');">
          Delete User
        </button>

      </div>

    </form>

  </div>
</div>

<?php
$content = ob_get_clean();
require 'layout.php';
