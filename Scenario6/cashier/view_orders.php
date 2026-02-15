<?php
require '../auth/auth.php';
require '../config/db.php';

checkCashier();

$orders = $conn->query("
    SELECT 
        id,
        order_type,
        table_no,
        total,
        change_amount,
        paid_at
    FROM orders
    WHERE paid = 1
    ORDER BY paid_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<title>Paid Orders</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body { background: #f5f5f5; }

.page-header {
    background: #000;
    color: #fff;
    padding: 18px 25px;
    border-radius: 12px;
}

.card-table {
    border-radius: 14px;
    border: none;
    box-shadow: 0 8px 25px rgba(0,0,0,0.08);
}

.table thead {
    background: #dc3545;
    color: #fff;
}

.table tbody tr:hover {
    background-color: #fff5f5;
}
</style>
</head>

<body>

<?php include 'navbar.php'; ?>

<div class="container my-4">

    <div class="d-flex justify-content-between align-items-center mb-3 page-header">
        <div>
            <h4 class="mb-0 fw-bold">Paid Orders</h4>
            <small>Completed transactions</small>
        </div>

        <a href="cashier.php" class="btn btn-outline-light btn-sm">
            ← Back
        </a>
    </div>

    <div class="card card-table">
        <div class="card-body p-0">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Order Type</th>
                        <th>Table</th>
                        <th>Total</th>
                        <th>Change</th>
                        <th>Paid At</th>
                    </tr>
                </thead>
                <tbody>

                <?php foreach ($orders as $o): ?>
                <tr>
                    <td class="fw-semibold">#<?= $o['id'] ?></td>
                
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
                
                    <td class="fw-bold text-danger">
                        ₱<?= number_format($o['total'],2) ?>
                    </td>
                
                    <td class="fw-bold text-success">
                        ₱<?= number_format($o['change_amount'],2) ?>
                    </td>
                
                    <td><?= date('M d, Y h:i A', strtotime($o['paid_at'])) ?></td>
                </tr>
                <?php endforeach; ?>


                </tbody>
            </table>
        </div>
    </div>

</div>

</body>
</html>
