<?php
require '../auth/auth.php';
require '../config/db.php';

checkCashier();

/* =========================
   FETCH UNPAID COMPLETED ORDERS
========================= */
$stmt = $conn->query("
    SELECT o.*, u.username
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    WHERE o.status = 'Completed' AND o.paid = 0
    ORDER BY o.created_at DESC
");
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Cashier Orders</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>

<?php include 'navbar.php'; ?>

<div class="container mt-4">
<h4 class="fw-bold mb-3">Unpaid Orders</h4>

<table class="table table-bordered align-middle">
<thead class="table-light">
<tr>
  <th>ID</th>
  <th>Customer</th>
  <th>Table</th>
  <th>Total</th>
  <th>Action</th>
</tr>
</thead>
<tbody>

<?php if (!$orders): ?>
<tr>
  <td colspan="5" class="text-center text-muted">No unpaid orders</td>
</tr>
<?php endif; ?>

<?php foreach ($orders as $o): ?>
<tr>
  <td>#<?= $o['id'] ?></td>
  <td><?= $o['username'] ?? 'Guest' ?></td>
  <td><?= $o['table_no'] ?? '—' ?></td>
  <td>₱<?= number_format($o['total'], 2) ?></td>
  <td>
    <a href="pay.php?id=<?= $o['id'] ?>" class="btn btn-success btn-sm">
      💰 Pay
    </a>
  </td>
</tr>
<?php endforeach; ?>

</tbody>
</table>
</div>

</body>
</html>
