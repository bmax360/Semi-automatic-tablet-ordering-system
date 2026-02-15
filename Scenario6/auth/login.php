<?php
session_start();
require '../config/db.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {

        if ($user['status'] !== 'Active') {
            $message = "Account pending approval.";
        } else {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role_id'] = $user['role_id'];
            $_SESSION['username'] = $user['username'];

            switch ($user['role_id']) {
                case 1: header("Location: ../admin/dashboard.php"); break;
                case 2: header("Location: ../kitchen/kitchen.php"); break;
                case 3: header("Location: ../cashier/cashier.php"); break;
                case 4: header("Location: ../waiter/tables.php"); break;
                case 5: header("Location: ../rider/deliveries.php"); break;
                case 6: header("Location: ../manager/manager_dashboard.php"); break;
                default:
                    session_destroy();
                    $message = "Your role is not allowed to access this system.";
                    break;
            }
            exit;
        }
    } else {
        $message = "Invalid email or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Staff Login | Restaurant</title>

<!-- Bootstrap -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- Bootstrap Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

<style>
body {
    background: #000;
    min-height: 100vh;
}

/* Layout */
.login-wrapper {
    display: flex;
    min-height: 100vh;
}

/* LEFT BRAND PANEL */
.brand-panel {
    flex: 1;
    background: linear-gradient(135deg, #b30000, #000);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 40px;
}

.brand-panel img {
    max-width: 260px;
    margin-bottom: 20px;
}

.brand-panel h2 {
    font-weight: 800;
}

/* RIGHT LOGIN PANEL */
.login-panel {
    flex: 1;
    background: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
}

.login-box {
    width: 100%;
    max-width: 380px;
    padding: 35px;
}

/* Back Button */
.back-btn {
    position: absolute;
    top: 20px;
    left: 20px;
}

.back-btn a {
    color: #fff;
    text-decoration: none;
    font-weight: 600;
    background: rgba(0,0,0,0.4);
    padding: 8px 14px;
    border-radius: 30px;
}

.back-btn a:hover {
    background: #b30000;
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
</head>
<body>

<!-- Back Button -->
<div class="back-btn">
    <a href="../index.php">← Back to Tablet Ordering</a>
</div>

<div class="login-wrapper">

    <!-- LEFT SIDE: BRAND -->
    <div class="brand-panel">
        <div>
            <!-- 🔴 PUT YOUR LOGO IMAGE HERE -->
            <img src="../assets/do_logo.png" alt="Burger Restaurant Logo">

            <h2>Donaldson Burger & Snack</h2>
            <p class="mt-2">Staff Management System</p>
        </div>
    </div>

    <!-- RIGHT SIDE: LOGIN -->
    <div class="login-panel">
        <div class="login-box">

            <h3 class="fw-bold text-center mb-4">Staff Login</h3>

            <?php if($message): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="mb-3">
                    <label class="form-label fw-semibold">Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>

                <div class="mb-3 position-relative">
                    <label class="form-label fw-semibold">Password</label>
                    <input type="password" name="password" id="password" class="form-control" required>
                    <span class="eye-toggle" id="togglePassword">
                        <i class="bi bi-eye-fill"></i>
                    </span>

                </div>

                <div class="d-grid mt-4">
                    <button class="btn btn-danger fw-bold py-2">
                        Login
                    </button>
                </div>

            </form>

        </div>
    </div>

</div>

<!-- Password Toggle Script -->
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


</body>
</html>
