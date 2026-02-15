<?php
require '../auth/auth.php';
require '../config/db.php';

checkAdmin();

if (!isset($_GET['id'])) {
    header("Location: users.php");
    exit;
}

$user_id = intval($_GET['id']);

/* FETCH USER */
$stmt = $conn->prepare("SELECT email FROM users WHERE id=?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User not found");
}

/* 🚫 BLOCK MAIN ADMIN */
if ($user['email'] === 'admin@gmail.com') {
    die("Admin account cannot be deleted.");
}

/* OPTIONAL: PREVENT SELF DELETE */
if ($_SESSION['user_id'] == $user_id) {
    die("You cannot delete your own account.");
}

/* DELETE */
$stmt = $conn->prepare("DELETE FROM users WHERE id=?");
$stmt->execute([$user_id]);

header("Location: users.php");
exit;
