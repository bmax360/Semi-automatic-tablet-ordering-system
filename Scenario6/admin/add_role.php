<?php
require '../auth/auth.php';
require '../config/db.php';

checkAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name']);

    if ($name !== '') {
        $stmt = $conn->prepare("INSERT INTO roles (name) VALUES (?)");
        $stmt->execute([$name]);
    }

    header("Location: roles.php");
    exit;
}

/* =====================
   PAGE VARS
===================== */
$title = "Add Role";
$activePage = "roles";

/* =====================
   CONTENT
===================== */
ob_start();
?>

<div class="card shadow-sm" style="max-width: 500px;">
  <div class="card-body">
    <h4 class="mb-3">Add Role</h4>

    <form method="POST">
      <div class="mb-3">
        <label class="form-label">Role Name</label>
        <input type="text" name="name" class="form-control" required>
      </div>

      <div class="d-flex gap-2">
        <button class="btn btn-primary">Save</button>
        <a href="roles.php" class="btn btn-secondary">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php
$content = ob_get_clean();
require 'layout.php';
