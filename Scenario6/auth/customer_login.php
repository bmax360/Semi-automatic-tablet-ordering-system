<?php
session_start();
require '../config/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email=? AND role_id=7");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role_id'] = 7;
        $_SESSION['username'] = $user['username'];
        header("Location: ../delivery/index.php");
        exit;
    } else {
        $error = "Invalid login";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Customer Login</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

<style>
body {
    background: linear-gradient(135deg, #000, #dc3545);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
}

.auth-card {
    width: 100%;
    max-width: 420px;
    background: #fff;
    border-radius: 18px;
    padding: 30px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.25);
}

.brand {
    font-weight: 800;
    color: #dc3545;
}

.btn-red {
    background: #dc3545;
    color: #fff;
    font-weight: 600;
    border-radius: 10px;
}

.btn-red:hover {
    background: #000;
}

/* Eye Toggle */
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

.position-relative {
    position: relative;
}
</style>
</head>

<body>

<div class="auth-card">
    <h4 class="text-center mb-1 brand">Customer Login</h4>
    <p class="text-center text-muted mb-4">
        Sign in to place your order
    </p>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger text-center">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required>
        </div>

        <div class="mb-3 position-relative">
            <label class="form-label">Password</label>
            <input type="password" name="password" id="password" class="form-control" required>
            <span class="eye-toggle" id="togglePassword">
                <i class="bi bi-eye-fill"></i>
            </span>
        </div>

        <button class="btn btn-red w-100 py-2">
            Login
        </button>
    </form>

    <div class="text-center mt-4">
        <small>
            Don't have an account?
            <a href="customer_register.php" class="text-danger fw-semibold">
                Register here
            </a>
        </small>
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
