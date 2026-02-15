<?php
require '../auth/auth.php';
require '../config/db.php';

checkAdmin();

if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];

    $stmt = $conn->prepare("DELETE FROM roles WHERE id=?");
    $stmt->execute([$id]);
}

header("Location: roles.php");
exit;
