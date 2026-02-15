<?php
require '../auth/auth.php';
require '../config/db.php';

checkAdmin();

// Fetch roles
$roles = $conn->query("SELECT * FROM roles")->fetchAll(PDO::FETCH_ASSOC);

// Handle submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username']);
    $email    = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role_id  = $_POST['role_id'];

    $stmt = $conn->prepare("
        INSERT INTO users (username, email, password, role_id, status)
        VALUES (?, ?, ?, ?, 'Pending')
    ");
    $stmt->execute([$username, $email, $password, $role_id]);

    header("Location: users.php");
    exit;
}

$title = "Add User";
$activePage = "users";

ob_start();
?>

<style>
body {
  background: #f4f4f4;
}

/* Header */
.page-header {
  background: linear-gradient(135deg, #000, #b00000);
  color: #fff;
  padding: 20px 25px;
  border-radius: 14px;
}

/* Card */
.card {
  border-radius: 16px;
}

/* Inputs */
.form-control,
.form-select {
  border-radius: 10px;
  padding: 10px 14px;
}

.form-control:focus,
.form-select:focus {
  border-color: #b00000;
  box-shadow: 0 0 0 0.15rem rgba(176,0,0,.25);
}

/* Buttons */
.btn-danger {
  background: #b00000;
  border: none;
}

.btn-danger:hover {
  background: #900000;
}

.btn-outline-secondary:hover {
  background: #000;
  color: #fff;
}

/* Eye Toggle (Modern Button Style) */
.eye-toggle {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: #f1f1f1;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: #333;
    transition: all 0.2s ease;
}

.eye-toggle:hover {
    background: #dc3545;
    color: #fff;
}

.eye-toggle:active {
    transform: translateY(-50%) scale(0.95);
}

</style>

<!-- PAGE HEADER -->
<div class="page-header mb-4">
  <h3 class="fw-bold mb-1">Add New User</h3>
  <p class="mb-0 opacity-75">Create a new staff or admin account</p>
</div>

<!-- FORM CARD -->
<div class="row justify-content-center">
  <div class="col-lg-6 col-md-8">

    <div class="card shadow-sm border-0">
      <div class="card-body p-4">

        <form method="POST">

          <!-- USERNAME -->
          <div class="mb-3">
            <label class="form-label fw-semibold">Username</label>
            <input type="text"
                   name="username"
                   class="form-control"
                   placeholder="Enter username"
                   required>
          </div>

          <!-- EMAIL -->
          <div class="mb-3">
            <label class="form-label fw-semibold">Email Address</label>
            <input type="email"
                   name="email"
                   class="form-control"
                   placeholder="user@email.com"
                   required>
          </div>

          <!-- PASSWORD -->
          <div class="mb-3 position-relative">
            <label class="form-label fw-semibold">Password</label>
            <input type="password"
                   name="password"
                   id="password"
                   class="form-control"
                   placeholder="••••••••"
                   required>
            <span class="eye-toggle" id="togglePassword">
                <i class="bi bi-eye-fill"></i>
            </span>

          </div>


          <!-- ROLE -->
          <div class="mb-4">
            <label class="form-label fw-semibold">Role</label>
            <select name="role_id" class="form-select" required>
              <option value="" disabled selected>Select role</option>
              <?php foreach ($roles as $r): ?>
                <option value="<?= $r['id'] ?>">
                  <?= htmlspecialchars($r['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- ACTIONS -->
          <div class="d-flex justify-content-between">
            <a href="users.php" class="btn btn-outline-secondary px-4">
              Cancel
            </a>
            <button type="submit" class="btn btn-danger px-4">
              Create User
            </button>
          </div>

        </form>

      </div>
    </div>

  </div>
</div>

<script>
const togglePassword = document.getElementById('togglePassword');
const passwordField = document.getElementById('password');
const icon = togglePassword.querySelector('i');

togglePassword.addEventListener('click', () => {
    const isHidden = passwordField.type === 'password';
    passwordField.type = isHidden ? 'text' : 'password';

    icon.classList.toggle('bi-eye-fill', !isHidden);
    icon.classList.toggle('bi-eye-slash-fill', isHidden);
});
</script>



<?php
$content = ob_get_clean();
require 'layout.php';
