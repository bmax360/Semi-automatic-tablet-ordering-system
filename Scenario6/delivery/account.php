<?php
session_start();
require '../config/db.php';

if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 7) {
    header("Location: ../auth/customer_login.php");
    exit;
}

$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (isset($_POST['update'])) {
    $params = [
        $_POST['username'],
        $_POST['email'],
        $_POST['phone'],
        $_POST['address'],
        $_SESSION['user_id']
    ];

    $sql = "UPDATE users SET username=?, email=?, phone=?, address=?";

    if (!empty($_POST['password'])) {
        $sql .= ", password=?";
        $params[] = password_hash($_POST['password'], PASSWORD_DEFAULT);
    }

    $sql .= " WHERE id=?";
    $conn->prepare($sql)->execute($params);

    $_SESSION['username'] = $_POST['username'];
    header("Location: account.php?success=1");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
<title>My Account</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background: #f4f4f4; }
.card { border-radius: 14px; }
.form-control { border-radius: 10px; }
.form-control:focus {
  border-color: #dc3545;
  box-shadow: 0 0 0 .15rem rgba(220,53,69,.25);
}
.btn-danger {
  background: #dc3545;
  border: none;
}
.btn-danger:hover {
  background: #bb2d3b;
}
.header-bar {
  background: #000;
  border-bottom: 4px solid #dc3545;
}
</style>
</head>
<body>

<nav class="navbar header-bar navbar-dark">
  <div class="container">
    <span class="navbar-brand fw-bold">👤 My Account</span>
  </div>
</nav>

<div class="container d-flex justify-content-center mt-5">
  <div class="card shadow-sm w-100" style="max-width:520px">
    <div class="card-body p-4">

      <h5 class="fw-bold mb-3 text-center">Account Information</h5>

      <?php if(isset($_GET['success'])): ?>
        <div class="alert alert-success text-center">
          Profile updated successfully!
        </div>
      <?php endif; ?>

      <form method="POST">
        <label class="small fw-semibold">Username</label>
        <input class="form-control mb-3" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>

        <label class="small fw-semibold">Email</label>
        <input class="form-control mb-3" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>

        <label class="small fw-semibold">Phone</label>
        <input class="form-control mb-3" name="phone" value="<?= htmlspecialchars($user['phone']) ?>" required>

        <label class="small fw-semibold">Address</label>
        <textarea class="form-control mb-3" name="address" rows="3" required><?= htmlspecialchars($user['address']) ?></textarea>

        <label class="small fw-semibold">New Password</label>
        <input type="password" class="form-control mb-4" name="password" placeholder="Leave blank to keep current password">

        <button name="update" class="btn btn-danger w-100 fw-bold">
          Save Changes
        </button>
      </form>

      <div class="text-center mt-3">
        <a href="index.php" class="text-decoration-none fw-semibold text-dark">
          ← Back to Menu
        </a>
      </div>

    </div>
  </div>
</div>

</body>
</html>
