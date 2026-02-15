<?php
require '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $conn->prepare("
        INSERT INTO users (username,email,password,phone,address,role_id,status)
        VALUES (?,?,?,?,?,7,'Active')
    ");
    $stmt->execute([
        $_POST['username'],
        $_POST['email'],
        password_hash($_POST['password'], PASSWORD_DEFAULT),
        $_POST['phone'],
        $_POST['address']
    ]);
    header("Location: customer_login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Customer Register</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

<style>
body {
    background: linear-gradient(135deg, #dc3545, #000);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
}

.auth-card {
    width: 100%;
    max-width: 520px;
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
.position-relative { position: relative; }
</style>
</head>

<body>

<div class="auth-card">
    <h4 class="text-center mb-1 brand">Create Account</h4>
    <p class="text-center text-muted mb-4">
        Register to start ordering
    </p>

    <form method="POST">
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required>
            </div>
        </div>

        <div class="row">
            <!-- Password Field with Eye Toggle -->
            <div class="col-md-6 mb-3 position-relative">
                <label class="form-label">Password</label>
                <input type="password" name="password" id="password" class="form-control" required>
                <span class="eye-toggle" id="togglePassword">
                    <i class="bi bi-eye-fill"></i>
                </span>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label">Phone</label>
                <input type="text" name="phone" class="form-control" required>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Address</label>
            <textarea name="address" class="form-control" rows="2" required></textarea>
        </div>

        <button class="btn btn-red w-100 py-2">
            Register
        </button>
    </form>

    <div class="text-center mt-4">
        <small>
            Already have an account?
            <a href="customer_login.php" class="text-danger fw-semibold">
                Login here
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
