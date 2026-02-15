<?php
require '../auth/auth.php';
require '../config/db.php';

checkAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $order_id = (int) $_POST['order_id'];
    $status   = $_POST['status'];

    $stmt = $conn->prepare("
        UPDATE orders SET status = ? WHERE id = ?
    ");
    $stmt->execute([$status, $order_id]);
}

header("Location: view_order.php?id=".$order_id);
exit;
