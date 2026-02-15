<?php
require '../auth/auth.php';
require '../config/db.php';
checkAdmin();

if(!isset($_GET['id'])) header("Location: deliveries.php");

$delivery_id = intval($_GET['id']);
$stmt = $conn->prepare("UPDATE deliveries SET status='Delivered' WHERE id=?");
$stmt->execute([$delivery_id]);

header("Location: deliveries.php");
