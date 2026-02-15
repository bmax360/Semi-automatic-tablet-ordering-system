<?php
session_start();
require '../config/db.php';

if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    die("Access denied");
}

if (!isset($_GET['id'])) {
    header("Location: users.php");
    exit;
}

$id = intval($_GET['id']);

/* FETCH USER */
$stmt = $conn->prepare("SELECT email FROM users WHERE id=?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User not found");
}

/* 🚫 BLOCK MAIN ADMIN */
if ($user['email'] === 'admin@gmail.com') {
    die("Admin account cannot be deactivated.");
}

/* DEACTIVATE */
$stmt = $conn->prepare("UPDATE users SET status='Inactive' WHERE id=?");
$stmt->execute([$id]);

header("Location: users.php");
exit;
