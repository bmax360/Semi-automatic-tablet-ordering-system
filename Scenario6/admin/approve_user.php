<?php
session_start();
require '../config/db.php';

if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    die("Access denied");
}

if(isset($_GET['id'])){
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("UPDATE users SET status='Active' WHERE id=?");
    $stmt->execute([$id]);
}

header("Location: users.php");
