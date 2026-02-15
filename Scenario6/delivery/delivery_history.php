<?php
session_start();
require '../config/db.php';

if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 7) {
    header("Location: ../auth/customer_login.php");
    exit;
}

$stmt = $conn->prepare("
    SELECT 
        o.id,
        o.total,
        o.created_at,
        d.status
    FROM orders o
    JOIN deliveries d ON o.id = d.order_id
    WHERE o.user_id = ?
      AND d.status = 'Delivered'
    ORDER BY o.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Delivery History</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body {
  background: #f4f4f4;
  padding-top: 85px;
}

/* NAVBAR */
.navbar {
  border-bottom: 3px solid #dc3545;
}

/* CARD */
.card {
  border-radius: 14px;
}

/* TABLE */
.table thead {
  background: #000;
  color: #fff;
}

.table tbody tr:hover {
  background: #f8f9fa;
}

/* BADGES */
.badge {
  padding: 6px 12px;
  font-size: 0.85rem;
  border-radius: 12px;
  font-weight: 600;
}

/* TOTAL */
.text-danger {
  font-weight: 700;
}
</style>
</head>
<body>

<nav class="navbar navbar-expand-lg bg-white fixed-top shadow-sm">
  <div class="container-fluid px-4">
    <span class="navbar-brand fw-bold text-danger">📜 Delivery History</span>
    <div class="ms-auto">
      <a href="index.php" class="btn btn-outline-dark btn-sm">
        ⬅ Back to Menu
      </a>
    </div>
  </div>
</nav>

<div class="container mt-4">

<div class="card shadow-sm">
  <div class="card-header bg-dark text-white fw-bold">
    Completed Deliveries
  </div>

  <div class="card-body p-0">

    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th>Order #</th>
          <th>Date</th>
          <th>Total</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>

      <?php if (empty($history)): ?>
        <tr>
          <td colspan="4" class="text-center text-muted py-4">
            No delivered orders yet.
          </td>
        </tr>
      <?php endif; ?>

      <?php foreach ($history as $h): ?>
        <tr>
          <td class="fw-semibold">#<?= $h['id'] ?></td>
          <td><?= date('M d, Y h:i A', strtotime($h['created_at'])) ?></td>
          <td class="fw-bold text-danger">
            ₱<?= number_format($h['total'],2) ?>
          </td>
          <td>
            <span class="badge bg-success">Delivered</span>
          </td>
        </tr>
      <?php endforeach; ?>

      </tbody>
    </table>

  </div>
</div>

</div>

</body>
</html>
