<?php
require '../auth/auth.php';
require '../config/db.php';

checkCashier();

/* =========================
   FETCH UNPAID COMPLETED ORDERS
========================= */
$stmt = $conn->query("
    SELECT 
        o.id,
        o.order_type,
        o.table_no,
        o.total,
        u.username
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    WHERE o.status = 'Completed' 
      AND o.paid = 0
    ORDER BY o.created_at DESC
");

$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cashier Dashboard</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
    background: #f2f2f2;
}

/* Container */
.cashier-container {
    max-width: 980px;
}

/* Card */
.cashier-card {
    border-radius: 16px;
    border: none;
    box-shadow: 0 12px 30px rgba(0,0,0,0.08);
}

/* Header */
.cashier-header {
    background: #000;
    color: #fff;
    padding: 16px 20px;
    border-radius: 16px 16px 0 0;
}

/* Table */
.table thead th {
    background: #f8f8f8;
    font-weight: 600;
}

.table tbody tr:hover {
    background: #fff5f5;
}

/* Amount */
.amount {
    color: #dc3545;
    font-weight: 700;
}

/* Pay Button */
.btn-pay {
    background: #dc3545;
    color: #fff;
    border-radius: 10px;
    font-weight: 600;
}

.btn-pay:hover {
    background: #000;
    color: #fff;
}

/* Empty State */
.empty-state {
    padding: 50px 0;
    color: #999;
}
</style>
</head>

<body>

<?php include 'navbar.php'; ?>

<div class="container cashier-container mt-4">

    <div class="cashier-card card">

        <!-- HEADER -->
        <div class="cashier-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold">Unpaid Orders</h5>
            <span class="badge bg-danger">
                <?= count($orders) ?> Pending
            </span>
        </div>

        <!-- TABLE -->
        <div class="card-body p-0">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Customer</th>
                        <th>Order Type</th>
                        <th>Table</th>
                        <th>Total</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>

                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="5" class="text-center empty-state">
                            No unpaid orders
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orders as $o): ?>
                    <tr>
                        <td class="fw-semibold">#<?= $o['id'] ?></td>
                    
                        <td><?= htmlspecialchars($o['username'] ?? 'Guest') ?></td>
                    
                        <td>
                            <span class="badge 
                                <?= $o['order_type'] === 'Dine-in' ? 'bg-primary' : 
                                   ($o['order_type'] === 'Takeout' ? 'bg-warning text-dark' : 'bg-success') ?>">
                                <?= $o['order_type'] ?>
                            </span>
                        </td>
                    
                        <td>
                            <?= $o['order_type'] === 'Dine-in' ? ($o['table_no'] ?? '—') : '—' ?>
                        </td>
                    
                        <td class="amount">
                            ₱<?= number_format($o['total'], 2) ?>
                        </td>
                    
                        <td class="text-end">
                            <a href="pay.php?id=<?= $o['id'] ?>" class="btn btn-pay btn-sm px-3">
                                💰 Pay
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>
            </table>
        </div>

    </div>

</div>

</body>
</html>
