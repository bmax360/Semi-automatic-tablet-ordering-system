<?php
require '../auth/auth.php';
require '../config/db.php';

checkCashier();

$order_id = (int)($_GET['id'] ?? 0);

/* =========================
   FETCH ORDER
========================= */
$stmt = $conn->prepare("SELECT * FROM orders WHERE id=?");
$stmt->execute([$order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order || $order['paid']) {
    die("Invalid order");
}

/* =========================
   FETCH ITEMS
========================= */
$stmt = $conn->prepare("
    SELECT oi.quantity, oi.price, m.name
    FROM order_items oi
    JOIN menu_items m ON oi.menu_id = m.id
    WHERE oi.order_id=?
");
$stmt->execute([$order_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =========================
   HANDLE PAYMENT
========================= */
if (isset($_POST['pay'])) {
    $cash  = (float)$_POST['cash'];
    $total = (float)$order['total'];

    if ($cash < $total) {
        $error = "Insufficient payment";
    } else {
        $change = $cash - $total;

        $conn->beginTransaction();

        try {
            // Mark order as paid
            $conn->prepare("
                UPDATE orders
                SET paid = 1,
                    payment_method = 'COD',
                    change_amount = ?,
                    paid_at = NOW()
                WHERE id=?
            ")->execute([$change, $order_id]);
        
            // Create sales log
            $conn->prepare("
                INSERT INTO sales_logs (order_id, amount, payment_method, created_at)
                VALUES (?, ?, ?, NOW())
            ")->execute([
                $order_id,
                $order['total'],
                'COD'
            ]);

        
            $conn->commit();
            header("Location: view_orders.php");
            exit;

        } catch (Exception $e) {
            $conn->rollBack();
            die("Payment failed");
        }
        
        header("Location: view_orders.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pay Order</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body { background: #f4f4f4; }

.pay-card {
    max-width: 480px;
    margin: 40px auto;
    border-radius: 16px;
    border: none;
    box-shadow: 0 12px 30px rgba(0,0,0,0.1);
}

.pay-header {
    background: #000;
    color: #fff;
    padding: 18px;
    border-radius: 16px 16px 0 0;
}

.list-group-item {
    border: none;
    border-bottom: 1px dashed #ddd;
}

.total-box {
    background: #dc3545;
    color: #fff;
    padding: 14px;
    border-radius: 12px;
    text-align: center;
    font-size: 1.3rem;
    font-weight: bold;
}

.btn-pay {
    background: #000;
    color: #fff;
    font-weight: 600;
    border-radius: 12px;
    padding: 12px;
}

.btn-pay:hover { background: #dc3545; }
</style>
</head>

<body>

<?php include 'navbar.php'; ?>

<div class="pay-card card">

    <div class="pay-header text-center">
        <h5 class="mb-1">Payment</h5>
        <small>Order #<?= $order_id ?></small>
    </div>

    <div class="card-body">

        <ul class="list-group mb-3">
            <?php foreach ($items as $i): ?>
            <li class="list-group-item d-flex justify-content-between">
                <span><?= htmlspecialchars($i['name']) ?> × <?= $i['quantity'] ?></span>
                <strong>₱<?= number_format($i['price'],2) ?></strong>
            </li>
            <?php endforeach; ?>
        </ul>

        <div class="total-box mb-3">
            Total: ₱<?= number_format($order['total'],2) ?>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger text-center"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label fw-semibold">Cash Received</label>
                <input type="number" step="0.01" name="cash"
                       class="form-control form-control-lg"
                       required>
            </div>

            <button name="pay" class="btn btn-pay w-100">
                Confirm Payment
            </button>
        </form>

    </div>
</div>

</body>
</html>
